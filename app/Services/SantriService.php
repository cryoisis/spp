<?php

namespace App\Services;

use App\Enums\JenisHubungan;
use App\Enums\JenisIdentifier;
use App\Enums\Role;
use App\Models\LoginIdentifier;
use App\Models\Santri;
use App\Models\User;
use App\Models\UserSantri;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CRUD terbatas santri, aktivasi/nonaktif, serta pengelolaan akun dan relasi wali.
 */
final class SantriService
{
    public function __construct(private SinkronTagihanService $sinkronTagihan) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data): Santri
    {
        return DB::transaction(function () use ($data) {
            $santri = Santri::create([
                'nama' => $data['nama'],
                'nis' => $data['nis'],
                'kelas' => $data['kelas'],
                'tanggal_masuk' => $data['tanggal_masuk'],
                'aktif' => (bool) ($data['aktif'] ?? true),
            ]);

            $this->pastikanAkunSantri($santri, $data['password_portal'] ?? null);

            if (! empty($data['nik_wali'])) {
                $this->hubungkanWali(
                    $santri,
                    (string) $data['nik_wali'],
                    $data['nama_wali'] ?? null,
                    $data['password_wali'] ?? null,
                );
            }

            $this->sinkronTagihan->untukSantri($santri);

            return $santri;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Santri $santri, array $data): Santri
    {
        return DB::transaction(function () use ($santri, $data) {
            $santri->fill([
                'nama' => $data['nama'],
                'kelas' => $data['kelas'],
                'tanggal_masuk' => $data['tanggal_masuk'],
                'aktif' => (bool) ($data['aktif'] ?? $santri->aktif),
            ]);

            $santri->save();

            if (! empty($data['nik_wali'])) {
                $this->hubungkanWali(
                    $santri,
                    (string) $data['nik_wali'],
                    $data['nama_wali'] ?? null,
                    $data['password_wali'] ?? null,
                );
            }

            if ($santri->aktif) {
                $this->sinkronTagihan->untukSantri($santri);
            }

            return $santri->refresh();
        });
    }

    public function ubahStatus(Santri $santri, bool $aktif): Santri
    {
        return DB::transaction(function () use ($santri, $aktif) {
            $santri->update(['aktif' => $aktif]);

            if ($aktif) {
                $this->sinkronTagihan->untukSantri($santri);
            }

            return $santri->refresh();
        });
    }

    /**
     * Membuat akun portal NIS untuk santri yang belum punya.
     */
    public function pastikanAkunSantri(Santri $santri, ?string $password = null): User
    {
        $identifier = LoginIdentifier::query()
            ->where('identifier', $santri->nis)
            ->first();

        if ($identifier !== null) {
            $pemilik = $identifier->user;

            if ($pemilik === null || ! $pemilik->santri()->whereKey($santri->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'nis' => 'NIS ini sudah dipakai oleh akun lain.',
                ]);
            }

            return $pemilik;
        }

        $user = User::create([
            'name' => $santri->nama,
            'role' => Role::SantriWali,
            'aktif' => true,
            'password' => $password ?: $santri->nis,
        ]);

        LoginIdentifier::create([
            'user_id' => $user->id,
            'identifier' => $santri->nis,
            'jenis' => JenisIdentifier::Nis,
        ]);

        UserSantri::create([
            'user_id' => $user->id,
            'santri_id' => $santri->id,
            'jenis_hubungan' => JenisHubungan::Santri,
        ]);

        return $user;
    }

    /**
     * Menghubungkan akun wali melalui NIK. Akun wali yang sudah ada dapat
     * dipakai untuk memantau beberapa santri.
     */
    public function hubungkanWali(
        Santri $santri,
        string $nik,
        ?string $namaWali = null,
        ?string $password = null,
    ): User {
        $identifier = LoginIdentifier::query()->where('identifier', $nik)->first();
        $user = $identifier?->user;

        if ($user !== null && ! $user->isSantriWali()) {
            throw ValidationException::withMessages([
                'nik_wali' => 'NIK ini sudah terdaftar sebagai akun staf.',
            ]);
        }

        if ($user === null) {
            $user = User::create([
                'name' => $namaWali ?: 'Wali '.$santri->nama,
                'role' => Role::SantriWali,
                'aktif' => true,
                'password' => $password ?: $nik,
            ]);

            LoginIdentifier::create([
                'user_id' => $user->id,
                'identifier' => $nik,
                'jenis' => JenisIdentifier::Nik,
            ]);
        }

        UserSantri::query()->firstOrCreate(
            ['user_id' => $user->id, 'santri_id' => $santri->id],
            ['jenis_hubungan' => JenisHubungan::Wali],
        );

        return $user;
    }

    public function ubahStatusAkun(User $user, bool $aktif): User
    {
        $user->update(['aktif' => $aktif]);

        return $user->refresh();
    }
}
