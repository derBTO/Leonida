<?php

namespace Tests\Feature;

use App\Models\Pin;
use App\Support\YouTube;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** YouTube-Links in Hinweis-Schritten (v1.15.1) */
class YouTubeStepTest extends TestCase
{
    public function test_link_forms_are_recognised(): void
    {
        $id = 'dQw4w9WgXcQ';
        foreach ([
            "https://www.youtube.com/watch?v=$id" => null,
            "https://youtube.com/watch?v=$id&t=90" => 90,
            "https://youtu.be/$id?t=1m30s" => 90,
            "youtu.be/$id?si=abc" => null,
            "https://www.youtube.com/shorts/$id" => null,
            "https://m.youtube.com/watch?feature=share&v=$id&start=12" => 12,
            "https://www.youtube-nocookie.com/embed/$id" => null,
            "https://www.youtube.com/live/$id?t=1h0m5s" => 3605,
            $id => null,
        ] as $url => $start) {
            $this->assertSame(['id' => $id, 'start' => $start], YouTube::parse($url), $url);
        }
        foreach (['https://vimeo.com/123', 'https://youtube.com/watch?v=kurz', 'javascript:alert(1)', 'https://evil.com/watch?v=dQw4w9WgXcQ', ''] as $bad) {
            $this->assertNull(YouTube::parse($bad), $bad);
        }
    }

    public function test_step_with_youtube_link(): void
    {
        $this->actingAs($this->editor());
        $id = $this->postJson('/api/pins', ['title' => 'Mit YouTube', 'kind' => 'hint', 'x' => 0, 'y' => 0, 'steps' => [
            ['youtube' => 'https://youtu.be/dQw4w9WgXcQ?t=42'],
        ]])->assertCreated()->json('pin.id');
        $this->assertSame(['id' => 'dQw4w9WgXcQ', 'start' => 42, 'url' => 'https://youtu.be/dQw4w9WgXcQ?t=42'], $this->getJson("/api/pins/$id")->json('pin.steps.0.youtube'));

        $this->putJson("/api/pins/$id", ['title' => 'Mit YouTube', 'kind' => 'hint', 'x' => 0, 'y' => 0, 'steps' => [['youtube' => 'https://vimeo.com/1']]])
            ->assertStatus(422)->assertJsonValidationErrors('steps.0.youtube');
        $media = $this->post('/api/media', ['file' => $this->jpeg()], ['Accept' => 'application/json'])->json('media.id');
        $this->putJson("/api/pins/$id", ['title' => 'Mit YouTube', 'kind' => 'hint', 'x' => 0, 'y' => 0, 'steps' => [['youtube' => 'dQw4w9WgXcQ', 'media_id' => $media]]])
            ->assertStatus(422)->assertJsonValidationErrors(['steps.0.youtube' => 'Ein Schritt hat entweder ein Bild/Video oder einen YouTube-Link.']);
    }

    public function test_export_import_keeps_youtube(): void
    {
        $this->actingAs($this->admin());
        $this->postJson('/api/pins', ['title' => 'Mit YouTube', 'kind' => 'hint', 'x' => 0, 'y' => 0, 'steps' => [['youtube' => 'https://youtu.be/dQw4w9WgXcQ?t=7']]])->assertCreated();
        $response = $this->get('/api/admin/export')->assertOk();
        $zip = tempnam(sys_get_temp_dir(), 'exp').'.zip';
        copy($response->baseResponse->getFile()->getPathname(), $zip);
        Pin::query()->delete();
        $this->post('/api/admin/import', ['file' => new UploadedFile($zip, 'export.zip', 'application/zip', null, true), 'mode' => 'replace'], ['Accept' => 'application/json'])->assertOk();
        $pin = $this->getJson('/api/pins')->json('pins.0.id');
        $this->assertSame(7, $this->getJson("/api/pins/$pin")->json('pin.steps.0.youtube.start'));
    }

    public function test_csp_allows_only_nocookie_frames(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('frame-src https://www.youtube-nocookie.com', $csp);
    }
}
