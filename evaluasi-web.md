# 1. Kebutuhan Fungsional (KF)

## A. Kebutuhan Fungsional Bendahara
- **KF-B01 (Login & Logout):** Memfasilitasi Bendahara untuk login menggunakan kredensial akun dan logout untuk mengakhiri sesi.
- **KF-B02 (Dashboard Bendahara):** Menampilkan dashboard sesuai role Bendahara setelah login berhasil.
- **KF-B03 (Kelola Data Santri):** Memfasilitasi penambahan, pengubahan, penampilan, dan pengaturan status aktif/nonaktif data santri.
- **KF-B04 (Kelola Tarif SPP):** Memfasilitasi penetapan dan penyimpanan tarif SPP sebagai acuan pembuatan tagihan.
- **KF-B05 (Buat & Terbitkan Tagihan Bulanan):** Memfasilitasi pembuatan tagihan per periode untuk santri aktif, dengan nominal otomatis dari tarif berlaku, pencatatan tanggal terbit, jatuh tempo, serta status awal Belum Bayar.
- **KF-B06 (Pencatatan Pembayaran):** Memfasilitasi pencarian data santri, pemilihan satu atau beberapa tagihan yang belum lunas dalam satu transaksi, pengisian tanggal pembayaran dan metode pembayaran, serta penyimpanan transaksi beserta detail per tagihan.
- **KF-B07 (Riwayat, Rekapitulasi & Tagihan Terlewat):** Menampilkan riwayat transaksi pembayaran, rekapitulasi pembayaran, serta informasi tagihan berstatus Terlewat.

## B. Kebutuhan Fungsional Santri/Wali
- **KF-S01 (Login & Logout):** Memfasilitasi Santri/Wali untuk login dan logout (hanya data santri yang terhubung yang dapat diakses).
- **KF-S02 (Dashboard Santri/Wali):** Menampilkan dashboard sesuai role Santri/Wali setelah login berhasil.
- **KF-S03 (Lihat Tagihan):** Menampilkan daftar tagihan milik santri beserta periode, nominal, tanggal terbit, jatuh tempo, dan status (Belum Bayar, Lunas, atau Terlewat).
- **KF-S04 (Lihat Riwayat Pembayaran):** Menampilkan riwayat pembayaran dan rincian tagihan yang telah dilunasi milik santri.
- **KF-S05 (Lihat Notifikasi Internal):** Menampilkan notifikasi internal website (menu notifikasi dengan indikator belum dibaca) dan menandainya telah dibaca saat dibuka.

## C. Perilaku Otomatis Sistem
- **KF-O01 (Validasi Autentikasi & Role):** Memvalidasi kredensial login, menampilkan pesan kesalahan jika gagal, serta mengarahkan pengguna ke dashboard sesuai role.
- **KF-O02 (Validasi & Integritas Pembayaran):** Memvalidasi kelengkapan data, kepemilikan tagihan pada santri yang sama, status tagihan yang belum lunas, dan kesesuaian total bayar dengan jumlah nominal tagihan terpilih (tanpa cicilan/pembayaran sebagian).
- **KF-O03 (Pembaruan Status Tagihan):** Mengubah status tagihan terpilih menjadi Lunas setelah transaksi tersimpan, serta menetapkan status Terlewat jika melewati jatuh tempo dan belum tercatat dibayar (tanpa denda atau pembatasan).
- **KF-O04 (Pembuatan Notifikasi Internal):** Membuat notifikasi internal website saat tagihan baru diterbitkan, pembayaran dicatat, atau tagihan lunas.

---

# 2. Daftar Use Case (UC)

