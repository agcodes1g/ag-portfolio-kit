<?php

namespace Tests\Feature;

use App\Models\PortfolioPage;
use App\Models\User;
use App\Support\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubPortfolioPagesTest extends TestCase
{
    use RefreshDatabase;

    private function adminLogin(): User
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('Old-Passw0rd-123')]);
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u);

        return $u;
    }

    private function makePage(string $title = 'Job Page', string $status = 'published'): PortfolioPage
    {
        $this->post('admin/pages', ['title' => $title, 'slug' => \Illuminate\Support\Str::slug($title)])->assertRedirect();
        $page = PortfolioPage::where('slug', \Illuminate\Support\Str::slug($title))->firstOrFail();
        $this->put("admin/pages/{$page->id}", ['title' => $title, 'slug' => $page->slug, 'status' => $status]);

        return $page->fresh();
    }

    public function test_admin_routes_for_pages_require_admin(): void
    {
        $this->get('admin/pages')->assertRedirect(route('admin.login'));
        $this->post('admin/pages', ['title' => 'x'])->assertRedirect(route('admin.login'));
        $this->get('admin/settings')->assertRedirect(route('admin.login'));
    }

    public function test_new_page_is_a_draft_and_hidden_until_published(): void
    {
        $this->adminLogin();
        $this->post('admin/pages', ['title' => 'Acme Application', 'slug' => 'acme-app'])->assertRedirect();
        auth()->logout(); // visitors only; a signed-in admin may preview drafts
        $this->get('p/acme-app')->assertNotFound();
        $this->actingAs(\App\Models\User::where('is_admin', true)->first());

        $page = PortfolioPage::firstOrFail();
        $this->assertFalse($page->show_home_link);
        $this->put("admin/pages/{$page->id}", ['title' => 'Acme Application', 'slug' => 'acme-app', 'status' => 'published'])->assertRedirect();
        $this->get('p/acme-app')->assertOk()->assertSee('Acme Application');
    }

    public function test_page_has_no_link_to_main_site_and_home_link_is_a_toggle(): void
    {
        $this->adminLogin();
        $page = $this->makePage('No Home Link');

        $html = $this->get("p/{$page->slug}")->assertOk()->getContent();
        $this->assertStringNotContainsString('href="'.url('/').'"', $html);
        $this->assertStringNotContainsString('href="'.route('apps.index').'"', $html);
        $this->assertStringNotContainsString('href="'.route('blog.index').'"', $html);
        $this->assertStringNotContainsString('>Home<', $html);

        $this->put("admin/pages/{$page->id}", ['title' => 'No Home Link', 'slug' => $page->slug, 'status' => 'published', 'show_home_link' => '1']);
        $this->get("p/{$page->slug}")->assertSee('href="'.route('home').'"', false)->assertSee('>Home<', false);

        $this->put("admin/pages/{$page->id}", ['title' => 'No Home Link', 'slug' => $page->slug, 'status' => 'published']);
        $this->get("p/{$page->slug}")->assertDontSee('>Home<', false);
    }

    public function test_page_is_unlisted_noindex_and_does_not_leak_referrer(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Private Page');

        $res = $this->get("p/{$page->slug}")->assertOk();
        $res->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')->assertHeader('Referrer-Policy', 'no-referrer');
        $res->assertSee('<meta name="robots" content="noindex, nofollow, noarchive">', false);
        // never listed on the main site
        $this->get('/')->assertDontSee($page->slug)->assertDontSee('Private Page');
    }

    public function test_page_content_is_independent_from_home_and_other_pages(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/hero', ['slot' => ['hero_banner' => ['value' => 'MAIN HOME HEADLINE']]]);
        $a = $this->makePage('Page A');
        $b = $this->makePage('Page B');
        $this->post("admin/pages/{$a->id}/content/hero", ['slot' => ['hero_banner' => ['value' => 'ALPHA ONLY']]])->assertRedirect();

        $this->get("p/{$a->slug}")->assertSee('ALPHA ONLY')->assertDontSee('MAIN HOME HEADLINE');
        $this->get("p/{$b->slug}")->assertDontSee('ALPHA ONLY')->assertDontSee('MAIN HOME HEADLINE');
        $this->get('/')->assertSee('MAIN HOME HEADLINE')->assertDontSee('ALPHA ONLY');
    }

    public function test_page_sections_toggle_and_style_independently(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Styled');
        $this->post("admin/pages/{$page->id}/content/about", ['slot' => ['about_heading' => ['value' => 'About Styled Page']]]);
        $this->get("p/{$page->slug}")->assertSee('About Styled Page');

        $this->post("admin/pages/{$page->id}/content/about/toggle", ['active' => '0'])->assertRedirect();
        $this->get("p/{$page->slug}")->assertDontSee('About Styled Page');

        $this->post("admin/pages/{$page->id}/content/hero/appearance", ['bg_mode' => 'color', 'bg_color' => '#223344', 'font' => 'serif'])->assertSessionDoesntHaveErrors();
        $this->get("p/{$page->slug}")->assertSee('background:#223344', false);
        $this->get('/')->assertDontSee('background:#223344', false);
    }

    public function test_page_cannot_use_main_only_sections_and_has_no_message_form(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Limits');
        $this->post("admin/pages/{$page->id}/content/showcase", ['slot' => []])->assertNotFound();
        $this->post("admin/pages/{$page->id}/content/blog/toggle", ['active' => '1'])->assertNotFound();
        $this->get("p/{$page->slug}")->assertDontSee('name="website"', false)->assertDontSee(route('contact.send'));
    }

    public function test_admin_can_preview_a_draft_but_visitors_get_404(): void
    {
        $this->adminLogin();
        $this->post('admin/pages', ['title' => 'Draft Only', 'slug' => 'draft-only'])->assertRedirect();

        $this->get('p/draft-only')->assertOk()->assertSee('Preview: only you can see this')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->get('admin/pages')->assertSee('Preview');

        auth()->logout();
        $this->get('p/draft-only')->assertNotFound();
    }

    public function test_dashboard_shows_app_and_blog_cards(): void
    {
        $this->adminLogin();
        $item = new \App\Models\ShowcaseItem(['title' => 'Card App One', 'slug' => 'card-app-one', 'summary' => 's']);
        $item->status = 'published';
        $item->save();
        $post = new \App\Models\Post(['title' => 'Card Post One', 'slug' => 'card-post-one', 'body' => 'b']);
        $post->status = 'draft';
        $post->save();

        $this->get('admin')->assertOk()->assertSee('Card App One')->assertSee('Card Post One')->assertSee('1 published', false)->assertSee('1 draft', false);
    }

    public function test_page_content_editor_opens_empty_and_with_saved_content(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Editor Open');
        $this->get("admin/pages/{$page->id}/content")->assertOk();

        $this->post("admin/pages/{$page->id}/content/hero", ['slot' => ['hero_banner' => ['value' => 'EDITOR HEADLINE']]]);
        $this->post("admin/pages/{$page->id}/content/contact", ['slot' => ['contact_links' => ['rows' => [['heading' => 'Mail', 'details' => 'mailto:a@example.com', 'active' => '1']]]]]);
        $this->get("admin/pages/{$page->id}/content")->assertOk()->assertSee('EDITOR HEADLINE');
    }

    public function test_expired_page_stops_resolving_and_slug_rules_hold(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Expiring');
        $this->put("admin/pages/{$page->id}", ['title' => 'Expiring', 'slug' => $page->slug, 'status' => 'published', 'expires_at' => now()->subDay()->format('Y-m-d\TH:i')]);
        $this->get("p/{$page->slug}")->assertOk()->assertSee('Preview: only you can see this'); // admin preview
        $admin = auth()->user();
        auth()->logout();
        $this->get("p/{$page->slug}")->assertNotFound(); // visitors
        $this->actingAs($admin);

        $this->post('admin/pages', ['title' => 'Bad', 'slug' => 'Bad Slug!'])->assertSessionHasErrors('slug');
        $this->post('admin/pages', ['title' => 'Dup', 'slug' => $page->slug])->assertSessionHasErrors('slug');
    }

    public function test_duplicate_copies_content_as_a_new_draft_and_delete_needs_confirmation(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Original');
        $this->post("admin/pages/{$page->id}/content/hero", ['slot' => ['hero_banner' => ['value' => 'COPY ME']]]);

        $this->post("admin/pages/{$page->id}/duplicate")->assertRedirect();
        $copy = PortfolioPage::where('id', '!=', $page->id)->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertSame('COPY ME', $copy->data['content']['hero_banner']['heading']);
        $this->assertNotSame($page->slug, $copy->slug);

        $this->delete("admin/pages/{$copy->id}")->assertSessionHasErrors('confirm');
        $this->delete("admin/pages/{$copy->id}", ['confirm' => 'DELETE'])->assertRedirect();
        $this->assertSame(1, PortfolioPage::count());
    }

    public function test_page_buttons_can_be_switched_off_and_unsafe_urls_rejected(): void
    {
        $this->adminLogin();
        $page = $this->makePage('Buttons');
        $this->post("admin/pages/{$page->id}/content/contact", ['slot' => ['contact_links' => ['rows' => [
            ['heading' => 'Visible', 'details' => 'https://v.example.com', 'active' => '1'],
            ['heading' => 'Off', 'details' => 'https://o.example.com', 'active' => '0'],
        ]]]])->assertRedirect();
        $this->get("p/{$page->slug}")->assertSee('Visible')->assertDontSee('o.example.com');

        $this->post("admin/pages/{$page->id}/content/contact", ['slot' => ['contact_links' => ['rows' => [['heading' => 'x', 'details' => 'javascript:alert(1)', 'active' => '1']]]]])->assertSessionHasErrors();
    }

    public function test_ai_master_switch_defaults_off_and_controls_mode(): void
    {
        $this->adminLogin();
        $this->assertFalse(Ai::enabled());
        $this->assertFalse(Ai::postsDirectly());

        $this->post('admin/settings/ai', ['ai_mode' => 'direct'])->assertRedirect(); // switch not ticked = OFF
        $this->assertFalse(Ai::enabled());
        $this->assertFalse(Ai::postsDirectly(), 'direct mode must never act while the master switch is off');

        $this->post('admin/settings/ai', ['ai_enabled' => '1', 'ai_mode' => 'review']);
        $this->assertTrue(Ai::enabled());
        $this->assertFalse(Ai::postsDirectly());

        $this->post('admin/settings/ai', ['ai_enabled' => '1', 'ai_mode' => 'direct']);
        $this->assertTrue(Ai::postsDirectly());
        $this->post('admin/settings/ai', ['ai_mode' => 'bogus'])->assertSessionHasErrors('ai_mode');
    }

    public function test_password_change_requires_current_password_and_strength(): void
    {
        $this->adminLogin();
        $this->put('admin/profile/password', ['current_password' => 'wrong', 'password' => 'Brand-New-Passw0rd-9', 'password_confirmation' => 'Brand-New-Passw0rd-9'])->assertSessionHasErrors('current_password');
        $this->put('admin/profile/password', ['current_password' => 'Old-Passw0rd-123', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    }

    public function test_message_form_can_be_switched_off(): void
    {
        $this->adminLogin();
        $this->get('/')->assertSee('name="website"', false);
        $this->post('admin/home-content/contact', ['slot' => ['show_form' => ['value' => '0']]]);
        $this->get('/')->assertDontSee('name="website"', false);
    }
}
