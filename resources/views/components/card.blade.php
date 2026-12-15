@props(['judul' => null, 'keterangan' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-slate-200 bg-white']) }}>
    @if ($judul || isset($aksi))
        <header class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                @if ($judul)
                    <h2 class="text-base font-semibold text-slate-900">{{ $judul }}</h2>
                @endif
                @if ($keterangan)
                    <p class="mt-0.5 text-sm text-slate-500">{{ $keterangan }}</p>
                @endif
            </div>
            @isset($aksi)
                <div class="flex shrink-0 flex-wrap items-center gap-2 text-sm text-slate-500">{{ $aksi }}</div>
            @endisset
        </header>
    @endif

    @if ($flush)
        {{ $slot }}
    @else
        <div class="p-5">{{ $slot }}</div>
    @endif
</section>
