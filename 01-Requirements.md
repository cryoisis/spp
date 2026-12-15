# Kebutuhan Sistem Informasi Pembayaran SPP — MIC Kota Samarinda

Versi revisi: tiga peran (Bendahara, Pimpinan, Santri/Wali Santri), pembukuan digital, dan arsip bukti pembayaran. Acuan implementasi: Laravel, Blade, dan Tailwind CSS.

---

## 1. Gambaran Umum

Aplikasi merupakan **sistem pembukuan dan pemantauan pembayaran SPP**, bukan payment gateway. Uang tetap diserahkan atau ditransfer di luar aplikasi. Bendahara memeriksa penerimaan uang, mencatat pembayaran, dan mengunggah dokumen pendukung. Santri/wali dapat memastikan pembayaran yang dititipkan telah dicatat.

Sistem memiliki tiga area:
1. **Area Bendahara** — mengelola data, tarif, pencatatan pembayaran, dokumen, riwayat, rekap, dan ekspor.
2. **Area Pimpinan** — tampilan dan data sama dengan area Bendahara, tetapi sepenuhnya baca-saja. Semua kontrol aksi dinonaktifkan dan seluruh endpoint perubahan ditolak.
3. **Area Santri/Wali Santri** — melihat tagihan, status, rincian transaksi, dan bukti pembayaran milik santri yang terhubung dengan akun.

Tidak ada pembayaran langsung, cicilan, denda, maupun penghapusan catatan pembayaran.

## 2. Peran dan Hak Akses

| Fitur | Bendahara | Pimpinan | Santri/Wali |
|---|---:|---:|---:|
| Beranda dan ringkasan | Kelola/lihat | Lihat | Ringkasan milik sendiri |
| Tarif semester | Tambah/ubah | Lihat | Tidak tersedia |
| Data santri | Tambah/ubah/nonaktifkan | Lihat | Identitas sendiri |
| Status tagihan | Catat/batalkan pembayaran | Lihat | Lihat milik sendiri |
| Riwayat transaksi | Lihat | Lihat | Lihat transaksi milik sendiri |
| Unggah bukti/kuitansi | Unggah/kelola sesuai aturan | Lihat/unduh | Lihat/unduh milik sendiri |
| Rekapitulasi | Lihat | Lihat | Ringkasan sendiri |
| Ekspor Excel | Ya | Tidak | Tidak |
| Ubah/hapus data | Sesuai kewenangan | Tidak | Tidak |

**Bendahara**
- Mengatur tarif semester dan data santri.
- Mencatat pembayaran yang benar-benar telah diterima.
- Mengunggah bukti transfer dan kuitansi yang telah ditandatangani pimpinan.
- Membatalkan pencatatan yang salah dengan alasan.
- Melihat riwayat, rekap, serta mengekspor Excel.

**Pimpinan**
- Menggunakan layout, menu, tabel, filter, detail, dan ringkasan yang sama dengan Bendahara.
- Semua tombol simpan, tambah, edit, nonaktifkan, batalkan, unggah, dan ekspor tidak aktif/tidak ditampilkan sebagai aksi yang dapat digunakan.
- Tidak memiliki endpoint mutasi. Perlindungan tetap dilakukan di server, bukan hanya dengan menonaktifkan tombol di antarmuka.

**Santri/Wali Santri**
- Login menggunakan NIS santri atau NIK wali yang telah didaftarkan dan dipasangkan dengan akun santri.
- Hanya dapat melihat data santri yang terhubung dengan akun tersebut.
- Dapat melihat status tagihan, rincian pembayaran, tanggal dan metode pembayaran, serta tautan bukti transfer/kuitansi.
- Tidak dapat membayar, mengunggah, mengubah, atau menghapus data melalui aplikasi.
- Jika satu wali memantau lebih dari satu santri, akun wali dapat dihubungkan ke beberapa data santri; setiap hubungan harus ditetapkan oleh Bendahara.

## 3. Aturan Bisnis

