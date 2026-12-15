<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\MengelolaPeriode;
use App\Http\Controllers\Controller;
use App\Models\Santri;
use App\Models\TarifSpp;
use App\Models\TransaksiPembayaran;
use App\Services\RekapSemesterService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    use MengelolaPeriode;

    public function __invoke(Request $request, RekapSemesterService $rekapSemester): View
    {
        $periode = $this->periode($request);
        $ringkasan = $rekapSemester->ringkasan($periode['tahun_ajaran'], $periode['semester']);
        $ringkasanBulanan = $rekapSemester->ringkasanBulanan($periode['tahun_ajaran'], $periode['semester']);

        $transaksiTerbaru = TransaksiPembayaran::query()
            ->with(['santri', 'dicatatOleh', 'dokumens'])
            ->orderByDesc('dicatat_pada')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $tarif = TarifSpp::query()
            ->where('tahun_ajaran', $periode['tahun_ajaran'])
            ->where('semester', $periode['semester'])
            ->first();

        return view('staff.beranda', [
            'periode' => $periode,
            'opsiPeriode' => $this->opsiPeriode(),
            'ringkasan' => $ringkasan,
            'ringkasanBulanan' => $ringkasanBulanan,
            'transaksiTerbaru' => $transaksiTerbaru,
            'tarif' => $tarif,
            'jumlahSantriAktif' => Santri::query()->where('aktif', true)->count(),
            'jumlahSantri' => Santri::query()->count(),
        ]);
    }
}
