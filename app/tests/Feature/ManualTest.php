<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Manual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ManualTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_the_manual_is_for_admins_only(): void
    {
        $this->get('/admin/manual')->assertRedirect(route('admin.login'));
    }

    public function test_it_shows_search_contents_every_topic_and_every_home_section(): void
    {
        $page = $this->actingAs($this->admin())->get('/admin/manual')->assertOk()->assertSee('id="manSearch"', false)->assertSee('Contents');
        foreach (config('manual.groups') as $topics) {
            foreach ($topics as $key => $topic) {
                $page->assertSee('id="'.$key.'"', false)->assertSee('data-toc="'.$key.'"', false);
            }
        }
        foreach (array_keys(config('home_sections.sections')) as $key) {
            $page->assertSee('id="section-'.$key.'"', false);
        }
    }

    /** Guards against a renamed route, a missing text file or a link to an anchor that no longer exists. */
    public function test_topics_have_text_valid_routes_and_working_anchor_links(): void
    {
        $anchors = array_keys(Manual::sections());
        $links = [];
        foreach (config('manual.groups') as $topics) {
            foreach ($topics as $key => $topic) {
                $anchors[] = $key;
                $source = Manual::source($key);
                $this->assertNotSame('', trim($source), "resources/manual/{$key}.md is missing or empty");
                if (! empty($topic['screen'])) {
                    $this->assertTrue(Route::has($topic['screen']), "{$key}: unknown route {$topic['screen']}");
                }
                preg_match_all('/\]\(#([a-z0-9_-]+)\)/', $source, $m);
                $links = array_merge($links, $m[1]);
            }
        }
        $this->assertSame([], array_values(array_diff($links, $anchors)), 'links to anchors that do not exist');
    }

    public function test_admin_screens_link_to_their_topic(): void
    {
        $admin = $this->admin();
        $screens = [
            'admin.dashboard' => 'dashboard', 'admin.messages.index' => 'messages', 'admin.msgsettings' => 'message-settings',
            'admin.home_content.index' => 'home-content', 'admin.showcase.index' => 'apps', 'admin.posts.index' => 'blog',
            'admin.pages.index' => 'sub-pages', 'admin.profile' => 'profile', 'admin.users.index' => 'admin-users', 'admin.settings' => 'site-visibility',
        ];
        foreach ($screens as $route => $anchor) {
            $this->actingAs($admin)->get(route($route))->assertOk()->assertSee(route('admin.manual').'#'.$anchor, false);
        }
        $this->actingAs($admin)->get(route('admin.home_content.index'))->assertSee(route('admin.manual').'#section-hero', false);
    }
}
