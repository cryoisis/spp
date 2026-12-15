<?php

namespace Database\Factories;

use App\Models\TarifSpp;
use App\Services\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TarifSpp>
 */
class TarifSppFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tahun_ajaran' => Semester::tahunAjaranAktif(),
            'semester' => Semester::semesterAktif(),
            'nominal_semester' => 900000,
        ];
    }
}
