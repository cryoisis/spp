@extends('layouts.staff')

@php
    $area = staff_area();
    $tagihanPerPeriode = $santri->tagihans
        ->sortBy([['tahun', 'desc'], ['bulan', 'desc']])
        ->groupBy(fn ($tagihan) => $tagihan->tahun_ajaran.'|'.$tagihan->semester);
@endphp

@section('judul', 'Detail Santri')
@section('subjudul', $santri->nama.' · '.$santri->nis)

@section('konten')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button variant="secondary" :href="route($area.'.santri.index')" icon="arrow-left">Kembali ke daftar santri</x-button>

        @if (bisa_mutasi())
            <div class="flex flex-wrap gap-2">
                <x-button variant="secondary" :href="route('bendahara.santri.edit', $santri)" icon="pencil">Ubah data</x-button>
                <form method="POST" action="{{ route('bendahara.santri.toggle', $santri) }}" onsubmit="return confirm('{{ $santri->aktif ? 'Nonaktifkan' : 'Aktifkan' }} santri {{ $santri->nama }}? Riwayat dan tagihan lama tetap tersimpan.');">
                    @csrf
                    <input type="hidden" name="aktif" value="{{ $santri->aktif ? 0 : 1 }}">
                    <x-button type="submit" :variant="$santri->aktif ? 'danger' : 'success'" icon="power">
                        {{ $santri->aktif ? 'Nonaktifkan santri' : 'Aktifkan santri' }}
                    </x-button>
                </form>
            </div>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card judul="Identitas santri" keterangan="Data induk yang digunakan pada tagihan dan portal.">
            <x-slot:aksi>
                <x-status-badge :status="$santri->aktif ? 'aktif' : 'nonaktif'" />
            </x-slot:aksi>

            <dl class="grid gap-5 sm:grid-cols-2">
                <x-detail label="Nama lengkap">{{ $santri->nama }}</x-detail>
                <x-detail label="NIS"><span class="font-mono">{{ $santri->nis }}</span></x-detail>
                <x-detail label="Kelas">{{ $santri->kelas }}</x-detail>
                <x-detail label="Tanggal masuk">{{ tanggal_indonesia($santri->tanggal_masuk) }}</x-detail>
                <x-detail label="Jumlah tagihan">{{ $santri->tagihans->count() }} tagihan</x-detail>
                <x-detail label="Transaksi tercatat">{{ $santri->transaksiPembayarans->count() }} terakhir ditampilkan</x-detail>
            </dl>

            <p class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-500">
                Santri yang masuk di tengah semester hanya menerima tagihan sejak bulan masuk. Tagihan terbentuk otomatis dan tidak dihapus saat santri dinonaktifkan.
            </p>
        </x-card>

        <x-card judul="Akun &amp; relasi wali" keterangan="Akun portal yang terhubung dengan santri ini.">
            @if ($santri->users->isEmpty())
                <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">
                    Belum ada akun portal yang terhubung. Hubungkan melalui menu ubah data santri.
                </p>
            @else
                <ul class="-my-3 divide-y divide-slate-100">
                    @foreach ($santri->users as $akun)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $akun->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $akun->pivot->jenis_hubungan->label() }} · {{ $akun->aktif ? 'Aktif' : 'Nonaktif' }}</p>
                                </div>
                                @if (bisa_mutasi())
                                    <form method="POST" action="{{ route('bendahara.santri.akun.toggle', [$santri, $akun]) }}">
                                        @csrf
                                        <input type="hidden" name="aktif" value="{{ $akun->aktif ? 0 : 1 }}">
                                        <x-button type="submit" size="sm" :variant="$akun->aktif ? 'danger' : 'success'">
                                            {{ $akun->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-button>
                                    </form>
                                @endif
                            </div>

                            <ul class="mt-2 space-y-1">
                                @forelse ($akun->loginIdentifiers as $identifier)
                                    <li class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <x-badge>{{ $identifier->jenis->label() }}</x-badge>
                                        <span class="font-mono">{{ $identifier->identifier }}</span>
                                    </li>
                                @empty
                                    <li class="text-xs text-slate-400">Belum memiliki identifier login.</li>
                                @endforelse
                            </ul>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    <x-card judul="Tagihan santri" keterangan="Seluruh tagihan per semester, termasuk periode sebelumnya." flush>
        @if (bisa_mutasi())
            <x-slot:aksi>
                <x-button variant="secondary" size="sm" :href="route('bendahara.status.index')" icon="arrow-right">Buka status pembayaran</x-button>
            </x-slot:aksi>
        @endif

        @if ($tagihanPerPeriode->isEmpty())
            <x-empty judul="Belum ada tagihan." keterangan="Tagihan terbentuk setelah tarif semester ditetapkan." />
        @else
            <div class="divide-y divide-slate-200">
                @foreach ($tagihanPerPeriode as $kunci => $daftarTagihan)
                    @php
                        [$tahunAjaran, $semester] = explode('|', $kunci);
                        $tagihanUrut = $daftarTagihan->sortBy('bulan');
                        $total = (int) $tagihanUrut->sum('nominal');
                        $dibayar = (int) $tagihanUrut->filter(fn ($tagihan) => $tagihan->sudahLunas())->sum('nominal');
                    @endphp
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-slate-900">{{ \App\Services\Semester::labelPeriode($tahunAjaran, $semester) }}</h3>
                            <p class="text-sm text-slate-500">Diterima {{ rupiah($dibayar) }} dari {{ rupiah($total) }}</p>
                        </div>

                        <div class="mt-4 overflow-hidden rounded-lg border border-slate-200 max-md:border-0">
                            <x-table>
                                <thead>
                                    <tr>
                                        <th>Bulan</th>
                                        <th>Jatuh Tempo</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Status</th>
                                        <th>Pembayaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($tagihanUrut as $tagihan)
                                        @php
                                            $alokasi = $tagihan->alokasiAktif?->transaksi;
                                        @endphp
                                        <tr>
                                            <td data-label="Bulan" class="font-medium text-slate-900">{{ \App\Services\Semester::namaBulan($tagihan->bulan) }} {{ $tagihan->tahun }}</td>
                                            <td data-label="Jatuh Tempo">{{ tanggal_indonesia($tagihan->jatuh_tempo) }}</td>
                                            <td data-label="Nominal" class="text-right font-medium text-slate-900">{{ rupiah($tagihan->nominal) }}</td>
                                            <td data-label="Status">
                                                <div class="flex flex-wrap gap-1 md:justify-start">
                                                    <x-status-badge :status="$tagihan->statusTampilan()" />
                                                    @if ($tagihan->segeraBayar())
                                                        <x-status-badge status="segera_bayar" />
                                                    @endif
                                                </div>
                                            </td>
                                            <td data-label="Pembayaran">
                                                @if ($alokasi)
                                                    <div>
                                                        <a href="{{ route($area.'.transaksi.show', $alokasi) }}" class="font-medium text-mic-800 hover:underline">{{ $alokasi->nomor_transaksi }}</a>
                                                        <p class="text-xs text-slate-500">{{ $alokasi->metode->label() }} · {{ tanggal_indonesia($alokasi->tanggal_pembayaran) }}</p>
                                                    </div>
                                                @else
                                                    <span class="text-xs text-slate-400">Belum dibayar</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-card judul="Transaksi terbaru" keterangan="Lima pencatatan terakhir milik santri ini." flush>
        <x-slot:aksi>
            <x-button variant="secondary" size="sm" :href="route($area.'.riwayat.index', ['q' => $santri->nis])" icon="arrow-right">Riwayat lengkap</x-button>
        </x-slot:aksi>

        @if ($santri->transaksiPembayarans->isEmpty())
            <x-empty judul="Belum ada transaksi untuk santri ini." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th>Dokumen</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($santri->transaksiPembayarans as $item)
                        <tr>
                            <td data-label="Nomor" class="font-mono text-xs">{{ $item->nomor_transaksi }}</td>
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
