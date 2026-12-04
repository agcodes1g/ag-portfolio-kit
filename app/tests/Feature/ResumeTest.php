<?php

namespace Tests\Feature;

use App\Mail\ResumeLinkMail;
use App\Models\AppSetting;
use App\Models\BlockedSender;
use App\Models\PortfolioPage;
use App\Models\Resume;
use App\Models\ResumeLog;
use App\Models\User;
use App\Support\HomeSections;
use App\Support\Resumes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResumeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        AppSetting::set('resume.check_domain', '0'); // no DNS look-ups in tests
        config(['services.turnstile.secret_key' => null, 'services.turnstile.site_key' => null]);
    }

    private function admin(): User
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('Old-Passw0rd-123')]);
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    private function pdf(string $name = 'cv.pdf', string $body = "%PDF-1.4\n%test\n"): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $body);
    }

    private function upload(string $title = 'Main CV', array $extra = []): Resume
    {
        $this->actingAs($this->adminUser())->post('admin/resumes', $extra + ['title' => $title, 'file' => $this->pdf()])->assertSessionHasNoErrors();
        auth()->logout();

        return Resume::where('title', $title)->firstOrFail();
    }

    private function adminUser(): User
    {
        return User::where('is_admin', true)->first() ?? $this->admin();
    }

    private function on(string $action = 'download'): void
    {
        HomeSections::setActive('resume', true);
        AppSetting::set('resume.action', $action);
    }

    /** Ask for the resume as a visitor and return the link handed back. */
    private function ask(string $email = 'visitor@example.com', array $extra = []): string
    {
        $this->post('resume/request', $extra + ['email' => $email])->assertSessionHasNoErrors('email', null, 'resume');

        return (string) (session('resume_ready')['url'] ?? '');
    }

    public function test_section_is_off_by_default_and_cannot_be_posted_to(): void
    {
        $this->upload();
        $this->get('/')->assertOk()->assertDontSee('id="resume"', false);
        $this->post('resume/request', ['email' => 'visitor@example.com'])->assertNotFound();
        $this->assertSame(0, ResumeLog::count());
    }

    public function test_section_shows_only_when_a_resume_exists(): void
    {
        $this->on();
        $this->get('/')->assertOk()->assertDontSee('id="resume"', false);
        $this->upload();
        $this->get('/')->assertSee('id="resume"', false)->assertSee('Download resume');
    }

    public function test_upload_accepts_real_pdfs_only_and_the_first_becomes_live(): void
    {
        $this->actingAs($this->adminUser());
        $this->post('admin/resumes', ['title' => 'Fake', 'file' => $this->pdf('x.pdf', 'MZ not a pdf')])->assertSessionHasErrors('file');
        $this->post('admin/resumes', ['title' => 'Text', 'file' => UploadedFile::fake()->createWithContent('x.txt', 'hi')])->assertSessionHasErrors('file');
        $this->assertSame(0, Resume::count());

        $this->post('admin/resumes', ['title' => 'First', 'tags' => 'laravel', 'file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->post('admin/resumes', ['title' => 'Second', 'file' => $this->pdf()])->assertSessionHasNoErrors();
        [$first, $second] = [Resume::where('title', 'First')->first(), Resume::where('title', 'Second')->first()];
        $this->assertTrue((bool) $first->is_live);
        $this->assertFalse((bool) $second->is_live);
        Storage::disk('local')->assertExists($first->file_path);

        $this->post("admin/resumes/{$second->id}/live")->assertRedirect();
        $this->assertSame($second->id, Resume::live()->id);
        $this->assertSame(1, Resume::where('is_live', true)->count());

        $this->flushSession();
        $this->actingAs($this->adminUser()); // fresh page: the "now live" notice would mention Second
        $this->get('admin/resumes')->assertOk()->assertSee('First')->assertSee('Second'); // no search term
        $this->get('admin/resumes?q=laravel')->assertOk()->assertSee('First')->assertDontSee('Second');
        $this->get("admin/resumes/{$first->id}/file")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(0, ResumeLog::count()); // the owner's own look is not logged
    }

    public function test_download_needs_an_email_and_is_logged(): void
    {
        $this->upload();
        $this->on('download');

        $this->post('resume/request', ['email' => 'nonsense'])->assertSessionHasErrors('email', null, 'resume');
        $this->assertSame(0, ResumeLog::count());

        $url = $this->ask('Visitor@Example.com');
        $this->assertNotSame('', $url);
        $res = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringContainsString('attachment', (string) $res->headers->get('Content-Disposition'));
        $this->assertSame(['requested', 'downloaded'], ResumeLog::orderBy('id')->pluck('event')->all());
        $this->assertSame('visitor@example.com', ResumeLog::first()->email);

        $token = basename($url);
        $this->get("resume/file/{$token}")->assertNotFound(); // the viewer address is for view-only links
        $this->assertStringNotContainsString($token, (string) ResumeLog::first()->token_hash);
    }

    public function test_view_only_shows_the_viewer_without_a_download(): void
    {
        $this->upload();
        $this->on('view');
        $this->get('/')->assertSee('View resume');

        $url = $this->ask();
        $this->get($url)->assertOk()->assertSee('view only')->assertSee('js/resume-view.js', false)->assertHeaderMissing('Content-Disposition');
        $file = $this->get('resume/file/'.basename($url))->assertOk();
        $this->assertStringContainsString('inline', (string) $file->headers->get('Content-Disposition'));
        $this->assertSame(1, ResumeLog::where('event', 'viewed')->count());
    }

    public function test_links_expire_and_unknown_links_show_nothing(): void
    {
        $this->upload();
        $this->on('view');
        $url = $this->ask();

        $this->travel(31)->minutes();
        $this->get($url)->assertStatus(410);
        $this->get('resume/file/'.basename($url))->assertNotFound();
        $this->get('resume/open/'.Str::random(48))->assertStatus(410);
    }

    public function test_email_mode_sends_a_link_and_never_shows_it_on_the_page(): void
    {
        Mail::fake();
        $this->upload();
        $this->on('email');
        AppSetting::set('resume.link_hours', '2');

        $this->post('resume/request', ['email' => 'visitor@example.com'])->assertSessionHas('resume_sent')->assertSessionMissing('resume_ready');
        $link = null;
        Mail::assertSent(ResumeLinkMail::class, function (ResumeLinkMail $m) use (&$link) {
            preg_match('#https?://[^"\s<]+/resume/open/[A-Za-z0-9]{48}#', $m->render(), $found);
            $link = $found[0] ?? null;

            return $m->hasTo('visitor@example.com');
        });
        $this->assertSame('emailed', ResumeLog::first()->event);
        $this->assertNotNull($link);

        $this->travel(1)->hours();
        $this->get($link)->assertOk();
        $this->travel(2)->hours();
        $this->get($link)->assertStatus(410);
    }

    public function test_blocked_senders_get_nothing_but_are_logged(): void
    {
        $this->upload();
        $this->on();
        BlockedSender::forceCreate(['pattern' => '@spam.com']);

        $this->post('resume/request', ['email' => 'bot@spam.com'])->assertSessionHasErrors('email', null, 'resume')->assertSessionMissing('resume_ready');
        $this->assertSame(['blocked'], ResumeLog::pluck('event')->all());
        $this->assertNull(ResumeLog::first()->token_hash);
    }

    public function test_honeypot_does_nothing_and_daily_limit_applies(): void
    {
        $this->upload();
        $this->on();
        $this->post('resume/request', ['email' => 'visitor@example.com', 'website' => 'http://x'])->assertSessionHas('resume_sent');
        $this->assertSame(0, ResumeLog::count());

        AppSetting::set('resume.daily_limit', '2');
        $this->ask();
        $this->ask();
        $this->post('resume/request', ['email' => 'visitor@example.com'])->assertSessionHasErrors('email', null, 'resume');
        $this->assertSame(2, ResumeLog::count());
    }

    public function test_failed_security_check_stops_the_request(): void
    {
        $this->upload();
        $this->on();
        config(['services.turnstile.secret_key' => 'x', 'services.turnstile.site_key' => 'y']);

        $this->post('resume/request', ['email' => 'visitor@example.com'])->assertSessionHasErrors('email', null, 'resume');
        $this->assertSame(0, ResumeLog::count());
    }

    public function test_sub_page_resume_is_optional_and_can_differ_from_the_live_one(): void
    {
        $main = $this->upload('Main CV');
        $other = $this->upload('Job CV');
        $this->actingAs($this->adminUser());
        $this->post('admin/pages', ['title' => 'Job', 'slug' => 'job'])->assertRedirect();
        $page = PortfolioPage::firstOrFail();
        $base = ['title' => 'Job', 'slug' => 'job', 'status' => 'published'];
        $this->put("admin/pages/{$page->id}", $base)->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('p/job')->assertOk()->assertDontSee('id="resume"', false); // off until shown on that page
        $this->post('resume/request', ['email' => 'visitor@example.com', 'page' => 'job'])->assertNotFound();

        $page->refresh();
        $data = $page->data ?? [];
        $data['sections']['resume']['active'] = true;
        $page->forceFill(['data' => $data])->save();

        $this->ask('visitor@example.com', ['page' => 'job']);
        $this->assertSame($main->id, ResumeLog::orderByDesc('id')->first()->resume_id);

        $this->actingAs($this->adminUser())->put("admin/pages/{$page->id}", $base + ['resume_id' => $other->id])->assertSessionHasNoErrors();
        auth()->logout();
        $this->ask('visitor@example.com', ['page' => 'job']);
        $last = ResumeLog::orderByDesc('id')->first();
        $this->assertSame([$other->id, 'job'], [$last->resume_id, $last->page]);
    }

    public function test_a_page_that_bypasses_lockdown_keeps_its_resume_button(): void
    {
        $this->upload();
        $this->on('view');
        $page = new PortfolioPage(['title' => 'Job', 'slug' => 'job']);
        $page->forceFill(['status' => 'published', 'bypass_lockdown' => true, 'data' => ['sections' => ['resume' => ['active' => true]]]])->save();
        AppSetting::set('site.mode', 'private');

        $this->post('resume/request', ['email' => 'visitor@example.com'])->assertStatus(503); // main site stays locked
        $url = $this->ask('visitor@example.com', ['page' => 'job']);
        $this->get($url)->assertOk()->assertSee('view only');
        $this->get('resume/file/'.basename($url))->assertOk();
    }

    public function test_resume_admin_needs_an_admin(): void
    {
        $this->get('admin/resumes')->assertRedirect(route('admin.login'));
        $this->get('admin/resumes/log')->assertRedirect(route('admin.login'));
        $this->post('admin/resumes/delete', ['ids' => [1], 'confirm' => 'DELETE'])->assertRedirect(route('admin.login'));
        $this->post('admin/resumes/settings')->assertRedirect(route('admin.login'));
    }

    public function test_delete_many_needs_the_typed_word_and_removes_the_files(): void
    {
        $a = $this->upload('A');
        $b = $this->upload('B');
        $this->on();
        $url = $this->ask();
        $this->actingAs($this->adminUser());

        $this->post('admin/resumes/delete', ['ids' => [$a->id, $b->id], 'confirm' => 'no'])->assertSessionHasErrors('confirm');
        $this->assertSame(2, Resume::count());
        $this->post('admin/resumes/delete', ['ids' => [$a->id, $b->id], 'confirm' => 'DELETE'])->assertSessionHasNoErrors();
        $this->assertSame(0, Resume::count());
        Storage::disk('local')->assertMissing($a->file_path);
        Storage::disk('local')->assertMissing($b->file_path);
        $this->assertSame('A', ResumeLog::first()->resume_title); // history stays
        auth()->logout();
        $this->get($url)->assertStatus(410);
    }

    public function test_log_filters_by_date_pages_and_deletes(): void
    {
        foreach (range(1, 25) as $i) {
            ResumeLog::record(['resume_title' => 'CV', 'email' => "p{$i}@example.com", 'event' => 'requested', 'mode' => 'download']);
        }
        $old = ResumeLog::first();
        $old->forceFill(['created_at' => now()->subDays(40)])->save();
        $this->actingAs($this->adminUser());

        $this->get('admin/resumes/log')->assertOk()->assertSee('p25@example.com')->assertDontSee('p2@example.com');
        $this->get('admin/resumes/log?per_page=40')->assertSee('p2@example.com');
        $day = now()->subDays(40)->format('Y-m-d');
        $this->get("admin/resumes/log?from={$day}&to={$day}")->assertSee('p1@example.com')->assertDontSee('p25@example.com');
        $this->get('admin/resumes/log?from=2026-02-02&to=2026-01-01')->assertSessionHasErrors('to');

        $ids = ResumeLog::orderByDesc('id')->limit(3)->pluck('id')->all();
        $this->post('admin/resumes/log/delete', ['ids' => $ids])->assertSessionHasErrors('confirm');
        $this->post('admin/resumes/log/delete', ['ids' => $ids, 'confirm' => 'DELETE'])->assertSessionHasNoErrors();
        $this->assertSame(22, ResumeLog::count());
    }

    public function test_old_log_entries_are_removed_after_the_keeping_time(): void
    {
        $old = ResumeLog::record(['resume_title' => 'CV', 'email' => 'old@example.com', 'event' => 'requested', 'mode' => 'download']);
        $old->forceFill(['created_at' => now()->subMonths(13)])->save();

        AppSetting::set('resume.retention_months', '0');
        Resumes::prune();
        $this->assertSame(1, ResumeLog::count());

        AppSetting::set('resume.retention_months', '12');
        Resumes::prune();
        $this->assertSame(0, ResumeLog::count());
    }
}