### 3.1 Tarif Semester
- Ganjil = Juli–Desember; Genap = Januari–Juni.
- Satu tarif global per kombinasi tahun ajaran dan semester.
- Nominal semester dibagi menjadi enam tagihan bulanan. Lima bulan pertama menggunakan pembagian bulat ke bawah; bulan keenam menyerap sisa agar total tepat.
- Perubahan tarif memperbarui nominal tagihan yang belum lunas. Tagihan yang sudah lunas tidak diubah secara otomatis.
- Perubahan tarif harus memiliki konfirmasi dan dicatat pada log perubahan tarif.

### 3.2 Tagihan
- Satu tagihan per santri per bulan.
- Tagihan terbentuk otomatis saat tarif disimpan, santri ditambahkan, atau santri diaktifkan kembali.
- Sinkronisasi hanya membuat tagihan yang belum ada dan harus idempoten.
- Santri yang tanggal masuknya berada di tengah semester hanya menerima tagihan sejak bulan masuk sampai akhir semester. Contoh: masuk September pada semester Ganjil → empat tagihan September–Desember.
- Jatuh tempo setiap tagihan adalah tanggal 10 pada bulan terkait.
- Tidak ada denda. Tagihan dan riwayat tidak dihapus.

### 3.3 Pencatatan Pembayaran
- Bendahara mencatat pembayaran setelah uang diterima dan diverifikasi di luar aplikasi.
- Satu transaksi dapat melunasi satu atau beberapa tagihan milik satu santri dalam satu semester.
- Sistem membuat nomor transaksi unik. Nominal transaksi dihitung otomatis dari tagihan yang dipilih; tidak ada input nominal manual dan tidak ada pembayaran sebagian.
- Metode: Tunai, Transfer, atau QRIS. QRIS hanya metode pembayaran yang diverifikasi dan dicatat Bendahara, bukan integrasi payment gateway.
- Data transaksi minimal: nomor transaksi, santri, waktu pencatatan, tanggal uang diterima, metode, total, petugas pencatat, dan rincian tagihan/bulan.
- Tagihan yang sudah lunas tidak dapat dipilih lagi.
- Satu transaksi aktif dapat memiliki beberapa dokumen pendukung.

### 3.4 Bukti Pembayaran dan Kuitansi
- Untuk metode Transfer atau QRIS, Bendahara wajib mengunggah bukti transfer/penerimaan digital yang dapat dibaca.
- Bendahara mengunggah kuitansi yang telah ditandatangani pimpinan sebagai arsip pengesahan penerimaan. Kuitansi diunggah setelah ditandatangani; aplikasi tidak menyediakan tanda tangan elektronik.
- Untuk pembayaran Tunai, kuitansi bertanda tangan pimpinan tetap menjadi dokumen arsip transaksi.
- Format yang diterima: JPG, JPEG, PNG, atau PDF. Batas ukuran awal maksimal 1 MB per berkas; batas ini dapat diubah melalui konfigurasi aplikasi.
- Setiap dokumen terkait dengan nomor transaksi dan hanya dapat diakses oleh Bendahara, Pimpinan, serta akun Santri/Wali yang terkait.
- Dokumen tampil sebagai tautan/pratinjau pada detail transaksi di akun Santri/Wali. Tautan tidak boleh berupa URL publik tanpa otorisasi.
- Unggah dokumen dilakukan setelah transaksi dicatat atau sebagai bagian dari alur penyimpanan transaksi. Transaksi dengan dokumen wajib yang belum lengkap ditandai **Menunggu Dokumen**, bukan dianggap arsip lengkap.
- Dokumen yang salah diganti melalui versi baru atau tindakan koreksi yang tercatat; file lama tidak dihapus dari jejak audit.

### 3.5 Koreksi dan Pembatalan
- Kesalahan pencatatan ditangani dengan **Batalkan Transaksi**, bukan menghapus transaksi.
- Pembatalan wajib menyertakan alasan, pengguna, dan waktu pembatalan.
- Seluruh tagihan yang dialokasikan pada transaksi aktif kembali menjadi Belum Bayar, kecuali telah dilunasi oleh transaksi lain yang sah.
- Transaksi dan dokumen lama tetap tersimpan sebagai arsip dengan status Dibatalkan.
- Pembatalan tidak menghapus log atau mengubah catatan historis.

