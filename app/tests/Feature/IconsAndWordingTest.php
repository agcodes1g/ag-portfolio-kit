<?php

namespace Tests\Feature;

use App\Models\PageDisplay;
use App\Models\PlaceOption;
use App\Models\PortfolioPage;
use App\Models\User;
use App\Support\Icons;
use Database\Seeders\PlaceOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IconsAndWordingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlaceOptionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
        Storage::fake('public');
    }

    private function saveCards(array $rows, array $extra = [])
    {
        return $this->actingAs($this->admin)->post('/admin/home-content/ai_infra', ['_locale' => 'en', 'slot' => $extra + [
            'ai_heading' => ['value' => 'Cards'], 'ai_show_icons' => ['value' => '1'], 'ai_items' => ['rows' => $rows],
        ]]);
    }

    private function cards()
    {
        return PageDisplay::where('place_option_id', PlaceOption::where('space_identifier', 'ai_items')->value('id'))->orderBy('id')->get();
    }

    public function test_every_built_in_icon_is_well_formed_svg(): void
    {
        foreach (array_keys(Icons::SET) as $name) {
            $this->assertNotFalse(simplexml_load_string(Icons::svg($name)), $name);
        }
    }

    public function test_an_emoji_typed_in_an_old_title_is_still_the_icon_and_can_be_hidden(): void
    {
        $option = PlaceOption::where('space_identifier', 'ai_items')->first();
        PageDisplay::create(['place_option_id' => $option->id, 'locale' => 'en', 'status' => 'active', 'heading' => '🧠 Local model']);
        $this->get('/')->assertSee('<span class="site-icon-wrap" aria-hidden="true">🧠</span>', false)->assertSee('Local model</h3>', false)->assertDontSee('🧠 Local model');

        $this->actingAs($this->admin)->get('/admin/home-content')->assertSee('value="Local model"', false)->assertSee('value="🧠"', false);

        PageDisplay::create(['place_option_id' => PlaceOption::where('space_identifier', 'ai_show_icons')->value('id'), 'locale' => 'en', 'status' => 'active', 'heading' => '0']);
        $this->get('/')->assertSee('Local model')->assertDontSee('🧠');
    }

    public function test_built_in_emoji_and_no_icon_choices_are_saved_and_shown(): void
    {
        $this->saveCards([
            ['heading' => 'One', 'icon_type' => 'set', 'icon_set' => 'globe'],
            ['heading' => 'Two', 'icon_type' => 'emoji', 'icon_emoji' => '<b>x</b>'],
            ['heading' => '⚡ Three', 'icon_type' => 'none'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['set:globe', 'emoji:<b>x</b>', 'none'], $this->cards()->pluck('icon')->all());
        $this->get('/')->assertSee('<svg class="site-icon"', false)->assertSee('&lt;b&gt;x&lt;/b&gt;', false)->assertDontSee('<b>x</b>', false)->assertSee('⚡ Three');
    }

    public function test_uploaded_icon_is_redrawn_small_kept_on_resave_and_removed_with_its_row(): void
    {
        $this->saveCards([['heading' => 'Pic', 'icon_type' => 'image', 'icon_image' => UploadedFile::fake()->image('me.jpg', 600, 300)]])->assertSessionHasNoErrors();
        $path = $this->cards()->first()->image_name;
        $this->assertStringEndsWith('.png', $path);
        Storage::disk('public')->assertExists($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([128, 64], [$w, $h]);
        $this->get('/')->assertSee('storage/'.$path, false);

        $this->saveCards([['heading' => 'Pic renamed', 'icon_type' => 'image', 'keep' => 0]]);
        $this->assertSame($path, $this->cards()->first()->image_name);
        Storage::disk('public')->assertExists($path);

        $this->saveCards([['heading' => 'Pic renamed', 'icon_type' => 'none', 'keep' => 0]]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_unsafe_icon_uploads_and_unknown_icon_names_are_refused(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->saveCards([['heading' => 'Bad', 'icon_type' => 'image', 'icon_image' => $svg]])->assertSessionHasErrors('slot.ai_items.rows.0.icon_image');
        $fake = UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;');
        $this->saveCards([['heading' => 'Bad', 'icon_type' => 'image', 'icon_image' => $fake]])->assertSessionHasErrors('slot.ai_items.rows.0.icon_image');
        $this->saveCards([['heading' => 'Bad', 'icon_type' => 'set', 'icon_set' => 'nope']])->assertSessionHasErrors('slot.ai_items.rows.0.icon_set');
        $this->assertCount(0, $this->cards());
    }

    public function test_contact_buttons_use_the_picker(): void
    {
        $this->actingAs($this->admin)->post('/admin/home-content/contact', ['_locale' => 'en', 'slot' => [
            'contact_show_icons' => ['value' => '1'], 'show_form' => ['value' => '1'], 'contact_send_label' => ['value' => 'Say hello'],
            'contact_links' => ['rows' => [['heading' => 'Code', 'details' => 'https://example.com', 'active' => '1', 'icon_type' => 'set', 'icon_set' => 'code']]],
        ]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<svg class="site-icon"', false)->assertSee('Say hello');
    }

    public function test_menu_names_and_header_button_text_can_be_changed(): void
    {
        $this->actingAs($this->admin)->post('/admin/home-content/header', ['_locale' => 'en', 'slot' => [
            'nav_cta' => ['label' => 'Work with me', 'url' => '#contact'], 'menu_about' => ['value' => 'My story'],
        ]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Work with me')->assertSee('My story</a>', false)->assertSee('Contact</a>', false);
    }

    public function test_sub_portfolio_pages_get_their_own_icons(): void
    {
        $page = new PortfolioPage(['title' => 'Role', 'slug' => 'role-abc']);
        $page->status = 'published';
        $page->data = ['sections' => ['ai_infra' => ['active' => true]]];
        $page->save();

        $this->actingAs($this->admin)->post("/admin/pages/{$page->id}/content/ai_infra", ['slot' => [
            'ai_show_icons' => ['value' => '1'], 'ai_items' => ['rows' => [['heading' => 'Pic', 'icon_type' => 'image', 'icon_image' => UploadedFile::fake()->image('a.png', 50, 50)]]],
        ]])->assertSessionHasNoErrors();
        $path = $page->fresh()->data['content']['ai_items'][0]['image_name'];
        Storage::disk('public')->assertExists($path);
        $this->get('/p/role-abc')->assertOk()->assertSee('storage/'.$path, false);
        $this->actingAs($this->admin)->get("/admin/pages/{$page->id}/content")->assertOk()->assertSee('icon-current', false);
    }
}
