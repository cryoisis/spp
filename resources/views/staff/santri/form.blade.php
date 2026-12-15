@extends('layouts.staff')

@php
    $editing = $santri !== null;
@endphp

@section('judul', $editing ? 'Ubah Data Santri' : 'Tambah Santri')
@section('subjudul', $editing ? 'Perbarui identitas dan relasi akun santri' : 'Santri baru akan memperoleh akun portal dan tagihan sesuai tanggal masuk')

@section('konten')
    <div>
        <x-button variant="secondary" :href="route('bendahara.santri.index')" icon="arrow-left">Kembali ke daftar santri</x-button>
    </div>

    <form method="POST" action="{{ $editing ? route('bendahara.santri.update', $santri) : route('bendahara.santri.store') }}" class="space-y-6">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <x-card judul="Identitas santri" keterangan="Nama, NIS, kelas, dan tanggal masuk.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field label="Nama lengkap" for="nama" wajib class="sm:col-span-2">
                        <x-input id="nama" name="nama" :value="old('nama', $santri?->nama)" required maxlength="100" />
                    </x-field>

                    <x-field
                        label="NIS"
                        for="nis"
                        wajib
                        :hint="$editing ? 'NIS tidak dapat diubah karena menjadi identitas login portal.' : 'NIS juga menjadi identitas login portal santri.'"
                    >
                        <x-input id="nis" name="nis" :value="old('nis', $santri?->nis)" required maxlength="30" :readonly="$editing" />
                    </x-field>

                    <x-field label="Kelas" for="kelas" wajib>
                        <x-input id="kelas" name="kelas" :value="old('kelas', $santri?->kelas)" required maxlength="50" />
                    </x-field>

                    <x-field label="Tanggal masuk" for="tanggal_masuk" wajib hint="Tagihan dimulai dari bulan tanggal masuk." class="sm:col-span-2">
                        <x-input id="tanggal_masuk" name="tanggal_masuk" type="date" :value="old('tanggal_masuk', $santri?->tanggal_masuk?->format('Y-m-d') ?? now()->format('Y-m-d'))" required />
                    </x-field>

                    <label class="flex min-h-11 items-center gap-3 rounded-lg border border-slate-300 px-3 sm:col-span-2">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $santri?->aktif ?? true)) class="size-4 accent-mic-700">
                        <span class="text-sm font-medium text-slate-700">Santri aktif</span>
                    </label>
                </div>
            </x-card>

            <x-card judul="Akun portal" keterangan="Bendahara membuat dan menghubungkan akun. Akun tidak dihapus, hanya dinonaktifkan.">
                @if ($editing && $akunPortal->isNotEmpty())
                    <ul class="-mt-1 mb-5 divide-y divide-slate-100 border-b border-slate-100 pb-2 text-sm">
                        @foreach ($akunPortal as $akun)
                            <li class="py-3">
                                <p class="font-medium text-slate-900">{{ $akun->name }}</p>
                                <p class="text-xs text-slate-500">{{ $akun->pivot->jenis_hubungan->label() }} · {{ $akun->aktif ? 'Aktif' : 'Nonaktif' }}</p>
                                <p class="mt-1 font-mono text-xs text-slate-500">
                                    {{ $akun->loginIdentifiers->map(fn ($identifier) => strtoupper($identifier->jenis->value).': '.$identifier->identifier)->join(' · ') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="space-y-4">
                    <x-field label="Kata sandi akun NIS" for="password_portal" hint="Hanya diisi saat membuat atau mengatur ulang kata sandi.">
                        <x-input id="password_portal" name="password_portal" minlength="6" maxlength="100" autocomplete="new-password" placeholder="Kosongkan untuk memakai NIS" />
                    </x-field>

                    <div class="space-y-4 rounded-lg border border-slate-200 p-4">
                        <div>
                            <p class="text-sm font-medium text-slate-900">Hubungkan akun wali (opsional)</p>
                            <p class="text-xs text-slate-500">Satu NIK wali dapat dihubungkan ke beberapa santri.</p>
                        </div>

                        <x-field label="NIK wali" for="nik_wali">
                            <x-input id="nik_wali" name="nik_wali" inputmode="numeric" :value="old('nik_wali')" maxlength="16" placeholder="16 angka" />
                        </x-field>
                        <x-field label="Nama wali" for="nama_wali">
                            <x-input id="nama_wali" name="nama_wali" :value="old('nama_wali')" maxlength="100" placeholder="Diperlukan untuk akun wali baru" />
                        </x-field>
                        <x-field label="Kata sandi akun wali" for="password_wali">
                            <x-input id="password_wali" name="password_wali" minlength="6" maxlength="100" placeholder="Kosongkan untuk memakai NIK" />
                        </x-field>
                    </div>
                </div>
            </x-card>
        </div>

        <p class="text-sm text-slate-500">
            Menyimpan santri aktif akan menyinkronkan tagihan tanpa membuat data ganda. Santri nonaktif tidak memperoleh tagihan baru, tetapi seluruh riwayat tetap tersimpan.
        </p>

        <div class="flex flex-wrap justify-end gap-2">
            <x-button variant="secondary" :href="$editing ? route('bendahara.santri.show', $santri) : route('bendahara.santri.index')">Batal</x-button>
            <x-button type="submit" icon="check-circle">{{ $editing ? 'Simpan perubahan' : 'Simpan santri' }}</x-button>
        </div>
    </form>
@endsection
