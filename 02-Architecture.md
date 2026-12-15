# Arsitektur Sistem — SPP MIC Kota Samarinda

Arsitektur Laravel + Blade + Tailwind CSS. Aturan bisnis lengkap berada di `01-Requirements.md`.

---

## 1. Prinsip Arsitektur
- **Role-based access control di server.** Role `bendahara`, `pimpinan`, dan `santri_wali`. Pimpinan benar-benar read-only; menonaktifkan tombol di UI bukan pengamanan yang cukup.
- **Tagihan dan transaksi dipisah.** Tagihan adalah kewajiban bulanan; transaksi adalah penerimaan uang yang dapat mengalokasikan satu atau beberapa tagihan.
- **Audit trail append-only.** Log pembayaran, pembatalan, perubahan tarif, dan dokumen tidak dihapus.
- **Dokumen privat.** Bukti disimpan di private storage dan diakses melalui route yang memeriksa role serta kepemilikan santri.
- **Sinkronisasi idempoten.** `SinkronTagihanService` hanya menambahkan tagihan yang belum ada.

## 2. Lapisan Aplikasi

| Lapisan | Isi |
|---|---|
| Presentasi | Blade + Tailwind; layout Bendahara/Pimpinan berbagi komponen, Pimpinan read-only |
| Autentikasi | Session aman; username untuk staf, NIS/NIK untuk Santri/Wali |
| Otorisasi | Middleware role, policy, ownership scope |
| Logika bisnis | Service class; controller tipis |
| Dokumen | Validasi MIME, ekstensi, ukuran; private disk; authorized download |
| Data | MySQL/PostgreSQL, FK, unique constraint, database transaction |

## 3. Route dan Hak Akses

### Umum
`login`, `logout`. Redirect setelah login sesuai role.

### Bendahara (`/bendahara`, role bendahara)
- `beranda`
- `tarif.*`
- `santri.*`
- `status.*`
- `transaksi.*` — daftar, detail, store, batal, unggah dokumen
- `riwayat.*`
- `rekap.*`
- `rekap.export`

### Pimpinan (`/pimpinan`, role pimpinan)
- Halaman GET untuk beranda, tarif, data santri, status, transaksi, riwayat, dan rekap.
- Gunakan query/service dan Blade partial yang sama dengan Bendahara.
- Tidak ada route POST/PUT/PATCH/DELETE untuk mutasi maupun route ekspor.
- Policy/middleware menolak setiap percobaan mutasi oleh Pimpinan meskipun request dikirim manual.

### Santri/Wali (`/portal`, role santri_wali)
- `portal.tagihan`
- `portal.transaksi` (daftar/detail transaksi milik santri yang dipilih)
- `portal.dokumen` (unduh/pratinjau dokumen setelah pemeriksaan kepemilikan)

## 4. Service

| Service | Tanggung jawab |
|---|---|
| `Semester` | Pemetaan bulan, tahun kalender, label, dan semester |
| `TarifSppService` | Simpan tarif, hitung nominal bulanan, ubah nominal tagihan belum lunas, tulis log perubahan |
| `SantriService` | CRUD terbatas, aktivasi/nonaktif, pengelolaan akun dan relasi wali |
| `SinkronTagihanService` | Membuat tagihan yang belum ada secara idempoten sesuai tanggal masuk |
| `PembayaranService` | Validasi dan pencatatan transaksi + alokasi tagihan dalam satu DB transaction |
| `PembatalanTransaksiService` | Membatalkan transaksi, melepas alokasi aktif, mengembalikan status tagihan, menulis audit log |
| `DokumenPembayaranService` | Validasi, penyimpanan privat, versi dokumen, dan metadata |
| `RekapSemesterService` | Ringkasan dan matriks status untuk Bendahara/Pimpinan |
| `RiwayatTransaksiService` | Pencarian/filter dan detail transaksi |
| `ExportRekapService` | Ekspor .xlsx mengikuti filter aktif; hanya Bendahara |

## 5. Model Data

**users**
- `id`, `username` nullable (unik untuk staf), `password`, `role` (`bendahara`, `pimpinan`, `santri_wali`), `aktif`.

**santris**
- `id`, `nama`, `nis` unik, `kelas`, `tanggal_masuk`, `aktif`.

**user_santri**
- `id`, `user_id`, `santri_id`, `jenis_hubungan` (`santri`/`wali`), unique (`user_id`, `santri_id`).
- Mendukung akun wali yang memantau lebih dari satu santri.

**login_identifiers**
- `id`, `user_id`, `identifier` unik, `jenis` (`nis`/`nik`).
- Identifier dinormalisasi dan dilindungi sesuai kebijakan data pribadi. Jika NIK disimpan dalam bentuk terenkripsi, gunakan hash deterministik terpisah untuk pencarian unik.

