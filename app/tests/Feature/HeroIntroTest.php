<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroIntroTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_empty_introduction_shows_visitors_no_admin_note(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Add your introduction')
            ->assertDontSee('class="site-lead"', false);
    }
}
