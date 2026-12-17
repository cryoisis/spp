@extends('layouts.portal')

@section('judul', 'Notifikasi')
@section('subjudul', 'Informasi tagihan dan pembayaran untuk akun Anda.')

@section('konten')
    <x-card judul="Notifikasi" keterangan="Notifikasi internal dari sistem." flush>
        <x-slot:aksi>
            @if ($belumDibaca > 0)
                <form method="POST" action="{{ route('portal.notifikasi.baca-semua') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm" icon="check-circle">Tandai semua dibaca</x-button>
                </form>
            @endif
        </x-slot:aksi>

        @if ($notifikasi->isEmpty())
            <x-empty judul="Belum ada notifikasi." keterangan="Notifikasi akan muncul saat tagihan diterbitkan atau pembayaran dicatat." />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($notifikasi as $item)
                    <li class="px-5 py-4 {{ $item->sudahDibaca() ? 'bg-white' : 'bg-mic-50/40' }}">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $item->judul }}</p>
                                    @if (! $item->sudahDibaca())
                                        <span class="inline-flex items-center rounded-full bg-mic-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-mic-800">Baru</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-slate-600">{{ $item->pesan }}</p>
                                <p class="mt-2 text-xs text-slate-500">{{ $item->created_at?->translatedFormat('d M Y, H:i') }}</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                @if (! $item->sudahDibaca())
                                    <form method="POST" action="{{ route('portal.notifikasi.baca', $item) }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary" size="sm">
                                            {{ $item->url ? 'Buka' : 'Tandai dibaca' }}
                                        </x-button>
                                    </form>
                                @elseif ($item->url)
                                    <a href="{{ $item->url }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 px-3 text-sm font-medium text-slate-700 hover:bg-slate-50">Buka</a>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($notifikasi->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $notifikasi->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
