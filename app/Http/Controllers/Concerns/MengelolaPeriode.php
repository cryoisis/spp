<?php

namespace App\Http\Controllers\Concerns;

use App\Services\Semester;
use Illuminate\Http\Request;

trait MengelolaPeriode
{
    /**
     * @return array{tahun_ajaran: string, semester: string}
     */
    protected function periode(Request $request): array
    {
        $tahunAjaran = (string) $request->query('tahun_ajaran', '');
        $semester = (string) $request->query('semester', '');

        if (! Semester::validTahunAjaran($tahunAjaran)) {
            $tahunAjaran = Semester::tahunAjaranAktif();
        }

        if (! Semester::validSemester($semester)) {
            $semester = Semester::semesterAktif();
        }

        return [
            'tahun_ajaran' => $tahunAjaran,
            'semester' => $semester,
        ];
    }

    /**
     * @return array{tahun_ajaran: array<int, string>, semester: array<string, string>}
     */
    protected function opsiPeriode(): array
    {
        $daftar = Semester::daftarTahunAjaran();
        $aktif = Semester::tahunAjaranAktif();

        if (! in_array($aktif, $daftar, true)) {
            $daftar[] = $aktif;
        }

        return [
            'tahun_ajaran' => $daftar,
            'semester' => Semester::opsiSemester(),
        ];
    }
}
