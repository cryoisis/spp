<?php

namespace App\Services;

use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TarifSpp;
use Carbon\CarbonImmutable;

/**
 * Membuat tagihan yang belum ada secara idempoten sesuai tanggal masuk santri.
 */
final class SinkronTagihanService
{
    public function __construct(private NotifikasiService $notifikasi) {}

    /**
     * @return int Jumlah tagihan yang baru dibuat.
     */
    public function semua(): int
    {
        $dibuat = 0;
        $santriAktif = Santri::query()->where('aktif', true);

        $santriAktif->chunkById(100, function ($santriList) use (&$dibuat) {
            foreach ($santriList as $santri) {
                $dibuat += $this->untukSantri($santri);
            }
        });

        return $dibuat;
    }

    /**
     * @return int Jumlah tagihan yang baru dibuat.
     */
    public function untukTarif(TarifSpp $tarif): int
    {
        $dibuat = 0;
        $bulanList = Semester::bulan($tarif->tahun_ajaran, $tarif->semester);
        $rincian = Semester::rincianNominal($tarif->nominal_semester);
        $periodeLabel = Semester::labelPeriode($tarif->tahun_ajaran, $tarif->semester);

        Santri::query()
            ->where('aktif', true)
            ->chunkById(100, function ($santriList) use ($tarif, $bulanList, $rincian, $periodeLabel, &$dibuat) {
                foreach ($santriList as $santri) {
                    $jumlah = $this->sinkronSantri($santri, $tarif, $bulanList, $rincian);
                    $dibuat += $jumlah;
                    $this->notifikasi->tagihanDiterbitkan($santri, $jumlah, $periodeLabel);
                }
            });

        return $dibuat;
    }

    /**
     * @return int Jumlah tagihan yang baru dibuat.
     */
    public function untukSantri(Santri $santri): int
    {
        if (! $santri->aktif) {
            return 0;
        }

        $dibuat = 0;

        TarifSpp::query()->each(function (TarifSpp $tarif) use ($santri, &$dibuat) {
            $bulanList = Semester::bulan($tarif->tahun_ajaran, $tarif->semester);
            $rincian = Semester::rincianNominal($tarif->nominal_semester);
            $jumlah = $this->sinkronSantri($santri, $tarif, $bulanList, $rincian);
            $dibuat += $jumlah;
            $this->notifikasi->tagihanDiterbitkan($santri, $jumlah, Semester::labelPeriode($tarif->tahun_ajaran, $tarif->semester));
        });

        return $dibuat;
    }

    /**
     * @param  array<int, array{bulan: int, tahun: int, jatuh_tempo: CarbonImmutable}>  $bulanList
     * @param  array<int, int>  $rincian
     */
    private function sinkronSantri(Santri $santri, TarifSpp $tarif, array $bulanList, array $rincian): int
    {
        $bulanMasuk = $santri->tanggal_masuk->format('Y-m');
        $dibuat = 0;

        foreach ($bulanList as $urutan => $item) {
            $bulanTagihan = sprintf('%04d-%02d', $item['tahun'], $item['bulan']);

            // Santri hanya ditagih sejak bulan masuk sampai akhir semester.
            if ($bulanMasuk > $bulanTagihan) {
                continue;
            }

            $tagihan = Tagihan::query()->firstOrCreate(
                [
                    'santri_id' => $santri->id,
                    'bulan' => $item['bulan'],
                    'tahun' => $item['tahun'],
                ],
                [
                    'tahun_ajaran' => $tarif->tahun_ajaran,
                    'semester' => $tarif->semester,
                    'nominal' => $rincian[$urutan],
                    'jatuh_tempo' => $item['jatuh_tempo']->toDateString(),
                    'diterbitkan_pada' => now()->toDateString(),
                ],
            );

            if ($tagihan->wasRecentlyCreated) {
                $dibuat++;
            }
        }

        return $dibuat;
    }
}