| Kode | Nama Use Case | Aktor Utama | Keterangan |
|---|---|---|---|
| UC-01 | Login | Bendahara, Santri/Wali | Autentikasi dan pengalihan ke dashboard sesuai role. |
| UC-02 | Logout | Bendahara, Santri/Wali | Mengakhiri sesi pengguna. |
| UC-03 | Mengelola Data Santri | Bendahara | Menambah, mengubah, melihat data santri, dan mengatur status aktif/nonaktif. |
| UC-04 | Mengatur Tarif SPP | Bendahara | Menetapkan tarif acuan per tahun ajaran dan semester. |
| UC-05 | Membuat dan Menerbitkan Tagihan | Bendahara | Menerbitkan tagihan bulanan per periode; nominal otomatis dari tarif, status awal Belum Bayar. |
| UC-06 | Mencatat Pembayaran | Bendahara | Mencatat satu transaksi untuk satu/beberapa tagihan belum lunas dalam satu semester. |
| UC-07 | Melihat Riwayat Pembayaran | Bendahara | Melihat daftar transaksi pembayaran yang telah dicatat. |
| UC-08 | Melihat Rekapitulasi Pembayaran | Bendahara | Melihat rekap pembayaran dan informasi tagihan Terlewat. |
| UC-09 | Melihat Tagihan | Santri/Wali | Melihat periode, nominal, tanggal terbit, jatuh tempo, dan status tagihan milik sendiri. |
| UC-10 | Memperbarui Status Tagihan | Sistem | Menetapkan status Lunas/Terlewat berdasarkan pembayaran aktif dan jatuh tempo. |
| UC-11 | Melihat Riwayat Pembayaran Santri | Santri/Wali | Melihat riwayat pelunasan dan rincian transaksi milik sendiri. |
| UC-12 | Melihat Notifikasi | Santri/Wali | Melihat notifikasi internal dan menandainya sudah dibaca. |

---

# 3. Hasil Pengecekan Sistem

> Basis pengecekan: kode aktual (`routes/web.php`, controller staff/portal/auth, model, service, view). Tanggal pengecekan: 2026-12-17.

## A. Status Kesesuaian

| Referensi | Status | Temuan pada sistem | Bukti singkat |
|---|---|---|---|
| KF-B01 / UC-01, UC-02 | Sesuai | Login dan logout berjalan. Kredensial divalidasi, akun nonaktif ditolak, pesan kesalahan ditampilkan, sesi diregenerasi saat login dan di-invalidasi saat logout. | `Auth\LoginController`, `LoginRequest`, route `/login`, `/logout`. |
| KF-B02 | Sesuai | Dashboard bendahara menampilkan ringkasan periode, transaksi terbaru, tarif, dan jumlah santri. | `Staff\BerandaController`, route `bendahara.beranda`. |
| KF-B03 / UC-03 | Sesuai | Data santri dapat ditambah, diubah, dilihat, dicari, difilter status, serta diaktifkan/dinonaktifkan. Data memuat NIS, nama, kelas, tanggal masuk, dan status aktif. Akun portal santri dibuat otomatis (identifier NIS) dan wali dapat dihubungkan. | `Staff\SantriController`, `SantriService`, `SimpanSantriRequest`. |
| KF-B04 / UC-04 | Sesuai | Tarif SPP dapat disimpan per tahun ajaran dan semester sebagai acuan tagihan; perubahan tarif tercatat pada log. | `Staff\TarifController`, `TarifSppService`, `LogPerubahanTarif`. |
| KF-B05 / UC-05 | Sesuai | Tagihan dapat diterbitkan manual dari halaman Tarif Bendahara (per periode, untuk santri aktif) dan juga disinkronkan otomatis saat tarif disimpan atau data santri aktif diproses. Nominal diambil dari tarif berlaku, tanggal terbit dicatat, jatuh tempo ditetapkan (tanggal 10 tiap bulan periode), status awal Belum Bayar, dan penerbitan bersifat idempoten. | `TarifController@terbitkan`, route `bendahara.tarif.terbitkan`, `SinkronTagihanService`, `Semester::bulan()`, view `staff.tarif`. |
| KF-B06 / UC-06 | Sesuai | Bendahara dapat memilih santri, memilih satu/beberapa tagihan belum lunas dalam satu transaksi, mengisi tanggal dan metode pembayaran, lalu menyimpan transaksi beserta detail per tagihan. Total dihitung otomatis dari nominal tagihan terpilih. | `Staff\StatusPembayaranController`, `PembayaranService`, `CatatPembayaranRequest`. |
| KF-B07 / UC-07, UC-08 | Sesuai | Riwayat transaksi pembayaran tersedia dengan filter. Rekapitulasi pembayaran per semester tersedia beserta ringkasan, rekap per santri, dan ekspor; informasi tagihan Terlewat tampil pada ringkasan/rekap. | `Staff\RiwayatController`, `Staff\RekapController`, `RekapSemesterService`, `ExportRekapService`. |
| KF-S01 / UC-01, UC-02 | Sesuai | Login/logout santri/wali berjalan menggunakan NIS/NIK sesuai identifier akun. Akses dibatasi pada data santri yang terhubung. | `LoginController::cariPengguna()`, `login_identifiers`, `Role::SantriWali`. |
| KF-S02 | Sesuai | Dashboard santri/wali tersedia sebagai halaman terpisah (`/portal`) dan menjadi beranda setelah login. Menampilkan ringkasan total/lunas/sisa tagihan, jumlah notifikasi belum dibaca, tagihan perlu diperhatikan, dan transaksi terbaru. | `Role::berandaRoute()`, `PortalController@dashboard`, route `portal.dashboard`, view `portal.dashboard`. |
| KF-S03 / UC-09 | Sesuai | Portal menampilkan daftar tagihan milik santri per periode: bulan/periode, nominal, tanggal terbit, jatuh tempo, dan status. | `PortalController@tagihan`, view `portal.tagihan`. |
| KF-S04 / UC-11 | Sesuai | Portal menampilkan riwayat transaksi dan rincian transaksi/tagihan yang telah dilunasi milik santri. | `PortalController@transaksi`, `PortalController@transaksiShow`, view `portal.transaksi*`. |
| KF-S05 / UC-12 | Sesuai | Portal menyediakan menu notifikasi dengan badge jumlah belum dibaca, daftar notifikasi, aksi tandai dibaca, dan tandai semua dibaca. Notifikasi ditandai dibaca saat dibuka. | `Notifikasi`, `PortalController@notifikasi/@bacaNotifikasi/@bacaSemuaNotifikasi`, route `portal.notifikasi*`, view `portal.notifikasi`, layout `portal`. |
| KF-O01 | Sesuai | Sistem memvalidasi kredensial, menolak akun nonaktif, menampilkan pesan kesalahan, dan mengarahkan ke beranda sesuai role. Area akses dibatasi middleware `auth` dan `role`. | `LoginController`, `Role::berandaRoute()`, middleware route. |
| KF-O02 | Sesuai | Sistem memvalidasi minimal satu tagihan, kepemilikan tagihan pada santri yang sama, kesesuaian periode/semester, penolakan tagihan yang sudah punya pembayaran aktif, dan kesesuaian nominal alokasi dengan nominal tagihan (tanpa cicilan/pembayaran sebagian). | `PembayaranService::catat()`. |
| KF-O03 / UC-10 | Sesuai | Status tagihan ditentukan dari hasil pembayaran aktif: tagihan dengan alokasi transaksi aktif tampil Lunas; tagihan lewat jatuh tempo dan belum lunas tampil Terlewat. Tidak ada denda atau pembatasan. | `Tagihan::sudahLunas()`, `Tagihan::statusTampilan()`, `RekapSemesterService`. |
| KF-O04 | Sesuai | Notifikasi internal dibuat saat tagihan baru diterbitkan (hasil penerbitan/sinkronisasi yang benar-benar membuat tagihan baru) dan saat pembayaran dicatat (termasuk notifikasi tagihan lunas). | `NotifikasiService`, `SinkronTagihanService`, `PembayaranService`. |

