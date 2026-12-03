<?php

namespace App\Support;

use Illuminate\Support\Str;

/** The admin manual: hand-written topics (config/manual.php + resources/manual/*.md) and the generated section reference. */
class Manual
{
    /** [group title => [anchor => topic]] where topic has title, keywords, screen (route name|null) and html. */
    public static function groups(): array
    {
        $out = [];
        foreach (config('manual.groups', []) as $group => $topics) {
            foreach ($topics as $key => $topic) {
                $out[$group][$key] = [
                    'title' => $topic['title'],
                    'keywords' => $topic['keywords'] ?? '',
                    'screen' => $topic['screen'] ?? null,
                    'html' => static::render(static::source($key)),
                ];
            }
        }

        return $out;
    }

    /** One entry per home page section, built from config/home_sections.php. */
    public static function sections(): array
    {
        $out = [];
        foreach (HomeSections::ordered() as $key => $section) {
            $out['section-'.$key] = [
                'key' => $key,
                'title' => $section['label'].' section',
                'blurb' => $section['blurb'] ?? '',
                'tip' => config('manual.section_tips.'.$key),
                'toggleable' => $section['toggleable'] ?? true,
                'onPages' => ! empty($section['on_pages']),
                'variants' => array_values($section['variants'] ?? []),
                'fields' => array_values($section['slots'] ?? []),
                'appearance' => ! empty($section['appearance']),
            ];
        }

        return $out;
    }

    /** Anchor of the topic that explains the given admin route, or null when there is none. */
    public static function anchorFor(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }
        foreach (config('manual.groups', []) as $topics) {
            foreach ($topics as $key => $topic) {
                if (! empty($topic['help_for']) && Str::is($topic['help_for'], $routeName)) {
                    return $key;
                }
            }
        }

        return null;
    }

    public static function source(string $key): string
    {
        $file = resource_path("manual/{$key}.md");

        return is_file($file) ? (string) file_get_contents($file) : '';
    }

    private static function render(string $markdown): string
    {
        $html = (string) Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        // Wide tables scroll inside their own box on a phone.
        return str_replace(['<table>', '</table>'], ['<div class="man-table"><table>', '</table></div>'], $html);
    }
}
