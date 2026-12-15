<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\MengelolaPeriode;
use App\Http\Controllers\Controller;
use App\Services\ExportRekapService;
use App\Services\RekapSemesterService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RekapController extends Controller
{
    use MengelolaPeriode;

    public function index(Request $request, RekapSemesterService $rekapSemester): View
    {
        $periode = $this->periode($request);

        return view('staff.rekap.index', [
            'periode' => $periode,
            'opsiPeriode' => $this->opsiPeriode(),
            'ringkasan' => $rekapSemester->ringkasan($periode['tahun_ajaran'], $periode['semester']),
            'rekapSantri' => $rekapSemester->rekapPerSantri($periode['tahun_ajaran'], $periode['semester']),
        ]);
    }

    public function export(Request $request, ExportRekapService $exportRekap): BinaryFileResponse
    {
        $periode = $this->periode($request);

        return $exportRekap->unduh($periode['tahun_ajaran'], $periode['semester']);
    }
}
