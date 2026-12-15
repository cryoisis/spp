<?php

namespace App\Enums;

enum JenisIdentifier: string
{
    case Nis = 'nis';
    case Nik = 'nik';

    public function label(): string
    {
        return match ($this) {
            self::Nis => 'NIS Santri',
            self::Nik => 'NIK Wali',
        };
    }
}
