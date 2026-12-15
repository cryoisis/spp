<?php

namespace App\Services;

use App\Support\XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor rekap .xlsx mengikuti filter aktif. Hanya dipanggil oleh Bendahara.
 */
final class ExportRekapService
{
    public function __construct(private RekapSemesterService $rekapSemester) {}

    public function unduh(string $tahunAjaran, string $semester): BinaryFileResponse
    {
        $ringkasan = $this->rekapSemester->ringkasan($tahunAjaran, $semester);
        $perSantri = $this->rekapSemester->rekapPerSantri($tahunAjaran, $semester);
        $periode = Semester::labelPeriode($tahunAjaran, $semester);

        $barisRingkasan = [
            ['Tahun Ajaran', $tahunAjaran],
            ['Semester', Semester::label($semester)],
            ['Jumlah Santri Ditagih', $perSantri->count()],
            ['Jumlah Tagihan', $ringkasan['jumlah_tagihan']],
            ['Total Nominal Tagihan', $ringkasan['total_tagihan']],
            ['Total Diterima', $ringkasan['total_diterima']],
            ['Tagihan Lunas', $ringkasan['jumlah_lunas']],
            ['Tagihan Belum Bayar', $ringkasan['jumlah_belum']],
            ['Tagihan Terlewatkan', $ringkasan['jumlah_terlewat']],
            ['Transaksi Aktif', $ringkasan['jumlah_transaksi']],
            ['Transaksi Menunggu Dokumen', $ringkasan['transaksi_menunggu_dokumen']],
            ['Dicetak Pada', now()->format('d-m-Y H:i')],
        ];

        $barisSantri = $perSantri->map(fn (array $data) => [
            $data['santri']->nis,
            $data['santri']->nama,
            $data['santri']->kelas,
            $data['total'],
            $data['dibayar'],
            $data['sisa'],
            $data['lunas'],
            $data['belum'],
            $data['terlewat'],
        ])->all();

        $path = XlsxWriter::buat([
            [
                'nama' => 'Ringkasan',
                'judul' => 'Rekap SPP '.$periode,
                'headers' => ['Keterangan', 'Nilai'],
                'baris' => $barisRingkasan,
            ],
            [
                'nama' => 'Rekap Santri',
                'judul' => 'Rekap per Santri '.$periode,
                'headers' => ['NIS', 'Nama Santri', 'Kelas', 'Total Tagihan', 'Dibayar', 'Sisa', 'Lunas', 'Belum Bayar', 'Terlewatkan'],
                'baris' => $barisSantri,
            ],
        ]);

        $namaFile = 'Rekap-SPP-'.str_replace('/', '-', $tahunAjaran).'-'.$semester.'.xlsx';

        return response()->download($path, $namaFile)->deleteFileAfterSend(true);
    }
}
