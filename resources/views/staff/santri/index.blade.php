@extends('layouts.staff')

@php
    $area = staff_area();
@endphp

@section('judul', 'Data Santri')
@section('subjudul', 'Kelola identitas santri, akun portal, dan relasi wali')

@section('konten')
    <x-card>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <form method="GET" action="{{ route($area.'.santri.index') }}" class="grid flex-1 gap-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
                <x-field label="Cari santri" for="q">
                    <x-search id="q" name="q" :value="$pencarian" placeholder="Nama, NIS, atau kelas" />
                </x-field>
                <x-field label="Status" for="status">
                    <x-select id="status" name="status">
                        <option value="semua" @selected($status === 'semua')>Semua ({{ $jumlahAktif + $jumlahNonaktif }})</option>
                        <option value="aktif" @selected($status === 'aktif')>Aktif ({{ $jumlahAktif }})</option>
                        <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif ({{ $jumlahNonaktif }})</option>
                    </x-select>
                </x-field>
                <x-button type="submit" icon="search">Cari</x-button>
            </form>

            @if (bisa_mutasi())
                <x-button :href="route('bendahara.santri.create')" icon="plus">Tambah Santri</x-button>
            @endif
        </div>
    </x-card>

    <x-card judul="Daftar santri" flush>
        @if ($santris->isNotEmpty())
            <x-slot:aksi>{{ $santris->total() }} data ditemukan</x-slot:aksi>
        @endif

        @if ($santris->isEmpty())
            <x-empty judul="Tidak ada data santri." keterangan="Ubah kata kunci pencarian atau tambahkan santri baru." />
        @else
            <x-table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NIS</th>
                        <th>Kelas</th>
                        <th>Tanggal Masuk</th>
                        <th>Akun</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($santris as $santri)
                        <tr>
                            <td data-label="Nama">
                                <a href="{{ route($area.'.santri.show', $santri) }}" class="font-medium text-mic-800 hover:underline">{{ $santri->nama }}</a>
                            </td>
                            <td data-label="NIS" class="font-mono text-xs">{{ $santri->nis }}</td>
                            <td data-label="Kelas">{{ $santri->kelas }}</td>
                            <td data-label="Tanggal Masuk">{{ tanggal_indonesia($santri->tanggal_masuk) }}</td>
                            <td data-label="Akun">{{ $santri->users_count }} akun</td>
                            <td data-label="Status"><x-status-badge :status="$santri->aktif ? 'aktif' : 'nonaktif'" /></td>
                            <td data-label="Aksi">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <x-button variant="secondary" size="sm" :href="route($area.'.santri.show', $santri)" icon="eye">Detail</x-button>
                                    @if (bisa_mutasi())
                                        <x-button variant="secondary" size="sm" :href="route('bendahara.santri.edit', $santri)" icon="pencil">Ubah</x-button>
                                        <form method="POST" action="{{ route('bendahara.santri.toggle', $santri) }}">
                                            @csrf
                                            <input type="hidden" name="aktif" value="{{ $santri->aktif ? 0 : 1 }}">
                                            <x-button type="submit" size="sm" :variant="$santri->aktif ? 'danger' : 'success'" icon="power">
                                                {{ $santri->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-button>
                                        </form>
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
