<?php

namespace Tests\Feature;

use App\Models\PortfolioPage;
use App\Models\User;
use App\Support\HomeSections;
use Database\Seeders\PlaceOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkChooserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlaceOptionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
    }

    public function test_link_fields_offer_sections_and_pages(): void
    {
        HomeSections::setActive('skills', false);
        $this->actingAs($this->admin)->get('/admin/home-content')->assertOk()
            ->assertSee('js-linkpick', false)
            ->assertSee('<option value="#contact">Contact (#contact)</option>', false)
            ->assertSee('(#skills) · switched off', false)
            ->assertSee('<option value="/blog">Blog page (/blog)</option>', false);
    }

    public function test_sub_pages_are_not_offered_links_into_the_main_site(): void
    {
        $page = new PortfolioPage(['title' => 'Role', 'slug' => 'role-abc']);
        $page->status = 'draft';
        $page->data = [];
        $page->save();

        $this->actingAs($this->admin)->get("/admin/pages/{$page->id}/content")->assertOk()
            ->assertSee('<option value="#contact">', false)
            ->assertDontSee('<option value="/blog">', false)
            ->assertDontSee('<option value="#blog">', false);
    }

    public function test_a_section_link_in_the_header_still_works_from_other_pages(): void
    {
        $this->actingAs($this->admin)->post('/admin/home-content/header', ['_locale' => 'en', 'slot' => ['nav_cta' => ['label' => 'Reach me', 'url' => '#contact']]]);

        $this->get('/')->assertSee('href="#contact">Reach me', false);
        $this->get('/apps')->assertSee('href="'.route('home').'#contact">Reach me', false);
    }
}
