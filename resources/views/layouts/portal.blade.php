@php
    $pengguna = auth()->user();
    $belumDibaca = $pengguna?->notifikasis()->whereNull('dibaca_pada')->count() ?? 0;

    $menuPortal = [
        ['rute' => 'portal.dashboard', 'label' => 'Dashboard', 'ikon' => 'home', 'aktif' => request()->routeIs('portal.dashboard')],
        ['rute' => 'portal.tagihan', 'label' => 'Tagihan Saya', 'ikon' => 'receipt', 'aktif' => request()->routeIs('portal.tagihan') || request()->routeIs('portal.transaksi.show')],
        ['rute' => 'portal.transaksi', 'label' => 'Transaksi Saya', 'ikon' => 'history', 'aktif' => request()->routeIs('portal.transaksi')],
        ['rute' => 'portal.notifikasi', 'label' => 'Notifikasi', 'ikon' => 'bell', 'aktif' => request()->routeIs('portal.notifikasi'), 'badge' => $belumDibaca],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Portal') — {{ config('spp.nama_lembaga') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-800 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-mic-800 focus:shadow">
        Lewati ke konten
    </a>

    <header class="bg-mic-950 text-white">
        <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <img
                    src="{{ asset('images/logo-spp.png') }}"
                    alt="Logo {{ config('spp.nama_lembaga') }}"
                    class="size-9 shrink-0 rounded-lg object-contain"
                    width="36"
                    height="36"
                >
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ config('spp.nama_lembaga') }}</p>
                    <p class="truncate text-xs text-mic-300">Portal Santri &amp; Wali</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-4">
                <p class="hidden max-w-48 truncate text-sm font-medium sm:block">{{ $pengguna?->name }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-white/15 px-3 text-sm font-medium transition hover:bg-white/10">
                        <x-icon name="logout" class="size-4" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        <nav aria-label="Menu portal" class="border-t border-white/10">
            <div class="mx-auto flex max-w-5xl items-center gap-1 overflow-x-auto px-4 py-2 sm:px-6">
                @foreach ($menuPortal as $menu)
                    <a
                        href="{{ route($menu['rute']) }}"
                        @if ($menu['aktif']) aria-current="page" @endif
                        class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg px-3 text-sm font-medium transition {{ $menu['aktif'] ? 'bg-white/10 text-white' : 'text-mic-200 hover:bg-white/5 hover:text-white' }}"
                    >
                        <x-icon :name="$menu['ikon']" class="size-4" />
                        <span>{{ $menu['label'] }}</span>
                        @if (($menu['badge'] ?? 0) > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">{{ $menu['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </nav>
    </header>

    <main id="konten" class="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:py-8">
        <div class="space-y-6">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">@yield('judul', 'Portal')</h1>
                <p class="mt-0.5 text-sm text-slate-500">@yield('subjudul')</p>
            </div>

            @include('partials.pesan')
            @yield('konten')
        </div>
    </main>

    <footer class="border-t border-slate-200 px-4 py-4 text-center text-xs text-slate-500">
        {{ config('spp.nama_aplikasi') }} {{ config('spp.nama_lembaga') }} — dokumen bukti pembayaran bersifat privat.
    </footer>
</body>
</html>
