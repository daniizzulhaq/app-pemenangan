<?php

namespace Database\Factories;

use App\Models\Anggota;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Anggota>
 */
class AnggotaFactory extends Factory
{
    public function definition(): array
    {
        return [
            // rt_id harus di atas: closure desa/kecamatan membaca nilainya.
            'rt_id' => Rt::factory(),
            'desa_id' => fn (array $attr) => Rt::find($attr['rt_id'])->desa_id,
            'kecamatan_id' => fn (array $attr) => Rt::with('desa')->find($attr['rt_id'])->desa->kecamatan_id,
            'nik' => '3315'.fake()->unique()->numerify('############'),
            'nama' => fake()->name(),
            'alamat' => fake()->streetAddress(),
            'no_hp' => '08'.fake()->numerify('##########'),
            'input_by' => User::factory(),
        ];
    }

    /** Set wilayah dari RT, sekaligus set kecamatan & desa. */
    public function inRt(Rt $rt): static
    {
        $rt->loadMissing('desa');

        return $this->state(fn () => [
            'rt_id' => $rt->id,
            'desa_id' => $rt->desa_id,
            'kecamatan_id' => $rt->desa->kecamatan_id,
        ]);
    }

    public function inputBy(User $user): static
    {
        return $this->state(fn () => ['input_by' => $user->id]);
    }
}
