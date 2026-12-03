<?php

namespace Tests\Feature;

use App\Models\PortfolioPage;
use App\Models\User;
use App\Support\SiteMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteModeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('Old-Passw0rd-123')]);
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    private function page(string $slug, bool $bypass, string $status = 'published'): PortfolioPage
    {
        $p = new PortfolioPage(['title' => $slug, 'slug' => $slug]);
        $p->status = $status;
        $p->bypass_lockdown = $bypass;
        $p->save();

        return $p;
    }

    public function test_public_is_the_default_and_everything_is_open(): void
    {
        $this->assertSame('public', SiteMode::mode());
        $this->get('/')->assertOk()->assertDontSee('Under development');
        $this->get('apps')->assertOk();
        $this->get('blog')->assertOk();
    }

    public function test_dev_mode_locks_every_visitor_route_and_unknown_urls(): void
    {
        $this->seed(\Database\Seeders\PlaceOptionSeeder::class);
        $name = \App\Models\PlaceOption::where('space_identifier', 'company_name')->first();
        \App\Models\PageDisplay::create(['place_option_id' => $name->id, 'locale' => 'en', 'status' => 'active', 'heading' => 'Zed Placeholder']);
        SiteMode::set('dev', null, null);

        foreach (['/', 'apps', 'apps/anything', 'blog', 'blog/some-post', 'blog/topic/x', 'does-not-exist', 'storage-nope/x'] as $path) {
            $res = $this->get($path);
            $res->assertStatus(503)->assertSee('Under development')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
            $this->assertStringNotContainsString('Zed Placeholder', $res->getContent());
        }
        $this->post('contact', ['name' => 'Bob', 'email' => 'b@example.com', 'message' => 'Hello there'])->assertStatus(503);
        $this->assertSame(0, \App\Models\ContactMessage::count(), 'the contact form must be closed too');
        $this->get('/')->assertSee('<svg class="gears"', false)->assertSee('<svg class="ecg"', false);
    }

    public function test_private_mode_shows_the_other_page_and_custom_wording(): void
    {
        SiteMode::set('private', 'Closed for now', 'Back next week.');
        $this->get('/')->assertStatus(503)->assertSee('Closed for now')->assertSee('Back next week.')->assertDontSee('<svg', false)->assertDontSee('AG.');
        $this->get('apps')->assertStatus(503);

        SiteMode::set('private', null, null);
        $this->get('/')->assertSee('We&#039;ll be back soon', false);
    }

    public function test_admin_area_stays_open_and_admin_sees_the_real_site_with_a_banner(): void
    {
        SiteMode::set('dev', null, null);
        $this->get('admin/login')->assertOk();

        $this->actingAs($this->admin());
        $this->get('admin')->assertOk();
        $this->get('/')->assertOk()->assertSee('DEV MODE: visitors only see the holding page', false);
        $this->get('/?visitor=1')->assertStatus(503);
    }

    public function test_only_published_pages_with_bypass_stay_reachable(): void
    {
        $this->page('open-one', true);
        $this->page('closed-one', false);
        $this->page('draft-bypass', true, 'draft');
        SiteMode::set('dev', null, null);

        $this->get('p/open-one')->assertOk();
        $this->get('p/closed-one')->assertStatus(503);
        $this->get('p/draft-bypass')->assertStatus(503);
        $this->get('p/missing')->assertStatus(503);
        $this->get('/')->assertStatus(503); // the bypass is that page only
    }

    public function test_settings_switch_validates_and_returns_to_public(): void
    {
        $this->actingAs($this->admin());
        $this->post('admin/settings/site-mode', ['site_mode' => 'bogus'])->assertSessionHasErrors('site_mode');
        $this->post('admin/settings/site-mode', ['site_mode' => 'dev'])->assertSessionHas('success');
        $this->assertSame('dev', SiteMode::mode());
        $this->post('admin/settings/site-mode', ['site_mode' => 'public'])->assertSessionHas('success');
        $this->assertSame('public', SiteMode::mode());
        $this->get('admin/settings')->assertOk()->assertSee('Site visibility');
    }

    public function test_site_mode_switch_and_page_bypass_need_admin(): void
    {
        $this->post('admin/settings/site-mode', ['site_mode' => 'dev'])->assertRedirect(route('admin.login'));
        $this->assertSame('public', SiteMode::mode());

        $this->actingAs($this->admin());
        $p = $this->page('p-set', false);
        $this->put("admin/pages/{$p->id}", ['title' => 'p-set', 'slug' => 'p-set', 'status' => 'published', 'bypass_lockdown' => '1'])->assertRedirect();
        $this->assertTrue($p->fresh()->bypass_lockdown);
        $this->put("admin/pages/{$p->id}", ['title' => 'p-set', 'slug' => 'p-set', 'status' => 'published'])->assertRedirect();
        $this->assertFalse($p->fresh()->bypass_lockdown);
    }
}
