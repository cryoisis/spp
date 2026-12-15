<?php

namespace App\Services;

use App\Enums\JenisDokumen;
use App\Enums\StatusTransaksi;
use App\Models\TransaksiPembayaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Pencarian dan filter riwayat transaksi.
 */
final class RiwayatTransaksiService
{
    /**
     * @param  array<string, mixed>  $filter
     */
    public function daftar(array $filter): LengthAwarePaginator
    {
        $pencarian = trim((string) ($filter['q'] ?? ''));
        $status = (string) ($filter['status'] ?? '');
        $bulan = $filter['bulan'] ?? null;
        $tahun = $filter['tahun'] ?? null;

        return TransaksiPembayaran::query()
            ->with(['santri', 'dicatatOleh', 'dokumens'])
            ->when($pencarian !== '', function ($query) use ($pencarian) {
                $query->where(function ($query) use ($pencarian) {
                    $query->where('nomor_transaksi', 'like', '%'.$pencarian.'%')
                        ->orWhereHas('santri', function ($query) use ($pencarian) {
                            $query->where('nama', 'like', '%'.$pencarian.'%')
                                ->orWhere('nis', 'like', '%'.$pencarian.'%');
                        });
                });
            })
            ->when(in_array($status, [StatusTransaksi::Aktif->value, StatusTransaksi::Dibatalkan->value], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($status === TransaksiPembayaran::KELENGKAPAN_MENUNGGU, function ($query) {
                $query->where('status', StatusTransaksi::Aktif->value)
                    ->where(function ($query) {
                        $query->whereDoesntHave('dokumens', fn ($query) => $query
                            ->where('jenis', JenisDokumen::KuitansiTtdPimpinan->value))
                            ->orWhere(function ($query) {
                                $query->whereIn('metode', ['transfer', 'qris'])
                                    ->whereDoesntHave('dokumens', fn ($query) => $query
                                        ->where('jenis', JenisDokumen::BuktiTransfer->value));
                            });
                    });
            })
            ->when(filled($bulan), fn ($query) => $query
                ->whereHas('details.tagihan', fn ($tagihan) => $tagihan->where('bulan', (int) $bulan)))
            ->when(filled($tahun), fn ($query) => $query
                ->whereHas('details.tagihan', fn ($tagihan) => $tagihan->where('tahun', (int) $tahun)))
            ->orderByDesc('dicatat_pada')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }
}
