<?php

namespace App\Enums;

enum MetodePembayaran: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Transfer => 'Transfer',
            self::Qris => 'QRIS',
        };
    }

    public function membutuhkanBuktiTransfer(): bool
    {
        return $this !== self::Tunai;
    }

    /**
     * @return array<string, string>
     */
    public static function opsi(): array
    {
        $opsi = [];

        foreach (self::cases() as $metode) {
            $opsi[$metode->value] = $metode->label();
        }

        return $opsi;
    }
}
