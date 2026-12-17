@extends('layouts.portal')

@php
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
@endphp

@section('judul', 'Tagihan Saya')
@section('subjudul', $santri->nama.' — '.$labelPeriode)

@section('konten')
    <x-card>
        <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
            @if ($santriList->count() > 1)
                <form method="GET" action="{{ route('portal.tagihan') }}">
                    <input type="hidden" name="tahun_ajaran" value="{{ $periode['tahun_ajaran'] }}">
                    <input type="hidden" name="semester" value="{{ $periode['semester'] }}">
                    <x-field label="Pilih santri" for="santri">
                        <div class="flex gap-2">
                            <x-select id="santri" name="santri" onchange="this.form.submit()" class="flex-1">
                                @foreach ($santriList as $pilihan)
                                    <option value="{{ $pilihan->id }}" @selected($pilihan->id === $santri->id)>{{ $pilihan->nama }} — {{ $pilihan->nis }}</option>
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
                    <p class="text-xs text-slate-500">{{ $santri->nis }} · {{ $santri->kelas }}</p>
                </div>
            @endif

            <x-filter-periode :action="route('portal.tagihan')" :periode="$periode" :opsi="$opsiPeriode">
                <input type="hidden" name="santri" value="{{ $santri->id }}">
            </x-filter-periode>
        </div>

        <p class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-500">
            Portal hanya menampilkan data. Pembayaran dilakukan di luar aplikasi dan dicatat oleh Bendahara.
        </p>
    </x-card>

    <div class="grid gap-6 sm:grid-cols-3">
        <x-stat-card label="Total tagihan" :nilai="rupiah($total)" :keterangan="$tagihans->count().' tagihan pada periode ini'" />
        <x-stat-card label="Sudah lunas" :nilai="rupiah($lunas)" :keterangan="$tagihans->filter(fn ($tagihan) => $tagihan->sudahLunas())->count().' tagihan lunas'" tone="hijau" />
        <x-stat-card label="Sisa tagihan" :nilai="rupiah($belum)" :keterangan="$tagihans->filter(fn ($tagihan) => ! $tagihan->sudahLunas())->count().' tagihan belum lunas'" :tone="$belum > 0 ? 'merah' : 'netral'" />
    </div>

    <x-card judul="Tagihan per bulan" keterangan="Nominal, jatuh tempo, status, tanggal pembayaran, dan metode." flush>
        <x-slot:aksi>
            <x-status-badge :status="$santri->aktif ? 'aktif' : 'nonaktif'" />
        </x-slot:aksi>

        @if ($tagihans->isEmpty())
            <x-empty judul="Belum ada tagihan pada periode ini." keterangan="Coba pilih tahun ajaran atau semester lain." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="text-right">Nominal</th>
                        <th>Diterbitkan</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tagihans as $tagihan)
                        @php
                            $alokasi = $tagihan->alokasiAktif?->transaksi;
                        @endphp
                        <tr>
                            <td data-label="Bulan" class="font-medium text-slate-900">{{ \App\Services\Semester::namaBulan($tagihan->bulan) }} {{ $tagihan->tahun }}</td>
                            <td data-label="Nominal" class="text-right font-medium text-slate-900">{{ rupiah($tagihan->nominal) }}</td>
                            <td data-label="Diterbitkan">{{ $tagihan->diterbitkan_pada ? tanggal_indonesia($tagihan->diterbitkan_pada) : '-' }}</td>
                            <td data-label="Jatuh Tempo">{{ tanggal_indonesia($tagihan->jatuh_tempo) }}</td>
                            <td data-label="Status">
                                <div class="flex flex-wrap gap-1 max-md:justify-end">
                                    <x-status-badge :status="$tagihan->statusTampilan()" />
                                    @if ($tagihan->segeraBayar())
                                        <x-status-badge status="segera_bayar" />
                                    @endif
                                </div>
                            </td>
                            <td data-label="Tanggal Bayar">{{ $alokasi ? tanggal_indonesia($alokasi->tanggal_pembayaran) : '—' }}</td>
                            <td data-label="Metode">{{ $alokasi?->metode->label() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">
                Label <span class="font-medium text-orange-700">Segera Bayar</span> hanya muncul pada bulan terakhir semester bila tagihan belum lunas. Tidak ada denda keterlambatan.
            </p>
        @endif
    </x-card>

    <x-card judul="Transaksi terbaru" keterangan="Lima pencatatan terakhir beserta tautan dokumen." flush>
        <x-slot:aksi>
            <x-button variant="secondary" size="sm" :href="route('portal.transaksi', ['santri' => $santri->id])" icon="arrow-right">Semua transaksi</x-button>
        </x-slot:aksi>

        @if ($transaksiTerbaru->isEmpty())
            <x-empty judul="Belum ada transaksi yang tercatat untuk santri ini." />
        @else
            <ul class="divide-y divide-slate-100 px-5">
                @foreach ($transaksiTerbaru as $item)
                    <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('portal.transaksi.show', $item) }}" class="font-mono text-sm font-medium text-mic-800 hover:underline">{{ $item->nomor_transaksi }}</a>
                                <x-status-badge :status="$item->status->value" />
                                <x-status-badge :status="$item->kelengkapan()" />
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ tanggal_indonesia($item->tanggal_pembayaran) }} · {{ $item->metode->label() }} · {{ $item->details->count() }} tagihan
                            </p>
                        </div>
                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                            <p class="text-sm font-semibold text-slate-900">{{ rupiah($item->total) }}</p>
                            <x-button variant="secondary" size="sm" :href="route('portal.transaksi.show', $item)" icon="eye">Detail</x-button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
@endsection
