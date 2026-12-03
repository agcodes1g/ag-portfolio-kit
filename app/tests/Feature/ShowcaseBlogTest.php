<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\ShowcaseItem;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShowcaseBlogTest extends TestCase
{
    use RefreshDatabase;

    private function adminLogin(): void
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('x')]);
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u);
    }

    public function test_admin_pages_require_admin(): void
    {
        foreach (['admin/showcase', 'admin/showcase/create', 'admin/posts', 'admin/posts/create'] as $p) {
            $this->get($p)->assertRedirect(route('admin.login'));
        }
        $this->post('admin/showcase', ['title' => 'x', 'status' => 'published'])->assertRedirect(route('admin.login'));
        $this->post('admin/posts', ['title' => 'x', 'status' => 'published'])->assertRedirect(route('admin.login'));
        $this->post('admin/topics', ['name' => 'x'])->assertRedirect(route('admin.login'));
    }

    public function test_showcase_item_with_images_and_link_shows_only_when_published(): void
    {
        Storage::fake('public');
        $this->adminLogin();

        $this->post('admin/showcase', [
            'title' => 'My Cool App', 'summary' => 'Does cool things', 'url' => 'https://example.com/app', 'url_label' => 'Open app',
            'status' => 'draft', 'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertRedirect();

        $item = ShowcaseItem::firstOrFail();
        $this->assertSame('my-cool-app', $item->slug);
        $this->assertCount(2, $item->images);

        $this->get('apps')->assertOk()->assertDontSee('My Cool App');
        $this->get('apps/my-cool-app')->assertNotFound();

        $this->put("admin/showcase/{$item->id}", ['title' => 'My Cool App', 'status' => 'published', 'url' => 'https://example.com/app', 'url_label' => 'Open app', 'show_link' => '1'])->assertRedirect();

        $this->get('apps')->assertOk()->assertSee('My Cool App')->assertSee('Open app')->assertSee('https://example.com/app');
        $this->get('apps/my-cool-app')->assertOk();
        $this->get('/')->assertSee('My Cool App');
    }

    public function test_showcase_rejects_bad_links_and_files(): void
    {
        $this->adminLogin();
        $this->post('admin/showcase', ['title' => 'x', 'status' => 'draft', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->post('admin/showcase', ['title' => 'x', 'status' => 'draft', 'images' => [UploadedFile::fake()->create('evil.php', 10)]])->assertSessionHasErrors('images.0');
        $this->post('admin/showcase', ['title' => 'x', 'status' => 'draft', 'images' => [UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml')]])->assertSessionHasErrors('images.0');
    }

    public function test_status_cannot_be_mass_assigned_around_validation(): void
    {
        $this->adminLogin();
        $this->post('admin/showcase', ['title' => 'x', 'status' => 'hacked'])->assertSessionHasErrors('status');
        $this->post('admin/posts', ['title' => 'x', 'status' => 'hacked'])->assertSessionHasErrors('status');
    }

    public function test_hiding_the_section_blocks_its_pages_and_removes_nav_link(): void
    {
        $this->adminLogin();
        $this->post('admin/showcase', ['title' => 'App One', 'status' => 'published']);
        $this->get('/')->assertSee('href="'.route('apps.index').'"', false);

        $this->post('admin/home-content/showcase/toggle', ['active' => '0']);
        \App\Support\HomeSections::flush();

        $this->get('apps')->assertRedirect(route('home'));
        $this->get('apps/app-one')->assertRedirect(route('home'));
        $this->get('/')->assertDontSee('href="'.route('apps.index').'"', false)->assertDontSee('id="showcase"', false);
    }

    public function test_blog_post_with_topic_publish_schedule_and_markdown_safety(): void
    {
        $this->adminLogin();
        $this->post('admin/topics', ['name' => 'Laravel Tips'])->assertRedirect();
        $topic = Topic::firstOrFail();
        $this->assertSame('laravel-tips', $topic->slug);

        $this->post('admin/posts', [
            'title' => 'Hello World', 'excerpt' => 'First post', 'status' => 'published', 'topics' => [$topic->id],
            'body' => "## Heading\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(2))",
        ])->assertRedirect();

        $this->get('blog')->assertOk()->assertSee('Hello World');
        $this->get('blog/topic/laravel-tips')->assertOk()->assertSee('Hello World');
        $this->get('blog/hello-world')->assertOk()->assertSee('Heading')
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('javascript:alert', false);

        $this->post('admin/posts', ['title' => 'Future Post', 'status' => 'published', 'published_at' => now()->addDay()->format('Y-m-d\TH:i')]);
        $this->get('blog')->assertDontSee('Future Post');
        $this->get('blog/future-post')->assertNotFound();

        $this->post('admin/posts', ['title' => 'Secret Draft', 'status' => 'draft']);
        $this->get('blog/secret-draft')->assertNotFound();
        $this->assertSame(3, Post::count());
    }

    public function test_deletes_need_typed_confirmation(): void
    {
        $this->adminLogin();
        $this->post('admin/posts', ['title' => 'P', 'status' => 'draft']);
        $post = Post::firstOrFail();

        $this->delete("admin/posts/{$post->id}")->assertSessionHasErrors('confirm');
        $this->delete("admin/posts/{$post->id}", ['confirm' => 'delete'])->assertSessionHasErrors('confirm');
        $this->assertSame(1, Post::count());
        $this->delete("admin/posts/{$post->id}", ['confirm' => 'DELETE'])->assertRedirect();
        $this->assertSame(0, Post::count());
    }
}
