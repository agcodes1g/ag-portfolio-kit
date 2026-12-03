<?php

namespace Tests\Feature;

use App\Models\BlockedSender;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\ShowcaseItem;
use App\Models\User;
use App\Support\MessageSettings;
use App\Support\SenderBlocklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MessageManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Old-Passw0rd-123';

    private function admin(string $email = 'root@example.com', bool $notify = false): User
    {
        $u = new User(['name' => strtok($email, '@'), 'email' => $email, 'password' => bcrypt(self::PW)]);
        $u->is_admin = true;
        $u->notify_messages = $notify;
        $u->save();

        return $u;
    }

    private function message(string $name, ?string $at = null, bool $read = false): ContactMessage
    {
        $m = ContactMessage::create(['name' => $name, 'email' => 'v@visitor.org', 'message' => 'hello there', 'ip' => '1.1.1.1']);
        $m->forceFill(['created_at' => $at ?? now(), 'read_at' => $read ? now() : null])->save();

        return $m;
    }

    private function send(string $email = 'person@visitor.org')
    {
        return $this->from('/')->post('contact', ['name' => 'Vis', 'email' => $email, 'message' => 'I would like to talk']);
    }

    public function test_mark_read_really_marks_and_moves_between_pending_and_completed(): void
    {
        $this->actingAs($this->admin());
        $m = $this->message('Marky Mark');

        $this->get('admin/messages')->assertOk()->assertSee('Marky Mark')->assertSee('Mark read');
        $this->post("admin/messages/{$m->id}/read")->assertRedirect();
        $this->assertNotNull($m->fresh()->read_at, 'regression: read_at was silently dropped by mass assignment');
        $this->get('admin/messages')->assertDontSee('Marky Mark');
        $this->get('admin/messages?tab=completed')->assertSee('Marky Mark')->assertSee('Move to Pending');

        $this->post("admin/messages/{$m->id}/read");
        $this->assertNull($m->fresh()->read_at);
    }

    public function test_newest_first_with_ten_per_page_and_selectable_sizes(): void
    {
        $this->actingAs($this->admin());
        foreach (range(1, 25) as $i) {
            $this->message(sprintf('Sender-%02d', $i), now()->subDays(30 - $i)->toDateTimeString());
        }

        $this->get('admin/messages')->assertSeeInOrder(['Sender-25', 'Sender-24', 'Sender-16'])->assertDontSee('Sender-15')->assertSee('Page 1 of 3');
        $this->get('admin/messages?per_page=20')->assertSee('Sender-06')->assertDontSee('Sender-05')->assertSee('Page 1 of 2');
        $this->get('admin/messages?per_page=40')->assertSee('Sender-01');
        $this->get('admin/messages?per_page=999')->assertSessionHasErrors('per_page');
        $this->get('admin/messages?page=99')->assertRedirect();
    }

    public function test_date_range_filter(): void
    {
        $this->actingAs($this->admin());
        $this->message('Old One', '2026-01-10 12:00:00');
        $this->message('Mid One', '2026-06-15 23:30:00');
        $this->message('New One', '2026-11-20 08:00:00');

        $this->get('admin/messages?from=2026-06-01&to=2026-06-15')->assertSee('Mid One')->assertDontSee('Old One')->assertDontSee('New One');
        $this->get('admin/messages?from=2026-07-01')->assertSee('New One')->assertDontSee('Mid One');
        $this->get('admin/messages?from=2026-07-01&to=2026-06-01')->assertSessionHasErrors('to');
    }

    public function test_bulk_actions_only_touch_ticked_messages_and_delete_needs_confirmation(): void
    {
        $this->actingAs($this->admin());
        [$a, $b, $c] = [$this->message('A1'), $this->message('B1'), $this->message('C1')];

        $this->post('admin/messages/bulk', ['action' => 'read', 'ids' => [$a->id, $b->id]])->assertSessionHas('success');
        $this->assertSame(2, ContactMessage::whereNotNull('read_at')->count());
        $this->post('admin/messages/bulk', ['action' => 'unread', 'ids' => [$a->id]]);
        $this->assertNull($a->fresh()->read_at);

        $this->post('admin/messages/bulk', ['action' => 'delete', 'ids' => [$b->id]])->assertSessionHasErrors('confirm');
        $this->post('admin/messages/bulk', ['action' => 'delete', 'ids' => []])->assertSessionHasErrors('ids');
        $this->post('admin/messages/bulk', ['action' => 'delete', 'ids' => [$b->id, $c->id], 'confirm' => 'DELETE'])->assertSessionHas('success');
        $this->assertSame(['A1'], ContactMessage::pluck('name')->all());
    }

    public function test_message_admin_pages_require_admin(): void
    {
        $this->post('admin/messages/bulk', ['action' => 'delete', 'ids' => [1], 'confirm' => 'DELETE'])->assertRedirect(route('admin.login'));
        $this->get('admin/settings/messages')->assertRedirect(route('admin.login'));
        $this->get('admin/settings/messages/blocked/export')->assertRedirect(route('admin.login'));
    }

    public function test_default_blocklist_stops_automated_and_disposable_senders(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach (['noreply@shop.com', 'no-reply+abc@shop.com', 'info-donotreply@shop.com', 'MAILER-DAEMON@host.net', 'x@mailinator.com', 'x@sub.yopmail.com'] as $bad) {
            $this->send($bad)->assertSessionHasErrors('email');
        }
        $this->assertSame(0, ContactMessage::count());
        $this->send('jane.doe@company.com')->assertSessionHasNoErrors();
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_pattern_rules(): void
    {
        $this->assertSame('@spam.com', SenderBlocklist::normalize(' Spam.com '));
        foreach (['*@*', '@', 'abc', '*@*.*', 'a b@c.com', ''] as $unusable) {
            $this->assertNull(SenderBlocklist::normalize($unusable), "{$unusable} must be refused");
        }
        $this->assertTrue(SenderBlocklist::matches('a@mail.spam.com', '@spam.com'));
        $this->assertFalse(SenderBlocklist::matches('a@notspam.com', '@spam.com'));
        $this->assertTrue(SenderBlocklist::matches('big-promo-x@a.com', '*promo*@'));
        $this->assertFalse(SenderBlocklist::matches('bob@a.com', 'rob@a.com'));
    }

    public function test_admin_manages_list_with_csv_template_upload_and_export(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->actingAs($this->admin());
        BlockedSender::query()->delete();

        $this->post('admin/settings/messages/blocked', ['patterns' => "one@bad.com\nbad-domain.com, *@*"])->assertSessionHas('success');
        $this->assertSame(['@bad-domain.com', 'one@bad.com'], BlockedSender::orderBy('pattern')->pluck('pattern')->all());

        $template = $this->get('admin/settings/messages/blocked/template')->assertOk();
        $this->assertStringStartsWith('pattern,note', $template->streamedContent());

        $csv = "pattern,note\n'@csv-domain.com,from sheet\nperson@csv.org,\nnot a pattern,x\n";
        $this->post('admin/settings/messages/blocked/import', ['csv' => UploadedFile::fake()->createWithContent('list.csv', $csv)])->assertSessionHas('success');
        $this->assertSame(4, BlockedSender::count());
        $this->send('x@csv-domain.com')->assertSessionHasErrors('email');

        $export = $this->get('admin/settings/messages/blocked/export')->streamedContent();
        $this->assertStringContainsString("'@csv-domain.com", $export, 'formula-like cells are neutralised');

        // replace: the exported file re-imports cleanly; a useless file leaves the list alone
        $this->post('admin/settings/messages/blocked/import', ['replace' => '1', 'csv' => UploadedFile::fake()->createWithContent('e.csv', $export)]);
        $this->assertSame(4, BlockedSender::count());
        $this->post('admin/settings/messages/blocked/import', ['replace' => '1', 'csv' => UploadedFile::fake()->createWithContent('bad.csv', "pattern\n???\n")])->assertSessionHas('error');
        $this->assertSame(4, BlockedSender::count());
        $this->post('admin/settings/messages/blocked/import', ['csv' => UploadedFile::fake()->create('x.php', 2, 'application/x-php')])->assertSessionHasErrors('csv');

        $this->delete('admin/settings/messages/blocked', ['ids' => [BlockedSender::first()->id]])->assertSessionHas('success');
        $this->assertSame(3, BlockedSender::count());
        $this->get('admin/settings/messages')->assertOk()->assertSee('Blocked senders');
    }

    public function test_blocked_list_pages_with_20_40_50_per_page(): void
    {
        $this->actingAs($this->admin());
        BlockedSender::query()->delete();
        foreach (range(1, 65) as $i) {
            BlockedSender::create(['pattern' => sprintf('@domain-%02d.com', $i)]);
        }

        $this->get('admin/settings/messages')->assertOk()->assertSee('domain-20.com')->assertDontSee('domain-21.com')->assertSee('Page 1 of 4')->assertSee('Next');
        $this->get('admin/settings/messages?per_page=20&page=2')->assertSee('domain-21.com')->assertDontSee('domain-20.com')->assertSee('Showing 21');
        $this->get('admin/settings/messages?per_page=40')->assertSee('domain-40.com')->assertDontSee('domain-41.com')->assertSee('Page 1 of 2');
        $this->get('admin/settings/messages?per_page=50')->assertSee('domain-50.com')->assertDontSee('domain-51.com');
        $this->get('admin/settings/messages?per_page=500')->assertSessionHasErrors('per_page');
        $this->get('admin/settings/messages?q=domain-6&per_page=40')->assertSee('domain-65.com')->assertDontSee('domain-59.com');
        $this->get('admin/settings/messages?page=99')->assertRedirect();
    }

    public function test_daily_limit_per_ip_defaults_to_three_and_is_adjustable(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->assertSame(3, MessageSettings::dailyLimit());

        $this->send('noreply@x.com')->assertSessionHasErrors('email'); // refused attempts do not use up the allowance
        foreach (range(1, 3) as $i) {
            $this->send()->assertSessionHasNoErrors();
        }
        $this->send()->assertSessionHasErrors('message');
        $this->assertSame(3, ContactMessage::count());

        $this->actingAs($this->admin());
        $this->post('admin/settings/messages', ['daily_limit' => 2])->assertSessionHasErrors('daily_limit');
        $this->post('admin/settings/messages', ['daily_limit' => 101])->assertSessionHasErrors('daily_limit');
        $this->post('admin/settings/messages', ['daily_limit' => 5, 'email_enabled' => '1'])->assertSessionHas('success');
        $this->send()->assertSessionHasNoErrors();
        $this->assertSame(4, ContactMessage::count());
    }

    public function test_new_message_is_emailed_to_admins_who_opted_in_only(): void
    {
        config(['portfolio.contact_notify_email' => null]);
        $this->admin('root@example.com', true);
        $this->admin('quiet@example.com', false);
        Mail::shouldReceive('raw')->once();

        $this->send()->assertSessionHas('success');
        $this->assertSame(['root@example.com'], MessageSettings::recipients());
        $this->assertSame('sent', ContactMessage::first()->notify_status);
    }

    public function test_master_email_switch_off_sends_nothing_but_still_saves(): void
    {
        $this->admin('root@example.com', true);
        MessageSettings::save(false, 3);
        Mail::shouldReceive('raw')->never();

        $this->send()->assertSessionHas('success');
        $this->assertSame(1, ContactMessage::count());
        $this->assertNull(ContactMessage::first()->notify_status);
    }

    public function test_a_broken_mail_server_never_blocks_or_loses_the_guest_message(): void
    {
        $this->admin('root@example.com', true);
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('smtp down'));

        $this->send()->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('failed', ContactMessage::first()->notify_status);
        $this->actingAs(User::first())->get('admin/messages')->assertSee('email not delivered');
    }

    public function test_own_record_is_read_only_in_admin_users_and_profile_controls_notifications(): void
    {
        $root = $this->admin('root@example.com');
        $me = $this->admin('second@example.com');
        $this->actingAs($me);

        $this->get('admin/users')->assertOk()->assertDontSee('action="'.route('admin.users.update', $me).'"', false)->assertSee('change it in');
        $this->put("admin/users/{$me->id}", ['name' => 'Hacked', 'email' => 'h@example.com', 'current_password' => self::PW])->assertSessionHas('error');
        $this->assertSame('second@example.com', $me->fresh()->email);

        $this->post('admin/profile/notifications', ['notify_messages' => '1'])->assertSessionHas('success');
        $this->assertTrue($me->fresh()->notify_messages);
        $this->post('admin/profile/notifications', []);
        $this->assertFalse($me->fresh()->notify_messages);
    }

    public function test_root_admin_cannot_be_removed_or_changed_by_others_and_others_can_be(): void
    {
        $root = $this->admin('root@example.com');
        $second = $this->admin('second@example.com');
        $third = $this->admin('third@example.com');
        $this->assertTrue($root->isRoot());
        $this->actingAs($second);

        $this->delete("admin/users/{$root->id}", ['confirm' => 'DELETE', 'current_password' => self::PW])->assertSessionHas('error');
        $this->put("admin/users/{$root->id}", ['name' => 'x', 'email' => 'taken@example.com', 'password' => 'Brand-New-Passw0rd-9', 'current_password' => self::PW])->assertSessionHas('error');
        $this->post("admin/users/{$root->id}/two-factor-reset", ['current_password' => self::PW])->assertSessionHas('error');
        $this->assertSame('root@example.com', $root->fresh()->email);
        $this->get('admin/users')->assertDontSee('action="'.route('admin.users.destroy', $root).'"', false);

        $this->put("admin/users/{$third->id}", ['name' => 'Third', 'email' => 'third@example.com', 'notify_messages' => '1', 'current_password' => self::PW])->assertSessionHas('success');
        $this->assertTrue($third->fresh()->notify_messages);
        $this->delete("admin/users/{$third->id}", ['confirm' => 'DELETE', 'current_password' => self::PW])->assertSessionHas('success');
    }

    public function test_dashboard_cards_show_only_the_five_most_recent_with_view_all(): void
    {
        $this->actingAs($this->admin());
        foreach (range(1, 8) as $i) {
            $app = new ShowcaseItem(['title' => "AppNo{$i}", 'slug' => "app-{$i}", 'sort_order' => 9 - $i]);
            $app->status = 'published';
            $app->save();
            $app->forceFill(['created_at' => now()->subDays(20 - $i)])->save();
            $post = new Post(['title' => "PostNo{$i}", 'slug' => "post-{$i}", 'body' => 'b']);
            $post->status = 'draft';
            $post->save();
            $post->forceFill(['created_at' => now()->subDays(20 - $i)])->save();
        }

        $this->get('admin')->assertOk()
            ->assertSeeInOrder(['AppNo8', 'AppNo7', 'AppNo4'])->assertDontSee('AppNo3')
            ->assertSeeInOrder(['PostNo8', 'PostNo4'])->assertDontSee('PostNo3')
            ->assertSee('View all apps (8)')->assertSee('View all posts (8)');
    }
}
