<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = new User(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('secret-pass-123')]);
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    public function test_guests_are_redirected_from_every_admin_route(): void
    {
        foreach (['admin', 'admin/home-content', 'admin/messages'] as $path) {
            $this->get($path)->assertRedirect(route('admin.login'));
        }
        $this->post('admin/home-content/hero/toggle', ['active' => '0'])->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_user_gets_403(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('admin')->assertForbidden();
        $this->actingAs($user)->get('admin/home-content')->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $this->actingAs($this->admin());
        $this->get('admin')->assertOk();
        $this->get('admin/home-content')->assertOk();
        $this->get('admin/messages')->assertOk();
    }

    public function test_login_works_for_admin_and_rejects_others(): void
    {
        $this->admin();
        User::factory()->create(['email' => 'plain@example.com', 'password' => bcrypt('secret-pass-123')]);

        $this->post('admin/login', ['email' => 'plain@example.com', 'password' => 'secret-pass-123'])->assertSessionHasErrors('email');
        $this->post('admin/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('admin/login', ['email' => 'a@example.com', 'password' => 'secret-pass-123'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('admin/login', ['email' => 'a@example.com', 'password' => 'bad']);
        }
        $this->post('admin/login', ['email' => 'a@example.com', 'password' => 'secret-pass-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_there_is_no_public_registration_route(): void
    {
        $this->get('register')->assertNotFound();
        $this->post('register', [])->assertNotFound();
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy');
    }
}
