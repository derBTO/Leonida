<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bild oder Video hochladen, bevor der Eintrag gespeichert ist (Hinweis-Schritte im Editor).
 * Die Datei gehört erst nach dem Speichern zu einem Schritt; nie verwendete Dateien räumt
 * `php artisan leonida:media-cleanup` auf. Videos gibt es nur in Hinweis-Schritten.
 */
class MediaController extends Controller
{
    public function store(Request $request, ImageService $images): JsonResponse
    {
        $request->validate(['file' => ['required', 'file']], ['file.required' => 'Es wurde kein Bild übertragen.']);
        $media = $images->store($request->file('file'));
        AuditLogger::log('create', 'media', null, $media->original_name ?? $media->id);

        return response()->json(['media' => $media->toApi()], 201);
    }

    public function storeVideo(Request $request, ImageService $images): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file'],
            'poster' => ['required', 'file'],
            'duration' => ['nullable', 'numeric', 'min:0'],
        ], [
            'file.required' => 'Es wurde kein Video übertragen.',
            'file.uploaded' => 'Das Video ist zu groß für den Server.',
            'poster.required' => 'Das Vorschaubild fehlt.',
        ]);
        $media = $images->storeVideo($request->file('file'), $request->file('poster'), isset($data['duration']) ? (float) $data['duration'] : null);
        AuditLogger::log('create', 'media', null, $media->original_name ?? $media->id);

        return response()->json(['media' => $media->toApi()], 201);
    }
}
