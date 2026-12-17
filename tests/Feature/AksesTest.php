<?php

use App\Enums\JenisDokumen;
use App\Enums\MetodePembayaran;
use App\Models\DokumenPembayaran;
use App\Models\Santri;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\SantriService;
use App\Services\Semester;
use App\Services\TarifSppService;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

it('menampilkan satu formulir login untuk semua jenis akun', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Username, NIS, atau NIK wali')
        ->assertDontSee('tab-masuk')
        ->assertDontSee('jenis_akun');
});

it('mengarahkan staf ke beranda sesuai role saat login dengan username', function () {
    $bendahara = User::factory()->bendahara()->create();

    $this->post('/login', [
        'identifier' => 'bendahara',
        'password' => 'password',
    ])->assertRedirect(route('bendahara.beranda'));

    $this->assertAuthenticatedAs($bendahara);
});

it('menampilkan pesan login umum untuk identifier yang salah maupun kata sandi salah', function () {
    User::factory()->bendahara()->create();

    $this->post('/login', [
        'identifier' => 'tidak-ada',
        'password' => 'salah',
    ])->assertSessionHasErrors('identifier');

    $pesanTidakDikenal = session('errors')->first('identifier');

    $this->post('/login', [
        'identifier' => 'bendahara',
        'password' => 'salah',
    ])->assertSessionHasErrors('identifier');

    expect(session('errors')->first('identifier'))->toBe($pesanTidakDikenal);
    $this->assertGuest();
});

it('menolak akun nonaktif untuk login', function () {
    User::factory()->bendahara()->nonaktif()->create();

    $this->post('/login', [
        'identifier' => 'bendahara',
        'password' => 'password',
    ])->assertSessionHasErrors('identifier');

    $this->assertGuest();
});

it('mengizinkan portal login dengan NIS dan kata sandi akun santri', function () {
    $santri = app(SantriService::class)->buat([
        'nama' => 'Santri Portal',
        'nis' => '2026999',
        'kelas' => '7A',
        'tanggal_masuk' => today()->startOfMonth(),
        'aktif' => true,
        'password_portal' => 'rahasia123',
    ]);

    $akun = $santri->users()->firstOrFail();

    $this->post('/login', [
        'identifier' => '2026999',
        'password' => 'rahasia123',
    ])->assertRedirect(route('portal.dashboard'));

    $this->assertAuthenticatedAs($akun);
});

it('membatasi akses area staf sesuai role', function () {
    $bendahara = User::factory()->bendahara()->create();
    $pimpinan = User::factory()->pimpinan()->create();

    $this->actingAs($pimpinan)->get('/bendahara')->assertForbidden();
    $this->actingAs($bendahara)->get('/pimpinan')->assertForbidden();

    $santri = Santri::factory()->create();
    $akunPortal = app(SantriService::class)->pastikanAkunSantri($santri);

    $this->actingAs($akunPortal)->get('/bendahara')->assertForbidden();
    $this->actingAs($akunPortal)->get('/pimpinan')->assertForbidden();
});

it('tidak menyediakan endpoint mutasi maupun ekspor bagi pimpinan', function () {
    $pimpinan = User::factory()->pimpinan()->create();
    $bendahara = User::factory()->bendahara()->create();
    $periode = Semester::periodeAktif();

    $santri = Santri::factory()->create();
    $transaksi = TransaksiPembayaran::factory()->create([
        'santri_id' => $santri->id,
        'dicatat_oleh' => $bendahara->id,
    ]);

    $this->actingAs($pimpinan)->post(route('bendahara.tarif.store'), [
        'tahun_ajaran' => $periode['tahun_ajaran'],
        'semester' => $periode['semester'],
        'nominal_semester' => 900_000,
    ])->assertForbidden();

    $this->actingAs($pimpinan)->post(route('bendahara.transaksi.batal', $transaksi), [
        'alasan' => 'Pimpinan tidak boleh membatalkan transaksi.',
    ])->assertForbidden();

    $this->actingAs($pimpinan)
        ->post(route('bendahara.transaksi.dokumen', $transaksi), [
            'jenis' => JenisDokumen::KuitansiTtdPimpinan->value,
        ])
        ->assertForbidden();

    $this->actingAs($pimpinan)
        ->get(route('bendahara.rekap.export', $periode))
        ->assertForbidden();
});

