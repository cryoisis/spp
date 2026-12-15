<?php

namespace App\Http\Controllers\Staff;

use App\Enums\JenisDokumen;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatalkanTransaksiRequest;
use App\Http\Requests\UnggahDokumenRequest;
use App\Models\TransaksiPembayaran;
use App\Services\DokumenPembayaranService;
use App\Services\PembatalanTransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function show(TransaksiPembayaran $transaksi): View
    {
        $transaksi->load([
            'santri',
            'dicatatOleh',
            'dibatalkanOleh',
            'details.tagihan',
            'dokumens.diunggahOleh',
            'logs.user',
        ]);

        return view('staff.transaksi.show', [
            'transaksi' => $transaksi,
            'jenisDokumen' => JenisDokumen::opsi(),
        ]);
    }

    public function batal(
        BatalkanTransaksiRequest $request,
        TransaksiPembayaran $transaksi,
        PembatalanTransaksiService $pembatalanService,
    ): RedirectResponse {
        $pembatalanService->batalkan($transaksi, $request->validated('alasan'), $request->user());

        return back()->with('sukses', 'Transaksi '.$transaksi->nomor_transaksi.' dibatalkan. Tagihan terkait kembali belum lunas dan riwayat tetap tersimpan.');
    }

    public function unggah(
        UnggahDokumenRequest $request,
        TransaksiPembayaran $transaksi,
        DokumenPembayaranService $dokumenService,
    ): RedirectResponse {
        $data = $request->validated();
        $jenis = JenisDokumen::from($data['jenis']);

        if ($jenis !== $transaksi->jenisDokumenWajib()) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis dokumen harus sesuai dengan metode pembayaran transaksi ini.',
            ]);
        }

        $dokumenService->unggah(
            $transaksi,
            $request->file('berkas'),
            $jenis,
            $request->user(),
        );

        return back()->with('sukses', 'Dokumen '.$jenis->label().' berhasil diunggah.');
    }
}
