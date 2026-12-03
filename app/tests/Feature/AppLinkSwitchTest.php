<?php

namespace Tests\Feature;

use App\Models\ShowcaseItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppLinkSwitchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('x')]);
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u);
    }

    private function app(string $title, ?string $url, bool $showLink = true): ShowcaseItem
    {
        $i = new ShowcaseItem(['title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'summary' => 's', 'url' => $url, 'url_label' => 'Live Site']);
        $i->status = 'published';
        $i->show_link = $showLink;
        $i->save();

        return $i;
    }

    public function test_button_shows_when_there_is_a_link_and_the_switch_is_on(): void
    {
        $this->app('Alpha App', 'https://alpha.example.com');
        $this->get('apps')->assertOk()->assertSee('https://alpha.example.com', false)->assertSee('Live Site');
        $this->get('apps/alpha-app')->assertOk()->assertSee('https://alpha.example.com', false);
        $this->get('/')->assertSee('https://alpha.example.com', false);
    }

    public function test_per_app_switch_hides_only_that_apps_button_and_keeps_the_link(): void
    {
        $off = $this->app('Beta App', 'https://beta.example.com', false);
        $this->app('Gamma App', 'https://gamma.example.com');

        $this->get('apps')->assertDontSee('https://beta.example.com', false)->assertSee('https://gamma.example.com', false);
        $this->get('apps/beta-app')->assertOk()->assertDontSee('https://beta.example.com', false);
        $this->assertSame('https://beta.example.com', $off->fresh()->url, 'the link is kept for later');
    }

    public function test_no_link_means_no_button_even_when_the_switch_is_on(): void
    {
        $this->app('Delta App', null);
        $this->get('apps')->assertOk()->assertDontSee('Live Site');
    }

    public function test_master_switch_hides_every_button(): void
    {
        $this->app('Eps App', 'https://eps.example.com');
        $this->admin();
        $this->post('admin/home-content/showcase', ['slot' => ['showcase_show_links' => ['value' => '0']]])->assertRedirect();
        $this->get('apps')->assertDontSee('https://eps.example.com', false);
        $this->get('apps/eps-app')->assertDontSee('https://eps.example.com', false);

        $this->post('admin/home-content/showcase', ['slot' => ['showcase_show_links' => ['value' => '1']]]);
        $this->get('apps')->assertSee('https://eps.example.com', false);
    }

    public function test_admin_form_saves_the_switch_and_defaults_to_on_for_a_new_app(): void
    {
        $this->admin();
        $this->get('admin/showcase/create')->assertOk()->assertSee('Show the link button on the site');

        $this->post('admin/showcase', ['title' => 'Zeta App', 'status' => 'published', 'url' => 'https://zeta.example.com', 'show_link' => '1'])->assertRedirect();
        $zeta = ShowcaseItem::where('title', 'Zeta App')->firstOrFail();
        $this->assertTrue($zeta->show_link);

        $this->put("admin/showcase/{$zeta->id}", ['title' => 'Zeta App', 'status' => 'published', 'url' => 'https://zeta.example.com'])->assertRedirect();
        $this->assertFalse($zeta->fresh()->show_link);
        $this->get('apps')->assertDontSee('https://zeta.example.com', false);
    }
}
