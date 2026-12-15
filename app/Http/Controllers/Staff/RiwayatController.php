<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\RiwayatTransaksiService;
use App\Services\Semester;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request, RiwayatTransaksiService $riwayatService): View
    {
        $filter = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'bulan' => $request->query('bulan'),
            'tahun' => $request->query('tahun'),
        ];

        $tahun = (int) $request->query('tahun', 0);

        if ($tahun < 2000) {
            $tahun = (int) explode('/', Semester::tahunAjaranAktif())[0];
        }

        $opsiBulan = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $opsiBulan[$bulan] = Semester::namaBulan($bulan);
        }

        return view('staff.riwayat.index', [
            'transaksi' => $riwayatService->daftar($filter),
            'filter' => $filter,
            'opsiBulan' => $opsiBulan,
            'opsiTahun' => range($tahun - 2, $tahun + 1),
        ]);
    }
}
