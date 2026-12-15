@extends('layouts.staff')

@php
    $labelPeriode = \App\Services\Semester::labelPeriode($periode['tahun_ajaran'], $periode['semester']);
@endphp

@section('judul', 'Catat Pembayaran')
@section('subjudul', $santri->nama.' — '.$labelPeriode)

@section('konten')
    <div>
        <x-button variant="secondary" :href="route('bendahara.status.index', $periode)" icon="arrow-left">Kembali ke status pembayaran</x-button>
    </div>

    <form method="POST" action="{{ route('bendahara.status.store', array_merge([$santri], $periode)) }}" id="form-pembayaran" class="space-y-6">
        @csrf

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <div class="space-y-6">
                <x-card judul="Pilih tagihan yang dibayar" keterangan="Satu transaksi dapat melunasi beberapa tagihan dalam semester yang sama.">
                    <x-slot:aksi>
                        <x-button id="pilih-semua" variant="secondary" size="sm">Pilih semua</x-button>
                    </x-slot:aksi>

                    <div class="space-y-2">
                        @foreach ($tagihans as $tagihan)
                            <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 transition hover:bg-slate-50 has-[:checked]:border-mic-600 has-[:checked]:bg-mic-50">
                                <input
                                    type="checkbox"
                                    name="tagihan_ids[]"
                                    value="{{ $tagihan->id }}"
                                    data-nominal="{{ $tagihan->nominal }}"
                                    @checked(in_array($tagihan->id, old('tagihan_ids', [])))
                                    class="pilihan-tagihan size-5 shrink-0 accent-mic-700"
                                >
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-900">
                                        {{ \App\Services\Semester::namaBulan($tagihan->bulan) }} {{ $tagihan->tahun }}
                                        @if ($tagihan->segeraBayar())
                                            <x-status-badge status="segera_bayar" />
                                        @endif
                                    </span>
                                    <span class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        Jatuh tempo {{ tanggal_indonesia($tagihan->jatuh_tempo) }}
                                        <x-status-badge :status="$tagihan->statusTampilan()" />
                                    </span>
                                </span>
                                <span class="shrink-0 text-sm font-semibold text-slate-900">{{ rupiah($tagihan->nominal) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <p class="text-sm font-medium text-slate-900">Total dihitung server</p>
                            <p class="text-xs text-slate-500">Nominal tidak dapat diisi manual dan tidak ada pembayaran sebagian.</p>
                        </div>
                        <p id="total-terpilih" class="shrink-0 text-xl font-semibold text-mic-800">Rp 0</p>
                    </div>
                </x-card>

                <x-card judul="Detail penerimaan" keterangan="Tanggal uang benar-benar diterima dan metode pembayaran.">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field label="Tanggal pembayaran" for="tanggal_pembayaran" wajib hint="Tidak boleh melebihi hari ini.">
                            <x-input id="tanggal_pembayaran" name="tanggal_pembayaran" type="date" :value="old('tanggal_pembayaran', now()->format('Y-m-d'))" :max="now()->format('Y-m-d')" required />
                        </x-field>

                        <x-field label="Metode" for="metode" wajib hint="Transfer dan QRIS memerlukan bukti transfer.">
                            <x-select id="metode" name="metode" required>
                                @foreach ($metode as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(old('metode', 'tunai') === $nilai)>{{ $label }}</option>
                                @endforeach
                            </x-select>
                        </x-field>
                    </div>
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card judul="Santri">
                    <dl class="space-y-3">
                        <x-detail label="Nama" inline>{{ $santri->nama }}</x-detail>
                        <x-detail label="NIS" inline><span class="font-mono">{{ $santri->nis }}</span></x-detail>
                        <x-detail label="Kelas" inline>{{ $santri->kelas }}</x-detail>
                        <x-detail label="Periode" inline>{{ $labelPeriode }}</x-detail>
                        <x-detail label="Tagihan belum lunas" inline>{{ $tagihans->count() }}</x-detail>
                    </dl>
                </x-card>

                <x-card judul="Dokumen wajib setelah penyimpanan">
                    <ul class="list-inside list-disc space-y-1.5 text-sm text-slate-600">
                        <li>Bukti Transfer (Transfer) untuk metode Transfer/QRIS.</li>
                        <li>Bukti Transfer (Cash) untuk metode Tunai.</li>
                        <li>Transaksi tetap berstatus aktif meskipun dokumen belum lengkap, ditandai <strong class="font-medium text-slate-900">Menunggu Dokumen</strong>.</li>
                    </ul>
                </x-card>
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-2">
            <x-button variant="secondary" :href="route('bendahara.status.index', $periode)">Batal</x-button>
            <x-button type="submit" icon="check-circle">Simpan transaksi</x-button>
        </div>
    </form>

    <script>
        (function () {
            const pilihan = Array.from(document.querySelectorAll('.pilihan-tagihan'));
            const total = document.getElementById('total-terpilih');
            const tombolSemua = document.getElementById('pilih-semua');
            const format = (nilai) => 'Rp ' + new Intl.NumberFormat('id-ID').format(nilai);

            const perbarui = () => {
                const jumlah = pilihan
                    .filter((item) => item.checked)
                    .reduce((total, item) => total + parseInt(item.dataset.nominal || '0', 10), 0);

                if (total) {
                    total.textContent = format(jumlah);
                }
            };

            pilihan.forEach((item) => item.addEventListener('change', perbarui));

            if (tombolSemua) {
                tombolSemua.addEventListener('click', () => {
                    const semuaTerpilih = pilihan.every((item) => item.checked);
                    pilihan.forEach((item) => { item.checked = ! semuaTerpilih; });
                    tombolSemua.textContent = semuaTerpilih ? 'Pilih semua' : 'Batalkan pilihan';
                    perbarui();
                });
            }

            perbarui();
        })();
    </script>
@endsection
