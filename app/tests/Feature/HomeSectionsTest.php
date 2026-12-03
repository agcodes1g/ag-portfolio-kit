<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\HomeSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeSectionsTest extends TestCase
{
    use RefreshDatabase;

    private function adminLogin(): void
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('x')]);
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u);
    }

    public function test_home_renders_with_no_content_at_all(): void
    {
        $this->get('/')->assertOk()->assertSee('id="hero"', false);
    }

    public function test_hidden_section_leaves_nothing_in_the_page(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/hero/toggle', ['active' => '0'])->assertRedirect();
        HomeSections::flush();

        $this->get('/')->assertOk()->assertDontSee('id="hero"', false);
    }

    public function test_always_on_sections_cannot_be_toggled(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/header/toggle', ['active' => '0'])->assertNotFound();
    }

    public function test_content_saved_in_admin_appears_and_buttons_can_be_switched_off_and_added(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/hero', ['slot' => ['hero_banner' => ['value' => 'Hello Unique Headline']]])->assertRedirect();
        $this->post('admin/home-content/contact', ['slot' => ['contact_links' => ['rows' => [
            ['heading' => 'Mail me', 'details' => 'mailto:me@example.com', 'description' => '✉️', 'active' => '1'],
            ['heading' => 'Hidden one', 'details' => 'https://hidden.example.com', 'active' => '0'],
            ['heading' => 'GitHub', 'details' => 'https://github.com/someone', 'active' => '1'],
        ]]]])->assertRedirect();

        // mailto: labels are shipped encoded (Anti-scraping), so assert the encoded payload instead of the plain label
        $this->get('/')->assertSee('Hello Unique Headline')->assertSee('data-ob', false)->assertDontSee('me@example.com')->assertSee('GitHub')->assertDontSee('Hidden one')->assertDontSee('hidden.example.com');

        // switch the hidden one on, drop GitHub
        $this->post('admin/home-content/contact', ['slot' => ['contact_links' => ['rows' => [
            ['heading' => 'Mail me', 'details' => 'mailto:me@example.com', 'active' => '1'],
            ['heading' => 'Hidden one', 'details' => 'https://hidden.example.com', 'active' => '1'],
        ]]]]);
        $this->get('/')->assertSee('Hidden one')->assertDontSee('github.com/someone');
    }

    public function test_unsafe_button_url_is_rejected_on_save(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/contact', ['slot' => ['contact_links' => ['rows' => [['heading' => 'x', 'details' => 'javascript:alert(1)', 'active' => '1']]]]])
            ->assertSessionHasErrors();
    }

    public function test_image_uploads_are_restricted_to_image_types(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->adminLogin();
        $this->post('admin/home-content/about', ['slot' => ['about_image' => ['image' => \Illuminate\Http\UploadedFile::fake()->create('shell.php', 5)]]])->assertSessionHasErrors();
        $this->post('admin/home-content/about', ['slot' => ['about_image' => ['image' => \Illuminate\Http\UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')]]])->assertSessionHasErrors();
        $this->post('admin/home-content/about', ['slot' => ['about_image' => ['image' => \Illuminate\Http\UploadedFile::fake()->image('ok.jpg')]]])->assertSessionDoesntHaveErrors();
    }

    public function test_texture_background_applies_and_unknown_texture_is_rejected(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/hero/appearance', ['bg_mode' => 'texture', 'bg_texture' => 'nope'])->assertSessionHasErrors('bg_texture');
        $this->post('admin/home-content/hero/appearance', ['bg_mode' => 'texture', 'bg_texture' => 'grid', 'bg_color' => '#101820'])->assertSessionDoesntHaveErrors();
        $this->get('/')->assertSee('background-color:#101820', false)->assertSee('linear-gradient(rgba(255,255,255,.05) 1px', false);
    }

    public function test_appearance_rejects_bad_colour_and_font_and_applies_valid_ones(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/hero/appearance', ['bg_mode' => 'color', 'bg_color' => 'red; x'])->assertSessionHasErrors('bg_color');
        $this->post('admin/home-content/hero/appearance', ['bg_mode' => 'default', 'font' => 'comic-evil'])->assertSessionHasErrors('font');
        $this->post('admin/home-content/hero/appearance', ['bg_mode' => 'color', 'bg_color' => '#112233', 'font' => 'serif'])->assertSessionDoesntHaveErrors();
        $this->get('/')->assertSee('background:#112233', false);
    }

    public function test_contact_form_stores_message_and_honeypot_is_ignored(): void
    {
        $this->post('contact', ['name' => 'Bob', 'email' => 'bob@example.com', 'message' => 'Hi there friend'])->assertRedirect();
        $this->assertSame(1, ContactMessage::count());

        $this->post('contact', ['name' => 'Bot', 'email' => 'b@example.com', 'message' => 'spam spam', 'website' => 'http://x'])->assertRedirect();
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_contact_post_is_blocked_when_form_is_off(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/contact', ['slot' => ['show_form' => ['value' => '0']]]);
        $this->post('contact', ['name' => 'Bob', 'email' => 'bob@example.com', 'message' => 'Hi there friend'])->assertNotFound();
    }

    public function test_footer_ignores_non_http_links(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/footer', ['slot' => ['footer_links' => ['rows' => [['heading' => 'x', 'details' => 'javascript:alert(1)', 'active' => '1']]]]])->assertSessionHasErrors();
        $this->get('/')->assertDontSee('javascript:alert', false);
    }

    public function test_text_slots_are_escaped(): void
    {
        $this->adminLogin();
        $this->post('admin/home-content/hero', ['slot' => ['hero_banner' => ['value' => '<script>alert(1)</script>']]]);
        $this->get('/')->assertDontSee('<script>alert(1)</script>', false);
    }
}
