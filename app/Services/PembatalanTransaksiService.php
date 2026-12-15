<?php

namespace App\Services;

use App\Enums\AksiLog;
use App\Enums\StatusTransaksi;
use App\Models\LogAktivitasPembayaran;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan transaksi tanpa menghapus data dan melepas alokasi aktif.
 */
final class PembatalanTransaksiService
{
    public function batalkan(TransaksiPembayaran $transaksi, string $alasan, User $user): TransaksiPembayaran
    {
        return DB::transaction(function () use ($transaksi, $alasan, $user) {
            $terkunci = TransaksiPembayaran::query()
                ->whereKey($transaksi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status === StatusTransaksi::Dibatalkan) {
                throw ValidationException::withMessages([
                    'alasan' => 'Transaksi ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $terkunci->update([
                'status' => StatusTransaksi::Dibatalkan,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_pada' => now(),
                'alasan_pembatalan' => $alasan,
            ]);

            LogAktivitasPembayaran::create([
                'transaksi_id' => $terkunci->id,
                'aksi' => AksiLog::Dibatalkan,
                'user_id' => $user->id,
                'keterangan' => 'Transaksi dibatalkan. Alasan: '.$alasan,
            ]);

            return $terkunci->refresh();
        });
    }
}
