<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AntiScrape;
use App\Support\SiteMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AntiScrapeTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/150 Safari/537.36';

    private function admin(): User
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('Old-Passw0rd-123')]);
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    private function seedContact(): void
    {
        $this->actingAs($this->admin());
        $this->post('admin/home-content/contact', ['slot' => ['contact_links' => ['rows' => [
            ['heading' => 'secret.person@example.com', 'details' => 'mailto:secret.person@example.com', 'description' => '✉️', 'active' => '1'],
            ['heading' => '555-010-7788', 'details' => 'tel:+15550107788', 'active' => '1'],
            ['heading' => 'GitHub', 'details' => 'https://github.com/someone', 'active' => '1'],
        ]]]])->assertRedirect();
        auth()->logout();
    }

    public function test_on_by_default_and_ai_and_scraper_agents_are_blocked_but_browsers_and_search_engines_are_not(): void
    {
        $this->assertTrue(AntiScrape::enabled());

        foreach (['GPTBot/1.1', 'Mozilla/5.0 (compatible; ClaudeBot/1.0)', 'CCBot/2.0', 'python-requests/2.31', 'curl/8.4.0', 'Scrapy/2.11', 'Mozilla/5.0 HeadlessChrome/120'] as $ua) {
            $this->withHeader('User-Agent', $ua)->get('/')->assertForbidden();
            $this->withHeader('User-Agent', $ua)->get('apps')->assertForbidden();
        }
        foreach ([self::BROWSER, 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'Mozilla/5.0 (compatible; bingbot/2.0)'] as $ua) {
            $this->withHeader('User-Agent', $ua)->get('/')->assertOk();
        }
    }

    public function test_switch_off_removes_every_block(): void
    {
        AntiScrape::setEnabled(false);
        $this->withHeader('User-Agent', 'GPTBot/1.1')->get('/')->assertOk();
        $this->get('trap/archive')->assertNotFound();
        $this->get('/')->assertDontSee('trap/archive');
    }

    public function test_robots_txt_lists_ai_bots_and_follows_site_mode(): void
    {
        $this->withHeader('User-Agent', 'GPTBot/1.1')->get('robots.txt')->assertOk()->assertSee('User-agent: GPTBot', false)->assertSee('Disallow: /trap/', false);

        SiteMode::set('dev', null, null);
        $res = $this->withHeader('User-Agent', 'GPTBot/1.1')->get('robots.txt')->assertOk();
        $this->assertSame("User-agent: *\nDisallow: /\n", $res->getContent());
    }

    public function test_honeypot_bans_the_ip_but_never_an_admin(): void
    {
        $this->get('/')->assertSee('trap/archive', false);
        $this->get('trap/archive')->assertForbidden();
        $this->withHeader('User-Agent', self::BROWSER)->get('/')->assertForbidden();
        $this->withHeader('User-Agent', self::BROWSER)->get('apps')->assertForbidden();
        $this->get('admin/login')->assertOk(); // the admin area is never blocked

        \Illuminate\Support\Facades\Cache::flush();
        $this->actingAs($this->admin());
        $this->get('trap/archive')->assertForbidden();
        $this->get('/')->assertOk();
    }

    public function test_page_views_are_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/')->assertOk();
        }
        $this->get('/')->assertStatus(429);
        $this->get('apps')->assertStatus(429);
        $this->get('admin/login')->assertOk();
    }

    public function test_contact_details_are_not_plain_text_in_the_source_but_decode_in_the_browser_payload(): void
    {
        $this->seedContact();
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('secret.person@example.com', $html);
        $this->assertStringNotContainsString('mailto:', $html);
        $this->assertStringNotContainsString('15550107788', $html);
        $this->assertStringContainsString('https://github.com/someone', $html); // ordinary links stay normal

        preg_match_all('/data-ob="([^"]+)"/', $html, $m);
        $this->assertCount(2, $m[1]);
        $decoded = array_map(fn ($b) => json_decode(base64_decode($b), true), $m[1]);
        $this->assertSame('mailto:secret.person@example.com', $decoded[0]['h']);
        $this->assertSame('secret.person@example.com', $decoded[0]['l']);
        $this->assertSame('tel:+15550107788', $decoded[1]['h']);
    }

    public function test_contact_details_show_normally_when_switched_off(): void
    {
        $this->seedContact();
        AntiScrape::setEnabled(false);
        $this->get('/')->assertSee('mailto:secret.person@example.com', false)->assertDontSee('data-ob', false);
    }

    public function test_public_pages_carry_noai_tags_and_switch_needs_admin(): void
    {
        $this->get('/')->assertHeader('X-Robots-Tag', 'noai, noimageai')->assertSee('<meta name="robots" content="noai, noimageai">', false);

        $this->post('admin/settings/anti-scrape', [])->assertRedirect(route('admin.login'));
        $this->actingAs($this->admin());
        $this->post('admin/settings/anti-scrape', [])->assertSessionHas('success');
        $this->assertFalse(AntiScrape::enabled());
        $this->post('admin/settings/anti-scrape', ['scrape_enabled' => '1']);
        $this->assertTrue(AntiScrape::enabled());
        $this->get('admin/settings')->assertOk()->assertSee('Anti-scraping');
    }

    public function test_signed_in_admin_is_never_blocked_by_user_agent(): void
    {
        $this->actingAs($this->admin());
        $this->withHeader('User-Agent', 'curl/8.4.0')->get('/')->assertOk();
    }
}
