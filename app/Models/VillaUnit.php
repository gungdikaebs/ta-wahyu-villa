<?php

namespace App\Models;

use Database\Factories\VillaUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['number', 'name', 'description', 'facilities', 'capacity', 'nightly_rate'])]
class VillaUnit extends Model
{
    /** @use HasFactory<VillaUnitFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'capacity' => 'integer',
            'nightly_rate' => 'integer',
        ];
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path === null
            ? null
            : Storage::disk('public')->url($this->photo_path);
    }
}
