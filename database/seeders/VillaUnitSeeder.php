<?php

namespace Database\Seeders;

use App\Models\VillaUnit;
use Illuminate\Database\Seeder;

class VillaUnitSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([1, 2] as $number) {
            VillaUnit::query()->firstOrCreate(
                ['number' => $number],
                ['name' => "Kamar {$number}"],
            );
        }
    }
}
