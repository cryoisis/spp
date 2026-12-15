<?php

namespace App\Enums;

enum JenisHubungan: string
{
    case Santri = 'santri';
    case Wali = 'wali';

    public function label(): string
    {
        return match ($this) {
            self::Santri => 'Santri',
            self::Wali => 'Wali Santri',
        };
    }
}
