<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanSantriRequest;
use App\Models\Santri;
use App\Models\User;
use App\Services\SantriService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SantriController extends Controller
{
    public function index(Request $request): View
    {
        $pencarian = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $santris = Santri::query()
            ->withCount('users')
            ->when($pencarian !== '', function ($query) use ($pencarian) {
                $query->where(function ($query) use ($pencarian) {
                    $query->where('nama', 'like', '%'.$pencarian.'%')
                        ->orWhere('nis', 'like', '%'.$pencarian.'%')
                        ->orWhere('kelas', 'like', '%'.$pencarian.'%');
                });
            })
            ->when($status === 'aktif', fn ($query) => $query->where('aktif', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('aktif', false))
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('staff.santri.index', [
            'santris' => $santris,
            'pencarian' => $pencarian,
            'status' => $status,
            'jumlahAktif' => Santri::query()->where('aktif', true)->count(),
            'jumlahNonaktif' => Santri::query()->where('aktif', false)->count(),
        ]);
    }

    public function create(): View
    {
        return view('staff.santri.form', [
            'santri' => null,
            'akunPortal' => collect(),
        ]);
    }

    public function store(SimpanSantriRequest $request, SantriService $santriService): RedirectResponse
    {
        $santri = $santriService->buat($request->validated());

        return redirect()
            ->route('bendahara.santri.show', $santri)
            ->with('sukses', 'Data santri '.$santri->nama.' ditambahkan. Akun portal dibuat dan tagihan disinkronkan.');
    }

    public function show(Santri $santri): View
    {
        $santri->load([
            'users.loginIdentifiers',
            'tagihans' => fn ($query) => $query
                ->with('alokasiAktif.transaksi')
                ->orderByDesc('tahun')
                ->orderByDesc('bulan'),
            'transaksiPembayarans' => fn ($query) => $query
                ->with('dokumens')
                ->orderByDesc('dicatat_pada')
                ->limit(5),
        ]);

        return view('staff.santri.show', [
            'santri' => $santri,
        ]);
    }

    public function edit(Santri $santri): View
    {
        $santri->load('users.loginIdentifiers');

        return view('staff.santri.form', [
            'santri' => $santri,
            'akunPortal' => $santri->users,
        ]);
    }

    public function update(SimpanSantriRequest $request, Santri $santri, SantriService $santriService): RedirectResponse
    {
        $santriService->perbarui($santri, $request->validated());

        return redirect()
            ->route('bendahara.santri.show', $santri)
            ->with('sukses', 'Data santri '.$santri->nama.' diperbarui.');
    }

    public function toggle(Request $request, Santri $santri, SantriService $santriService): RedirectResponse
    {
        $aktif = $request->boolean('aktif');
        $santriService->ubahStatus($santri, $aktif);

        return back()->with(
            'sukses',
            'Santri '.$santri->nama.($aktif ? ' diaktifkan kembali.' : ' dinonaktifkan. Riwayat dan tagihan lama tetap tersimpan.'),
        );
    }

    public function toggleAkun(Request $request, Santri $santri, User $user, SantriService $santriService): RedirectResponse
    {
        abort_unless($santri->users()->whereKey($user->getKey())->exists(), 404);

        $aktif = $request->boolean('aktif');
        $santriService->ubahStatusAkun($user, $aktif);

        return back()->with(
            'sukses',
            'Akun '.$user->name.' '.($aktif ? 'diaktifkan.' : 'dinonaktifkan. Data dan riwayat tetap tersimpan.'),
        );
    }
}
