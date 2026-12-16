<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Prüft hochgeladene Bilder anhand ihres Inhalts, kodiert sie neu als WebP (entfernt damit
 * Metadaten und eingeschleusten Code), verkleinert sie und erzeugt Vorschaubilder.
 */
class ImageService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = extension_loaded('imagick')
            ? ImageManager::imagick(strip: true)
            : ImageManager::gd(strip: true);
    }

    public function store(UploadedFile $file, string $field = 'file'): Media
    {
        $config = config('leonida.images');
        $fail = fn (string $message) => throw ValidationException::withMessages([$field => $message]);

        if (! $file->isValid()) {
            $fail('Der Upload ist fehlgeschlagen.');
        }
        if ($file->getSize() > $config['max_mb'] * 1024 * 1024) {
            $fail("Das Bild ist größer als {$config['max_mb']} MB.");
        }
        $info = @getimagesize($file->getRealPath());
        $mime = $info['mime'] ?? (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! $info || ! in_array($mime, $config['allowed_mimes'], true)) {
            $fail('Erlaubt sind nur JPEG-, PNG- und WebP-Bilder.');
        }
        if ($config['max_pixels'] < $info[0] * $info[1]) {
            $fail('Das Bild hat zu viele Pixel.');
        }

        try {
            $image = $this->manager->read($file->getRealPath())->orient();
        } catch (Throwable) {
            $fail('Das Bild konnte nicht gelesen werden.');
        }

        [$id, $dir, $root] = $this->newLocation();

        $main = $image->scaleDown($config['max_edge'], $config['max_edge'])->toWebp($config['quality']);
        $main->save("$root/$dir/$id.webp");
        $width = $image->width();
        $height = $image->height();
        $image->scaleDown($config['thumb_edge'], $config['thumb_edge'])->toWebp($config['quality'] - 4)->save("$root/$dir/{$id}_t.webp");

        return Media::query()->create([
            'id' => $id,
            'path' => "$dir/$id.webp",
            'thumb_path' => "$dir/{$id}_t.webp",
            'mime' => 'image/webp',
            'width' => $width,
            'height' => $height,
            'bytes' => filesize("$root/$dir/$id.webp"),
            'sha256' => hash_file('sha256', "$root/$dir/$id.webp"),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * Speichert ein kurzes Video (nur für Hinweis-Schritte) unverändert, zusammen mit einem
     * Vorschaubild, das der Browser aus dem Video erzeugt hat. Auf dem Server gibt es kein ffmpeg,
     * deshalb sind nur Formate erlaubt, die alle Browser abspielen: MP4 mit H.264/AV1/VP9 und WebM.
     * Bei MP4 werden Codec und Länge aus dem Datei-Kopf gelesen; bei WebM gilt die Länge aus dem Browser.
     */
    public function storeVideo(UploadedFile $file, UploadedFile $poster, ?float $clientDuration): Media
    {
        $config = config('leonida.videos');
        $fail = fn (string $message, string $field = 'file') => throw ValidationException::withMessages([$field => $message]);

        if (! $file->isValid()) {
            $fail('Der Upload ist fehlgeschlagen.');
        }
        if ($file->getSize() > $config['max_mb'] * 1024 * 1024) {
            $fail("Das Video ist größer als {$config['max_mb']} MB. Bitte kürzen oder stärker komprimieren.");
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $unsupported = 'Dieses Videoformat spielen nicht alle Browser ab. Bitte als MP4 (H.264) oder WebM speichern – '
            .'am iPhone z. B. unter Einstellungen → Kamera → Formate „Maximale Kompatibilität“ wählen.';
        $duration = $clientDuration;
        if ($mime === 'video/mp4') {
            $info = Mp4Info::read($file->getRealPath());
            if ($info === null) {
                $fail('Das Video konnte nicht gelesen werden.');
            }
            if ($info['brand'] === 'qt  ' || ! array_intersect($info['codecs'], ['avc1', 'avc3', 'av01', 'vp09'])
                || array_intersect($info['codecs'], ['hvc1', 'hev1'])) {
                $fail($unsupported);
            }
            $duration = $info['duration'] ?? $clientDuration;
            $ext = 'mp4';
        } elseif ($mime === 'video/webm') {
            $ext = 'webm';
        } else {
            $fail($unsupported);
        }
        if ($duration !== null && $duration > $config['max_seconds']) {
            $fail("Das Video ist länger als {$config['max_seconds']} Sekunden.");
        }

        $posterInfo = @getimagesize($poster->getRealPath());
        if (! $poster->isValid() || ! $posterInfo || ! in_array($posterInfo['mime'], config('leonida.images.allowed_mimes'), true)) {
            $fail('Das Vorschaubild ist ungültig.', 'poster');
        }
        try {
            $image = $this->manager->read($poster->getRealPath());
        } catch (Throwable) {
            $fail('Das Vorschaubild konnte nicht gelesen werden.', 'poster');
        }

        [$id, $dir, $root] = $this->newLocation();
        $quality = config('leonida.images.quality');
        $image->scaleDown($config['poster_edge'], $config['poster_edge'])->toWebp($quality)->save("$root/$dir/{$id}_p.webp");
        $width = $image->width();
        $height = $image->height();
        $image->scaleDown(config('leonida.images.thumb_edge'), config('leonida.images.thumb_edge'))->toWebp($quality - 4)->save("$root/$dir/{$id}_t.webp");
        $file->move("$root/$dir", "$id.$ext");

        return Media::query()->create([
            'id' => $id,
            'kind' => 'video',
            'path' => "$dir/$id.$ext",
            'thumb_path' => "$dir/{$id}_t.webp",
            'poster_path' => "$dir/{$id}_p.webp",
            'mime' => $mime,
            'width' => $width,
            'height' => $height,
            'bytes' => filesize("$root/$dir/$id.$ext"),
            'sha256' => hash_file('sha256', "$root/$dir/$id.$ext"),
            'duration' => $duration !== null ? round($duration, 1) : null,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'created_by' => Auth::id(),
        ]);
    }

    /** Neue ID und Ablageordner (zwei Ebenen nach den ersten Zeichen der ID) */
    private function newLocation(): array
    {
        $id = (string) Str::uuid();
        $dir = substr($id, 0, 2).'/'.substr($id, 2, 2);
        $root = rtrim(config('leonida.upload_dir'), '/');
        if (! is_dir("$root/$dir") && ! mkdir("$root/$dir", 0755, true) && ! is_dir("$root/$dir")) {
            throw new \RuntimeException("Upload-Verzeichnis $root/$dir kann nicht angelegt werden");
        }

        return [$id, $dir, $root];
    }

    /** Löscht Datensatz und Dateien, wenn das Bild nirgends mehr verwendet wird. */
    public function deleteIfUnused(?string $mediaId): void
    {
        if (! $mediaId) {
            return;
        }
        $media = Media::query()->find($mediaId);
        if (! $media) {
            return;
        }
        $used = \DB::table('pin_images')->where('media_id', $mediaId)->exists()
            || \DB::table('pin_steps')->where('media_id', $mediaId)->exists()
            || \DB::table('weapons')->where('image_media_id', $mediaId)->exists()
            || \DB::table('vehicles')->where('image_media_id', $mediaId)->exists();
        if ($used) {
            return;
        }
        $root = rtrim(config('leonida.upload_dir'), '/');
        @unlink("$root/{$media->path}");
        @unlink("$root/{$media->thumb_path}");
        if ($media->poster_path) {
            @unlink("$root/{$media->poster_path}");
        }
        $media->delete();
    }
}
