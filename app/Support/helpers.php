<?php

use Carbon\CarbonImmutable;

if (! function_exists('staff_area')) {
    /**
     * Area staf yang sedang aktif: bendahara atau pimpinan.
     */
    function staff_area(): string
    {
        return request()->routeIs('pimpinan.*') ? 'pimpinan' : 'bendahara';
    }
}

if (! function_exists('bisa_mutasi')) {
    function bisa_mutasi(): bool
    {
        return auth()->user()?->isBendahara() ?? false;
    }
}

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $nilai): string
    {
        return 'Rp '.number_format((float) $nilai, 0, ',', '.');
    }
}

if (! function_exists('tanggal_indonesia')) {
    function tanggal_indonesia(DateTimeInterface|string|null $tanggal): string
    {
        if ($tanggal === null) {
            return '-';
        }

        $waktu = $tanggal instanceof DateTimeInterface
            ? CarbonImmutable::instance($tanggal)
            : CarbonImmutable::parse($tanggal);

        return $waktu->format('d/m/Y');
    }
}

if (! function_exists('waktu_indonesia')) {
    function waktu_indonesia(DateTimeInterface|string|null $tanggal): string
    {
        if ($tanggal === null) {
            return '-';
        }

        $waktu = $tanggal instanceof DateTimeInterface
            ? CarbonImmutable::instance($tanggal)
            : CarbonImmutable::parse($tanggal);

        return $waktu->format('d/m/Y H:i');
    }
}
