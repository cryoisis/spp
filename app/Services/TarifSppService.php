<?php

namespace App\Services;

use App\Enums\StatusTransaksi;
use App\Models\LogPerubahanTarif;
use App\Models\Tagihan;
use App\Models\TarifSpp;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan tarif semester, membagi nominal menjadi enam tagihan,
 * memperbarui tagihan yang belum lunas, dan menulis log perubahan.
 */
final class TarifSppService
{
    public function __construct(private SinkronTagihanService $sinkronTagihan) {}

    /**
     * Nominal per urutan bulan (1-6) dalam semester.
     *
     * @return array<int, int>
     */
    public function rincianBulanan(TarifSpp $tarif): array
    {
        return Semester::rincianNominal($tarif->nominal_semester);
    }

    public function simpan(string $tahunAjaran, string $semester, int $nominalSemester, User $user): TarifSpp
    {
        return DB::transaction(function () use ($tahunAjaran, $semester, $nominalSemester, $user) {
            $tarif = TarifSpp::query()
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('semester', $semester)
                ->lockForUpdate()
                ->first();

            $baru = $tarif === null;
            $nominalLama = $tarif?->nominal_semester ?? $nominalSemester;

            if ($baru) {
                $tarif = TarifSpp::create([
                    'tahun_ajaran' => $tahunAjaran,
                    'semester' => $semester,
                    'nominal_semester' => $nominalSemester,
                ]);
            } elseif ($nominalLama !== $nominalSemester) {
                $tarif->nominal_semester = $nominalSemester;
                $tarif->save();

                LogPerubahanTarif::create([
                    'tarif_spp_id' => $tarif->id,
                    'nominal_lama' => $nominalLama,
                    'nominal_baru' => $nominalSemester,
                    'user_id' => $user->id,
                ]);
            }

            $this->perbaruiTagihanBelumLunas($tarif);
            $this->sinkronTagihan->untukTarif($tarif);

            return $tarif->refresh();
        });
    }

    /**
     * Hanya tagihan tanpa alokasi pada transaksi aktif yang diperbarui.
     */
    private function perbaruiTagihanBelumLunas(TarifSpp $tarif): void
    {
        $rincian = Semester::rincianNominal($tarif->nominal_semester);

        foreach (Semester::bulan($tarif->tahun_ajaran, $tarif->semester) as $urutan => $item) {
            Tagihan::query()
                ->where('tahun_ajaran', $tarif->tahun_ajaran)
                ->where('semester', $tarif->semester)
                ->where('bulan', $item['bulan'])
                ->where('tahun', $item['tahun'])
                ->whereDoesntHave('details', function ($query) {
                    $query->whereHas('transaksi', fn ($transaksi) => $transaksi
                        ->where('status', StatusTransaksi::Aktif->value));
                })
                ->update([
                    'nominal' => $rincian[$urutan],
                    'jatuh_tempo' => $item['jatuh_tempo']->toDateString(),
                ]);
        }
    }
}
