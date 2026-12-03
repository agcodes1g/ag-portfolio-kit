<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Validation + file handling for the per-section Appearance form (home page and sub-portfolio pages). */
class AppearanceInput
{
    public static function validate(Request $request): void
    {
        // Media rules depend on the mode: a still image needs far less than a short clip, and each mode accepts only its own types.
        $media = match ($request->input('bg_mode')) {
            'image'    => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'animated' => ['nullable', 'file', 'max:8192', 'mimes:gif,webp'],
            'video'    => ['nullable', 'file', 'max:20480', 'mimes:mp4,webm'],
            default    => ['nullable', 'file', 'max:20480'],
        };
        $hex = 'nullable|regex:/^#[0-9a-fA-F]{6}$/';

        $request->validate([
            'bg_mode'        => 'required|in:default,color,texture,image,video,animated',
            'bg_color'       => $hex,
            'bg_texture'     => ['nullable', 'in:'.implode(',', array_keys(config('portfolio.textures')))],
            'bg_media'       => $media,
            'text_color'     => $hex,
            'font'           => ['nullable', 'in:'.implode(',', array_keys(config('portfolio.fonts')))],
            'text_colors'    => 'nullable|array',
            'text_colors.*'  => $hex,
        ]);
    }

    /** Build the new appearance entry from the request. $existing = current entry (for old media cleanup). */
    public static function apply(Request $request, ?array $existing, string $folder): array
    {
        $path = $existing['bg_image_path'] ?? null;

        if ($request->hasFile('bg_media')) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('bg_media')->store($folder, 'public');
        } elseif ($request->boolean('remove_bg_media')) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = null;
        }

        $mode = $request->input('bg_mode');
        $isMedia = in_array($mode, ['image', 'video', 'animated'], true);
        // A media mode with no file, or a texture mode with no texture picked, falls back to 'default'.
        if (($isMedia && ! $path) || ($mode === 'texture' && ! $request->input('bg_texture'))) {
            $mode = 'default';
        }
        $isMedia = in_array($mode, ['image', 'video', 'animated'], true);
        $font = $request->input('font');

        return array_filter([
            'bg_mode'       => $mode,
            'bg_color'      => in_array($mode, ['color', 'texture'], true) ? ($request->input('bg_color') ?: null) : null,
            'bg_texture'    => $mode === 'texture' ? $request->input('bg_texture') : null,
            'bg_image_path' => $isMedia ? $path : null,
            'text_color'    => $request->input('text_color') ?: null,
            'text_colors'   => array_filter((array) $request->input('text_colors', [])) ?: null,
            'font'          => ($font && $font !== 'default') ? $font : null,
        ], fn ($v) => $v !== null);
    }
}
