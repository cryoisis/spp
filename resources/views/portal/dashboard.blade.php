@extends('layouts.portal')

@php
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
@endphp

@section('judul', 'Dashboard')
@section('subjudul', 'Ringkasan tagihan dan informasi untuk '.$santri->nama.'.')

@section('konten')
    <x-card>
        <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
            @if ($santriList->count() > 1)
                <form method="GET" action="{{ route('portal.dashboard') }}">
                    <input type="hidden" name="tahun_ajaran" value="{{ $periode['tahun_ajaran'] }}">
                    <input type="hidden" name="semester" value="{{ $periode['semester'] }}">
                    <x-field label="Pilih santri" for="santri">
                        <div class="flex gap-2">
                            <x-select id="santri" name="santri" onchange="this.form.submit()" class="flex-1">
                                @foreach ($santriList as $pilihan)
                                    <option value="{{ $pilihan->id }}" @selected($pilihan->id === $santri->id)>{{ $pilihan->nama }} - {{ $pilihan->nis }}</option>
                                @endforeach
                            </x-select>
                            <noscript>
                                <x-button type="submit">Pilih</x-button>
                            </noscript>
                        </div>
                    </x-field>
                </form>
            @else
                <div>
                    <p class="text-sm text-slate-500">Santri</p>
                    <p class="mt-1 text-base font-semibold text-slate-900">{{ $santri->nama }}</p>
                    <p class="text-xs text-slate-500">{{ $santri->nis }} - {{ $santri->kelas }}</p>
                </div>
            @endif

            <x-filter-periode :action="route('portal.dashboard')" :periode="$periode" :opsi="$opsiPeriode">
                <input type="hidden" name="santri" value="{{ $santri->id }}">
            </x-filter-periode>
        </div>

        <p class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-500">
            Periode aktif: <span class="font-medium text-slate-700">{{ $labelPeriode }}</span>. Portal ini menampilkan informasi tagihan milik santri yang dipilih.
        </p>
    </x-card>

    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total tagihan" :nilai="rupiah($total)" :keterangan="$jumlahTagihan.' tagihan pada periode ini'" />
        <x-stat-card label="Sudah lunas" :nilai="rupiah($lunas)" :keterangan="'Pembayaran tercatat'" tone="hijau" />
        <x-stat-card label="Sisa tagihan" :nilai="rupiah($belum)" :keterangan="$belum > 0 ? 'Masih ada tagihan belum lunas' : 'Semua tagihan lunas'" :tone="$belum > 0 ? 'merah' : 'hijau'" />
        <x-stat-card label="Notifikasi" :nilai="(string) $notifikasiBelumDibaca" :keterangan="$notifikasiBelumDibaca > 0 ? 'Belum dibaca' : 'Tidak ada notifikasi baru'" :tone="$notifikasiBelumDibaca > 0 ? 'kuning' : 'netral'" />
    </div>

    @if ($terlewat > 0)
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-medium">Ada {{ $terlewat }} tagihan terlewat.</p>
            <p class="mt-1">Tagihan sudah melewati jatuh tempo dan belum tercatat lunas. Silakan hubungi Bendahara untuk konfirmasi pembayaran.</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card judul="Tagihan yang perlu diperhatikan" keterangan="Tagihan belum lunas pada periode ini." flush>
            <x-slot:aksi>
                <x-button variant="secondary" size="sm" :href="route('portal.tagihan', ['santri' => $santri->id, 'tahun_ajaran' => $periode['tahun_ajaran'], 'semester' => $periode['semester']])" icon="arrow-right">Lihat semua</x-button>
            </x-slot:aksi>

            @if ($tagihanTerbaru->isEmpty())
                <x-empty judul="Tidak ada tagihan belum lunas." keterangan="Semua tagihan pada periode ini sudah lunas." />
            @else
                <ul class="divide-y divide-slate-100 px-5">
                    @foreach ($tagihanTerbaru as $tagihan)
                        <li class="flex items-center justify-between gap-4 py-4">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ \App\Services\Semester::namaBulan($tagihan->bulan) }} {{ $tagihan->tahun }}</p>
                                <p class="mt-1 text-xs text-slate-500">Jatuh tempo {{ tanggal_indonesia($tagihan->jatuh_tempo) }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold text-slate-900">{{ rupiah($tagihan->nominal) }}</span>
                                <x-status-badge :status="$tagihan->statusTampilan()" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card judul="Transaksi terbaru" keterangan="Pencatatan pembayaran terakhir untuk santri ini." flush>
            <x-slot:aksi>
                <x-button variant="secondary" size="sm" :href="route('portal.transaksi', ['santri' => $santri->id])" icon="arrow-right">Lihat semua</x-button>
            </x-slot:aksi>

            @if ($transaksiTerbaru->isEmpty())
                <x-empty judul="Belum ada transaksi." keterangan="Transaksi pembayaran akan muncul setelah dicatat Bendahara." />
            @else
                <ul class="divide-y divide-slate-100 px-5">
                    @foreach ($transaksiTerbaru as $item)
                        <li class="flex items-center justify-between gap-4 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('portal.transaksi.show', $item) }}" class="font-mono text-sm font-medium text-mic-800 hover:underline">{{ $item->nomor_transaksi }}</a>
                                <p class="mt-1 text-xs text-slate-500">{{ tanggal_indonesia($item->tanggal_pembayaran) }} - {{ $item->metode->label() }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold text-slate-900">{{ rupiah($item->total) }}</span>
                                <x-status-badge :status="$item->status->value" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
@endsection
