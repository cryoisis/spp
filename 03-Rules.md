# Rules & Conventions — SPP MIC Kota Samarinda

Aturan pengembangan yang wajib selaras dengan `01-Requirements.md` dan `02-Architecture.md`.

---

## 1. Prinsip Kode
- Jangan menambah fitur atau status tanpa memperbarui dokumen kebutuhan dan persetujuan.
- Controller tipis; validasi di Form Request; logika bisnis di Service.
- Blade hanya presentasi. Jangan menaruh query atau mutasi bisnis di Blade.
- Otorisasi harus ditegakkan di server melalui middleware dan policy.
- Semua perubahan keuangan harus dapat diaudit.
- Gunakan database transaction untuk operasi multi-langkah.

## 2. Penamaan
Istilah domain: Santri, Wali, Bendahara, Pimpinan, TarifSpp, Tagihan, TransaksiPembayaran, DetailTransaksiPembayaran, DokumenPembayaran.
Nilai enum huruf kecil: `bendahara`, `pimpinan`, `santri_wali`, `belum_bayar`, `lunas`, `tunai`, `transfer`, `qris`, `aktif`, `dibatalkan`, `ganjil`, `genap`.

## 3. Aturan Domain yang Tidak Boleh Dilanggar

### Tarif dan tagihan
- Tarif global per tahun ajaran + semester, dibagi enam bulan; bulan keenam menyerap sisa.
- Tagihan dibuat hanya melalui `SinkronTagihanService`.
- Tagihan dibuat dari bulan tanggal masuk sampai akhir semester. Santri masuk September semester Ganjil memperoleh September–Desember.
- Sinkronisasi idempoten; tidak mengubah alokasi pembayaran, tidak menghapus tagihan.
- Perubahan tarif hanya memperbarui tagihan yang belum lunas. Tagihan lunas tetap memiliki nominal historis.
- Jatuh tempo tanggal 10; tanpa denda.

### Pembayaran
- Pembayaran dicatat setelah Bendahara memverifikasi uang diterima di luar aplikasi.
- Satu transaksi untuk satu santri dan satu semester; boleh mencakup beberapa bulan.
- Total dihitung server dari tagihan terpilih. Tidak ada nominal manual atau pembayaran sebagian.
- Metode `tunai`, `transfer`, `qris`.
- Tagihan hanya boleh memiliki satu alokasi aktif.
- Status lunas berasal dari alokasi pada transaksi aktif, bukan dari input status manual.
- QRIS tidak berarti integrasi payment gateway.

### Bukti dan kuitansi
- Transfer/QRIS wajib memiliki bukti transfer/penerimaan digital.
- Setiap transaksi wajib memiliki kuitansi yang sudah ditandatangani pimpinan.
- Format JPG/JPEG/PNG/PDF; ukuran maksimum default 1 MB per file, dapat dikonfigurasi.
- File berada di private storage; jangan membuat tautan publik tanpa otorisasi.
- Bendahara mengunggah dokumen; Pimpinan dan Santri/Wali hanya melihat/mengunduh sesuai hak akses.
- Dokumen yang belum lengkap membuat transaksi berstatus kelengkapan `menunggu_dokumen`; tidak mengubah status lunas tagihan.
- Dokumen historis tidak dihapus. Penggantian dokumen menambah versi dan log.

### Pembatalan dan audit
- Tidak ada delete untuk transaksi, detail alokasi, tagihan, dokumen, atau log.
- Pembatalan transaksi wajib alasan dan mencatat pengguna serta waktu.
- Pembatalan melepaskan alokasi aktif; tagihan kembali belum lunas kecuali terdapat alokasi aktif lain yang sah.
- Log bersifat append-only.

### Role dan data
- Bendahara dapat melakukan mutasi sesuai kebutuhan.
- Pimpinan menggunakan halaman dan data yang sama dengan Bendahara tetapi read-only. Tombol nonaktif/tersembunyi bukan pengganti larangan route mutasi di server.
- Pimpinan tidak dapat ekspor.
- Santri/Wali hanya dapat melihat santri yang terhubung ke akunnya.
- Login portal menerima NIS atau NIK terdaftar; jangan mengungkap apakah identifier valid pada pesan gagal login.
- Akun nonaktif tidak dapat login; data historis tetap tersimpan.

### Status dan label
- Status tagihan tersimpan/diturunkan: Belum Bayar atau Lunas; Terlewatkan dihitung dari jatuh tempo.
- Label Segera Bayar hanya muncul pada tagihan bulan terakhir semester (Desember/Juni) jika belum lunas. Tidak membuat notifikasi otomatis.

## 4. Aturan Antarmuka
- Layout Bendahara dan Pimpinan harus menggunakan komponen yang sama agar tampilan identik.
- Pada role Pimpinan, kontrol mutasi dan ekspor tidak tersedia; pencarian, filter, pagination, detail, dan dokumen tetap dapat digunakan.
- Portal Santri/Wali selalu menampilkan konteks santri yang sedang dipilih.
- Status harus dibedakan dengan teks/ikon, bukan warna saja.
- Tabel menjadi kartu pada layar kecil; target sentuh minimal 44px.
- Validasi inline dan pesan kesalahan jelas.
- Tampilkan indikator dokumen lengkap/menunggu dokumen secara terpisah dari status transaksi.
- Tema hijau gelap dan utility class Tailwind; jaga konsistensi komponen.

## 5. Pengujian Minimum
1. Tarif semester menghasilkan enam tagihan per santri yang sudah masuk sebelum semester.
2. Santri masuk September semester Ganjil menghasilkan empat tagihan September–Desember.
3. Sinkronisasi berulang tidak membuat duplikasi.
4. Perubahan tarif memperbarui tagihan belum lunas, tetapi tidak mengubah nominal tagihan lunas.
5. Satu transaksi dapat melunasi beberapa tagihan satu santri dalam satu semester.
6. Total transaksi selalu sama dengan jumlah nominal alokasi dari server.
7. Tagihan yang sudah memiliki alokasi aktif tidak dapat dibayar lagi.
8. Transfer/QRIS tanpa bukti transfer ditandai menunggu dokumen; kuitansi bertanda tangan pimpinan wajib untuk semua transaksi.
9. Dokumen hanya dapat dibuka Bendahara, Pimpinan, dan Santri/Wali terkait.
10. Pimpinan tidak dapat mengirim request mutasi atau ekspor meskipun memanggil URL secara manual.
11. Santri/Wali tidak dapat melihat data santri lain.
12. Pembatalan tanpa alasan ditolak; pembatalan sah melepas alokasi dan tetap menyimpan riwayat.
13. Penggantian dokumen membuat versi/log baru dan tidak menghapus dokumen lama.
14. Filter riwayat berdasarkan nomor transaksi, nama, NIS, status, bulan, dan tahun bekerja konsisten.
15. Label Segera Bayar hanya muncul pada bulan terakhir semester jika tagihan belum lunas.
