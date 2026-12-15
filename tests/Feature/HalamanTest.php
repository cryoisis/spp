<?php

use App\Enums\MetodePembayaran;
use App\Models\LoginIdentifier;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\SantriService;
use App\Services\Semester;
use App\Services\TarifSppService;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->periode = Semester::periodeAktif();

    $this->bendahara = User::factory()->bendahara()->create();
    $this->pimpinan = User::factory()->pimpinan()->create();

    app(TarifSppService::class)->simpan(
        $this->periode['tahun_ajaran'],
        $this->periode['semester'],
        900_000,
        $this->bendahara,
    );

    $this->santri = app(SantriService::class)->buat([
        'nama' => 'Ahmad Fauzan',
        'nis' => '2026001',
        'kelas' => '7A',
        'tanggal_masuk' => now()->startOfMonth()->subMonths(2),
        'aktif' => true,
        'nik_wali' => '6472010101010001',
        'nama_wali' => 'Bapak Hasan',
        'password_portal' => 'santri123',
        'password_wali' => 'wali123',
    ]);

    $tagihan = Tagihan::query()
        ->where('santri_id', $this->santri->id)
        ->where('tahun_ajaran', $this->periode['tahun_ajaran'])
        ->where('semester', $this->periode['semester'])
        ->orderBy('tahun')
        ->orderBy('bulan')
        ->firstOrFail();

    $this->transaksi = app(PembayaranService::class)->catat(
        $this->santri,
        [$tagihan->id],
        today(),
        MetodePembayaran::Tunai,
        $this->bendahara,
    );
});

it('menyediakan laci navigasi yang bisa dibuka dan ditutup pada layar kecil', function () {
    $this->actingAs($this->bendahara)
        ->get(route('bendahara.beranda', $this->periode))
        ->assertOk()
        ->assertSee('data-buka-sidebar', false)
        ->assertSee('data-tirai-sidebar', false)
        ->assertSee('data-tutup-sidebar', false)
        ->assertSee('Tutup menu navigasi');
});

it('menampilkan seluruh halaman bendahara tanpa galat', function () {
    $this->actingAs($this->bendahara);

    $this->get(route('bendahara.beranda', $this->periode))->assertOk();
    $this->get(route('bendahara.tarif.index', $this->periode))->assertOk();
    $this->get(route('bendahara.santri.index'))->assertOk();
    $this->get(route('bendahara.santri.create'))->assertOk();
    $this->get(route('bendahara.santri.show', $this->santri))->assertOk();
    $this->get(route('bendahara.santri.edit', $this->santri))->assertOk();
    $this->get(route('bendahara.status.index', $this->periode))->assertOk();
    $this->get(route('bendahara.status.catat', array_merge([$this->santri], $this->periode)))->assertOk();
    $this->get(route('bendahara.transaksi.show', $this->transaksi))
        ->assertOk()
        ->assertSee('Bukti Transfer (Transfer)')
        ->assertSee('Bukti Transfer (Cash)');
    $this->get(route('bendahara.riwayat.index'))->assertOk();
    $this->get(route('bendahara.riwayat.index', ['status' => 'menunggu_dokumen']))->assertOk();
    $this->get(route('bendahara.rekap.index', $this->periode))->assertOk();
});

it('menampilkan halaman yang sama untuk pimpinan dalam mode baca-saja', function () {
    $this->actingAs($this->pimpinan);

    $this->get(route('pimpinan.beranda', $this->periode))->assertOk();
    $this->get(route('pimpinan.tarif.index', $this->periode))->assertOk();
    $this->get(route('pimpinan.santri.index'))->assertOk();
    $this->get(route('pimpinan.santri.show', $this->santri))->assertOk();
    $this->get(route('pimpinan.status.index', $this->periode))->assertOk();
    $this->get(route('pimpinan.transaksi.show', $this->transaksi))
        ->assertOk()
        ->assertDontSee('Batalkan transaksi');
    $this->get(route('pimpinan.riwayat.index'))->assertOk();
    $this->get(route('pimpinan.rekap.index', $this->periode))
        ->assertOk()
        ->assertDontSee('Ekspor Excel');
});

it('mengekspor rekap Excel untuk bendahara sesuai periode aktif', function () {
    $response = $this->actingAs($this->bendahara)
        ->get(route('bendahara.rekap.export', $this->periode));

    $response->assertOk();
    $response->assertDownload();
});

it('menampilkan portal santri dan detail transaksi miliknya tanpa aksi mutasi', function () {
    $akun = LoginIdentifier::query()
        ->where('identifier', $this->santri->nis)
        ->firstOrFail()
        ->user;

    $this->actingAs($akun)
        ->get(route('portal.tagihan', $this->periode))
        ->assertOk()
        ->assertSee($this->santri->nama)
        ->assertDontSee('Batalkan transaksi')
        ->assertDontSee('Unggah dokumen');

    $this->actingAs($akun)
        ->get(route('portal.transaksi'))
        ->assertOk()
        ->assertSee($this->transaksi->nomor_transaksi);

    $this->actingAs($akun)
        ->get(route('portal.transaksi.show', $this->transaksi))
        ->assertOk()
        ->assertSee($this->transaksi->nomor_transaksi)
        ->assertDontSee('Batalkan transaksi');
});
