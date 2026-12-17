@extends('layouts.staff')

@php
    $area = staff_area();
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
@endphp

@section('judul', 'Tarif Semester')
@section('subjudul', 'Nominal global per semester â€” '.$labelPeriode)

@section('konten')
    <x-card>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <x-filter-periode :action="route($area.'.tarif.index')" :periode="$periode" :opsi="$opsiPeriode" />
            <p class="text-sm text-slate-500">{{ $jumlahSantriAktif }} santri aktif akan ditagih pada semester ini.</p>
        </div>
    </x-card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card :judul="'Tarif global periode '.$labelPeriode" keterangan="Satu nominal untuk seluruh santri aktif.">
            <x-slot:aksi>
                @if ($tarif)
                    <x-badge tone="mic">Tersimpan: {{ rupiah($tarif->nominal_semester) }}</x-badge>
                @else
                    <x-badge tone="kuning">Belum ditetapkan</x-badge>
                @endif
            </x-slot:aksi>

            @if (bisa_mutasi())
                <form
                    method="POST"
                    action="{{ route('bendahara.tarif.store') }}"
                    class="space-y-4"
                    onsubmit="return confirm('Simpan tarif ini? Nominal tagihan yang belum lunas akan diperbarui dan tagihan baru akan disinkronkan untuk seluruh santri aktif.');"
                >
                    @csrf
                    <input type="hidden" name="tahun_ajaran" value="{{ $periode['tahun_ajaran'] }}">
                    <input type="hidden" name="semester" value="{{ $periode['semester'] }}">

                    <x-field label="Nominal semester (Rp)" for="nominal_semester" hint="Nominal dibagi enam bulan. Lima bulan pertama dibulatkan ke bawah, bulan keenam menyerap sisa.">
                        <x-input
                            id="nominal_semester"
                            name="nominal_semester"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            :value="old('nominal_semester', $tarif?->nominal_semester ?? $nominalPratinjau)"
                            required
                            data-nominal
                        />
                    </x-field>

                    <x-button type="submit" icon="check-circle">{{ $tarif ? 'Perbarui tarif' : 'Simpan tarif' }}</x-button>
                </form>
            @else
                <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    Anda masuk sebagai Pimpinan. Tarif dan hasil sinkronisasi hanya dapat dilihat. Perubahan tarif dilakukan oleh Bendahara.
                </p>
            @endif

            <div class="mt-6 overflow-hidden rounded-lg border border-slate-200">
                <x-table :kartu="false">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pratinjau as $bulan)
                            <tr>
                                <td class="font-medium text-slate-900">{{ $bulan['label'] }}</td>
                                <td>Tanggal 10</td>
                                <td class="text-right font-medium text-slate-900" data-preview="{{ $loop->iteration }}">{{ rupiah($bulan['nominal']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">Total enam bulan</td>
                            <td class="text-right" data-total-preview>{{ rupiah($nominalPratinjau) }}</td>
                        </tr>
                    </tfoot>
                </x-table>
            </div>
        </x-card>

        <div class="space-y-6">
            <x-card judul="Penerbitan tagihan" keterangan="Buat tagihan bulanan untuk santri aktif pada periode ini.">
                <p class="text-sm text-slate-600">
                    Tagihan dibuat berdasarkan tarif periode <span class="font-medium text-slate-900">{{ $labelPeriode }}</span>.
                    Sistem tidak akan membuat tagihan ganda (idempoten).
                </p>

                @if (bisa_mutasi())
                    <form method="POST" action="{{ route('bendahara.tarif.terbitkan') }}" class="mt-4"
                        onsubmit="return confirm('Terbitkan tagihan untuk seluruh santri aktif pada periode {{ $labelPeriode }}?');">
                        @csrf
                        <input type="hidden" name="tahun_ajaran" value="{{ $periode['tahun_ajaran'] }}">
                        <input type="hidden" name="semester" value="{{ $periode['semester'] }}">
                        <x-button type="submit" icon="receipt" :disabled="! $tarif">Terbitkan tagihan periode ini</x-button>
                    </form>
                    @if (! $tarif)
                        <p class="mt-2 text-xs text-amber-700">Simpan tarif periode ini terlebih dahulu sebelum menerbitkan tagihan.</p>
                    @endif
                @else
                    <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                        Penerbitan tagihan dilakukan oleh Bendahara.
                    </p>
                @endif
            </x-card>

            <x-card judul="Aturan tagihan">
                <ul class="space-y-3 text-sm text-slate-600">
                    <li class="flex gap-2">
                        <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-mic-600" />
                        <span>Tagihan dapat diterbitkan manual dari halaman ini, dan juga disinkronkan otomatis saat tarif disimpan atau santri ditambahkan.</span>
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-mic-600" />
                        <span>Santri yang masuk di tengah semester hanya ditagih sejak bulan masuk.</span>
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-mic-600" />
                        <span>Tagihan lunas tidak berubah nominalnya saat tarif diperbarui.</span>
                    </li>
                    <li class="flex gap-2">
                        <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-mic-600" />
                        <span>Sinkronisasi bersifat idempoten â€” tidak membuat tagihan ganda.</span>
                    </li>
                </ul>
            </x-card>

            <x-card judul="Log perubahan tarif">
                @if ($logPerubahan->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada perubahan tarif yang tercatat.</p>
                @else
                    <ul class="-my-3 divide-y divide-slate-100 text-sm">
                        @foreach ($logPerubahan as $log)
                            <li class="py-3">
                                <p class="font-medium text-slate-900">{{ rupiah($log->nominal_lama) }} â†’ {{ rupiah($log->nominal_baru) }}</p>
                                <p class="text-xs text-slate-500">{{ waktu_indonesia($log->created_at) }} oleh {{ $log->user?->name ?? 'Pengguna' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    </div>

    @if (bisa_mutasi())
        <script>
            (function () {
                const input = document.querySelector('[data-nominal]');
                if (!input) return;

                const sel = document.querySelectorAll('[data-preview]');
                const total = document.querySelector('[data-total-preview]');
                const format = (nilai) => 'Rp ' + new Intl.NumberFormat('id-ID').format(nilai);

                const perbarui = () => {
                    const nominal = Math.max(0, parseInt(input.value || '0', 10));
                    const dasar = Math.floor(nominal / 6);
                    let jumlah = 0;

                    sel.forEach((sel, index) => {
                        const nilai = index < 5 ? dasar : nominal - (dasar * 5);
                        jumlah += nilai;
                        sel.textContent = format(nilai);
                    });

                    if (total) total.textContent = format(jumlah);
                };

                input.addEventListener('input', perbarui);
            })();
        </script>
    @endif
@endsection

