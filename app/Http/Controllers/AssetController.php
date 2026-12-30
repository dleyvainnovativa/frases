<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentAsset;
use App\Services\Documents\AssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function store(Request $request, Document $document, AssetService $assets): JsonResponse
    {
        Gate::authorize('update', $document);

        // SVG is excluded on purpose: it can carry scripts.
        $request->validate(
            ['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192', 'dimensions:max_width=8000,max_height=8000']],
            ['image.max' => 'La imagen no puede pesar más de 8 MB.', 'image.mimes' => 'La imagen debe ser JPG, PNG, WEBP o GIF.'],
            ['image' => 'imagen'],
        );
        $asset = $assets->store($document, $request->file('image'), $request->user());

        return response()->json(['id' => $asset->id, 'url' => $asset->url()], 201);
    }

    public function show(DocumentAsset $asset): StreamedResponse
    {
        Gate::authorize('view', $asset->document);

        return Storage::disk($asset->disk)->response($asset->path, headers: [
            'Content-Type' => $asset->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
