<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Pemetaan bulan, tahun kalender, label, dan semester.
 */
final class Semester
{
    public const GANJIL = 'ganjil';

    public const GENAP = 'genap';

    /**
     * @var array<int, string>
     */
    private const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @return array<string, string>
     */
    public static function opsiSemester(): array
    {
        return [
            self::GANJIL => 'Ganjil',
            self::GENAP => 'Genap',
        ];
    }

    public static function label(string $semester): string
    {
        return self::opsiSemester()[$semester] ?? ucfirst($semester);
    }

    public static function validSemester(string $semester): bool
    {
        return in_array($semester, [self::GANJIL, self::GENAP], true);
    }

    public static function validTahunAjaran(string $tahunAjaran): bool
    {
        return (bool) preg_match('/^\d{4}\/\d{4}$/', $tahunAjaran);
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function pecahTahunAjaran(string $tahunAjaran): array
    {
        if (! self::validTahunAjaran($tahunAjaran)) {
            throw new InvalidArgumentException('Format tahun ajaran harus YYYY/YYYY.');
        }

        [$awal, $akhir] = explode('/', $tahunAjaran);

        return [(int) $awal, (int) $akhir];
    }

    public static function tahunAjaranAktif(?CarbonInterface $tanggal = null): string
    {
        $tanggal ??= today();
        $tahun = (int) $tanggal->format('Y');

        return $tanggal->month >= 7
            ? $tahun.'/'.($tahun + 1)
            : ($tahun - 1).'/'.$tahun;
    }

    public static function semesterAktif(?CarbonInterface $tanggal = null): string
    {
        $tanggal ??= today();

        return $tanggal->month >= 7 ? self::GANJIL : self::GENAP;
    }

    /**
     * @return array{tahun_ajaran: string, semester: string}
     */
    public static function periodeAktif(?CarbonInterface $tanggal = null): array
    {
        return [
            'tahun_ajaran' => self::tahunAjaranAktif($tanggal),
            'semester' => self::semesterAktif($tanggal),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function daftarTahunAjaran(int $radius = 3): array
    {
        $tahun = (int) today()->format('Y');
        $daftar = [];

        for ($selisih = $radius; $selisih >= -1; $selisih--) {
            $awal = $tahun - $selisih;
            $daftar[] = $awal.'/'.($awal + 1);
        }

        return $daftar;
    }

    /**
     * Enam bulan dalam semester, diurutkan dari bulan pertama.
     *
     * @return array<int, array{bulan: int, tahun: int, jatuh_tempo: CarbonImmutable}>
     */
    public static function bulan(string $tahunAjaran, string $semester): array
    {
        [$awal, $akhir] = self::pecahTahunAjaran($tahunAjaran);

        $bulanList = $semester === self::GANJIL
            ? [7, 8, 9, 10, 11, 12]
            : [1, 2, 3, 4, 5, 6];

        $tahun = $semester === self::GANJIL ? $awal : $akhir;
        $hasil = [];

        foreach ($bulanList as $urutan => $bulan) {
            $hasil[$urutan + 1] = [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'jatuh_tempo' => CarbonImmutable::create($tahun, $bulan, 10)->startOfDay(),
            ];
        }

        return $hasil;
    }

    public static function urutanBulan(string $tahunAjaran, string $semester, int $bulan): ?int
    {
        foreach (self::bulan($tahunAjaran, $semester) as $urutan => $item) {
            if ($item['bulan'] === $bulan) {
                return $urutan;
            }
        }

        return null;
    }

    /**
     * Nominal enam bulan: lima bulan pertama dibulatkan ke bawah,
     * bulan keenam menyerap sisa agar total tepat.
     *
     * @return array<int, int>
     */
    public static function rincianNominal(int $nominalSemester): array
    {
        $dasar = intdiv($nominalSemester, 6);
        $rincian = array_fill(1, 5, $dasar);
        $rincian[6] = $nominalSemester - ($dasar * 5);

        return $rincian;
    }

    public static function namaBulan(int $bulan): string
    {
        return self::NAMA_BULAN[$bulan] ?? (string) $bulan;
    }

    public static function bulanTerakhir(string $semester): int
    {
        return $semester === self::GANJIL ? 12 : 6;
    }

    public static function labelPeriode(string $tahunAjaran, string $semester): string
    {
        return self::label($semester).' '.$tahunAjaran;
    }
}
