@extends('layouts.staff')

@php
    $area = staff_area();
    $adaFilter = $filter['q'] !== '' || $filter['status'] !== '' || filled($filter['bulan']) || filled($filter['tahun']);
@endphp

@section('judul', 'Riwayat Transaksi')
@section('subjudul', 'Pencarian dan filter seluruh pencatatan pembayaran')

@section('konten')
    <x-card>
        <form method="GET" action="{{ route($area.'.riwayat.index') }}" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <x-field label="Cari transaksi" for="q" class="sm:col-span-2">
                    <x-search id="q" name="q" :value="$filter['q']" placeholder="Nomor transaksi, nama santri, atau NIS" />
                </x-field>
                <x-field label="Status" for="status">
                    <x-select id="status" name="status">
                        <option value="" @selected($filter['status'] === '')>Semua status</option>
                        <option value="aktif" @selected($filter['status'] === 'aktif')>Aktif</option>
                        <option value="menunggu_dokumen" @selected($filter['status'] === 'menunggu_dokumen')>Menunggu Dokumen</option>
                        <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
                    </x-select>
                </x-field>
                <x-field label="Bulan tagihan" for="bulan">
                    <x-select id="bulan" name="bulan">
                        <option value="">Semua bulan</option>
                        @foreach ($opsiBulan as $nilai => $label)
                            <option value="{{ $nilai }}" @selected((string) $filter['bulan'] === (string) $nilai)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </x-field>
                <x-field label="Tahun tagihan" for="tahun">
                    <x-select id="tahun" name="tahun">
                        <option value="">Semua tahun</option>
                        @foreach ($opsiTahun as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $filter['tahun'] === (string) $tahun)>{{ $tahun }}</option>
                        @endforeach
                    </x-select>
                </x-field>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                @if ($adaFilter)
                    <x-button variant="secondary" :href="route($area.'.riwayat.index')" icon="x">Reset filter</x-button>
                @endif
                <x-button type="submit" icon="filter">Terapkan</x-button>
            </div>
        </form>
    </x-card>

    <x-card judul="Daftar transaksi" keterangan="Status transaksi dan kelengkapan dokumen ditampilkan terpisah." flush>
        <x-slot:aksi>{{ $transaksi->total() }} transaksi ditemukan</x-slot:aksi>

        @if ($transaksi->isEmpty())
            <x-empty judul="Tidak ada transaksi yang cocok." keterangan="Ubah kata kunci, status, bulan, atau tahun filter." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Santri</th>
                        <th>Tanggal</th>
                        <th>Dicatat</th>
                        <th>Metode</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th>Dokumen</th>
                        <th>Petugas</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi as $item)
                        <tr>
                            <td data-label="Nomor" class="font-mono text-xs">{{ $item->nomor_transaksi }}</td>
                            <td data-label="Santri">
                                <div>
                                    <a href="{{ route($area.'.santri.show', $item->santri) }}" class="font-medium text-mic-800 hover:underline">{{ $item->santri->nama }}</a>
                                    <p class="font-mono text-xs text-slate-500">{{ $item->santri->nis }}</p>
                                </div>
                            </td>
                            <td data-label="Tanggal">{{ tanggal_indonesia($item->tanggal_pembayaran) }}</td>
                            <td data-label="Dicatat">{{ waktu_indonesia($item->dicatat_pada) }}</td>
                            <td data-label="Metode">{{ $item->metode->label() }}</td>
                            <td data-label="Total" class="text-right font-medium text-slate-900">{{ rupiah($item->total) }}</td>
                            <td data-label="Status"><x-status-badge :status="$item->status->value" /></td>
                            <td data-label="Dokumen"><x-status-badge :status="$item->kelengkapan()" /></td>
                            <td data-label="Petugas">{{ $item->dicatatOleh?->name ?? '—' }}</td>
                            <td data-label="Aksi" class="text-right">
                                <x-button variant="secondary" size="sm" :href="route($area.'.transaksi.show', $item)" icon="eye">Detail</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="border-t border-slate-200 px-5 py-3">
                {{ $transaksi->links() }}
            </div>
        @endif
    </x-card>
@endsection
