# Task Plan — SPP MIC Kota Samarinda

Urutan implementasi mengikuti kebutuhan pada `01-Requirements.md`, arsitektur pada `02-Architecture.md`, dan aturan pada `03-Rules.md`.

---

## Tahap 1 — Fondasi dan Hak Akses
- Siapkan Laravel + Tailwind dan tema MIC Kota Samarinda.
- Buat migrasi/model: `users`, `santris`, `user_santri`, `login_identifiers`, `tarif_spps`, `tagihans`, `transaksi_pembayarans`, `detail_transaksi_pembayarans`, `dokumen_pembayarans`, `log_aktivitas_pembayarans`, `log_perubahan_tarifs`.
- Buat autentikasi staf (username) dan portal (NIS/NIK).
- Buat middleware/policy untuk `bendahara`, `pimpinan`, dan `santri_wali`.
- Buat layout Bendahara/Pimpinan bersama; Pimpinan read-only pada UI dan server.
- Buat layout portal Santri/Wali dan relasi akun ke satu/lebih santri.
- Seeder akun Bendahara dan Pimpinan.

## Tahap 2 — Tarif, Santri, dan Tagihan
- Implementasikan helper `Semester`.
- Implementasikan `SinkronTagihanService` dengan idempotensi dan aturan tanggal masuk.
- Implementasikan `TarifSppService`: pembagian nominal enam bulan, pratinjau, simpan/ubah tarif, pembaruan tagihan belum lunas, log perubahan.
- Implementasikan `SantriService`: tambah/ubah/nonaktif/aktif, akun dan relasi wali.
- Buat halaman Tarif Semester dan Data Santri untuk Bendahara; halaman baca-saja yang sama untuk Pimpinan.
- Uji santri masuk di tengah semester dan sinkronisasi berulang.

## Tahap 3 — Pembukuan Transaksi
- Implementasikan `PembayaranService` dan validasi pemilihan tagihan.
- Buat nomor transaksi unik.
- Buat alokasi satu transaksi ke beberapa tagihan dalam satu santri/semester.
- Hitung total di server; larang pembayaran sebagian dan alokasi ganda aktif.
- Buat halaman Status Pembayaran dengan filter, matriks tagihan, ringkasan, dan panel Catat Pembayaran.
- Buat detail transaksi yang memuat waktu pencatatan, tanggal pembayaran, petugas, metode, total, dan rincian bulan.

## Tahap 4 — Dokumen dan Audit
- Implementasikan `DokumenPembayaranService`.
- Validasi JPG/JPEG/PNG/PDF dan batas ukuran konfigurasi (default 1 MB).
- Simpan file di private storage; buat route pratinjau/unduh dengan pemeriksaan akses.
- Wajibkan bukti transfer untuk Transfer/QRIS dan kuitansi bertanda tangan pimpinan untuk semua transaksi.
- Buat indikator kelengkapan dokumen: Lengkap/Menunggu Dokumen.
- Implementasikan versi dokumen dan log aktivitas; jangan menghapus arsip lama.
- Buat pembatalan transaksi dengan alasan dan pelepasan alokasi secara atomik.

## Tahap 5 — Riwayat, Rekap, dan Ekspor
- Buat Riwayat Transaksi dengan pencarian/filter nomor, nama, NIS, status, bulan, dan tahun.
- Buat Rekapitulasi per tahun ajaran dan semester.
- Buat ekspor Excel untuk Bendahara sesuai filter aktif.
- Pastikan Pimpinan dapat melihat halaman rekap tetapi tidak dapat mengekspor.
- Uji konsistensi angka antara tabel, ringkasan, detail transaksi, dan file Excel.

## Tahap 6 — Portal Santri/Wali
- Buat login NIS/NIK.
- Buat pemilih santri untuk akun wali dengan beberapa relasi.
- Tampilkan Tagihan Saya, status, ringkasan, detail transaksi, tanggal/metode, dan tautan bukti/kuitansi.
- Pastikan portal hanya membaca data santri yang terhubung; tidak ada aksi bayar/unggah/edit/hapus.

## Tahap 7 — Pengujian dan Penyelesaian
- Uji semua kasus pada `03-Rules.md` §5.
- Uji akses langsung ke URL dan request HTTP untuk setiap role.
- Uji keamanan dokumen, batas ukuran, MIME, dan akses lintas santri.
- Uji pembatalan, penggantian dokumen, backup dan pemulihan.
- Rapikan tampilan responsif, keyboard focus, empty state, dan pesan kesalahan.

---

## Peta Menu Final

| Menu | Bendahara | Pimpinan | Santri/Wali |
|---|---|---|---|
| Beranda | Kelola/lihat | Lihat | Ringkasan sendiri |
| Tarif Semester | Kelola | Lihat | — |
| Data Santri | Kelola | Lihat | Identitas sendiri |
| Status Pembayaran | Catat/batalkan | Lihat | Tagihan sendiri |
| Riwayat Transaksi | Lihat/kelola pembatalan | Lihat | Transaksi sendiri |
| Rekapitulasi | Lihat + ekspor | Lihat | Ringkasan sendiri |
| Dokumen | Unggah/versi | Lihat | Lihat milik sendiri |

## Hal yang Tidak Dibangun
- Payment gateway atau konfirmasi pembayaran otomatis.
- Pembayaran sebagian/cicilan.
- Denda keterlambatan.
- Penghapusan transaksi/tagihan/log/dokumen.
- Tanda tangan elektronik di dalam aplikasi.
- Akses Santri/Wali untuk mengubah status atau mengunggah bukti.
