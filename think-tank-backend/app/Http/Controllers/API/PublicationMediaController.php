<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicationMediaController extends Controller
{
    public function cover(Publication $publication): BinaryFileResponse
    {
        $this->ensurePublicationIsPublic($publication);

        return $this->serveAsset((string) $publication->cover_image, 'public, max-age=86400');
    }

    public function attachment(Publication $publication): BinaryFileResponse
    {
        $this->ensurePublicationIsPublic($publication);

        return $this->serveAsset((string) $publication->file_attachment, 'public, max-age=86400');
    }

    private function ensurePublicationIsPublic(Publication $publication): void
    {
        abort_unless($publication->status === 'published', 404);
        abort_unless($publication->publish_date === null || $publication->publish_date->isPast(), 404);
    }

    private function serveAsset(string $path, string $cacheControl): BinaryFileResponse
    {
        abort_if(blank($path), 404);

        $normalized = ltrim($path, '/');
        $localDisk = Storage::disk('local');
        $publicDisk = Storage::disk('public');

        if ($localDisk->exists($normalized)) {
            return response()->file($localDisk->path($normalized), [
                'Cache-Control' => $cacheControl,
            ]);
        }

        if ($publicDisk->exists($normalized)) {
            return response()->file($publicDisk->path($normalized), [
                'Cache-Control' => $cacheControl,
            ]);
        }

        abort(404);
    }
}