### 3.6 Status Tagihan dan Label
Status yang disimpan pada tagihan: `belum_bayar` dan `lunas`. Status tampilan:
- **Lunas** jika terdapat alokasi dari transaksi aktif.
- **Belum Bayar** jika belum ada transaksi aktif.
- **Terlewatkan** jika Belum Bayar dan tanggal saat ini melewati jatuh tempo. Ini status turunan, bukan status tersimpan.
- Label **Segera Bayar** hanya ditampilkan pada bulan terakhir semester (Desember untuk Ganjil, Juni untuk Genap) apabila tagihan bulan tersebut masih belum lunas. Label ini hanya penanda antarmuka, bukan status pembayaran atau notifikasi otomatis.

### 3.7 Akun
- Akun Santri/Wali dibuat dan dihubungkan ke data santri oleh Bendahara.
- Login menerima NIS santri atau NIK wali yang sudah terdaftar, serta kata sandi. Identifier harus unik dan disimpan secara aman.
- Satu akun wali dapat dihubungkan ke lebih dari satu santri jika hubungan tersebut didaftarkan Bendahara.
- Akun dinonaktifkan, bukan dihapus. Akun nonaktif tidak dapat login; data dan riwayat tetap tersimpan.
- Pimpinan dan Bendahara memiliki akun terpisah dengan role masing-masing.

### 3.8 Riwayat, Rekap, dan Ekspor
- Riwayat transaksi dapat dicari/filter berdasarkan nomor transaksi, nama santri, NIS, status transaksi, bulan, dan tahun.
- Detail riwayat memuat waktu pencatatan, tanggal pembayaran, petugas, metode, jumlah, rincian tagihan, alasan pembatalan, dan dokumen.
- Rekapitulasi dapat difilter berdasarkan tahun ajaran dan semester; menampilkan jumlah tagihan Lunas, Belum Bayar, Terlewatkan, total nominal, total diterima, serta transaksi yang menunggu dokumen.
- Bendahara dapat mengekspor rekap Excel (.xlsx) mengikuti filter aktif. Pimpinan dapat melihat rekap di aplikasi tetapi tidak mengekspor.
- Ekspor tidak mengubah data.

## 4. Rancangan Antarmuka

### 4.1 Login
- Bendahara/Pimpinan: username dan password.
- Santri/Wali: NIS atau NIK dan password.
- Pesan kesalahan ditampilkan secara umum agar tidak membocorkan apakah identifier terdaftar.

### 4.2 Layout Bendahara dan Pimpinan
Gunakan satu layout dan komponen yang sama. Sidebar:
1. Beranda
2. Tarif Semester
3. Data Santri
4. Status Pembayaran
5. Riwayat Transaksi
6. Rekapitulasi

Pimpinan melihat menu, filter, tabel, detail, dan grafik yang sama. Semua aksi mutasi dinonaktifkan atau disembunyikan; tidak ada akses ekspor. Kontrol baca seperti pencarian, filter, pagination, melihat detail, dan membuka dokumen tetap aktif.

### 4.3 Beranda
- Ringkasan periode terpilih: total tagihan, total diterima, Lunas, Belum Bayar, Terlewatkan, transaksi menunggu dokumen.
- Pintasan menu sesuai hak akses.
- Bendahara melihat aksi pengelolaan; Pimpinan hanya melihat ringkasan dan tautan halaman baca-saja.

### 4.4 Tarif Semester
- Pilih tahun ajaran dan semester, isi nominal semester.
- Tampilkan pratinjau nominal per bulan dan jumlah santri aktif yang akan ditagih.
- Bendahara dapat menyimpan/mengubah dengan konfirmasi. Pimpinan hanya melihat nilai dan hasil sinkronisasi.

### 4.5 Data Santri
- Daftar dengan pencarian dan filter aktif/nonaktif.
- Detail santri meliputi nama, NIS, kelas, tanggal masuk, serta akun/relasi wali.
- Bendahara dapat tambah, ubah, nonaktifkan, dan mengaktifkan. Pimpinan hanya melihat.

