# Repository Kampus

Repositori institusi untuk skripsi, tesis, artikel, dan laporan penelitian: unggah mandiri, verifikasi pustakawan dengan batas kemiripan, handle permanen, pilihan akses terbuka/sivitas/embargo, sitasi siap salin, dan bukti unggah ber-QR untuk bebas pustaka.

> Proyek portofolio. Kampus **Universitas Cendekia Nusantara** beserta seluruh nama orang, NIM, nominal, dan dokumen di dalamnya **fiktif**. Fitur dimodelkan dari layanan umum perguruan tinggi di Indonesia, tanpa memakai nama, logo, atau identitas kampus nyata.

![00-home](docs/screenshots/00-home.png)
![01-item](docs/screenshots/01-item.png)

## Fitur

| Modul | Isi |
| --- | --- |
| **Unggah mandiri** | Metadata lengkap, penulis & pembimbing, kata kunci, naskah PDF + halaman depan + lampiran, simpan draf |
| **Verifikasi pustakawan** | Daftar periksa, batas kemiripan 25%, minta perbaikan atau tolak dengan catatan, cek judul ganda |
| **Akses berkas** | Terbuka, hanya sivitas (wajib masuk), embargo hingga 2 tahun (terbuka otomatis), atau hanya metadata |
| **Halaman karya** | Abstrak, sitasi APA/IEEE/BibTeX, meta tag Google Scholar, karya terkait |
| **Pencarian** | Judul, abstrak, kata kunci, penulis; saring jenis/tahun/prodi/akses; urut terbaru/unduhan |
| **Bukti unggah** | Surat keterangan unggah PDF ber-QR untuk syarat bebas pustaka, verifikasi publik |
| **Statistik** | Unduhan per bulan, per jenis/tahun, karya terpopuler; ekspor koleksi ke Excel |
| **Inti bersama** | Login + 2FA, peran & izin yang bisa diubah dari layar, audit log, profil kampus, website publik + pengumuman + sitemap, pencarian cepat Ctrl K, ekspor Excel/PDF |

## Teknologi

PHP 8.3 · Laravel 13 · Livewire 4 · Fortify · spatie/laravel-permission 7 · dompdf · OpenSpout · Tailwind CSS 4 (Vite) · PostgreSQL 16.

**30 test (218 assertion)** lulus di SQLite **dan** PostgreSQL.

## Instalasi (Windows PowerShell)

```powershell
.\install.ps1
```

Pemasang akan: membuat proyek Laravel 13, memasang paket, menyalin kode, **menanyakan kata sandi PostgreSQL lalu membuat database `kampus_repository` sendiri**, membangun aset, mengisi data contoh, dan menjalankan test.

Nyalakan dengan `php artisan serve --port=8006` (atau `2-NYALAKAN-SEMUA.bat` untuk semua aplikasi), lalu buka **http://localhost:8006**. macOS/Linux: `bash install.sh`.

### Akun contoh (kata sandi semua: `password`)

| Email | Peran |
| --- | --- |
| `mahasiswa@kampus.test` | Mahasiswa |
| `dosen@kampus.test` | Dosen |
| `pustakawan@kampus.test` | Pustakawan |
| `admin@kampus.test` | Admin |

## Sebelum dipakai sungguhan

1. Ubah `KAMPUS_DEMO=false` di `.env`, lalu `php artisan migrate:fresh --force` (tanpa data contoh) dan `php artisan kampus:admin` untuk membuat admin pertama.
2. Ganti semua kata sandi contoh; jangan memasukkan data asli ke server demo.
3. Isi profil kampus dan rekening di menu **Profil Kampus**.
4. Untuk QRIS sungguhan isi `PAYMENT_GATEWAY_MODE` dan `MIDTRANS_SERVER_KEY`.
5. Jangan pernah meng-commit berkas `.env`.

## Test

```powershell
php vendor/bin/phpunit
```

Dikembangkan oleh **Daman Sembiring**.
