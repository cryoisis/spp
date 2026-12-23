@php
    $pengguna = auth()->user();
    $pimpinan = $pengguna?->isPimpinan() ?? false;
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') — {{ config('spp.nama_lembaga') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-800 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-mic-800 focus:shadow">
        Lewati ke konten
    </a>

    <div class="min-h-screen lg:flex">
        <div data-tirai-sidebar hidden aria-hidden="true" class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"></div>

        <aside
            id="sidebar-utama"
            data-sidebar
            data-terbuka="false"
            aria-label="Navigasi utama"
            class="fixed inset-y-0 left-0 z-50 flex w-64 max-w-[85vw] -translate-x-full flex-col bg-mic-950 text-mic-100 transition-transform duration-200 data-[terbuka=true]:translate-x-0 motion-reduce:transition-none lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:max-w-none lg:shrink-0 lg:translate-x-0"
        >
            <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-4">
                <img
                    src="{{ asset('images/logo-spp.png') }}"
                    alt="Logo {{ config('spp.nama_lembaga') }}"
                    class="size-9 shrink-0 rounded-lg object-contain"
                    width="36"
                    height="36"
                >
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ config('spp.nama_lembaga') }}</p>
                    <p class="truncate text-xs text-mic-300">Pembukuan SPP</p>
                </div>
                <button
                    type="button"
                    data-tutup-sidebar
                    aria-label="Tutup menu navigasi"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg text-mic-100 transition hover:bg-white/10 hover:text-white lg:hidden"
                >
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            @include('staff.nav')

            <div class="shrink-0 space-y-3 border-t border-white/10 p-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ $pengguna?->name }}</p>
                    <p class="text-xs text-mic-300">{{ $pengguna?->role->label() }}@if ($pimpinan) · Baca-saja @endif</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-white/15 px-3 text-sm font-medium text-mic-100 transition hover:bg-white/10 hover:text-white">
                        <x-icon name="logout" class="size-4" />
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8">
                <button
                    type="button"
                    data-buka-sidebar
                    aria-controls="sidebar-utama"
                    aria-expanded="false"
                    aria-label="Buka menu navigasi"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 text-slate-600 transition hover:bg-slate-50 lg:hidden"
                >
                    <x-icon name="menu" class="size-5" />
                </button>
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold text-slate-900">@yield('judul', 'Beranda')</h1>
                    <p class="truncate text-sm text-slate-500">@yield('subjudul', 'Pembukuan dan pemantauan pembayaran SPP')</p>
                </div>
            </header>

            <main id="konten" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto max-w-7xl space-y-6">
                    @include('partials.pesan')
                    @yield('konten')
                </div>
            </main>

            <footer class="border-t border-slate-200 px-4 py-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
                {{ config('spp.nama_aplikasi') }} {{ config('spp.nama_lembaga') }} — pembukuan digital, bukan payment gateway.
            </footer>
        </div>
    </div>
</body>
</html>
