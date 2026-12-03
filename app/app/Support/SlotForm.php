<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Parses the admin "edit section" form into normalised rows, identically for the home page (PageDisplay rows)
 * and sub-portfolio pages (JSON). A row is: ['heading','details','description','image_name','status'].
 */
class SlotForm
{
    /** Request validation for any section form: strict types, lengths and upload whitelist. */
    public static function rules(): array
    {
        return [
            'slot' => ['nullable', 'array'],
            'slot.*.value' => ['nullable', 'string', 'max:20000'],
            'slot.*.label' => ['nullable', 'string', 'max:200'],
            'slot.*.url' => ['nullable', 'string', 'max:500'],
            'slot.*.remove' => ['nullable', 'boolean'],
            'slot.*.image' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,ico'],
            'slot.*.rows' => ['nullable', 'array', 'max:80'],
            'slot.*.rows.*.heading' => ['nullable', 'string', 'max:500'],
            'slot.*.rows.*.details' => ['nullable', 'string', 'max:5000'],
            'slot.*.rows.*.description' => ['nullable', 'string', 'max:500'],
            'slot.*.rows.*.active' => ['nullable', 'boolean'],
            'slot.*.rows.*.icon_type' => ['nullable', Rule::in(array_keys(Icons::TYPES))],
            'slot.*.rows.*.icon_set' => ['nullable', Rule::in(array_keys(Icons::SET))],
            'slot.*.rows.*.icon_emoji' => ['nullable', 'string', 'max:16'],
            'slot.*.rows.*.icon_image' => ['nullable', 'file', 'max:1024', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=2000,max_height=2000'],
            'slot.*.rows.*.keep' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /** Single-value slot -> row array, or null when the slot is empty (row should be removed). */
    public static function single(Request $request, string $slotKey, array $slot, ?array $existing, string $folder): ?array
    {
        $input = $slot['input'] ?? 'text';
        $row = ($existing ?? []) + ['heading' => '', 'details' => null, 'description' => null, 'image_name' => null, 'status' => 'active'];

        if ($input === 'image') {
            if ($request->hasFile("slot.{$slotKey}.image")) {
                if ($row['image_name']) {
                    Storage::disk('public')->delete($row['image_name']);
                }
                $row['image_name'] = $request->file("slot.{$slotKey}.image")->store($folder, 'public');
            } elseif ($request->boolean("slot.{$slotKey}.remove") && $row['image_name']) {
                Storage::disk('public')->delete($row['image_name']);
                $row['image_name'] = null;
            }
        } elseif ($input === 'switch') {
            $row['heading'] = $request->boolean("slot.{$slotKey}.value") ? '1' : '0';
        } elseif ($input === 'link') {
            $row['heading'] = (string) $request->input("slot.{$slotKey}.label");
            $row['details'] = static::checkedUrl((string) $request->input("slot.{$slotKey}.url"), "slot.{$slotKey}.url");
        } elseif (in_array($input, ['body', 'list'], true)) {
            $row['details'] = (string) $request->input("slot.{$slotKey}.value");
        } else { // text | textarea
            $row['heading'] = (string) $request->input("slot.{$slotKey}.value");
        }

        // Keep an empty row only if it carries something; a switch row ('0'/'1') is never "empty".
        if (blank($row['heading']) && blank($row['details']) && blank($row['image_name'])) {
            return null;
        }
        $row['status'] = 'active';

        return $row;
    }

    /**
     * Repeater / linklist slot -> list of rows (blank rows dropped). $existing is the list as currently saved, in the
     * order the editor showed it: a row's "keep" number points into it, so a picture path never comes from the browser.
     */
    public static function rows(Request $request, string $slotKey, array $slot, array $existing = [], string $folder = 'page_displays'): array
    {
        $input = $slot['input'] ?? 'repeater';
        $cols = $input === 'linklist' ? ['heading', 'details', 'description'] : array_keys($slot['cols'] ?? ['heading' => 'Text']);
        $out = [];
        $uploads = [];

        foreach ((array) $request->input("slot.{$slotKey}.rows", []) as $i => $data) {
            $row = ['heading' => '', 'details' => null, 'description' => null, 'image_name' => null, 'status' => 'active', 'icon' => null];
            foreach ($cols as $c) {
                $row[$c] = trim((string) ($data[$c] ?? ''));
            }
            if (! array_filter([$row['heading'], $row['details'], $row['description']])) {
                continue;
            }
            if ($input === 'linklist') {
                $row['details'] = static::checkedUrl($row['details'], "slot.{$slotKey}.rows.{$i}.details");
                $row['status'] = ! empty($data['active']) ? 'active' : 'inactive';
            }
            if (! empty($slot['icons']) && ! empty($data['icon_type'])) {
                if ($input === 'linklist') {
                    $row['description'] = null; // the old free-text icon field is replaced by the picker
                }
                $type = $data['icon_type'];
                $emoji = trim((string) ($data['icon_emoji'] ?? ''));
                $row['icon'] = 'none';
                if ($type === 'set' && ! empty($data['icon_set'])) {
                    $row['icon'] = 'set:'.$data['icon_set'];
                } elseif ($type === 'emoji' && $emoji !== '') {
                    $row['icon'] = 'emoji:'.$emoji;
                } elseif ($type === 'image') {
                    $kept = isset($data['keep']) ? ($existing[(int) $data['keep']]['image_name'] ?? null) : null;
                    $field = "slot.{$slotKey}.rows.{$i}.icon_image";
                    if ($request->hasFile($field)) {
                        $uploads[count($out)] = $field;
                        $row['icon'] = 'image';
                    } elseif ($kept) {
                        $row['image_name'] = $kept;
                        $row['icon'] = 'image';
                    }
                }
            } elseif (! empty($slot['icons'])) {
                $row['icon'] = null;
            }
            $out[] = $row;
        }

        // Pictures are written only once every row has passed its checks.
        foreach ($uploads as $index => $field) {
            $out[$index]['image_name'] = IconImage::store($request->file($field), $folder, $field);
        }

        return $out;
    }

    /** Picture paths that were saved before and no row refers to any more. */
    public static function orphans(array $before, array $after): array
    {
        $paths = fn (array $rows) => array_filter(array_map(fn ($r) => is_array($r) ? ($r['image_name'] ?? null) : null, $rows));

        return array_values(array_diff($paths($before), $paths($after)));
    }

    /** Reject javascript:/data: etc. at save time (rendering also re-checks). Blank is allowed. */
    private static function checkedUrl(string $url, string $field): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (Url::safe($url) === null) {
            throw ValidationException::withMessages([$field => 'Links must start with https://, http://, mailto:, tel:, # or /.']);
        }

        return $url;
    }
}
