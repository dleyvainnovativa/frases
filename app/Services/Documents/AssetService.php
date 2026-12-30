<?php

namespace App\Services\Documents;

use App\Models\Document;
use App\Models\DocumentAsset;
use App\Models\User;
use Illuminate\Http\UploadedFile;

class AssetService
{
    public function store(Document $document, UploadedFile $file, User $user): DocumentAsset
    {
        [$width, $height] = getimagesize($file->getRealPath());
        $disk = config('filesystems.default');

        // The stored name is random and its extension comes from the content, not from the upload.
        return $document->assets()->forceCreate([
            'user_id' => $user->id,
            'disk' => $disk,
            'path' => $file->store("documents/$document->id", $disk),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
        ]);
    }
}
