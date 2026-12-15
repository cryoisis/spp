<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Hanya menyiapkan akun staf awal. Data santri, tarif, dan transaksi
     * dikelola melalui aplikasi agar basis data produksi tetap bersih.
     */
    public function run(): void
    {
        $this->akunStaf('Bendahara MIC', 'bendahara', Role::Bendahara);
        $this->akunStaf('Pimpinan MIC', 'pimpinan', Role::Pimpinan);
    }

    private function akunStaf(string $nama, string $username, Role $role): void
    {
        User::query()->firstOrCreate(
            ['username' => $username],
            [
                'name' => $nama,
                'email' => null,
                'password' => 'password',
                'role' => $role,
                'aktif' => true,
            ],
        );
    }
}
