<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an uploaded icon safely. The upload is never kept as sent: it is decoded and redrawn as a small PNG, which
 * drops hidden metadata (camera location etc.) and anything smuggled inside the file. SVG is not accepted at all,
 * because an SVG can carry script.
 */
class IconImage
{
    private const SIZE = 128;

    public static function store(UploadedFile $file, string $folder, string $field): string
    {
        $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if (! $source) {
            throw ValidationException::withMessages([$field => 'That picture could not be read. Use a normal JPG, PNG or WebP file.']);
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, self::SIZE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();

        $path = $folder.'/'.Str::random(40).'.png';
        Storage::disk('public')->put($path, $png);

        return $path;
    }
}
