@php
    $area = staff_area();

    $items = [
        ['rute' => $area.'.beranda', 'label' => 'Beranda', 'ikon' => 'home', 'aktif' => request()->routeIs($area.'.beranda')],
        ['rute' => $area.'.tarif.index', 'label' => 'Tarif Semester', 'ikon' => 'wallet', 'aktif' => request()->routeIs($area.'.tarif.*')],
        ['rute' => $area.'.santri.index', 'label' => 'Data Santri', 'ikon' => 'users', 'aktif' => request()->routeIs($area.'.santri.*')],
        ['rute' => $area.'.status.index', 'label' => 'Status Pembayaran', 'ikon' => 'receipt', 'aktif' => request()->routeIs($area.'.status.*') || request()->routeIs($area.'.transaksi.*')],
        ['rute' => $area.'.riwayat.index', 'label' => 'Riwayat Transaksi', 'ikon' => 'history', 'aktif' => request()->routeIs($area.'.riwayat.*')],
        ['rute' => $area.'.rekap.index', 'label' => 'Rekapitulasi', 'ikon' => 'chart', 'aktif' => request()->routeIs($area.'.rekap.*')],
    ];
@endphp

<nav aria-label="Menu utama" class="flex flex-1 flex-col gap-1 overflow-y-auto p-3">
    @foreach ($items as $item)
        <a
            href="{{ route($item['rute']) }}"
            @if ($item['aktif']) aria-current="page" @endif
            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition {{ $item['aktif'] ? 'bg-white/10 text-white' : 'text-mic-200 hover:bg-white/5 hover:text-white' }}"
        >
            <x-icon :name="$item['ikon']" class="size-5 shrink-0" />
            <span class="whitespace-nowrap">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