## B. Ringkasan

| Kategori | Hasil |
|---|---|
| Fungsional bendahara | KF-B01 sampai KF-B07 sesuai dengan implementasi saat ini. |
| Fungsional santri/wali | KF-S01 sampai KF-S05 sesuai dengan implementasi saat ini. |
| Perilaku otomatis sistem | KF-O01 sampai KF-O04 sesuai dengan implementasi saat ini. |
| Use case | UC-01 sampai UC-12 tercover oleh route, controller, service, dan tampilan yang tersedia. |

## C. Catatan Implementasi

| Item | Keterangan |
|---|---|
| Istilah status | Sistem menggunakan istilah **Terlewat** pada tampilan status tagihan. |
| Penerbitan tagihan | Penerbitan manual tersedia per periode tarif untuk seluruh santri aktif; sistem juga tetap melakukan sinkronisasi otomatis secara idempoten. |
| Tanggal jatuh tempo | Jatuh tempo ditetapkan otomatis pada tanggal 10 setiap bulan sesuai periode semester. |
| Total pembayaran | Total transaksi dihitung otomatis dari nominal tagihan yang dipilih. |
| Akun portal santri | Akun santri dibuat otomatis saat data santri dibuat (identifier NIS); akun wali dapat dihubungkan ke satu/lebih santri. |
| Cakupan sistem saat ini | Selain kebutuhan utama di atas, sistem juga mendukung role Pimpinan (baca-saja), unggah dokumen pembayaran, pembatalan transaksi dengan alasan, dan ekspor rekap. |

**Catatan teknis:** setelah pembaruan kode, jalankan `php artisan migrate`. Verifikasi otomatis: `php artisan test --compact --testsuite=Feature` (29 passed, 158 assertions).
