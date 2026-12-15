@extends('layouts.staff')

@php
    $area = staff_area();
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
    $adaFilter = $pencarian !== '' || $status !== 'semua' || $bulan > 0;
@endphp

@section('judul', 'Status Pembayaran')
@section('subjudul', 'Matriks tagihan per santri — '.$labelPeriode)

@section('konten')
    <x-card>
        <form method="GET" action="{{ route($area.'.status.index') }}" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <x-field label="Tahun Ajaran" for="tahun_ajaran">
                    <x-select id="tahun_ajaran" name="tahun_ajaran">
                        @foreach ($opsiPeriode['tahun_ajaran'] as $tahun)
                            <option value="{{ $tahun }}" @selected($tahun === $periode['tahun_ajaran'])>{{ $tahun }}</option>
                        @endforeach
                    </x-select>
                </x-field>
                <x-field label="Semester" for="semester">
                    <x-select id="semester" name="semester">
                        @foreach ($opsiPeriode['semester'] as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($nilai === $periode['semester'])>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </x-field>
                <x-field label="Cari nama / NIS" for="q" class="sm:col-span-2">
                    <x-search id="q" name="q" :value="$pencarian" placeholder="Nama atau NIS" />
                </x-field>
                <x-field label="Status" for="status">
                    <x-select id="status" name="status">
                        <option value="semua" @selected($status === 'semua')>Semua status</option>
                        <option value="lunas" @selected($status === 'lunas')>Lunas</option>
                        <option value="belum_bayar" @selected($status === 'belum_bayar')>Belum Bayar</option>
                        <option value="terlewatkan" @selected($status === 'terlewatkan')>Terlewatkan</option>
                    </x-select>
                </x-field>
                <x-field label="Bulan" for="bulan">
                    <x-select id="bulan" name="bulan">
                        <option value="">Semua bulan</option>
                        @foreach ($bulanList as $item)
                            <option value="{{ $item['bulan'] }}" @selected((int) $bulan === $item['bulan'])>{{ \App\Services\Semester::namaBulan($item['bulan']) }}</option>
                        @endforeach
                    </x-select>
                </x-field>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                @if ($adaFilter)
                    <x-button variant="secondary" :href="route($area.'.status.index', $periode)" icon="x">Reset filter</x-button>
                @endif
                <x-button type="submit" icon="filter">Terapkan</x-button>
            </div>
        </form>
    </x-card>

    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Total Tagihan" :nilai="rupiah($ringkasan['total_tagihan'])" :keterangan="$ringkasan['jumlah_tagihan'].' tagihan periode ini'" />
        <x-stat-card label="Total Diterima" :nilai="rupiah($ringkasan['total_diterima'])" keterangan="Alokasi transaksi aktif" tone="hijau" />
        <x-stat-card label="Lunas" :nilai="$ringkasan['jumlah_lunas']" keterangan="Tagihan sudah dialokasikan" tone="hijau" />
        <x-stat-card label="Belum Bayar" :nilai="$ringkasan['jumlah_belum']" keterangan="Termasuk yang terlewatkan" tone="kuning" />
        <x-stat-card label="Terlewatkan" :nilai="$ringkasan['jumlah_terlewat']" keterangan="Melewati jatuh tempo" tone="merah" />
        <x-stat-card label="Menunggu Dokumen" :nilai="$ringkasan['transaksi_menunggu_dokumen']" keterangan="Transaksi belum lengkap" tone="oranye" />
    </div>

    <x-card judul="Tagihan per santri dan bulan" keterangan="Setiap sel menampilkan nominal dan status tagihan bulan terkait." flush>
        <x-slot:aksi>{{ $santris->total() }} santri ditemukan</x-slot:aksi>

        @if ($santris->isEmpty())
            <x-empty judul="Tidak ada santri yang cocok." keterangan="Ubah filter periode, status, bulan, atau kata kunci pencarian." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th class="md:sticky md:left-0 md:z-10 md:bg-slate-50">Santri</th>
                        @foreach ($bulanList as $item)
                            <th class="min-w-40">{{ \App\Services\Semester::namaBulan($item['bulan']) }}</th>
                        @endforeach
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($santris as $santri)
                        @php
                            $adaBelumLunas = $santri->tagihans->contains(fn ($tagihan) => ! $tagihan->sudahLunas());
                        @endphp
                        <tr class="align-top">
                            <td data-label="Santri" class="md:sticky md:left-0 md:z-10 md:bg-white">
                                <div>
                                    <a href="{{ route($area.'.santri.show', $santri) }}" class="font-medium text-mic-800 hover:underline">{{ $santri->nama }}</a>
                                    <p class="font-mono text-xs text-slate-500">{{ $santri->nis }}</p>
                                    <p class="text-xs text-slate-500">{{ $santri->kelas }}</p>
                                </div>
                            </td>
                            @foreach ($bulanList as $item)
                                @php
                                    $tagihan = $santri->tagihans->first(fn ($baris) => $baris->bulan === $item['bulan'] && $baris->tahun === $item['tahun']);
                                @endphp
                                <td data-label="{{ \App\Services\Semester::namaBulan($item['bulan']) }}">
                                    @if ($tagihan)
                                        <div class="space-y-1.5 max-md:flex max-md:flex-col max-md:items-end">
                                            <p class="font-medium text-slate-900">{{ rupiah($tagihan->nominal) }}</p>
                                            <p class="text-xs text-slate-500">Jatuh tempo {{ tanggal_indonesia($tagihan->jatuh_tempo) }}</p>
                                            <div class="flex flex-wrap gap-1 max-md:justify-end">
                                                <x-status-badge :status="$tagihan->statusTampilan()" />
                                                @if ($tagihan->segeraBayar())
                                                    <x-status-badge status="segera_bayar" />
                                                @endif
                                            </div>
                                            @if ($tagihan->alokasiAktif?->transaksi)
                                                <a href="{{ route($area.'.transaksi.show', $tagihan->alokasiAktif->transaksi) }}" class="inline-flex items-center gap-1 text-xs font-medium text-mic-800 hover:underline">
                                                    <x-icon name="eye" class="size-3" />
                                                    {{ $tagihan->alokasiAktif->transaksi->nomor_transaksi }}
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td data-label="Aksi">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-button variant="secondary" size="sm" :href="route($area.'.santri.show', $santri)" icon="eye">Detail</x-button>
                                    @if (bisa_mutasi())
                                        @if ($adaBelumLunas)
                                            <x-button size="sm" :href="route('bendahara.status.catat', array_merge([$santri], $periode))" icon="plus">Catat</x-button>
                                        @else
                                            <x-button variant="secondary" size="sm" icon="check-circle" disabled class="pointer-events-none opacity-50">Lunas</x-button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="border-t border-slate-200 px-5 py-3">
                {{ $santris->links() }}
            </div>
        @endif
    </x-card>
@endsection
