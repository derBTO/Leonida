<?php

namespace App\Models;

use App\Support\YouTube;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Schritt eines Hinweises: Text und/oder Bild, Video oder YouTube-Link, in fester Reihenfolge. */
class PinStep extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function pin(): BelongsTo
    {
        return $this->belongsTo(Pin::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'image' => $this->media?->toApi(),
            'youtube' => $this->youtube_id ? ['id' => $this->youtube_id, 'start' => $this->youtube_start, 'url' => YouTube::url($this->youtube_id, $this->youtube_start)] : null,
        ];
    }
}
