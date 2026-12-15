<?php

namespace App\Policies;

use App\Models\DokumenPembayaran;
use App\Models\User;

class DokumenPembayaranPolicy
{
    /**
     * Dokumen hanya untuk staf dan santri/wali yang terhubung ke santri transaksi.
     */
    public function view(User $user, DokumenPembayaran $dokumen): bool
    {
        if (! $user->aktif) {
            return false;
        }

        if ($user->isBendahara() || $user->isPimpinan()) {
            return true;
        }

        return $user->bisaMelihatSantri($dokumen->transaksi->santri);
    }
}
