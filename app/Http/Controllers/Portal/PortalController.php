<?php

namespace App\Http\Controllers\Portal;

use App\Enums\StatusTransaksi;
use App\Http\Controllers\Concerns\MengelolaPeriode;
use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PortalController extends Controller
{
    use MengelolaPeriode;

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $santriList = $this->santriTerkait($user);
        $santri = $this->pilihSantri($santriList, $request->integer('santri'));
        $periode = $this->periode($request);

        $tagihans = $santri->tagihans()
            ->where('tahun_ajaran', $periode['tahun_ajaran'])
            ->where('semester', $periode['semester'])
            ->with('alokasiAktif.transaksi')
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        $total = (int) $tagihans->sum('nominal');
        $lunas = (int) $tagihans->filter(fn (Tagihan $tagihan) => $tagihan->sudahLunas())->sum('nominal');
        $belum = $total - $lunas;
        $terlewat = $tagihans->filter(fn (Tagihan $tagihan) => $tagihan->statusTampilan() === Tagihan::STATUS_TERLEWATKAN)->count();
        $tagihanTerbaru = $tagihans->filter(fn (Tagihan $tagihan) => ! $tagihan->sudahLunas())->take(3);
        $transaksiTerbaru = $santri->transaksiPembayarans()
            ->with('dokumens')
            ->orderByDesc('dicatat_pada')
            ->limit(3)
            ->get();
        $notifikasiBelumDibaca = method_exists($user, 'notifikasis')
            ? $user->notifikasis()->whereNull('dibaca_pada')->count()
            : 0;

        return view('portal.dashboard', [
            'santriList' => $santriList,
            'santri' => $santri,
            'periode' => $periode,
            'opsiPeriode' => $this->opsiPeriode(),
            'total' => $total,
            'lunas' => $lunas,
            'belum' => $belum,
            'terlewat' => $terlewat,
            'jumlahTagihan' => $tagihans->count(),
            'tagihanTerbaru' => $tagihanTerbaru,
            'transaksiTerbaru' => $transaksiTerbaru,
            'notifikasiBelumDibaca' => $notifikasiBelumDibaca,
        ]);
    }

    public function tagihan(Request $request): View
    {
        $user = $request->user();
        $santriList = $this->santriTerkait($user);
        $santri = $this->pilihSantri($santriList, $request->integer('santri'));
        $periode = $this->periode($request);

        $tagihans = $santri->tagihans()
            ->where('tahun_ajaran', $periode['tahun_ajaran'])
            ->where('semester', $periode['semester'])
            ->with('alokasiAktif.transaksi')
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        $total = (int) $tagihans->sum('nominal');
        $lunas = (int) $tagihans->filter(fn (Tagihan $tagihan) => $tagihan->sudahLunas())->sum('nominal');

        $transaksiTerbaru = $santri->transaksiPembayarans()
            ->with('dokumens')
            ->orderByDesc('dicatat_pada')
            ->limit(5)
            ->get();

        return view('portal.tagihan', [
            'santriList' => $santriList,
            'santri' => $santri,
            'periode' => $periode,
            'opsiPeriode' => $this->opsiPeriode(),
            'tagihans' => $tagihans,
            'total' => $total,
            'lunas' => $lunas,
            'belum' => $total - $lunas,
            'transaksiTerbaru' => $transaksiTerbaru,
        ]);
    }

    public function transaksi(Request $request): View
    {
        $user = $request->user();
        $santriList = $this->santriTerkait($user);
        $santri = $this->pilihSantri($santriList, $request->integer('santri'));
        $status = (string) $request->query('status', 'semua');

        $transaksi = $santri->transaksiPembayarans()
            ->with('dokumens')
            ->when(
                in_array($status, [StatusTransaksi::Aktif->value, StatusTransaksi::Dibatalkan->value], true),
                fn ($query) => $query->where('status', $status),
            )
            ->orderByDesc('dicatat_pada')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('portal.transaksi', [
            'santriList' => $santriList,
            'santri' => $santri,
            'transaksi' => $transaksi,
            'status' => $status,
        ]);
    }

    public function transaksiShow(Request $request, TransaksiPembayaran $transaksi): View
    {
        $user = $request->user();
        $santriList = $this->santriTerkait($user);

        abort_unless(
            $santriList->contains(fn (Santri $santri) => $santri->id === $transaksi->santri_id),
            403,
            'Anda tidak memiliki akses ke transaksi ini.',
        );

        $transaksi->load(['santri', 'dicatatOleh', 'details.tagihan', 'dokumens.diunggahOleh']);

        return view('portal.transaksi-show', [
            'santriList' => $santriList,
            'transaksi' => $transaksi,
            'santri' => $transaksi->santri,
            'periode' => [
                'tahun_ajaran' => Semester::tahunAjaranAktif(),
                'semester' => Semester::semesterAktif(),
            ],
        ]);
    }

    public function notifikasi(Request $request): View
    {
        $user = $request->user();
        $santriList = $this->santriTerkait($user);

        $notifikasi = $user->notifikasis()
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $belumDibaca = $user->notifikasis()->whereNull('dibaca_pada')->count();

        return view('portal.notifikasi', [
            'santriList' => $santriList,
            'notifikasi' => $notifikasi,
            'belumDibaca' => $belumDibaca,
        ]);
    }

    public function bacaNotifikasi(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);

        $notifikasi->tandaiDibaca();

        $tujuan = $notifikasi->url;
        if (is_string($tujuan) && $tujuan !== '' && str_starts_with($tujuan, '/')) {
            return redirect($tujuan);
        }

        return back()->with('sukses', 'Notifikasi ditandai sudah dibaca.');
    }

    public function bacaSemuaNotifikasi(Request $request): RedirectResponse
    {
        $request->user()->notifikasis()->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /**
     * @return Collection<int, Santri>
     */
    private function santriTerkait(User $user): Collection
    {
        $santri = $user->santri()->orderBy('nama')->get();

        abort_if($santri->isEmpty(), 403, 'Akun Anda belum dihubungkan dengan data santri. Hubungi Bendahara.');

        return $santri;
    }

    /**
     * @param  Collection<int, Santri>  $santriList
     */
    private function pilihSantri(Collection $santriList, int $santriId): Santri
    {
        return $santriList->firstWhere('id', $santriId) ?? $santriList->first();
    }
}
