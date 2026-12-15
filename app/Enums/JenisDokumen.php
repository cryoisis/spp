<?php

namespace App\Enums;

enum JenisDokumen: string
{
    case BuktiTransfer = 'bukti_transfer';
    case KuitansiTtdPimpinan = 'kuitansi_ttd_pimpinan';

    public function label(): string
    {
        return match ($this) {
            self::BuktiTransfer => 'Bukti Transfer (Transfer)',
            self::KuitansiTtdPimpinan => 'Bukti Transfer (Cash)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function opsi(): array
    {
        $opsi = [];

        foreach (self::cases() as $jenis) {
            $opsi[$jenis->value] = $jenis->label();
        }

        return $opsi;
    }
}
