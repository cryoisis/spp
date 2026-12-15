@props(['tone' => 'netral'])

@php
    $warna = [
        'hijau' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'kuning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'merah' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'oranye' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'mic' => 'bg-mic-50 text-mic-700 ring-mic-600/20',
        'netral' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ][$tone] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.$warna]) }}>{{ $slot }}</span>
