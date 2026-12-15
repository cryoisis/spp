<?php

namespace App\Services;

use App\Enums\AksiLog;
use App\Enums\JenisDokumen;
use App\Enums\StatusTransaksi;
use App\Models\DokumenPembayaran;
use App\Models\LogAktivitasPembayaran;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Validasi penyimpanan dokumen privat, versi dokumen, dan metadata.
 */
final class DokumenPembayaranService
{
    public function unggah(
        TransaksiPembayaran $transaksi,
        UploadedFile $berkas,
        JenisDokumen $jenis,
        User $user,
    ): DokumenPembayaran {
        if ($transaksi->status === StatusTransaksi::Dibatalkan) {
            throw ValidationException::withMessages([
                'berkas' => 'Dokumen tidak dapat diunggah pada transaksi yang sudah dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($transaksi, $berkas, $jenis, $user) {
            $versi = (int) DokumenPembayaran::query()
                ->where('transaksi_id', $transaksi->id)
                ->where('jenis', $jenis->value)
                ->max('versi') + 1;

            $path = $berkas->store('dokumen-transaksi/'.$transaksi->id, 'local');

            if ($path === false) {
                throw ValidationException::withMessages([
                    'berkas' => 'Dokumen gagal disimpan. Silakan coba lagi.',
                ]);
            }

            $dokumen = DokumenPembayaran::create([
                'transaksi_id' => $transaksi->id,
                'jenis' => $jenis,
                'path' => $path,
                'nama_asli' => $berkas->getClientOriginalName(),
                'mime_type' => $berkas->getMimeType() ?: 'application/octet-stream',
                'ukuran' => $berkas->getSize(),
                'diunggah_oleh' => $user->id,
                'versi' => $versi,
            ]);

            LogAktivitasPembayaran::create([
                'transaksi_id' => $transaksi->id,
                'aksi' => $versi === 1 ? AksiLog::DokumenDiunggah : AksiLog::DokumenDiperbarui,
                'user_id' => $user->id,
                'keterangan' => $jenis->label().' versi '.$versi.' diunggah.',
            ]);

            return $dokumen;
        });
    }

    public function adaBerkas(DokumenPembayaran $dokumen): bool
    {
        return Storage::disk('local')->exists($dokumen->path);
    }
}
