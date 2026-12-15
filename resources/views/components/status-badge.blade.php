@props(['status', 'label' => null])

@php
    $peta = [
        'lunas' => ['Lunas', 'hijau'],
        'belum_bayar' => ['Belum Bayar', 'kuning'],
        'terlewatkan' => ['Terlewatkan', 'merah'],
        'segera_bayar' => ['Segera Bayar', 'oranye'],
        'aktif' => ['Aktif', 'hijau'],
        'dibatalkan' => ['Dibatalkan', 'netral'],
        'nonaktif' => ['Nonaktif', 'netral'],
        'lengkap' => ['Dokumen Lengkap', 'mic'],
        'menunggu_dokumen' => ['Menunggu Dokumen', 'oranye'],
    ];

    [$teks, $tone] = $peta[$status] ?? [ucfirst(str_replace('_', ' ', (string) $status)), 'netral'];
@endphp

<x-badge :tone="$tone">{{ $label ?? $teks }}</x-badge>
