@extends('layouts.staff')

@php
    $area = staff_area();
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
    $totalTagihanSantri = (int) $rekapSantri->sum('total');
    $totalDibayarSantri = (int) $rekapSantri->sum('dibayar');
    $totalSisaSantri = (int) $rekapSantri->sum('sisa');
@endphp

@section('judul', 'Rekapitulasi')
@section('subjudul', 'Ringkasan pembayaran '.$labelPeriode)

@section('konten')
    <x-card>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <x-filter-periode :action="route($area.'.rekap.index')" :periode="$periode" :opsi="$opsiPeriode" />

            @if (bisa_mutasi())
                <x-button :href="route('bendahara.rekap.export', $periode)" icon="download">Ekspor Excel</x-button>
            @else
                <p class="inline-flex min-h-11 items-center gap-2 text-sm text-slate-500">
                    <x-icon name="eye" class="size-4" />
                    Ekspor hanya tersedia untuk Bendahara
                </p>
            @endif
        </div>
    </x-card>

    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Total Tagihan" :nilai="rupiah($ringkasan['total_tagihan'])" :keterangan="$ringkasan['jumlah_tagihan'].' tagihan periode ini'" />
        <x-stat-card label="Total Diterima" :nilai="rupiah($ringkasan['total_diterima'])" keterangan="Alokasi transaksi aktif" tone="hijau" />
        <x-stat-card label="Lunas" :nilai="$ringkasan['jumlah_lunas']" keterangan="Tagihan sudah dialokasikan" tone="hijau" />
        <x-stat-card label="Belum Bayar" :nilai="$ringkasan['jumlah_belum']" :keterangan="$ringkasan['jumlah_terlewat'].' di antaranya terlewatkan'" tone="kuning" />
        <x-stat-card label="Terlewatkan" :nilai="$ringkasan['jumlah_terlewat']" keterangan="Melewati jatuh tempo" tone="merah" />
        <x-stat-card label="Menunggu Dokumen" :nilai="$ringkasan['transaksi_menunggu_dokumen']" keterangan="Transaksi belum lengkap" tone="oranye" />
    </div>

    @if ($ringkasan['transaksi_menunggu_dokumen'] > 0)
        <div class="flex flex-col gap-3 rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-900 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-start gap-2">
                <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
                <span>{{ $ringkasan['transaksi_menunggu_dokumen'] }} transaksi aktif pada periode ini belum lengkap dokumennya.</span>
            </p>
            <x-button variant="secondary" size="sm" :href="route($area.'.riwayat.index', ['status' => 'menunggu_dokumen'])" icon="arrow-right">Lihat transaksi</x-button>
        </div>
    @endif

    <x-card judul="Rekap per santri" keterangan="Nominal tagihan, penerimaan, dan sisa per santri pada periode terpilih." flush>
        <x-slot:aksi>{{ $rekapSantri->count() }} santri memiliki tagihan</x-slot:aksi>

        @if ($rekapSantri->isEmpty())
            <x-empty judul="Belum ada tagihan pada periode ini." keterangan="Tetapkan tarif semester agar tagihan santri aktif terbentuk." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Santri</th>
                        <th class="text-right">Total Tagihan</th>
                        <th class="text-right">Diterima</th>
                        <th class="text-right">Sisa</th>
                        <th>Status Tagihan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rekapSantri as $baris)
                        <tr>
                            <td data-label="Santri">
                                <div>
                                    <a href="{{ route($area.'.santri.show', $baris['santri']) }}" class="font-medium text-mic-800 hover:underline">{{ $baris['santri']->nama }}</a>
                                    <p class="font-mono text-xs text-slate-500">{{ $baris['santri']->nis }} · {{ $baris['santri']->kelas }}</p>
                                </div>
                            </td>
                            <td data-label="Total Tagihan" class="text-right">{{ rupiah($baris['total']) }}</td>
                            <td data-label="Diterima" class="text-right font-medium text-emerald-700">{{ rupiah($baris['dibayar']) }}</td>
                            <td data-label="Sisa" class="text-right font-medium {{ $baris['sisa'] > 0 ? 'text-rose-700' : 'text-slate-500' }}">{{ rupiah($baris['sisa']) }}</td>
                            <td data-label="Status Tagihan">
                                <div class="flex flex-wrap gap-1 max-md:justify-end">
                                    @if ($baris['lunas'] > 0)
                                        <x-status-badge status="lunas" :label="'Lunas '.$baris['lunas']" />
                                    @endif
                                    @if ($baris['belum'] > 0)
                                        <x-status-badge status="belum_bayar" :label="'Belum '.$baris['belum']" />
                                    @endif
                                    @if ($baris['terlewat'] > 0)
                                        <x-status-badge status="terlewatkan" :label="'Terlewat '.$baris['terlewat']" />
                                    @endif
                                </div>
                            </td>
                            <td data-label="Aksi" class="text-right">
                                <x-button variant="secondary" size="sm" :href="route($area.'.santri.show', $baris['santri'])" icon="eye">Detail</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td data-label="Total">Total seluruh santri</td>
                        <td data-label="Total Tagihan" class="text-right">{{ rupiah($totalTagihanSantri) }}</td>
                        <td data-label="Diterima" class="text-right">{{ rupiah($totalDibayarSantri) }}</td>
                        <td data-label="Sisa" class="text-right">{{ rupiah($totalSisaSantri) }}</td>
                        <td class="max-md:hidden"></td>
                        <td class="max-md:hidden"></td>
                    </tr>
                </tfoot>
            </x-table>

            <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">
                Total pada tabel mengikuti filter tahun ajaran dan semester yang aktif.
                @if (bisa_mutasi())
                    Ekspor Excel memakai data yang sama.
                @endif
            </p>
        @endif
    </x-card>
@endsection
