@extends('layouts.portal')

@section('judul', 'Transaksi Saya')
@section('subjudul', $santri->nama.' — riwayat pencatatan pembayaran')

@section('konten')
    <x-card>
        <div class="grid gap-6 lg:grid-cols-2 lg:items-end">
            @if ($santriList->count() > 1)
                <form method="GET" action="{{ route('portal.transaksi') }}">
                    <input type="hidden" name="status" value="{{ $status }}">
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

            <form method="GET" action="{{ route('portal.transaksi') }}" class="flex flex-wrap items-end gap-4">
                <input type="hidden" name="santri" value="{{ $santri->id }}">
                <x-field label="Status transaksi" for="status">
                    <x-select id="status" name="status">
                        <option value="semua" @selected($status === 'semua')>Semua status</option>
                        <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                        <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
                    </x-select>
                </x-field>
                <x-button type="submit" icon="filter">Tampilkan</x-button>
            </form>
        </div>

        <p class="mt-5 border-t border-slate-100 pt-5 text-sm text-slate-500">
            Kelengkapan dokumen ditampilkan terpisah dari status transaksi. Dokumen bersifat privat dan hanya dapat dibuka oleh akun yang berhak.
        </p>
    </x-card>

    <x-card judul="Daftar transaksi" keterangan="Transaksi pembayaran yang tercatat untuk santri ini." flush>
        <x-slot:aksi>{{ $transaksi->total() }} transaksi</x-slot:aksi>

        @if ($transaksi->isEmpty())
            <x-empty judul="Belum ada transaksi." keterangan="Ubah filter status atau hubungi Bendahara bila pembayaran belum tercatat." />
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
                    @foreach ($transaksi as $item)
                        <tr>
                            <td data-label="Nomor" class="font-mono text-xs">{{ $item->nomor_transaksi }}</td>
                            <td data-label="Tanggal">{{ tanggal_indonesia($item->tanggal_pembayaran) }}</td>
                            <td data-label="Metode">{{ $item->metode->label() }}</td>
                            <td data-label="Total" class="text-right font-medium text-slate-900">{{ rupiah($item->total) }}</td>
                            <td data-label="Status"><x-status-badge :status="$item->status->value" /></td>
                            <td data-label="Dokumen"><x-status-badge :status="$item->kelengkapan()" /></td>
                            <td data-label="Aksi" class="text-right">
                                <x-button variant="secondary" size="sm" :href="route('portal.transaksi.show', $item)" icon="eye">Detail</x-button>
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
