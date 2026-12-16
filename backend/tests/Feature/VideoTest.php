<?php

namespace Tests\Feature;

use App\Models\Pin;
use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Kurze Videos in Hinweis-Schritten (v1.15.0) */
class VideoTest extends TestCase
{
    private function video(string $name, string $mime = 'video/mp4'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'vid');
        copy(__DIR__.'/../fixtures/'.$name, $path);

        return new UploadedFile($path, $name, $mime, null, true);
    }

    private function upload(UploadedFile $file, array $extra = [])
    {
        return $this->post('/api/media/video', $extra + ['file' => $file, 'poster' => $this->jpeg(1920, 1080), 'duration' => 2], ['Accept' => 'application/json']);
    }

    public function test_h264_mp4_is_stored_with_poster_and_duration_and_used_in_a_step(): void
    {
        $this->actingAs($this->editor());
        $media = $this->upload($this->video('clip-h264.mp4'), ['duration' => 99])->assertCreated()->json('media');
        $this->assertSame('video', $media['kind']);
        $this->assertEquals(2, $media['duration'], 'Länge aus dem MP4-Kopf, nicht aus dem Browser');
        $this->assertStringEndsWith('.mp4', $media['url']);
        $root = config('leonida.upload_dir');
        $this->assertSame(1280, getimagesize($root.'/'.substr($media['poster_url'], 7))[0]);
        $this->assertSame(400, getimagesize($root.'/'.substr($media['thumb_url'], 7))[0]);

        $hint = $this->postJson('/api/pins', ['title' => 'Mit Video', 'kind' => 'hint', 'x' => 0, 'y' => 0,
            'steps' => [['text' => 'Schaut euch das an', 'media_id' => $media['id']]]])->assertCreated()->json('pin.id');
        $step = $this->getJson("/api/pins/$hint")->json('pin.steps.0.image');
        $this->assertSame('video', $step['kind']);
        $this->assertSame($media['poster_url'], $step['poster_url']);

        // Schritt ohne Video speichern → Video samt Vorschaubildern wird gelöscht
        $this->putJson("/api/pins/$hint", ['title' => 'Mit Video', 'kind' => 'hint', 'x' => 0, 'y' => 0, 'steps' => [['text' => 'nur Text']]])->assertOk();
        foreach (['url', 'poster_url', 'thumb_url'] as $k) {
            $this->assertFileDoesNotExist($root.'/'.substr($media[$k], 7));
        }
    }

    public function test_webm_is_accepted(): void
    {
        $this->actingAs($this->editor());
        $media = $this->upload($this->video('clip.webm', 'video/webm'))->assertCreated()->json('media');
        $this->assertStringEndsWith('.webm', $media['url']);
        $this->assertEquals(2, $media['duration']);
    }

    public function test_hevc_quicktime_and_fake_videos_are_rejected(): void
    {
        $this->actingAs($this->editor());
        foreach (['clip-hevc.mp4', 'clip.mov'] as $name) {
            $this->upload($this->video($name))->assertStatus(422)->assertJsonPath('errors.file.0', fn ($m) => str_contains($m, 'MP4 (H.264)'));
        }
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, '<html><script>alert(1)</script></html>');
        $this->upload(new UploadedFile($path, 'video.mp4', 'video/mp4', null, true))->assertStatus(422);
    }

    public function test_export_import_keeps_video_and_poster(): void
    {
        $this->actingAs($this->admin());
        $media = $this->upload($this->video('clip-h264.mp4'))->assertCreated()->json('media');
        $this->postJson('/api/pins', ['title' => 'Mit Video', 'kind' => 'hint', 'x' => 0, 'y' => 0,
            'steps' => [['media_id' => $media['id']]]])->assertCreated();
        $response = $this->get('/api/admin/export')->assertOk();
        $zip = tempnam(sys_get_temp_dir(), 'exp').'.zip';
        copy($response->baseResponse->getFile()->getPathname(), $zip);

        // Dateien weg, dann aus dem Export wiederherstellen
        $root = config('leonida.upload_dir');
        Pin::query()->delete();
        app(ImageService::class)->deleteIfUnused($media['id']);
        $this->assertFileDoesNotExist($root.'/'.substr($media['url'], 7));

        $this->post('/api/admin/import', ['file' => new UploadedFile($zip, 'export.zip', 'application/zip', null, true), 'mode' => 'replace'], ['Accept' => 'application/json'])->assertOk();
        $pin = $this->getJson('/api/pins')->json('pins.0.id');
        $step = $this->getJson("/api/pins/$pin")->json('pin.steps.0.image');
        $this->assertSame('video', $step['kind']);
        $this->assertEquals(2, $step['duration']);
        foreach (['url', 'poster_url', 'thumb_url'] as $k) {
            $this->assertFileExists($root.'/'.substr($step[$k], 7));
        }
    }

    public function test_limits_and_guests(): void
    {
        $this->upload($this->video('clip-h264.mp4'))->assertStatus(401);
        $this->actingAs($this->editor());
        config(['leonida.videos.max_seconds' => 1]);
        $this->upload($this->video('clip-h264.mp4'))->assertStatus(422)->assertJsonPath('errors.file.0', 'Das Video ist länger als 1 Sekunden.');
        config(['leonida.videos.max_seconds' => 120]);
        $this->upload($this->video('clip-h264.mp4'), ['poster' => null])->assertStatus(422)->assertJsonValidationErrors('poster');
    }
}
