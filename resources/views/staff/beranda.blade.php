@extends('layouts.staff')

@php
    $area = staff_area();
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
    $maksimalBulanan = max(1, collect($ringkasanBulanan)->max('total'));
@endphp

@section('judul', 'Beranda')
@section('subjudul', 'Ringkasan pembayaran '.$labelPeriode)

@section('konten')
    <x-card>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <x-filter-periode :action="route($area.'.beranda')" :periode="$periode" :opsi="$opsiPeriode" />

            <div class="flex flex-wrap gap-2">
                @if (bisa_mutasi())
                    <x-button :href="route($area.'.status.index', $periode)" icon="receipt">Catat Pembayaran</x-button>
                    <x-button variant="secondary" :href="route($area.'.tarif.index', $periode)" icon="wallet">Atur Tarif</x-button>
                @else
                    <x-button variant="secondary" :href="route($area.'.status.index', $periode)" icon="eye">Lihat Status Pembayaran</x-button>
                @endif
            </div>
        </div>
    </x-card>

    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Total Tagihan" :nilai="rupiah($ringkasan['total_tagihan'])" :keterangan="$ringkasan['jumlah_tagihan'].' tagihan'" />
        <x-stat-card label="Total Diterima" :nilai="rupiah($ringkasan['total_diterima'])" keterangan="Dari alokasi transaksi aktif" tone="hijau" />
        <x-stat-card label="Tagihan Lunas" :nilai="$ringkasan['jumlah_lunas']" keterangan="Memiliki alokasi aktif" tone="hijau" />
        <x-stat-card label="Belum Bayar" :nilai="$ringkasan['jumlah_belum']" keterangan="Belum memiliki alokasi" tone="kuning" />
        <x-stat-card label="Terlewatkan" :nilai="$ringkasan['jumlah_terlewat']" keterangan="Melewati jatuh tempo" tone="merah" />
        <x-stat-card label="Menunggu Dokumen" :nilai="$ringkasan['transaksi_menunggu_dokumen']" keterangan="Transaksi perlu dilengkapi" tone="oranye" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card judul="Penerimaan per bulan" keterangan="Nominal tagihan dibandingkan dengan yang sudah diterima.">
            <x-slot:aksi>
                <span class="inline-flex items-center gap-1.5 text-xs"><span class="size-2.5 rounded-sm bg-mic-600"></span>Diterima</span>
                <span class="inline-flex items-center gap-1.5 text-xs"><span class="size-2.5 rounded-sm bg-slate-200"></span>Tagihan</span>
            </x-slot:aksi>

            <div class="flex h-48 items-end gap-3">
                @foreach ($ringkasanBulanan as $bulanan)
                    @php
                        $tinggiTagihan = (int) round(($bulanan['total'] / $maksimalBulanan) * 100);
                        $tinggiDiterima = (int) round(($bulanan['diterima'] / $maksimalBulanan) * 100);
                    @endphp
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center gap-2" title="{{ $bulanan['label'] }}: {{ rupiah($bulanan['diterima']) }} dari {{ rupiah($bulanan['total']) }}">
                        <div class="relative flex w-full max-w-12 flex-1 items-end rounded-md bg-slate-100">
                            <div class="w-full rounded-md bg-slate-200" style="height: {{ max(3, $tinggiTagihan) }}%"></div>
                            <div class="absolute inset-x-0 bottom-0 rounded-md bg-mic-600" style="height: {{ max(0, $tinggiDiterima) }}%"></div>
                        </div>
                        <span class="text-xs text-slate-600">{{ mb_substr($bulanan['label'], 0, 3) }}</span>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card judul="Tarif semester" :keterangan="$labelPeriode">
            @if ($tarif)
                <p class="text-3xl font-semibold text-mic-800">{{ rupiah($tarif->nominal_semester) }}</p>
                <p class="mt-1 text-sm text-slate-500">per semester, dibagi menjadi enam tagihan bulanan.</p>

                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-5">
                    <x-detail label="Santri aktif" inline>{{ $jumlahSantriAktif }} santri</x-detail>
                    <x-detail label="Total santri" inline>{{ $jumlahSantri }} santri</x-detail>
                    <x-detail label="Transaksi periode" inline>{{ $ringkasan['jumlah_transaksi'] }}</x-detail>
                </dl>

                <x-button variant="secondary" :href="route($area.'.tarif.index', $periode)" icon="wallet" class="mt-5 w-full">
                    {{ bisa_mutasi() ? 'Kelola tarif' : 'Lihat tarif' }}
                </x-button>
            @else
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-medium">Tarif belum ditetapkan.</p>
                    <p class="mt-1 text-xs">Tagihan santri aktif akan terbentuk setelah tarif disimpan.</p>
                </div>
                @if (bisa_mutasi())
                    <x-button :href="route($area.'.tarif.index', $periode)" icon="plus" class="mt-5 w-full">Tetapkan tarif</x-button>
                @endif
            @endif
        </x-card>
    </div>

    <x-card judul="Transaksi terbaru" keterangan="Enam pencatatan terakhir, termasuk yang dibatalkan." flush>
        <x-slot:aksi>
            <x-button variant="secondary" size="sm" :href="route($area.'.riwayat.index')" icon="arrow-right">Semua riwayat</x-button>
        </x-slot:aksi>

        @if ($transaksiTerbaru->isEmpty())
            <x-empty judul="Belum ada transaksi yang tercatat." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Santri</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th>Dokumen</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksiTerbaru as $item)
                        <tr>
                            <td data-label="Nomor" class="font-mono text-xs">{{ $item->nomor_transaksi }}</td>
                            <td data-label="Santri">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $item->santri->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->santri->nis }}</p>
                                </div>
                            </td>
                            <td data-label="Tanggal">{{ tanggal_indonesia($item->tanggal_pembayaran) }}</td>
                            <td data-label="Metode">{{ $item->metode->label() }}</td>
                            <td data-label="Total" class="text-right font-medium text-slate-900">{{ rupiah($item->total) }}</td>
                            <td data-label="Status"><x-status-badge :status="$item->status->value" /></td>
                            <td data-label="Dokumen"><x-status-badge :status="$item->kelengkapan()" /></td>
                            <td data-label="Aksi" class="text-right">
                                <x-button variant="secondary" size="sm" :href="route($area.'.transaksi.show', $item)" icon="eye">Detail</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-card>
@endsection
