<?php

namespace Database\Factories;

use App\Models\Santri;
use App\Models\Tagihan;
use App\Services\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tagihan>
 */
class TagihanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periode = Semester::periodeAktif();

        return [
            'santri_id' => Santri::factory(),
            'tahun_ajaran' => $periode['tahun_ajaran'],
            'semester' => $periode['semester'],
            'bulan' => 7,
            'tahun' => (int) explode('/', $periode['tahun_ajaran'])[0],
            'nominal' => 150000,
            'jatuh_tempo' => now()->startOfMonth()->addDays(9)->toDateString(),
        ];
    }
}
