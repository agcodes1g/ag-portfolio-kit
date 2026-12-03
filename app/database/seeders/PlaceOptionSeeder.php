<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds one place_options row for every content slot declared in
 * config/home_sections.php. Safe to re-run — updateOrInsert keyed on
 * space_identifier, never destroys page_displays content.
 *
 *   php artisan db:seed --class=PlaceOptionSeeder
 *
 * Add / rename / remove slots in config/home_sections.php, then re-run this.
 */
class PlaceOptionSeeder extends Seeder
{
    /** input type in the config -> what the slot accepts */
    private const ACCEPTS = [
        'text'     => 'text',
        'textarea' => 'text',
        'body'     => 'rich_text',
        'list'     => 'text',
        'link'     => 'link',
        'image'    => 'image',
        'repeater' => 'collection',
        'switch'   => 'text',
    ];

    public function run(): void
    {
        $sections = config('home_sections.sections', []);
        $seen = [];
        $count = 0;

        foreach ($sections as $sectionKey => $section) {
            foreach (($section['slots'] ?? []) as $slotKey => $slot) {
                $this->upsert($slotKey, $slot, $section['label'] ?? $sectionKey);
                $seen[] = $slotKey;
                $count++;
            }
        }

        foreach (config('home_sections.extra_slots', []) as $slotKey => $slot) {
            $this->upsert($slotKey, $slot, 'SEO / Sharing');
            $seen[] = $slotKey;
            $count++;
        }

        $this->command->info("PlaceOptions: {$count} content slots seeded/updated from config/home_sections.php.");
    }

    private function upsert(string $slotKey, array $slot, string $sectionLabel): void
    {
        $input = $slot['input'] ?? 'text';
        $kind  = $slot['kind'] ?? (($input === 'repeater') ? 'collection' : 'single');

        DB::table('place_options')->updateOrInsert(
            ['space_identifier' => $slotKey],
            [
                'name'        => strtoupper(str_replace('_', ' ', $slotKey)),
                'type'        => $kind,
                'accepts'     => self::ACCEPTS[$input] ?? 'text',
                // `description` is a varchar(191) column — the config's `help` text can run
                // longer than that (it's meant for the admin UI, not this column), so trim it.
                'description' => Str::limit($sectionLabel . ' — ' . ($slot['label'] ?? $slotKey)
                                 . (isset($slot['help']) ? '. ' . $slot['help'] : ''), 188, ''),
                'is_system'   => true,
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );
    }
}
