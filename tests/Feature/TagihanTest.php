<?php

use App\Enums\MetodePembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\Semester;
use App\Services\SinkronTagihanService;
use App\Services\TarifSppService;

beforeEach(function () {
    $this->bendahara = User::factory()->bendahara()->create();
    $this->periode = Semester::periodeAktif();
    $this->bulanList = Semester::bulan($this->periode['tahun_ajaran'], $this->periode['semester']);
});

it('membagi tarif semester menjadi enam tagihan dengan bulan keenam menyerap sisa', function () {
    $santri = Santri::factory()->create([
        'tanggal_masuk' => $this->bulanList[1]['jatuh_tempo']->startOfMonth(),
    ]);

    app(TarifSppService::class)->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        1_000_001,
        $this->bendahara,
    );

    $tagihans = Tagihan::query()
        ->where('santri_id', $santri->id)
        ->orderBy('bulan')
        ->get();

    expect($tagihans)->toHaveCount(6)
        ->and($tagihans->sum('nominal'))->toBe(1_000_001)
        ->and($tagihans->take(5)->pluck('nominal')->unique()->all())->toBe([166_666])
        ->and($tagihans->last()->nominal)->toBe(166_671);

    $tagihans->each(fn (Tagihan $tagihan) => expect($tagihan->jatuh_tempo->day)->toBe(10));
});

it('hanya menagih santri yang masuk di tengah semester sejak bulan masuk', function () {
    $santri = Santri::factory()->create([
        'tanggal_masuk' => $this->bulanList[3]['jatuh_tempo']->startOfMonth(),
    ]);

    app(TarifSppService::class)->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        900_000,
        $this->bendahara,
    );

    $tagihans = Tagihan::query()
        ->where('santri_id', $santri->id)
        ->orderBy('bulan')
        ->get();

    expect($tagihans)->toHaveCount(4)
        ->and($tagihans->pluck('bulan')->all())->toBe(
            collect($this->bulanList)->slice(2)->pluck('bulan')->all(),
        )
        ->and($tagihans->sum('nominal'))->toBe(600_000);
});

it('tidak membuat tagihan ganda saat sinkronisasi diulang', function () {
    Santri::factory()->create([
        'tanggal_masuk' => $this->bulanList[1]['jatuh_tempo']->startOfMonth(),
    ]);

    $tarifService = app(TarifSppService::class);
    $sinkron = app(SinkronTagihanService::class);

    $tarif = $tarifService->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        900_000,
        $this->bendahara,
    );

    expect(Tagihan::query()->count())->toBe(6);

    expect($tarifService->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        900_000,
        $this->bendahara,
    )->id)->toBe($tarif->id)
        ->and($sinkron->untukTarif($tarif))->toBe(0)
        ->and($sinkron->semua())->toBe(0)
        ->and(Tagihan::query()->count())->toBe(6);
});

it('memperbarui nominal hanya pada tagihan yang belum lunas saat tarif berubah', function () {
    $santri = Santri::factory()->create([
        'tanggal_masuk' => $this->bulanList[1]['jatuh_tempo']->startOfMonth(),
    ]);

    $tarifService = app(TarifSppService::class);

    $tarifService->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        900_000,
        $this->bendahara,
    );

    $tagihans = Tagihan::query()
        ->where('santri_id', $santri->id)
        ->orderBy('bulan')
        ->get();

    $dibayar = $tagihans->take(2)->pluck('id')->all();

    app(PembayaranService::class)->catat(
        $santri,
        $dibayar,
        today(),
        MetodePembayaran::Tunai,
        $this->bendahara,
    );

    $tarifService->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        1_200_000,
        $this->bendahara,
    );

    expect(Tagihan::query()->find($dibayar[0])->nominal)->toBe(150_000)
        ->and(Tagihan::query()->find($dibayar[1])->nominal)->toBe(150_000)
        ->and(Tagihan::query()
            ->where('santri_id', $santri->id)
            ->whereNotIn('id', $dibayar)
            ->pluck('nominal')
            ->unique()
            ->all())->toBe([200_000]);
});
