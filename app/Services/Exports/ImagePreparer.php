<?php

namespace App\Services\Exports;

use App\Models\DocumentAsset;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** Shrinks images to what paper needs and turns WEBP and GIF into formats a PDF accepts. */
class ImagePreparer
{
    /** About 200 dots per inch across a page. */
    private const MAX_SIDE = 1600;

    /** Null when the image cannot be used, so one bad file never blocks a PDF. */
    public function dataUri(DocumentAsset $asset): ?string
    {
        $bytes = Storage::disk($asset->disk)->get($asset->path);

        if ($bytes === null) {
            Log::warning('An image file is missing.', ['asset' => $asset->id]);

            return null;
        }

        $scale = min(1, self::MAX_SIDE / max($asset->width, $asset->height, 1));

        // PNG files are redrawn when possible, because transparency is slow to process later.
        $ready = $asset->mime_type === 'image/jpeg' || ($asset->mime_type === 'image/png' && ! function_exists('imagecreatefromstring'));

        if ($scale === 1 && $ready) {
            return "data:$asset->mime_type;base64,".base64_encode($bytes);
        }

        $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring($bytes) : false;

        if ($source === false) {
            Log::warning('An image could not be prepared for the PDF. Check the gd extension.', ['asset' => $asset->id]);

            return null;
        }

        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        // Drawings and screenshots stay sharp as PNG; photographs are far smaller as JPEG.
        $asset->mime_type === 'image/jpeg' || $asset->mime_type === 'image/webp' ? imagejpeg($image, null, 88) : imagepng($image, null, 6);
        $mime = $asset->mime_type === 'image/jpeg' || $asset->mime_type === 'image/webp' ? 'image/jpeg' : 'image/png';

        return "data:$mime;base64,".base64_encode(ob_get_clean());
    }
}
