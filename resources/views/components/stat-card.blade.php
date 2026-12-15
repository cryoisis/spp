@props(['label', 'nilai', 'keterangan' => null, 'tone' => 'netral', 'ikon' => null])

@php
    $warna = [
        'netral' => 'text-slate-900',
        'mic' => 'text-mic-800',
        'hijau' => 'text-emerald-700',
        'kuning' => 'text-amber-700',
        'merah' => 'text-rose-700',
        'oranye' => 'text-orange-700',
    ][$tone] ?? 'text-slate-900';
@endphp

<div class="rounded-lg border border-slate-200 bg-white p-5">
    <p class="text-sm text-slate-500">{{ $label }}</p>
    <p class="mt-2 truncate text-2xl font-semibold {{ $warna }}">{{ $nilai }}</p>
    @if ($keterangan)
        <p class="mt-1 text-xs text-slate-500">{{ $keterangan }}</p>
    @endif
</div>
