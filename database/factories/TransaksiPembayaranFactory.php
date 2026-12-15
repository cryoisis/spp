<?php

namespace Database\Factories;

use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Santri;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TransaksiPembayaran>
 */
class TransaksiPembayaranFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor_transaksi' => 'SPP/TEST/'.Str::upper(Str::random(8)),
            'santri_id' => Santri::factory(),
            'tanggal_pembayaran' => now()->toDateString(),
            'metode' => MetodePembayaran::Tunai,
            'total' => 150000,
            'dicatat_oleh' => User::factory(),
            'status' => StatusTransaksi::Aktif,
            'dicatat_pada' => now(),
        ];
    }
}
