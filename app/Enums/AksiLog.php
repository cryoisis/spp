<?php

namespace App\Enums;

enum AksiLog: string
{
    case Dicatat = 'dicatat';
    case DokumenDiunggah = 'dokumen_diunggah';
    case DokumenDiperbarui = 'dokumen_diperbarui';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Dicatat => 'Transaksi dicatat',
            self::DokumenDiunggah => 'Dokumen diunggah',
            self::DokumenDiperbarui => 'Dokumen diperbarui',
            self::Dibatalkan => 'Transaksi dibatalkan',
        };
    }
}
