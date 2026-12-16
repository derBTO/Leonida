<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use HasUuids;

    protected $table = 'media';

    protected $guarded = [];

    public function url(): string
    {
        return config('leonida.media_url').'/'.$this->path;
    }

    public function thumbUrl(): string
    {
        return config('leonida.media_url').'/'.$this->thumb_path;
    }

    public function isVideo(): bool
    {
        return $this->kind === 'video';
    }

    public function toApi(): array
    {
        $data = [
            'id' => $this->id,
            'url' => $this->url(),
            'thumb_url' => $this->thumbUrl(),
            'width' => $this->width,
            'height' => $this->height,
        ];
        if ($this->isVideo()) {
            $data['kind'] = 'video';
            $data['poster_url'] = $this->poster_path ? config('leonida.media_url').'/'.$this->poster_path : $this->thumbUrl();
            $data['duration'] = $this->duration !== null ? (float) $this->duration : null;
        }

        return $data;
    }
}
