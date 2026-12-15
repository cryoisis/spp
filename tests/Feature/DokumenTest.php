<?php

use App\Enums\JenisDokumen;
use App\Enums\MetodePembayaran;
use App\Models\DokumenPembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\Semester;
use App\Services\TarifSppService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->bendahara = User::factory()->bendahara()->create();
    $periode = Semester::periodeAktif();
    $bulanList = Semester::bulan($periode['tahun_ajaran'], $periode['semester']);

    $this->santri = Santri::factory()->create([
        'tanggal_masuk' => $bulanList[1]['jatuh_tempo']->startOfMonth(),
    ]);

    app(TarifSppService::class)->simpan(
        $periode['tahun_ajaran'],
        $periode['semester'],
        900_000,
        $this->bendahara,
    );

    $this->tagihan = Tagihan::query()
        ->where('santri_id', $this->santri->id)
        ->orderBy('bulan')
        ->firstOrFail();
});

function transaksiDenganMetode(Santri $santri, Tagihan $tagihan, User $bendahara, MetodePembayaran $metode): TransaksiPembayaran
{
    return app(PembayaranService::class)->catat(
        $santri,
        [$tagihan->id],
        today(),
        $metode,
        $bendahara,
    );
}

it('menyimpan dokumen privat dan membuat versi baru saat diunggah ulang', function () {
    $transaksi = transaksiDenganMetode($this->santri, $this->tagihan, $this->bendahara, MetodePembayaran::Tunai);

    $this->actingAs($this->bendahara)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::KuitansiTtdPimpinan->value,
            'berkas' => UploadedFile::fake()->create('kuitansi-v1.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    $pertama = DokumenPembayaran::query()->where('transaksi_id', $transaksi->id)->firstOrFail();

    expect($pertama->versi)->toBe(1)
        ->and($transaksi->fresh()->kelengkapan())->toBe(TransaksiPembayaran::KELENGKAPAN_LENGKAP)
        ->and(Storage::disk('local')->exists($pertama->path))->toBeTrue();

    $this->actingAs($this->bendahara)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::KuitansiTtdPimpinan->value,
            'berkas' => UploadedFile::fake()->create('kuitansi-v2.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect();

    $dokumens = DokumenPembayaran::query()
        ->where('transaksi_id', $transaksi->id)
        ->orderBy('versi')
        ->get();

    expect($dokumens)->toHaveCount(2)
        ->and($dokumens->pluck('versi')->all())->toBe([1, 2])
        ->and($transaksi->fresh()->dokumenTerkini()->get(JenisDokumen::KuitansiTtdPimpinan->value)->versi)->toBe(2);

    expect(Storage::disk('local')->exists($dokumens->first()->path))->toBeTrue();
});

it('menandai transfer menunggu dokumen sampai bukti transfer diunggah', function () {
    $transaksi = transaksiDenganMetode($this->santri, $this->tagihan, $this->bendahara, MetodePembayaran::Transfer);

    expect($transaksi->kelengkapan())->toBe(TransaksiPembayaran::KELENGKAPAN_MENUNGGU)
        ->and($transaksi->jenisDokumenWajib())->toBe(JenisDokumen::BuktiTransfer);

    $this->actingAs($this->bendahara)
        ->get(route('bendahara.transaksi.show', $transaksi))
        ->assertOk()
        ->assertSee('name="berkas"', false)
        ->assertSee('name="jenis" value="'.JenisDokumen::BuktiTransfer->value.'"', false);

    $this->actingAs($this->bendahara)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::BuktiTransfer->value,
            'berkas' => UploadedFile::fake()->create('bukti-transfer.png', 100, 'image/png'),
        ]);

    expect($transaksi->fresh()->kelengkapan())->toBe(TransaksiPembayaran::KELENGKAPAN_LENGKAP);

    $this->actingAs($this->bendahara)
        ->get(route('bendahara.transaksi.show', $transaksi))
        ->assertOk()
        ->assertDontSee('name="berkas"', false)
        ->assertSee('Dokumen wajib untuk transaksi ini sudah lengkap');
});

it('menolak dokumen yang tidak sesuai dengan metode pembayaran', function () {
    $transaksi = transaksiDenganMetode($this->santri, $this->tagihan, $this->bendahara, MetodePembayaran::Transfer);

    $this->actingAs($this->bendahara)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::KuitansiTtdPimpinan->value,
            'berkas' => UploadedFile::fake()->create('kuitansi.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('jenis');

    expect($transaksi->fresh()->kelengkapan())->toBe(TransaksiPembayaran::KELENGKAPAN_MENUNGGU)
        ->and(DokumenPembayaran::query()->count())->toBe(0);
});

it('menolak berkas yang melebihi batas ukuran dan format yang tidak diizinkan', function () {
    $transaksi = transaksiDenganMetode($this->santri, $this->tagihan, $this->bendahara, MetodePembayaran::Tunai);

    $this->actingAs($this->bendahara)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::KuitansiTtdPimpinan->value,
            'berkas' => UploadedFile::fake()->create('terlalu-besar.pdf', 1100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('berkas');

    $this->actingAs($this->bendahara)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::KuitansiTtdPimpinan->value,
            'berkas' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
        ])
        ->assertSessionHasErrors('berkas');

    expect(DokumenPembayaran::query()->count())->toBe(0);
});
