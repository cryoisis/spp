@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null])

@php
    $varian = [
        'primary' => 'bg-mic-700 text-white hover:bg-mic-800',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
        'danger' => 'border border-rose-300 bg-white text-rose-700 hover:bg-rose-50',
        'success' => 'border border-emerald-300 bg-white text-emerald-700 hover:bg-emerald-50',
    ][$variant] ?? 'bg-mic-700 text-white hover:bg-mic-800';

    $ukuran = $size === 'sm' ? 'min-h-9 px-3 text-xs' : 'min-h-11 px-4 text-sm';
    $ukuranIkon = $size === 'sm' ? 'size-3.5' : 'size-4';

    $kelas = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mic-600 '.$ukuran.' '.$varian;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>
        @if ($icon)<x-icon :name="$icon" :class="$ukuranIkon" />@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $kelas]) }}>
        @if ($icon)<x-icon :name="$icon" :class="$ukuranIkon" />@endif
        {{ $slot }}
    </button>
@endif