it('membatasi portal hanya pada santri yang terhubung dengan akun', function () {
    $bendahara = User::factory()->bendahara()->create();

    $santriSatu = app(SantriService::class)->buat([
        'nama' => 'Ahmad Portal',
        'nis' => '2026101',
        'kelas' => '7A',
        'tanggal_masuk' => today()->startOfMonth(),
        'aktif' => true,
        'password_portal' => 'santri123',
    ]);

    $santriDua = app(SantriService::class)->buat([
        'nama' => 'Budi Portal',
        'nis' => '2026102',
        'kelas' => '7B',
        'tanggal_masuk' => today()->startOfMonth(),
        'aktif' => true,
        'password_portal' => 'santri123',
    ]);

    $transaksiDua = TransaksiPembayaran::factory()->create([
        'santri_id' => $santriDua->id,
        'dicatat_oleh' => $bendahara->id,
    ]);

    $akunSatu = $santriSatu->users()->firstOrFail();

    $this->actingAs($akunSatu)
        ->get(route('portal.transaksi.show', $transaksiDua))
        ->assertForbidden();

    $this->actingAs($akunSatu)
        ->get(route('portal.tagihan'))
        ->assertOk()
        ->assertSee($santriSatu->nama)
        ->assertDontSee($santriDua->nama);
});

it('menolak akses dokumen lintas santri dan mengizinkan staf', function () {
    $bendahara = User::factory()->bendahara()->create();
    $periode = Semester::periodeAktif();
    $bulanList = Semester::bulan($periode['tahun_ajaran'], $periode['semester']);

    $santriSatu = app(SantriService::class)->buat([
        'nama' => 'Pemilik Dokumen',
        'nis' => '2026201',
        'kelas' => '8A',
        'tanggal_masuk' => $bulanList[1]['jatuh_tempo']->startOfMonth(),
        'aktif' => true,
        'password_portal' => 'santri123',
    ]);

    $santriDua = app(SantriService::class)->buat([
        'nama' => 'Bukan Pemilik',
        'nis' => '2026202',
        'kelas' => '8B',
        'tanggal_masuk' => $bulanList[1]['jatuh_tempo']->startOfMonth(),
        'aktif' => true,
        'password_portal' => 'santri123',
    ]);

    app(TarifSppService::class)->simpan(
        $periode['tahun_ajaran'],
        $periode['semester'],
        900_000,
        $bendahara,
    );

    $tagihan = Tagihan::query()->where('santri_id', $santriSatu->id)->firstOrFail();

    $transaksi = app(PembayaranService::class)->catat(
        $santriSatu,
        [$tagihan->id],
        today(),
        MetodePembayaran::Tunai,
        $bendahara,
    );

    $dokumen = DokumenPembayaran::create([
        'transaksi_id' => $transaksi->id,
        'jenis' => JenisDokumen::KuitansiTtdPimpinan,
        'path' => 'dokumen-transaksi/'.$transaksi->id.'/kuitansi.jpg',
        'nama_asli' => 'kuitansi.jpg',
        'mime_type' => 'image/jpeg',
        'ukuran' => 1024,
        'diunggah_oleh' => $bendahara->id,
        'versi' => 1,
    ]);

    Storage::disk('local')->put($dokumen->path, 'isi-dokumen');

    $akunDua = $santriDua->users()->firstOrFail();

    $this->actingAs($akunDua)
        ->get(route('dokumen.unduh', $dokumen))
        ->assertForbidden();

    $this->actingAs($bendahara)
        ->get(route('dokumen.unduh', $dokumen))
        ->assertOk();
});
