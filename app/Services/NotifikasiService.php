<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Santri;
use App\Models\TransaksiPembayaran;

final class NotifikasiService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function kirimKePenggunaSantri(Santri $santri, string $judul, string $pesan, string $jenis, ?string $url = null, array $data = []): void
    {
        $userIds = $santri->users()->where('aktif', true)->pluck('users.id');

        foreach ($userIds as $userId) {
            Notifikasi::query()->create([
                'user_id' => $userId,
                'judul' => $judul,
                'pesan' => $pesan,
                'jenis' => $jenis,
                'url' => $url,
                'data' => $data === [] ? null : $data,
            ]);
        }
    }

    public function tagihanDiterbitkan(Santri $santri, int $jumlah, string $periodeLabel): void
    {
        if ($jumlah < 1) {
            return;
        }

        $this->kirimKePenggunaSantri(
            $santri,
            'Tagihan baru diterbitkan',
            "{$jumlah} tagihan SPP untuk {$santri->nama} ({$periodeLabel}) telah diterbitkan.",
            'tagihan_terbit',
            '/portal/tagihan?santri='.$santri->id,
            ['santri_id' => $santri->id, 'jumlah' => $jumlah],
        );
    }

    public function pembayaranDicatat(TransaksiPembayaran $transaksi): void
    {
        $transaksi->loadMissing(['santri', 'details.tagihan']);

        $santri = $transaksi->santri;
        $jumlah = $transaksi->details->count();
        $total = rupiah((int) $transaksi->total);

        $this->kirimKePenggunaSantri(
            $santri,
            'Pembayaran dicatat',
            "Pembayaran {$transaksi->nomor_transaksi} untuk {$santri->nama} sebesar {$total} ({$jumlah} tagihan) telah dicatat.",
            'pembayaran_dicatat',
            '/portal/transaksi/'.$transaksi->id,
            ['transaksi_id' => $transaksi->id, 'santri_id' => $santri->id],
        );

        $this->kirimKePenggunaSantri(
            $santri,
            'Tagihan lunas',
            "{$jumlah} tagihan untuk {$santri->nama} telah ditandai lunas melalui transaksi {$transaksi->nomor_transaksi}.",
            'tagihan_lunas',
            '/portal/transaksi/'.$transaksi->id,
            ['transaksi_id' => $transaksi->id, 'santri_id' => $santri->id],
        );
    }
}
