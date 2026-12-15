@extends('layouts.portal')

@php
    $dokumenTerkini = $transaksi->dokumenTerkini();
    $jenisWajib = $transaksi->jenisDokumenWajib();
    $tagihanPertama = $transaksi->details->first()?->tagihan;
    $labelPeriode = $tagihanPertama
        ? \App\Services\Semester::labelPeriode($tagihanPertama->tahun_ajaran, $tagihanPertama->semester)
        : '—';
@endphp

@section('judul', 'Detail Transaksi')
@section('subjudul', $transaksi->nomor_transaksi.' — '.$transaksi->santri->nama)

@section('konten')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button variant="secondary" :href="route('portal.transaksi', ['santri' => $santri->id])" icon="arrow-left">Kembali ke transaksi saya</x-button>
        <div class="flex flex-wrap gap-2">
            <x-status-badge :status="$transaksi->status->value" />
            <x-status-badge :status="$transaksi->kelengkapan()" />
        </div>
    </div>

    @if ($transaksi->status === \App\Enums\StatusTransaksi::Dibatalkan)
        <div role="alert" class="space-y-2 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-medium">Transaksi ini dibatalkan oleh Bendahara.</p>
            <p class="text-xs">Dibatalkan {{ waktu_indonesia($transaksi->dibatalkan_pada) }}. Tagihan terkait kembali berstatus belum lunas.</p>
            <p class="rounded-lg bg-white/70 px-3 py-2 text-xs"><span class="font-medium">Alasan:</span> {{ $transaksi->alasan_pembatalan }}</p>
        </div>
    @endif

    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <p class="text-sm text-slate-500">Total transaksi</p>
                <p class="mt-1 text-3xl font-semibold text-mic-800">{{ rupiah($transaksi->total) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $transaksi->details->count() }} tagihan · {{ $transaksi->metode->label() }}</p>
            </div>
            <div class="text-right">
                <p class="text-sm text-slate-500">Santri</p>
                <p class="mt-1 text-sm font-medium text-slate-900">{{ $transaksi->santri->nama }}</p>
                <p class="font-mono text-xs text-slate-500">{{ $transaksi->santri->nis }} · {{ $transaksi->santri->kelas }}</p>
            </div>
        </div>

        <dl class="grid gap-5 pt-5 sm:grid-cols-2 lg:grid-cols-3">
            <x-detail label="Nomor transaksi"><span class="font-mono">{{ $transaksi->nomor_transaksi }}</span></x-detail>
            <x-detail label="Tanggal pembayaran">{{ tanggal_indonesia($transaksi->tanggal_pembayaran) }}</x-detail>
            <x-detail label="Waktu pencatatan">{{ waktu_indonesia($transaksi->dicatat_pada) }}</x-detail>
            <x-detail label="Petugas pencatat">{{ $transaksi->dicatatOleh?->name ?? 'Bendahara' }}</x-detail>
            <x-detail label="Periode">{{ $labelPeriode }}</x-detail>
            <x-detail label="Status dokumen"><x-status-badge :status="$transaksi->kelengkapan()" /></x-detail>
        </dl>
    </x-card>

    <x-card judul="Rincian tagihan" keterangan="Bulan yang dilunasi melalui transaksi ini." flush>
        <x-table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Periode</th>
                    <th>Jatuh Tempo</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaksi->details->sortBy(fn ($detail) => $detail->tagihan?->bulan) as $detail)
                    <tr>
                        <td data-label="Bulan" class="font-medium text-slate-900">
                            {{ $detail->tagihan ? \App\Services\Semester::namaBulan($detail->tagihan->bulan).' '.$detail->tagihan->tahun : '—' }}
                        </td>
                        <td data-label="Periode">
                            {{ $detail->tagihan ? \App\Services\Semester::labelPeriode($detail->tagihan->tahun_ajaran, $detail->tagihan->semester) : '—' }}
                        </td>
                        <td data-label="Jatuh Tempo">{{ $detail->tagihan ? tanggal_indonesia($detail->tagihan->jatuh_tempo) : '—' }}</td>
                        <td data-label="Nominal" class="text-right font-medium text-slate-900">{{ rupiah($detail->nominal) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="max-md:hidden">Total</td>
                    <td data-label="Total" class="text-right">{{ rupiah($transaksi->total) }}</td>
                </tr>
            </tfoot>
        </x-table>
    </x-card>

    <x-card judul="Dokumen pembayaran" keterangan="Dokumen privat. Tautan hanya dapat dibuka oleh akun yang berhak." flush>
        <x-slot:aksi>
            <x-status-badge :status="$transaksi->kelengkapan()" />
        </x-slot:aksi>

        <div class="grid gap-6 p-5 sm:grid-cols-2">
            @foreach (\App\Enums\JenisDokumen::opsi() as $jenis => $label)
                @php
                    $dipakai = $jenis === $jenisWajib->value;
                    $dokumen = $dokumenTerkini->get($jenis);
                @endphp
                <div class="rounded-lg border p-4 {{ $dipakai ? 'border-mic-600 bg-mic-50' : 'border-slate-200 bg-slate-50' }}">
                    <p class="text-sm font-medium {{ $dipakai ? 'text-mic-900' : 'text-slate-500' }}">{{ $label }}</p>
                    <p class="text-xs {{ $dipakai ? 'text-mic-700' : 'text-slate-400' }}">
                        {{ $dipakai ? 'Wajib untuk metode '.$transaksi->metode->label().'.' : 'Tidak dipakai untuk metode '.$transaksi->metode->label().'.' }}
                    </p>

                    @if ($dokumen)
                        <p class="mt-3 truncate text-xs font-medium {{ $dipakai ? 'text-slate-700' : 'text-slate-500' }}" title="{{ $dokumen->nama_asli }}">{{ $dokumen->nama_asli }}</p>
                        <p class="text-xs {{ $dipakai ? 'text-slate-500' : 'text-slate-400' }}">Versi {{ $dokumen->versi }} · {{ $dokumen->ukuranTampil() }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-button variant="secondary" size="sm" :href="route('dokumen.unduh', $dokumen)" target="_blank" rel="noopener" icon="eye">Lihat dokumen</x-button>
                            <x-button variant="secondary" size="sm" :href="route('dokumen.unduh', ['dokumen' => $dokumen, 'unduh' => 1])" icon="download">Unduh</x-button>
                        </div>
                    @elseif ($dipakai)
                        <p class="mt-3 text-xs text-amber-800">Dokumen belum diunggah oleh Bendahara.</p>
                    @else
                        <p class="mt-3 text-xs text-slate-400">Tidak diperlukan untuk transaksi ini.</p>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="border-t border-slate-200 bg-slate-50 px-5 py-3 text-xs text-slate-500">
            Status transaksi tetap <strong class="font-medium text-slate-700">Aktif</strong> meskipun dokumen belum lengkap. Kelengkapan dokumen ditandai terpisah sebagai <strong class="font-medium text-slate-700">Menunggu Dokumen</strong>.
        </p>
    </x-card>
@endsection
