<?php

namespace App\Http\Controllers\Staff;

use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Concerns\MengelolaPeriode;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatatPembayaranRequest;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Services\PembayaranService;
use App\Services\RekapSemesterService;
use App\Services\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatusPembayaranController extends Controller
{
    use MengelolaPeriode;

    public function index(Request $request, RekapSemesterService $rekapSemester): View
    {
        $periode = $this->periode($request);
        $pencarian = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');
        $bulan = $request->integer('bulan');

        $filterTagihan = fn ($query) => $query
            ->where('tahun_ajaran', $periode['tahun_ajaran'])
            ->where('semester', $periode['semester']);

        $santris = Santri::query()
            ->whereHas('tagihans', $filterTagihan)
            ->when($pencarian !== '', function ($query) use ($pencarian) {
                $query->where(function ($query) use ($pencarian) {
                    $query->where('nama', 'like', '%'.$pencarian.'%')
                        ->orWhere('nis', 'like', '%'.$pencarian.'%');
                });
            })
            ->when(
                in_array($status, [
                    Tagihan::STATUS_LUNAS,
                    Tagihan::STATUS_BELUM_BAYAR,
                    Tagihan::STATUS_TERLEWATKAN,
                ], true),
                function ($query) use ($filterTagihan, $status) {
                    $query->whereHas('tagihans', function ($query) use ($filterTagihan, $status) {
                        $filterTagihan($query);
                        $this->terapkanFilterStatus($query, $status);
                    });
                },
            )
            ->when($bulan > 0, fn ($query) => $query->whereHas('tagihans', function ($query) use ($filterTagihan, $bulan) {
                $filterTagihan($query);
                $query->where('bulan', $bulan);
            }))
            ->with([
                'tagihans' => function ($query) use ($filterTagihan) {
                    $filterTagihan($query);
                    $query->with('alokasiAktif.transaksi')->orderBy('tahun')->orderBy('bulan');
                },
            ])
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('staff.status.index', [
            'periode' => $periode,
            'opsiPeriode' => $this->opsiPeriode(),
            'santris' => $santris,
            'pencarian' => $pencarian,
            'status' => $status,
            'bulan' => $bulan,
            'bulanList' => Semester::bulan($periode['tahun_ajaran'], $periode['semester']),
            'ringkasan' => $rekapSemester->ringkasan($periode['tahun_ajaran'], $periode['semester']),
        ]);
    }

    public function catat(Request $request, Santri $santri): View|RedirectResponse
    {
        $periode = $this->periode($request);

        $tagihans = Tagihan::query()
            ->where('santri_id', $santri->id)
            ->where('tahun_ajaran', $periode['tahun_ajaran'])
            ->where('semester', $periode['semester'])
            ->whereDoesntHave('details.transaksi', fn ($query) => $query
                ->where('status', StatusTransaksi::Aktif->value))
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        if ($tagihans->isEmpty()) {
            return redirect()
                ->route('bendahara.status.index', $periode)
                ->with('error', 'Tidak ada tagihan belum lunas untuk '.$santri->nama.' pada semester ini.');
        }

        return view('staff.status.catat', [
            'periode' => $periode,
            'santri' => $santri,
            'tagihans' => $tagihans,
            'metode' => MetodePembayaran::opsi(),
        ]);
    }

    public function store(
        CatatPembayaranRequest $request,
        Santri $santri,
        PembayaranService $pembayaranService,
    ): RedirectResponse {
        $data = $request->validated();

        $transaksi = $pembayaranService->catat(
            $santri,
            $data['tagihan_ids'],
            $data['tanggal_pembayaran'],
            MetodePembayaran::from($data['metode']),
            $request->user(),
        );

        return redirect()
            ->route('bendahara.transaksi.show', $transaksi)
            ->with('sukses', 'Transaksi '.$transaksi->nomor_transaksi.' berhasil dicatat. Lengkapi bukti transfer dan kuitansi bertanda tangan pimpinan.');
    }

    private function terapkanFilterStatus($query, string $status): void
    {
        if ($status === Tagihan::STATUS_LUNAS) {
            $query->whereHas('details.transaksi', fn ($query) => $query
                ->where('status', StatusTransaksi::Aktif->value));

            return;
        }

        $query->whereDoesntHave('details.transaksi', fn ($query) => $query
            ->where('status', StatusTransaksi::Aktif->value));

        if ($status === Tagihan::STATUS_TERLEWATKAN) {
            $query->whereDate('jatuh_tempo', '<', today()->toDateString());
        } else {
            $query->whereDate('jatuh_tempo', '>=', today()->toDateString());
        }
    }
}
