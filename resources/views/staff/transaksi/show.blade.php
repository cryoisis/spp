@extends('layouts.staff')

@php
    $area = staff_area();
    $dokumenTerkini = $transaksi->dokumenTerkini();
    $jenisWajib = $transaksi->jenisDokumenWajib();
    $ukuranMaksimal = number_format(config('spp.max_dokumen_kb') / 1024, 0, ',', '.');
    $formatDokumen = strtoupper(implode(', ', config('spp.ekstensi_dokumen')));
@endphp

@section('judul', 'Detail Transaksi')
@section('subjudul', $transaksi->nomor_transaksi.' — '.$transaksi->santri->nama)

@section('konten')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button variant="secondary" :href="route($area.'.riwayat.index')" icon="arrow-left">Kembali ke riwayat transaksi</x-button>

        <div class="flex flex-wrap gap-2">
            <x-status-badge :status="$transaksi->status->value" />
            <x-status-badge :status="$transaksi->kelengkapan()" />
        </div>
    </div>

    @if ($transaksi->status === \App\Enums\StatusTransaksi::Dibatalkan)
        <div role="alert" class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <x-icon name="alert" class="mt-0.5 size-5 shrink-0 text-rose-600" />
            <div class="space-y-2">
                <p class="font-medium">Transaksi ini telah dibatalkan.</p>
                <p class="text-xs">
                    Dibatalkan {{ waktu_indonesia($transaksi->dibatalkan_pada) }}
                    oleh {{ $transaksi->dibatalkanOleh?->name ?? 'petugas' }}.
                </p>
                <p class="rounded-lg bg-white/70 px-3 py-2 text-xs"><span class="font-medium">Alasan:</span> {{ $transaksi->alasan_pembatalan }}</p>
                <p class="text-xs">Tagihan terkait kembali berstatus belum lunas. Catatan dan dokumen tetap tersimpan untuk audit.</p>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card judul="Informasi transaksi" keterangan="Dihitung otomatis dari {{ $transaksi->details->count() }} tagihan yang dipilih.">
            <x-slot:aksi>
                <span class="text-sm font-medium text-slate-900">{{ $transaksi->metode->label() }}</span>
            </x-slot:aksi>

            <p class="text-3xl font-semibold text-mic-800">{{ rupiah($transaksi->total) }}</p>

            <dl class="mt-5 grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <x-detail label="Santri">
                    <div>
                        <a href="{{ route($area.'.santri.show', $transaksi->santri) }}" class="text-mic-800 hover:underline">{{ $transaksi->santri->nama }}</a>
                        <p class="font-mono text-xs font-normal text-slate-500">{{ $transaksi->santri->nis }} · {{ $transaksi->santri->kelas }}</p>
                    </div>
                </x-detail>
                <x-detail label="Nomor transaksi"><span class="font-mono">{{ $transaksi->nomor_transaksi }}</span></x-detail>
                <x-detail label="Tanggal pembayaran">{{ tanggal_indonesia($transaksi->tanggal_pembayaran) }}</x-detail>
                <x-detail label="Waktu pencatatan">{{ waktu_indonesia($transaksi->dicatat_pada) }}</x-detail>
                <x-detail label="Petugas pencatat">{{ $transaksi->dicatatOleh?->name ?? 'Pengguna terhapus' }}</x-detail>
                <x-detail label="Status dokumen"><x-status-badge :status="$transaksi->kelengkapan()" /></x-detail>
            </dl>
        </x-card>

        <x-card judul="Rincian tagihan" keterangan="Tagihan yang dialokasikan pada transaksi ini.">
            <ul class="-mt-2 divide-y divide-slate-100 text-sm">
                @foreach ($transaksi->details->sortBy(fn ($detail) => $detail->tagihan?->bulan) as $detail)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <p class="font-medium text-slate-900">
                                {{ $detail->tagihan ? \App\Services\Semester::namaBulan($detail->tagihan->bulan).' '.$detail->tagihan->tahun : 'Tagihan tidak ditemukan' }}
                            </p>
                            @if ($detail->tagihan)
                                <p class="text-xs text-slate-500">
                                    {{ \App\Services\Semester::labelPeriode($detail->tagihan->tahun_ajaran, $detail->tagihan->semester) }}
                                    · jatuh tempo {{ tanggal_indonesia($detail->tagihan->jatuh_tempo) }}
                                </p>
                            @endif
                        </div>
                        <p class="shrink-0 font-medium text-slate-900">{{ rupiah($detail->nominal) }}</p>
                    </li>
                @endforeach
            </ul>

            <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-4">
                <p class="text-sm font-medium text-slate-700">Total</p>
                <p class="text-base font-semibold text-mic-800">{{ rupiah($transaksi->total) }}</p>
            </div>
        </x-card>
    </div>

    <x-card judul="Dokumen pembayaran" keterangan="Kelengkapan dokumen terpisah dari status transaksi." flush>
        <x-slot:aksi>
            <x-status-badge :status="$transaksi->kelengkapan()" />
        </x-slot:aksi>

        <div class="grid gap-6 p-5 lg:grid-cols-2">
            @foreach ($jenisDokumen as $jenis => $label)
                @php
                    $dipakai = $jenis === $jenisWajib->value;
                    $dokumen = $dokumenTerkini->get($jenis);
                @endphp
                <div class="rounded-lg border p-4 {{ $dipakai ? 'border-mic-600 bg-mic-50' : 'border-slate-200 bg-slate-50' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium {{ $dipakai ? 'text-mic-900' : 'text-slate-500' }}">{{ $label }}</p>
                            <p class="text-xs {{ $dipakai ? 'text-mic-700' : 'text-slate-400' }}">
                                {{ $dipakai ? 'Wajib untuk metode '.$transaksi->metode->label().'.' : 'Tidak dipakai untuk metode '.$transaksi->metode->label().'.' }}
                            </p>
                        </div>

                        @if ($dokumen)
                            <x-badge :tone="$dipakai ? 'mic' : 'netral'">Versi {{ $dokumen->versi }}</x-badge>
                        @elseif ($dipakai)
                            <x-badge tone="kuning">Belum ada</x-badge>
                        @else
                            <x-badge>Tidak dipakai</x-badge>
                        @endif
                    </div>

                    @if ($dokumen)
                        <p class="mt-3 truncate text-xs font-medium {{ $dipakai ? 'text-slate-700' : 'text-slate-500' }}" title="{{ $dokumen->nama_asli }}">{{ $dokumen->nama_asli }}</p>
                        <p class="text-xs {{ $dipakai ? 'text-slate-500' : 'text-slate-400' }}">
                            {{ $dokumen->ukuranTampil() }} · diunggah {{ waktu_indonesia($dokumen->created_at) }}
                            oleh {{ $dokumen->diunggahOleh?->name ?? 'pengguna' }}
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-button variant="secondary" size="sm" :href="route('dokumen.unduh', $dokumen)" target="_blank" rel="noopener" icon="eye">Pratinjau</x-button>
                            <x-button variant="secondary" size="sm" :href="route('dokumen.unduh', ['dokumen' => $dokumen, 'unduh' => 1])" icon="download">Unduh</x-button>
                        </div>
                    @elseif ($dipakai)
                        <p class="mt-3 text-xs text-amber-800">
                            {{ $transaksi->aktif() && bisa_mutasi() ? 'Unggah dokumen melalui formulir di bawah.' : 'Dokumen belum tersedia untuk diunduh.' }}
                        </p>
                    @else
                        <p class="mt-3 text-xs text-slate-400">Tidak diperlukan untuk transaksi ini.</p>
                    @endif
                </div>
            @endforeach
        </div>

        @if (bisa_mutasi() && $transaksi->aktif() && $transaksi->menungguDokumen())
            <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                <form method="POST" action="{{ route('bendahara.transaksi.dokumen', $transaksi) }}" enctype="multipart/form-data" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                    @csrf
                    <input type="hidden" name="jenis" value="{{ $jenisWajib->value }}">
                    <x-field :label="'Berkas '.$jenisWajib->label()" for="berkas" :hint="$formatDokumen.' · maksimal '.$ukuranMaksimal.' MB per berkas. Hanya dokumen sesuai metode pembayaran yang dapat diunggah.'" class="flex-1">
                        <x-input id="berkas" name="berkas" type="file" required accept=".jpg,.jpeg,.png,.pdf" class="py-2 file:mr-3 file:rounded-md file:border-0 file:bg-mic-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white" />
                    </x-field>
                    <x-button type="submit" icon="upload">Unggah dokumen</x-button>
                </form>
                <p class="mt-3 text-xs text-slate-500">Mengunggah dokumen yang sama akan membuat versi baru. Versi lama tetap tersimpan.</p>
            </div>
        @elseif ($transaksi->aktif() && ! $transaksi->menungguDokumen())
            <div class="flex items-start gap-2 border-t border-slate-200 bg-mic-50 px-5 py-4 text-sm text-mic-800">
                <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0" />
                <span>Dokumen wajib untuk transaksi ini sudah lengkap. Formulir unggah disembunyikan; unggah ulang tidak diperlukan.</span>
            </div>
        @elseif (! $transaksi->aktif())
            <p class="border-t border-slate-200 px-5 py-4 text-sm text-slate-500">
                Dokumen tidak dapat diunggah pada transaksi yang sudah dibatalkan.
            </p>
        @endif
    </x-card>

    <x-card judul="Riwayat versi dokumen" keterangan="Arsip lama tidak dihapus agar jejak audit tetap utuh." flush>
        @if ($transaksi->dokumens->isEmpty())
            <x-empty judul="Belum ada dokumen yang diunggah." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>Versi</th>
                        <th>Berkas</th>
                        <th>Diunggah</th>
                        <th>Ukuran</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi->dokumens as $dokumen)
                        <tr>
                            <td data-label="Jenis">{{ $dokumen->jenis->label() }}</td>
                            <td data-label="Versi" class="font-medium text-slate-900">v{{ $dokumen->versi }}</td>
                            <td data-label="Berkas">
                                <div class="min-w-0">
                                    <p class="max-w-56 truncate font-medium text-slate-900 max-md:ml-auto" title="{{ $dokumen->nama_asli }}">{{ $dokumen->nama_asli }}</p>
                                    <p class="text-xs text-slate-500">{{ $dokumen->mime_type }}</p>
                                </div>
                            </td>
                            <td data-label="Diunggah">
                                <div>
                                    {{ waktu_indonesia($dokumen->created_at) }}
                                    <p class="text-xs text-slate-500">{{ $dokumen->diunggahOleh?->name ?? 'pengguna' }}</p>
                                </div>
                            </td>
                            <td data-label="Ukuran">{{ $dokumen->ukuranTampil() }}</td>
                            <td data-label="Aksi">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-button variant="secondary" size="sm" :href="route('dokumen.unduh', $dokumen)" target="_blank" rel="noopener" icon="eye">Pratinjau</x-button>
                                    <x-button variant="secondary" size="sm" :href="route('dokumen.unduh', ['dokumen' => $dokumen, 'unduh' => 1])" icon="download">Unduh</x-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-card>

    <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <x-card judul="Riwayat aktivitas" keterangan="Jejak pencatatan, unggah dokumen, dan pembatalan." flush>
            @if ($transaksi->logs->isEmpty())
                <x-empty judul="Belum ada aktivitas tercatat." />
            @else
                <ol class="divide-y divide-slate-100 px-5">
                    @foreach ($transaksi->logs as $log)
                        <li class="py-3">
                            <p class="text-sm font-medium text-slate-900">{{ $log->aksi->label() }}</p>
                            <p class="text-sm text-slate-600">{{ $log->keterangan }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ waktu_indonesia($log->created_at) }} · {{ $log->user?->name ?? 'pengguna' }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-card>

        <x-card judul="Pembatalan transaksi" keterangan="Pembatalan tidak menghapus data dan wajib disertai alasan.">
            @if (! $transaksi->aktif())
                <p class="text-sm text-slate-500">
                    Transaksi sudah dibatalkan
                    {{ waktu_indonesia($transaksi->dibatalkan_pada) }}
                    oleh {{ $transaksi->dibatalkanOleh?->name ?? 'petugas' }}.
                </p>
            @elseif (bisa_mutasi())
                <form method="POST" action="{{ route('bendahara.transaksi.batal', $transaksi) }}" class="space-y-4" onsubmit="return confirm('Batalkan transaksi {{ $transaksi->nomor_transaksi }}? Tagihan terkait akan kembali belum lunas dan riwayat tetap tersimpan.');">
                    @csrf
                    <x-field label="Alasan pembatalan" for="alasan" wajib hint="Minimal 10 karakter. Alasan disimpan pada jejak audit.">
                        <x-textarea id="alasan" name="alasan" rows="3" required minlength="10" maxlength="500" placeholder="Contoh: Salah memilih bulan tagihan, pembayaran sebenarnya untuk bulan berikutnya.">{{ old('alasan') }}</x-textarea>
                    </x-field>
                    <x-button type="submit" variant="danger" icon="x">Batalkan transaksi</x-button>
                </form>
            @else
                <p class="text-sm text-slate-500">Mode baca-saja. Pembatalan transaksi hanya dapat dilakukan oleh Bendahara.</p>
            @endif
        </x-card>
    </div>
@endsection
