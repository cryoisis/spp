<?php

namespace App\Services;

use App\Enums\StatusTransaksi;
use App\Models\DetailTransaksiPembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use Illuminate\Support\Collection;

/**
 * Ringkasan dan matriks status untuk Bendahara/Pimpinan.
 */
final class RekapSemesterService
{
    /**
     * @return array<string, int>
     */
    public function ringkasan(string $tahunAjaran, string $semester): array
    {
        $dasar = Tagihan::query()
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester);

        $jumlahTagihan = (clone $dasar)->count();
        $totalTagihan = (int) (clone $dasar)->sum('nominal');

        $jumlahLunas = (clone $dasar)
            ->whereHas('details.transaksi', fn ($query) => $query
                ->where('status', StatusTransaksi::Aktif->value))
            ->count();

        $belumBayar = (clone $dasar)
            ->whereDoesntHave('details.transaksi', fn ($query) => $query
                ->where('status', StatusTransaksi::Aktif->value));

        $jumlahBelum = (clone $belumBayar)->count();

        $jumlahTerlewat = (clone $belumBayar)
            ->whereDate('jatuh_tempo', '<', today()->toDateString())
            ->count();

        $totalDiterima = (int) DetailTransaksiPembayaran::query()
            ->whereHas('transaksi', fn ($query) => $query
                ->where('status', StatusTransaksi::Aktif->value))
            ->whereHas('tagihan', fn ($query) => $query
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('semester', $semester))
            ->sum('nominal');

        $transaksiPeriode = TransaksiPembayaran::query()
            ->where('status', StatusTransaksi::Aktif->value)
            ->whereHas('details.tagihan', fn ($query) => $query
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('semester', $semester))
            ->with('dokumens')
            ->get();

        $menungguDokumen = $transaksiPeriode
            ->filter(fn (TransaksiPembayaran $transaksi) => $transaksi->menungguDokumen())
            ->count();

        return [
            'jumlah_tagihan' => $jumlahTagihan,
            'total_tagihan' => $totalTagihan,
            'jumlah_lunas' => $jumlahLunas,
            'jumlah_belum' => $jumlahBelum,
            'jumlah_terlewat' => $jumlahTerlewat,
            'total_diterima' => $totalDiterima,
            'jumlah_transaksi' => $transaksiPeriode->count(),
            'transaksi_menunggu_dokumen' => $menungguDokumen,
        ];
    }

    /**
     * @return array<int, array{bulan: int, tahun: int, label: string, total: int, diterima: int, jumlah: int, lunas: int}>
     */
    public function ringkasanBulanan(string $tahunAjaran, string $semester): array
    {
        $tagihans = Tagihan::query()
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->with('alokasiAktif')
            ->get()
            ->groupBy('bulan');

        $hasil = [];

        foreach (Semester::bulan($tahunAjaran, $semester) as $item) {
            $group = $tagihans->get($item['bulan'], collect());
            $groupLunas = $group->filter(fn (Tagihan $tagihan) => $tagihan->sudahLunas());

            $hasil[] = [
                'bulan' => $item['bulan'],
                'tahun' => $item['tahun'],
                'label' => Semester::namaBulan($item['bulan']),
                'total' => (int) $group->sum('nominal'),
                'diterima' => (int) $groupLunas->sum('nominal'),
                'jumlah' => $group->count(),
                'lunas' => $groupLunas->count(),
            ];
        }

        return $hasil;
    }

    /**
     * @return Collection<int, array{santri: Santri, total: int, dibayar: int, sisa: int, lunas: int, belum: int, terlewat: int}>
     */
    public function rekapPerSantri(string $tahunAjaran, string $semester): Collection
    {
        return Santri::query()
            ->whereHas('tagihans', fn ($query) => $query
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('semester', $semester))
            ->with([
                'tagihans' => fn ($query) => $query
                    ->where('tahun_ajaran', $tahunAjaran)
                    ->where('semester', $semester)
                    ->with('alokasiAktif')
                    ->orderBy('tahun')
                    ->orderBy('bulan'),
            ])
            ->orderBy('nama')
            ->get()
            ->map(function (Santri $santri) {
                $total = (int) $santri->tagihans->sum('nominal');
                $dibayar = (int) $santri->tagihans
                    ->filter(fn (Tagihan $tagihan) => $tagihan->sudahLunas())
                    ->sum('nominal');

                return [
                    'santri' => $santri,
                    'total' => $total,
                    'dibayar' => $dibayar,
                    'sisa' => $total - $dibayar,
                    'lunas' => $santri->tagihans->filter(fn (Tagihan $tagihan) => $tagihan->statusTampilan() === Tagihan::STATUS_LUNAS)->count(),
                    'belum' => $santri->tagihans->filter(fn (Tagihan $tagihan) => $tagihan->statusTampilan() === Tagihan::STATUS_BELUM_BAYAR)->count(),
                    'terlewat' => $santri->tagihans->filter(fn (Tagihan $tagihan) => $tagihan->statusTampilan() === Tagihan::STATUS_TERLEWATKAN)->count(),
                ];
            });
    }
}
