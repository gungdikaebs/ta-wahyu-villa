<?php

namespace Database\Factories;

use App\Models\VillaUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VillaUnit> */
class VillaUnitFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(3, 65535);

        return [
            'number' => $number,
            'name' => "Kamar {$number}",
            'nightly_rate' => 1200000,
        ];
    }
}
