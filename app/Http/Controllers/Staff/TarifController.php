<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\MengelolaPeriode;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanTarifRequest;
use App\Models\LogPerubahanTarif;
use App\Models\Santri;
use App\Models\TarifSpp;
use App\Services\Semester;
use App\Services\SinkronTagihanService;
use App\Services\TarifSppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TarifController extends Controller
{
    use MengelolaPeriode;

    public function index(Request $request): View
    {
        $periode = $this->periode($request);

        $tarif = TarifSpp::query()
            ->where('tahun_ajaran', $periode['tahun_ajaran'])
            ->where('semester', $periode['semester'])
            ->first();

        $nominalPratinjau = $tarif?->nominal_semester ?? (int) old('nominal_semester', 900000);

        return view('staff.tarif', [
            'periode' => $periode,
            'opsiPeriode' => $this->opsiPeriode(),
            'tarif' => $tarif,
            'nominalPratinjau' => $nominalPratinjau,
            'pratinjau' => $this->buatPratinjau(
                $periode['tahun_ajaran'],
                $periode['semester'],
                $nominalPratinjau,
            ),
            'jumlahSantriAktif' => Santri::query()->where('aktif', true)->count(),
            'logPerubahan' => $tarif === null
                ? collect()
                : LogPerubahanTarif::query()
                    ->with('user')
                    ->where('tarif_spp_id', $tarif->id)
                    ->latest()
                    ->limit(10)
                    ->get(),
        ]);
    }

    public function store(SimpanTarifRequest $request, TarifSppService $tarifSppService): RedirectResponse
    {
        $data = $request->validated();

        $tarif = $tarifSppService->simpan(
            $data['tahun_ajaran'],
            $data['semester'],
            (int) $data['nominal_semester'],
            $request->user(),
        );

        return redirect()
            ->route('bendahara.tarif.index', [
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semester' => $data['semester'],
            ])
            ->with('sukses', 'Tarif '.Semester::labelPeriode($tarif->tahun_ajaran, $tarif->semester)
                .' sebesar '.rupiah($tarif->nominal_semester).' disimpan. Tagihan santri aktif telah disinkronkan.');
    }

    public function terbitkan(Request $request, SinkronTagihanService $sinkronTagihan): RedirectResponse
    {
        $data = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:9'],
            'semester' => ['required', 'in:ganjil,genap'],
        ]);

        $tarif = TarifSpp::query()
            ->where('tahun_ajaran', $data['tahun_ajaran'])
            ->where('semester', $data['semester'])
            ->first();

        if ($tarif === null) {
            return redirect()
                ->route('bendahara.tarif.index', $data)
                ->with('gagal', 'Simpan tarif terlebih dahulu sebelum menerbitkan tagihan.');
        }

        $jumlah = $sinkronTagihan->untukTarif($tarif);

        $pesan = $jumlah > 0
            ? "{$jumlah} tagihan baru berhasil diterbitkan untuk ".Semester::labelPeriode($tarif->tahun_ajaran, $tarif->semester).'.'
            : 'Tidak ada tagihan baru. Semua tagihan untuk periode ini sudah ada.';

        return redirect()
            ->route('bendahara.tarif.index', $data)
            ->with('sukses', $pesan);
    }

    /**
     * @return Collection<int, array{bulan: int, tahun: int, label: string, nominal: int, jatuh_tempo: string}>
     */
    private function buatPratinjau(string $tahunAjaran, string $semester, int $nominalSemester): Collection
    {
        $rincian = Semester::rincianNominal($nominalSemester);

        return collect(Semester::bulan($tahunAjaran, $semester))
            ->map(fn (array $item, int $urutan) => [
                'bulan' => $item['bulan'],
                'tahun' => $item['tahun'],
                'label' => Semester::namaBulan($item['bulan']).' '.$item['tahun'],
                'nominal' => $rincian[$urutan],
                'jatuh_tempo' => $item['jatuh_tempo']->format('d/m/Y'),
            ])
            ->values();
    }
}
