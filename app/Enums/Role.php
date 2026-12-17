<?php

namespace App\Enums;

enum Role: string
{
    case Bendahara = 'bendahara';
    case Pimpinan = 'pimpinan';
    case SantriWali = 'santri_wali';

    public function label(): string
    {
        return match ($this) {
            self::Bendahara => 'Bendahara',
            self::Pimpinan => 'Pimpinan',
            self::SantriWali => 'Santri / Wali',
        };
    }

    public function berandaRoute(): string
    {
        return match ($this) {
            self::Bendahara => 'bendahara.beranda',
            self::Pimpinan => 'pimpinan.beranda',
            self::SantriWali => 'portal.dashboard',
        };
    }
}
