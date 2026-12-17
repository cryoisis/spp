<?php

namespace App\Services;

use App\Enums\AksiLog;
use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\DetailTransaksiPembayaran;
use App\Models\LogAktivitasPembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat transaksi penerimaan dan mengalokasikannya ke tagihan.
 */
final class PembayaranService
{
    public function __construct(private NotifikasiService $notifikasi) {}

    /**
     * @param  array<int, int|string>  $tagihanIds
     */
    public function catat(
        Santri $santri,
        array $tagihanIds,
        CarbonInterface|string $tanggalPembayaran,
        MetodePembayaran $metode,
        User $petugas,
    ): TransaksiPembayaran {
        $ids = collect($tagihanIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages([
                'tagihan_ids' => 'Pilih minimal satu tagihan yang dibayar.',
            ]);
        }

        $tanggal = $tanggalPembayaran instanceof CarbonInterface
            ? CarbonImmutable::instance($tanggalPembayaran)
            : CarbonImmutable::parse($tanggalPembayaran);

        return DB::transaction(function () use ($santri, $ids, $tanggal, $metode, $petugas) {
            $tagihans = Tagihan::query()
                ->whereIn('id', $ids)
                ->where('santri_id', $santri->id)
                ->lockForUpdate()
                ->get();

            if ($tagihans->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'tagihan_ids' => 'Terdapat tagihan yang tidak valid untuk santri ini.',
                ]);
            }

            $periode = $tagihans
                ->map(fn (Tagihan $tagihan) => $tagihan->tahun_ajaran.'|'.$tagihan->semester)
                ->unique();

            if ($periode->count() !== 1) {
                throw ValidationException::withMessages([
                    'tagihan_ids' => 'Satu transaksi hanya boleh melunasi tagihan dalam satu semester.',
                ]);
            }

            $sudahDialokasikan = DetailTransaksiPembayaran::query()
                ->whereIn('tagihan_id', $ids)
                ->whereHas('transaksi', fn ($query) => $query
                    ->where('status', StatusTransaksi::Aktif->value))
                ->exists();

            if ($sudahDialokasikan) {
                throw ValidationException::withMessages([
                    'tagihan_ids' => 'Salah satu tagihan sudah memiliki pembayaran aktif.',
                ]);
            }

            $total = (int) $tagihans->sum('nominal');

            $transaksi = TransaksiPembayaran::create([
                'nomor_transaksi' => 'TMP-'.Str::uuid(),
                'santri_id' => $santri->id,
                'tanggal_pembayaran' => $tanggal->toDateString(),
                'metode' => $metode,
                'total' => $total,
                'dicatat_oleh' => $petugas->id,
                'status' => StatusTransaksi::Aktif,
                'dicatat_pada' => now(),
            ]);

            $transaksi->update([
                'nomor_transaksi' => sprintf('SPP/%s/%06d', $tanggal->format('Y'), $transaksi->id),
            ]);

            $rincian = [];

            foreach ($tagihans as $tagihan) {
                DetailTransaksiPembayaran::create([
                    'transaksi_id' => $transaksi->id,
                    'tagihan_id' => $tagihan->id,
                    'nominal' => $tagihan->nominal,
                ]);

                $rincian[] = Semester::namaBulan($tagihan->bulan).' '.$tagihan->tahun;
            }

            LogAktivitasPembayaran::create([
                'transaksi_id' => $transaksi->id,
                'aksi' => AksiLog::Dicatat,
                'user_id' => $petugas->id,
                'keterangan' => 'Pembayaran dicatat untuk tagihan: '.implode(', ', $rincian).'.',
            ]);

            $transaksi->load(['santri', 'details.tagihan', 'dicatatOleh', 'dokumens', 'logs.user']);
            $this->notifikasi->pembayaranDicatat($transaksi);

            return $transaksi;
        });
    }
}
