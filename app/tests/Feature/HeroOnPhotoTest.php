<?php

namespace Tests\Feature;

use App\Support\SectionAppearance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroOnPhotoTest extends TestCase
{
    use RefreshDatabase;

    private function hero(array $appearance = []): \Illuminate\Testing\TestResponse
    {
        if ($appearance) {
            SectionAppearance::set('hero', $appearance);
        }

        return $this->get('/')->assertOk();
    }

    public function test_class_is_absent_by_default_and_for_colour_and_texture_backgrounds(): void
    {
        $this->hero()->assertDontSee('on-photo');
        $this->hero(['bg_mode' => 'color', 'bg_color' => '#223344'])->assertDontSee('on-photo');
        // the film-grain texture is a url(...) background but not a photo
        $this->hero(['bg_mode' => 'texture', 'bg_texture' => 'noise'])->assertSee('background-image:url(', false)->assertDontSee('on-photo');
    }

    public function test_class_is_present_for_picture_video_and_animated_backgrounds(): void
    {
        foreach (['image', 'video', 'animated'] as $mode) {
            $this->hero(['bg_mode' => $mode, 'bg_image_path' => 'backgrounds/hero.jpg'])
                ->assertSee('class="site-hero__copy on-photo"', false);
        }
    }

    public function test_picture_mode_without_a_picture_is_not_marked(): void
    {
        $this->hero(['bg_mode' => 'image'])->assertDontSee('on-photo');
    }
}
