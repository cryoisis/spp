@props(['judul', 'keterangan' => null])

<div class="px-5 py-12 text-center">
    <p class="text-sm font-medium text-slate-700">{{ $judul }}</p>
    @if ($keterangan)
        <p class="mt-1 text-sm text-slate-500">{{ $keterangan }}</p>
    @endif
</div>
