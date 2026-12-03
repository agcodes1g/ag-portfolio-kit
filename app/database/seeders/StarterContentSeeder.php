<?php

namespace Database\Seeders;

use App\Models\PageDisplay;
use App\Models\PlaceOption;
use App\Models\ShowcaseItem;
use App\Support\HomeSections;
use Illuminate\Database\Seeder;

/**
 * Made-up sample content so a new site does not look empty. Replace it in the admin.
 * SAFE TO RE-RUN: it only fills slots that are still empty and apps that do not exist yet.
 *
 *   php artisan db:seed --class=StarterContentSeeder
 */
class StarterContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlaceOptionSeeder::class);

        $single = function (string $slot, ?string $heading = null, ?string $details = null) {
            $option = PlaceOption::where('space_identifier', $slot)->firstOrFail();
            if (PageDisplay::where('place_option_id', $option->id)->where('locale', 'en')->exists()) {
                return;
            }
            PageDisplay::create(['place_option_id' => $option->id, 'locale' => 'en', 'status' => 'active', 'heading' => $heading ?? '', 'details' => $details]);
        };
        // $rows: list of [heading, details, description, icon]
        $rows = function (string $slot, array $rows) {
            $option = PlaceOption::where('space_identifier', $slot)->firstOrFail();
            if (PageDisplay::where('place_option_id', $option->id)->where('locale', 'en')->exists()) {
                return;
            }
            foreach ($rows as $r) {
                PageDisplay::create(['place_option_id' => $option->id, 'locale' => 'en', 'status' => 'active',
                    'heading' => $r[0], 'details' => $r[1] ?? null, 'description' => $r[2] ?? null, 'icon' => $r[3] ?? null]);
            }
        };

        $single('company_name', 'Your Name');
        $single('nav_cta', 'Get in touch', '#contact');
        $single('hero_eyebrow', 'Available for opportunities');
        $single('hero_banner', "Your\nName");
        $single('hero_subheading', 'Developer · Problem solver. Replace this with a sentence or two about what you do.');
        $single('hero_cta_primary', 'View my work', '/apps');
        $single('hero_cta_secondary', 'Get in touch', '#contact');
        $rows('hero_stats', [['5+', 'Years experience'], ['3', 'Live projects']]);

        $single('about_heading', 'About me');
        $single('about_body', null, "Tell visitors who you are and what you enjoy building.\n\nA blank line starts a new paragraph.");
        $single('about_tags', null, 'PHP | Laravel | MySQL | Docker');

        $single('skills_heading', 'Skills');
        $rows('skills_items', [
            ['Development', 'PHP | Laravel | JavaScript | HTML | CSS', null, 'set:code'],
            ['Infrastructure', 'Linux | Docker | Git', null, 'set:server'],
        ]);

        $single('showcase_heading', 'Projects');
        $single('showcase_intro', 'A few things I have built.');

        $single('ai_eyebrow', 'How I work');
        $single('ai_heading', 'Tools and workflow');
        $rows('ai_items', [
            ['Containers', 'Reproducible local environments.', null, 'set:layers'],
            ['Security first', 'Safe defaults and regular updates.', null, 'set:shield'],
        ]);

        $single('exp_eyebrow', 'Work history');
        $single('exp_heading', 'Experience');
        $rows('exp_items', [['Example Company', "Developer\n\nDescribe what you did and what changed because of it.", '2022 – Present · Remote']]);

        $single('edu_eyebrow', 'Education');
        $single('edu_heading', 'Education and certificates');
        $rows('edu_items', [
            ['B.Sc. Computer Science', 'Example University', '2016 – 2020', 'set:graduation'],
            ['Web development certificate', 'Example Academy', 'Completed', 'set:award'],
        ]);

        $single('contact_eyebrow', "Let's connect");
        $single('contact_heading', "Ready to work\ntogether?");
        $single('contact_intro', 'Send a message or use one of the buttons.');
        $rows('contact_links', [
            ['hello@example.com', 'mailto:hello@example.com', null, 'set:mail'],
            ['Code', 'https://example.com', null, 'set:code'],
        ]);

        $single('footer_tagline', 'Your tagline');
        $single('meta_description', 'A short sentence about you for search engines.');

        $apps = [
            ['Sample project', 'Describe the problem it solves and who it is for.', 'Laravel · MySQL'],
            ['Another project', 'Add screenshots and a link in Admin -> Apps.', 'PHP · Docker'],
        ];
        foreach ($apps as $i => [$title, $summary, $stack]) {
            if (ShowcaseItem::where('title', $title)->exists()) {
                continue;
            }
            $item = new ShowcaseItem(['title' => $title, 'summary' => $summary, 'body' => "**Stack:** {$stack}", 'slug' => ShowcaseItem::uniqueSlug($title), 'sort_order' => $i + 1]);
            $item->status = 'published';
            $item->save();
        }

        HomeSections::flush();
        $this->command?->info('Sample content ready (only empty slots were filled).');
    }
}
