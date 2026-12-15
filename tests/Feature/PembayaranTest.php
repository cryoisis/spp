<?php

use App\Enums\MetodePembayaran;
use App\Enums\StatusTransaksi;
use App\Models\DetailTransaksiPembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\PembatalanTransaksiService;
use App\Services\PembayaranService;
use App\Services\Semester;
use App\Services\TarifSppService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->bendahara = User::factory()->bendahara()->create();
    $this->periode = Semester::periodeAktif();
    $bulanList = Semester::bulan($this->periode['tahun_ajaran'], $this->periode['semester']);

    $this->santri = Santri::factory()->create([
        'tanggal_masuk' => $bulanList[1]['jatuh_tempo']->startOfMonth(),
    ]);

    app(TarifSppService::class)->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        900_000,
        $this->bendahara,
    );

    $this->tagihans = Tagihan::query()
        ->where('santri_id', $this->santri->id)
        ->orderBy('bulan')
        ->get();
});

it('mencatat satu transaksi untuk beberapa tagihan dengan total dari server', function () {
    $dipilih = $this->tagihans->take(3)->pluck('id')->all();

    $transaksi = app(PembayaranService::class)->catat(
        $this->santri,
        $dipilih,
        today(),
        MetodePembayaran::Transfer,
        $this->bendahara,
    );

    expect($transaksi->total)->toBe(450_000)
        ->and($transaksi->details)->toHaveCount(3)
        ->and($transaksi->nomor_transaksi)->toStartWith('SPP/')
        ->and($transaksi->status)->toBe(StatusTransaksi::Aktif)
        ->and($transaksi->dicatat_oleh)->toBe($this->bendahara->id);

    $this->tagihans->take(3)->each(function (Tagihan $tagihan) {
        expect($tagihan->fresh()->sudahLunas())->toBeTrue()
            ->and($tagihan->fresh()->statusTampilan())->toBe(Tagihan::STATUS_LUNAS);
    });
});

it('menolak alokasi ganda pada tagihan yang sudah memiliki pembayaran aktif', function () {
    $dipilih = $this->tagihans->take(2)->pluck('id')->all();
    $layanan = app(PembayaranService::class);

    $layanan->catat($this->santri, $dipilih, today(), MetodePembayaran::Tunai, $this->bendahara);

    expect(fn () => $layanan->catat(
        $this->santri,
        [$dipilih[0], $this->tagihans[2]->id],
        today(),
        MetodePembayaran::Tunai,
        $this->bendahara,
    ))->toThrow(ValidationException::class);

    expect(TransaksiPembayaran::query()->count())->toBe(1);
});

it('menolak satu transaksi yang mencampur dua semester', function () {
    $periodeGenap = [
        'tahun_ajaran' => Semester::tahunAjaranAktif(),
        'semester' => Semester::GENAP,
    ];

    app(TarifSppService::class)->simpan(
        $periodeGenap['tahun_ajaran'],
        $periodeGenap['semester'],
        900_000,
        $this->bendahara,
    );

    $tagihanGanjil = $this->tagihans->first();
    $tagihanGenap = Tagihan::query()
        ->where('santri_id', $this->santri->id)
        ->where('semester', Semester::GENAP)
        ->firstOrFail();

    expect(fn () => app(PembayaranService::class)->catat(
        $this->santri,
        [$tagihanGanjil->id, $tagihanGenap->id],
        today(),
        MetodePembayaran::Tunai,
        $this->bendahara,
    ))->toThrow(ValidationException::class);
});

it('membatalkan transaksi dengan alasan dan melepas alokasi tanpa menghapus data', function () {
    $dipilih = $this->tagihans->take(2)->pluck('id')->all();

    $transaksi = app(PembayaranService::class)->catat(
        $this->santri,
        $dipilih,
        today(),
        MetodePembayaran::Tunai,
        $this->bendahara,
    );

    app(PembatalanTransaksiService::class)->batalkan(
        $transaksi,
        'Salah memilih bulan tagihan pada pencatatan awal.',
        $this->bendahara,
    );

    $transaksi->refresh();

    expect($transaksi->status)->toBe(StatusTransaksi::Dibatalkan)
        ->and($transaksi->alasan_pembatalan)->toContain('Salah memilih')
        ->and($transaksi->dibatalkan_oleh)->toBe($this->bendahara->id)
        ->and($transaksi->dibatalkan_pada)->not->toBeNull()
        ->and(DetailTransaksiPembayaran::query()->where('transaksi_id', $transaksi->id)->count())->toBe(2);

    foreach ($dipilih as $id) {
        $tagihan = Tagihan::query()->find($id);
        expect($tagihan->sudahLunas())->toBeFalse()
            ->and($tagihan->statusTampilan())->not->toBe(Tagihan::STATUS_LUNAS);
    }

    expect($transaksi->logs()->where('aksi', 'dibatalkan')->exists())->toBeTrue();

    expect(fn () => app(PembatalanTransaksiService::class)->batalkan(
        $transaksi,
        'Percobaan pembatalan kedua yang seharusnya ditolak.',
        $this->bendahara,
    ))->toThrow(ValidationException::class);
});

it('menolak pimpinan mencatat pembayaran melalui endpoint mutasi', function () {
    $pimpinan = User::factory()->pimpinan()->create();

    $response = $this->actingAs($pimpinan)->post(
        route('bendahara.status.store', $this->santri),
        [
            'tagihan_ids' => [$this->tagihans->first()->id],
            'tanggal_pembayaran' => today()->toDateString(),
            'metode' => MetodePembayaran::Tunai->value,
        ],
    );

    $response->assertForbidden();
    expect(TransaksiPembayaran::query()->count())->toBe(0);
});