### 4.6 Status Pembayaran
- Filter tahun ajaran, semester, nama/NIS, status, bulan, dan tahun.
- Ringkasan status dan tabel tagihan per santri/bulan.
- Bendahara memiliki aksi **Catat Pembayaran** untuk memilih satu santri dan satu atau beberapa tagihan belum lunas dalam satu semester, mengisi tanggal pembayaran dan metode, lalu menyimpan.
- Setelah pencatatan, bendahara mengunggah bukti transfer (Transfer/QRIS) dan kuitansi bertanda tangan pimpinan. Tampilkan status kelengkapan dokumen.
- Pimpinan melihat tampilan yang sama tanpa aksi catat, batalkan, unggah, atau ekspor.
- Detail transaksi menampilkan nomor transaksi, waktu pencatatan, petugas, tanggal pembayaran, metode, total, tagihan terkait, serta dokumen.

### 4.7 Riwayat Transaksi
- Pencarian dan filter nomor transaksi, nama, NIS, status, bulan, dan tahun.
- Status transaksi: Aktif, Menunggu Dokumen, atau Dibatalkan. Kelengkapan dokumen ditampilkan terpisah dari status pembayaran.
- Detail menampilkan seluruh metadata transaksi, rincian tagihan, dokumen, dan alasan pembatalan.
- Bendahara dapat membatalkan transaksi dengan alasan. Pimpinan hanya melihat.

### 4.8 Rekapitulasi
- Filter tahun ajaran dan semester.
- Ringkasan nominal tagihan, nominal diterima, jumlah lunas/belum/terlewatkan, dan transaksi yang dokumennya belum lengkap.
- Bendahara memiliki tombol Ekspor Excel; Pimpinan tidak.

### 4.9 Layout Santri/Wali
- Halaman **Tagihan Saya** dengan pemilih santri (jika akun wali terhubung ke beberapa santri) dan semester.
- Ringkasan sisa tagihan, total lunas, dan total belum lunas.
- Tabel tagihan per bulan: nominal, jatuh tempo, status, tanggal bayar, dan metode.
- Daftar/detail riwayat transaksi milik santri tersebut, termasuk nomor transaksi dan tautan bukti transfer/kuitansi.
- Tidak ada tombol bayar, unggah, edit, atau hapus.

## 5. Skenario Utama
1. Bendahara menetapkan tarif semester; sistem menyinkronkan tagihan santri aktif.
2. Bendahara menambahkan santri baru dan menghubungkan akun NIS/wali; tagihan terbentuk sesuai tanggal masuk.
3. Wali menyerahkan uang tunai atau melakukan transfer/QRIS di luar aplikasi.
4. Bendahara memverifikasi penerimaan, memilih tagihan yang dibayar, dan menyimpan satu transaksi.
5. Bendahara mengunggah bukti transfer untuk Transfer/QRIS serta kuitansi yang sudah ditandatangani pimpinan.
6. Santri/Wali melihat status lunas dan dokumen pada akun mereka; Pimpinan memantau transaksi dan rekap dalam mode baca-saja.
7. Jika salah catat, Bendahara membatalkan transaksi dengan alasan. Tagihan terkait kembali belum lunas dan riwayat tetap tersedia.

## 6. Keputusan Kunci
1. Sistem adalah pembukuan digital, bukan payment gateway.
2. Tiga role: Bendahara (mutasi), Pimpinan (read-only dengan tampilan sama), Santri/Wali (read-only terbatas pada santri terkait).
3. Transaksi pembayaran dipisah dari tagihan bulanan agar satu transaksi dapat mengalokasikan beberapa tagihan.
4. Bukti transfer dan kuitansi bertanda tangan pimpinan menjadi arsip transaksi.
5. Pembatalan transaksi bersifat audit-safe; tidak ada penghapusan.
6. Rekap dan ekspor mengikuti filter; hanya Bendahara yang dapat mengekspor.
7. Label Segera Bayar hanya muncul pada bulan terakhir semester jika tagihan terkait belum lunas.
