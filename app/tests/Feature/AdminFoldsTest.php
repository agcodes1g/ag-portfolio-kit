<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Which admin blocks start pinned open (the open/pin behaviour itself lives in public/js/fold.js). */
class AdminFoldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_starts_pinned_and_other_groups_and_dashboard_cards_do_not(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('data-fold="menu-overview" data-pin-default="1" data-current="1"', false)
            ->assertSee('data-fold="menu-site-content" data-pin-default="0" data-current="0"', false)
            ->assertSee('class="agui-card dash-card is-closed" data-fold="dash-apps" data-pin-default="0"', false)
            ->assertSee('class="agui-card dash-card is-closed" data-fold="dash-blog" data-pin-default="0"', false)
            ->assertSee('js/fold.js', false);
        $this->actingAs($admin)->get('/admin/showcase')->assertSee('data-fold="menu-site-content" data-pin-default="0" data-current="1"', false);
    }
}