**tarif_spps**
- `id`, `tahun_ajaran`, `semester`, `nominal_semester`; unique (`tahun_ajaran`, `semester`).

**tagihans**
- `id`, `santri_id`, `tahun_ajaran`, `semester`, `bulan`, `tahun`, `nominal`, `jatuh_tempo`.
- Unique (`santri_id`, `bulan`, `tahun`). Status lunas diturunkan dari adanya alokasi pada transaksi aktif, bukan disimpan sebagai sumber kebenaran kedua.

**transaksi_pembayarans**
- `id`, `nomor_transaksi` unik, `santri_id`, `tanggal_pembayaran`, `metode`, `total`, `dicatat_oleh`, `status` (`aktif`/`dibatalkan`), `dicatat_pada`, `dibatalkan_oleh` nullable, `dibatalkan_pada` nullable, `alasan_pembatalan` nullable.
- Status kelengkapan dokumen dihitung dari dokumen wajib yang tersedia, bukan dicampur dengan status transaksi.

**detail_transaksi_pembayarans**
- `id`, `transaksi_id`, `tagihan_id`, `nominal`.
- Tidak memakai unique sederhana pada `tagihan_id`, karena alokasi dari transaksi yang dibatalkan harus tetap tersimpan. Cegah alokasi aktif ganda dengan mengunci baris tagihan (`SELECT ... FOR UPDATE`) dan memeriksa transaksi aktif dalam database transaction. Pada DB yang mendukungnya, constraint unik parsial/generated active key dapat menjadi pengaman tambahan.

**dokumen_pembayarans**
- `id`, `transaksi_id`, `jenis` (`bukti_transfer`, `kuitansi_ttd_pimpinan`), `path`, `nama_asli`, `mime_type`, `ukuran`, `diunggah_oleh`, `versi`, `created_at`.
- Dokumen lama dipertahankan sebagai versi/arsip; jangan menghapus file historis.

**log_aktivitas_pembayarans**
- `id`, `transaksi_id`, `aksi` (`dicatat`, `dokumen_diunggah`, `dokumen_diperbarui`, `dibatalkan`), `user_id`, `keterangan`, `created_at`.

**log_perubahan_tarifs**
- `id`, `tarif_spp_id`, `nominal_lama`, `nominal_baru`, `user_id`, `created_at`.

## 6. Status Turunan
- Status tagihan `lunas` jika ada detail alokasi dari transaksi berstatus `aktif`.
- Status `belum_bayar` jika tidak ada alokasi aktif.
- `terlewatkan` jika belum lunas dan `today > jatuh_tempo`.
- Kelengkapan dokumen transaksi: `lengkap` atau `menunggu_dokumen`, berdasarkan metode dan dokumen wajib.
- Label `Segera Bayar` hanya untuk tagihan pada bulan terakhir semester yang belum lunas. Bukan status database.

## 7. Alur Transaksi
1. Bendahara memilih satu santri dan satu/lebih tagihan belum lunas pada satu semester.
2. Server memvalidasi kepemilikan santri, status tagihan, semester, metode, dan tanggal.
3. Server menghitung total dari nominal tagihan; input total dari klien diabaikan.
4. Dalam satu database transaction, buat header transaksi dan detail alokasi.
5. Bendahara mengunggah bukti transfer untuk Transfer/QRIS dan kuitansi bertanda tangan pimpinan.
6. Dokumen disimpan di private storage; metadata dan log disimpan di database.
7. Portal Santri/Wali dan tampilan Pimpinan menampilkan data terbaru setelah otorisasi.

Jika unggahan dokumen gagal setelah transaksi tersimpan, transaksi tetap tercatat tetapi diberi status kelengkapan `menunggu_dokumen`. Bendahara mendapat indikator untuk melengkapi arsip. Jangan membuat transaksi duplikat ketika hanya mengulang unggah dokumen.

## 8. Keamanan dan Integritas
- Middleware dan policy untuk setiap route; semua route mutasi hanya role Bendahara.
- Pimpinan hanya GET; larang mutasi di server.
- Semua query portal dibatasi ke santri yang terhubung melalui `user_santri`.
- Dokumen tidak disimpan di folder publik. Route unduh memeriksa role dan relasi pemilik.
- Validasi file berdasarkan MIME aktual, ekstensi yang diizinkan, dan ukuran maksimal konfigurasi (default 1 MB).
- Password di-hash; rate limit login; pesan login tidak membocorkan keberadaan akun.
- Transaksi, alokasi, pembatalan, dan perubahan tarif menggunakan database transaction.
- Tidak ada penghapusan tagihan, transaksi, log, atau dokumen historis.
- Backup database dan file privat harian; uji pemulihan berkala.
