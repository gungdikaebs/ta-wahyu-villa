<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name_id', 'name_en', 'description_id', 'description_en', 'distance_m', 'position', 'is_visible'])]
class Destination extends Model
{
    protected function casts(): array
    {
        return ['distance_m' => 'integer', 'is_visible' => 'boolean'];
    }

    public static function published(): Builder
    {
        return static::query()->where('is_visible', true)->orderBy('position')->orderBy('id');
    }

    public function photoUrl(): string
    {
        return str_starts_with($this->photo_path, 'images/')
            ? asset($this->photo_path)
            : Storage::disk('public')->url($this->photo_path);
    }

    public function distanceLabel(): ?string
    {
        if ($this->distance_m === null) {
            return null;
        }

        $distance = $this->distance_m < 1000
            ? $this->distance_m.' m'
            : str_replace('.', app()->getLocale() === 'id' ? ',' : '.', (string) ($this->distance_m / 1000)).' km';

        return __(':distance dari villa', ['distance' => $distance]);
    }
}
