<?php

namespace Database\Factories;

use App\Models\Desa;
use App\Models\Rt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rt>
 */
class RtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'desa_id' => Desa::factory(),
            'nama' => sprintf('RT %02d / RW %02d', fake()->numberBetween(1, 20), fake()->unique()->numberBetween(1, 99)),
        ];
    }
}
