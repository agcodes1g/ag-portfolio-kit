<?php

namespace App\Support;

/**
 * Card and button icons. Each row of an icon-enabled list stores one of:
 *   null          never chosen: an emoji typed at the start of the title (or, for buttons, the old icon field) is used
 *   'none'        no icon
 *   'set:{name}'  a built-in drawing from SET below (inline SVG written here, so nothing external and nothing uploaded)
 *   'emoji:{x}'   an emoji or short symbol, always escaped on output
 *   'image'       an uploaded picture (row image_name), re-encoded on upload by IconImage
 */
class Icons
{
    /** name => [label, SVG shapes on a 24x24 grid, drawn with the current text colour] */
    public const SET = [
        'brain'      => ['Brain / AI', '<path d="M9 4a3 3 0 0 0-3 3 3 3 0 0 0-2 5 3 3 0 0 0 2 5 3 3 0 0 0 6 0V7a3 3 0 0 0-3-3Z"/><path d="M15 4a3 3 0 0 1 3 3 3 3 0 0 1 2 5 3 3 0 0 1-2 5 3 3 0 0 1-6 0"/>'],
        'chip'       => ['Processor', '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>'],
        'globe'      => ['Globe / web', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>'],
        'bolt'       => ['Lightning', '<path d="M13 2 4 14h7l-1 8 10-13h-7z"/>'],
        'server'     => ['Server', '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>'],
        'cloud'      => ['Cloud', '<path d="M7 18h10a4 4 0 0 0 .5-8A6 6 0 0 0 6 9.5 4.3 4.3 0 0 0 7 18Z"/>'],
        'database'   => ['Database', '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'],
        'shield'     => ['Shield / security', '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.500-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>'],
        'lock'       => ['Lock', '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'],
        'code'       => ['Code', '<path d="m8 8-5 4 5 4M16 8l5 4-5 4M14 5l-4 14"/>'],
        'terminal'   => ['Terminal', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m7 9 3 3-3 3M13 15h4"/>'],
        'layers'     => ['Layers', '<path d="m12 3 9 5-9 5-9-5zM3 13l9 5 9-5"/>'],
        'graduation' => ['Graduation cap', '<path d="M2 9 12 4l10 5-10 5zM6 11v5c3 3 9 3 12 0v-5M22 9v6"/>'],
        'building'   => ['School / building', '<path d="M4 21V9l8-6 8 6v12M2 21h20M10 21v-5h4v5M9 11h.01M15 11h.01"/>'],
        'award'      => ['Award / medal', '<circle cx="12" cy="9" r="6"/><path d="m9 14-2 8 5-3 5 3-2-8"/>'],
        'book'       => ['Book', '<path d="M12 6c-2-2-6-2-9-1v14c3-1 7-1 9 1 2-2 6-2 9-1V5c-3-1-7-1-9 1zM12 6v14"/>'],
        'clipboard'  => ['Clipboard', '<rect x="5" y="4" width="14" height="18" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M9 11h6M9 15h6"/>'],
        'briefcase'  => ['Briefcase', '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>'],
        'user'       => ['Person', '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>'],
        'chart'      => ['Chart', '<path d="M4 4v16h16M8 16v-4M12 16V8M16 16v-6"/>'],
        'wrench'     => ['Tools', '<path d="M15 6a4 4 0 0 0-5 5l-7 7 3 3 7-7a4 4 0 0 0 5-5l-3 3-3-3z"/>'],
        'rocket'     => ['Rocket', '<path d="M12 3c4 2 5 7 3 12H9C7 10 8 5 12 3ZM9 12l-4 3v4l4-3M15 12l4 3v4l-4-3M10 19v2M14 19v2"/><circle cx="12" cy="9" r="1.5"/>'],
        'star'       => ['Star', '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.400 1 6.200-5.500-2.900-5.500 2.900 1-6.200L3 9.600l6.200-.9z"/>'],
        'check'      => ['Check mark', '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
        'mail'       => ['Email', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'],
        'phone'      => ['Phone', '<path d="M5 3h4l2 5-3 2a12 12 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/>'],
        'link'       => ['Link', '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>'],
        'pin'        => ['Map pin', '<path d="M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/>'],
        'shop'       => ['Shop', '<path d="M4 10v11h16V10M3 10l2-6h14l2 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0ZM9 21v-6h6v6"/>'],
        'laptop'     => ['Laptop', '<rect x="5" y="5" width="14" height="11" rx="1.5"/><path d="M2 19h20"/>'],
    ];

    public const TYPES = ['none' => 'No icon', 'set' => 'Built-in icon', 'emoji' => 'Emoji', 'image' => 'My own image'];

    /** One or more emoji at the start of a text. */
    private const LEADING_EMOJI = '/^\s*((?:[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}][\x{FE0F}\x{200D}\x{1F3FB}-\x{1F3FF}]*)+)\s*(.*)$/su';

    public static function svg(string $name): string
    {
        if (! isset(self::SET[$name])) {
            return '';
        }

        return '<svg class="site-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            .self::SET[$name][1].'</svg>';
    }

    /**
     * What to draw for a row and which title to print beside it.
     * $legacy says where the icon lived before pickers existed: 'title' (emoji typed first) or 'description' (buttons).
     *
     * @return array{type:string, value:string, title:string}
     */
    public static function resolve(object $row, string $legacy = 'title'): array
    {
        $title = (string) ($row->heading ?? '');
        $icon = (string) ($row->icon ?? '');
        $none = ['type' => 'none', 'value' => '', 'title' => $title];

        if ($icon === 'none') {
            return $none;
        }
        if (str_starts_with($icon, 'set:')) {
            $name = substr($icon, 4);

            return isset(self::SET[$name]) ? ['type' => 'set', 'value' => $name, 'title' => $title] : $none;
        }
        if (str_starts_with($icon, 'emoji:')) {
            return ['type' => 'emoji', 'value' => substr($icon, 6), 'title' => $title];
        }
        if ($icon === 'image') {
            return empty($row->image_name) ? $none : ['type' => 'image', 'value' => (string) $row->image_name, 'title' => $title];
        }

        if ($legacy === 'description') {
            $old = trim((string) ($row->description ?? ''));

            return $old === '' ? $none : ['type' => 'emoji', 'value' => $old, 'title' => $title];
        }
        if (preg_match(self::LEADING_EMOJI, $title, $m) && trim($m[2]) !== '') {
            return ['type' => 'emoji', 'value' => $m[1], 'title' => $m[2]];
        }

        return $none;
    }
}
