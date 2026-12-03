<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaviconTest extends TestCase
{
    use RefreshDatabase;

    public function test_icon_files_exist_and_are_real_images(): void
    {
        foreach (['favicon.ico', 'apple-touch-icon.png', 'favicons/favicon-16x16.png', 'favicons/favicon-32x32.png', 'favicons/icon-192.png', 'favicons/icon-512.png'] as $f) {
            $this->assertFileExists(public_path($f));
            $this->assertGreaterThan(500, filesize(public_path($f)), "{$f} must not be an empty placeholder");
        }
    }

    public function test_public_admin_and_login_pages_link_the_ag_icons(): void
    {
        $this->get('/')->assertOk()->assertSee('favicon.ico', false)->assertSee('favicons/favicon-32x32.png', false)->assertSee('apple-touch-icon.png', false);
        $this->get('admin/login')->assertOk()->assertSee('favicon.ico', false)->assertSee('apple-touch-icon.png', false);

        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('x')]);
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u)->get('admin')->assertOk()->assertSee('favicon.ico', false);
    }

    public function test_the_holding_page_shows_no_icon_link(): void
    {
        \App\Support\SiteMode::set('private', null, null);
        $this->get('/')->assertStatus(503)->assertDontSee('apple-touch-icon', false)->assertDontSee('rel="icon"', false);
    }
}
