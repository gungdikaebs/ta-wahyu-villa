# Sistem Informasi Reservasi Wahyu Villa Canggu

Aplikasi web untuk memesan kamar, mencatat reservasi dari luar situs, dan memantau pembayaran di Wahyu Villa Canggu, Bali. Tamu bisa memesan beberapa kamar dalam satu reservasi, membayar melalui Midtrans Snap Sandbox, serta memberikan ulasan dan masukan pribadi.

**Panduan cepat** · [Instalasi lokal](#instalasi-lokal) · [Akun dan hak akses](#akun-dan-hak-akses) · [Reservasi](#reservasi) · [Pembayaran](#pembayaran-midtrans-sandbox) · [Ulasan](#ulasan-dan-masukan-pribadi) · [Operasional](#operasional) · [Dokumentasi teknis](#dokumentasi-teknis)

## Instalasi lokal

Jalankan perintah dari direktori yang berisi `artisan`. Proyek menggunakan Laravel 13, Blade, Tailwind CSS 4, Vite 8, dan MySQL. Siapkan PHP 8.4.1 atau versi 8.x yang lebih baru untuk memasang dependensi pengembangan, Composer 2, Node.js 22.12+ dan npm. Aktifkan ekstensi PHP untuk MySQL, SQLite, dan pemrosesan gambar.

### 1. Pasang dependensi dan siapkan environment

```bash
composer install
npm ci
```

Pada instalasi baru, salin [contoh konfigurasi](.env.example) dan buat kunci aplikasi satu kali. Bila proyek sudah memiliki `.env`, gunakan konfigurasi yang ada dan pertahankan `APP_KEY`.

```bash
cp .env.example .env
php artisan key:generate
```

### 2. Buat database dan isi data awal

Buat database MySQL kosong khusus pengembangan. Contoh berikut mengikuti nama database di `.env.example`.

```sql
CREATE DATABASE tugas_akhir_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan koneksi di `.env` dengan akun MySQL lokal. Gunakan alamat yang sama saat membuka situs agar sesi login dan URL aset konsisten.

```dotenv
APP_ENV=local
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tugas_akhir_booking
DB_USERNAME=nama_pengguna_lokal
DB_PASSWORD=kata_sandi_lokal
```

Setelah memastikan koneksi mengarah ke database pengembangan, jalankan:

```bash
php artisan config:clear
php artisan migrate --seed
php artisan storage:link
```

Seeder membuat **Kamar 1**, **Kamar 2**, dan dua akun demo. Jika tautan `public/storage` sudah benar, langkah `storage:link` cukup dilakukan sekali. Untuk memperbarui instalasi yang sudah memiliki data, gunakan `php artisan migrate` setelah memasang dependensi.

### 3. Jalankan aplikasi

```bash
composer run dev
```

Buka [beranda lokal](http://localhost:8000). Dalam environment lokal, perintah ini juga menjalankan scheduler. Jika menjalankan proses secara terpisah, buka tiga terminal untuk `php artisan serve`, `npm run dev`, dan `php artisan schedule:work`.

**Sebelum mencoba pemesanan**, masuk sebagai admin dan buka **Kelola kamar → Edit**. Isi kapasitas dan tarif per malam untuk setiap kamar, lalu lengkapi fasilitas, deskripsi, dan foto. Seeder awal hanya mengisi nomor dan nama kamar. Tarif yang valid diperlukan untuk menghitung tagihan online.

## Akun dan hak akses

Akun berikut tersedia pada database lokal baru setelah `php artisan migrate --seed`. Gunakan akun demo hanya untuk pengembangan. Siapkan kredensial baru untuk lingkungan yang dapat diakses publik.

| Peran | Akun demo | Kata sandi demo | Akses utama |
| --- | --- | --- | --- |
| Pengunjung | Tanpa login | — | Beranda, katalog dan detail kamar, kalender ketersediaan, destinasi, dan ulasan publik |
| Tamu (`user`) | `user@example.com` | `password` | Dashboard, pengajuan dan riwayat reservasi sendiri, pembayaran, pembatalan, ulasan dan masukan |
| Admin (`admin`) | `admin@example.com` | `password` | Kamar, pelanggan, jadwal, reservasi online dan offline, pembayaran, refund, laporan, destinasi, serta akses baca ulasan dan masukan |
| Pemilik (`owner`) | Dibuat terpisah | Ditentukan saat pembuatan | Ringkasan operasional, jadwal, pembayaran, laporan, serta akses baca ulasan dan masukan |

Registrasi publik menghasilkan akun tamu. Untuk menyiapkan **owner lokal**, daftarkan akun baru khusus pemilik melalui [Registrasi](http://localhost:8000/register), lalu keluar dari akun itu. Jalankan `php artisan tinker` dan masukkan kode berikut setelah mengganti email sesuai akun yang baru dibuat.

```php
$owner = App\Models\User::where('email', 'owner@example.com')->firstOrFail();
$owner->role = App\Enums\UserRole::Owner;
$owner->saveOrFail();
```

Ketik `exit`, lalu masuk kembali dengan akun pemilik. Pilih akun khusus demo karena perubahan peran memengaruhi akses riwayat reservasi pelanggan.

## Reservasi

Tanggal menginap, batas pembatalan, ulasan, dan periode laporan mengikuti **WITA (Asia/Makassar)**. Pemesanan dihitung per malam. Tamu berikutnya dapat check-in pada tanggal check-out tamu sebelumnya.

1. **Tamu** memilih tanggal di [Cek ketersediaan](http://localhost:8000/ketersediaan), menentukan jumlah tamu, lalu memilih satu atau beberapa kamar. Sistem memeriksa ketersediaan dan kapasitas. Pengajuan masuk ke **Reservasi Saya** dengan status *Menunggu konfirmasi*.
2. **Admin** membuka **Kelola reservasi** dan meninjau pengajuan. Selama menunggu, kamar masih tersedia bagi pemesan lain. Saat admin menyetujui, sistem memeriksa ulang semua kamar dalam satu transaksi. Jika satu kamar bentrok, seluruh persetujuan gagal.
3. **Setelah disetujui**, kalender menahan kamar dan sistem membuat tagihan sebesar 100% biaya menginap. Totalnya adalah jumlah tarif malam seluruh kamar terpilih dikalikan jumlah malam. Tenggat **dua jam** dimulai ketika admin menyetujui reservasi.
4. **Tamu** membuka **Reservasi Saya → Detail Reservasi → Bayar sekarang**. Setelah server memverifikasi pembayaran, status berubah menjadi *Lunas*. Jika tenggat terlewati, sistem memeriksa status transaksi ke Midtrans sebelum melepaskan kamar.
5. **Pembatalan mandiri** untuk reservasi aktif tersedia sampai akhir hari H-3 sebelum check-in. Contohnya, jika check-in tanggal 10 Januari, batasnya 7 Januari pukul 23.59 WITA. Pembatalan berlaku untuk seluruh kamar dalam reservasi. Bila sudah lunas, admin memproses pengembalian penuh.

**Reservasi offline.** Admin membuka **Jadwal**, memilih tanggal dan kamar, lalu mencatat nama tamu. Reservasi offline yang berhasil disimpan langsung menutup kalender untuk periode tersebut. Laporan reservasi mencakup pemesanan offline. Nominal pembayaran offline belum dicatat dalam laporan pembayaran.

### Blok kamar untuk perbaikan

Di **Jadwal Villa → Blok tanggal perbaikan**, admin memilih kamar, tanggal mulai, tanggal tersedia kembali, dan alasan. Contohnya, mulai 10 Januari dan tersedia kembali 12 Januari menutup malam tanggal 10 dan 11. Tanggal 12 bisa dipesan jika kosong. Sistem menolak periode yang bertabrakan dengan reservasi terkonfirmasi atau blok lain.

Admin dan pemilik melihat status **Perbaikan**. Tamu melihat kamar terisi. Hanya admin yang dapat membaca alasannya. Jika pekerjaan selesai lebih cepat, pilih **Buka blokir**, centang konfirmasi, lalu pilih **Konfirmasi buka blokir**. Blok perbaikan dicatat terpisah dari reservasi dan pendapatan.

### Koreksi reservasi offline

Buka **Kelola reservasi → Offline → Detail reservasi → Koreksi reservasi offline**. Admin bisa mengubah nama tamu, tanggal, dan kamar hingga akhir hari check-in WITA. Jika pilihan baru bentrok, seluruh jadwal sebelumnya tetap berlaku. Jika halaman sudah kedaluwarsa karena admin lain menyimpan perubahan, muat ulang detailnya.

Untuk salah input, gunakan **Batalkan reservasi offline** dan centang konfirmasi. Pembatalan melepas kamar dan menyimpan catatan reservasi dengan status Dibatalkan. Pemilik menerima notifikasi ketika admin menyimpan perubahan atau pembatalan.

## Pembayaran Midtrans Sandbox

Integrasi saat ini memakai **Midtrans Snap Redirect Sandbox**. Gunakan kredensial dari merchant dan environment Sandbox yang sama. Isi tiga variabel berikut di `.env`.

| Variabel | Kegunaan |
| --- | --- |
| `MIDTRANS_SERVER_KEY` | Autentikasi permintaan server ke API Midtrans |
| `MIDTRANS_CLIENT_KEY` | Konfigurasi Client Key merchant Sandbox |
| `MIDTRANS_SIGNATURE_SECRET_KEY` | Verifikasi tanda tangan notifikasi pembayaran masuk |

Simpan kunci di environment server. Hindari memasukkan nilai rahasia ke Git, tangkapan layar, atau log. Setelah mengubah konfigurasi, jalankan `php artisan config:clear` dan mulai ulang proses aplikasi yang sedang berjalan.

- Untuk menerima notifikasi langsung, arahkan **Payment Notification URL** di dashboard Sandbox ke `https://domain-demo-anda/midtrans/notifications`. Ganti domain contoh dengan host HTTPS aplikasi yang dapat dijangkau Midtrans. Alamat `localhost` hanya dapat dijangkau dari komputer lokal.
- Saat demo, gunakan simulator Sandbox. Tamu bisa memilih **Perbarui status pembayaran** di detail reservasi. Server memverifikasi status melalui API Midtrans. Kembali dari halaman checkout saja belum membuktikan pembayaran lunas.
- Admin dapat memproses refund melalui API pada kanal yang mendukungnya. Untuk refund manual, catat referensi setelah dana benar-benar dikembalikan. Periksa transaksi berstatus *Perlu pemeriksaan* di panel pembayaran.

Lihat [integrasi Midtrans](app/Services/MidtransGateway.php) dan [aturan transaksi](app/Services/PaymentService.php) untuk detail implementasi.

## Ulasan dan masukan pribadi

Buka **Reservasi Saya → Detail Reservasi → Ulasan dan masukan**. Kedua formulir tersedia mulai **pukul 00.00 WITA pada tanggal check-in** untuk reservasi online milik tamu yang **dikonfirmasi dan lunas**. Tamu yang check-in tanggal 10 dan check-out tanggal 12 bisa mengirim keduanya sejak tanggal 10. Setiap reservasi memberi satu kesempatan untuk tiap bagian, termasuk jika memesan beberapa kamar.

| Bagian | Isi | Pembaca |
| --- | --- | --- |
| Ulasan publik | Nilai 1–5 bintang dan komentar hingga 1.500 karakter | Semua pengunjung setelah tamu memilih **Terbitkan ulasan** |
| Masukan pribadi | Saran atau keluhan hingga 3.000 karakter | Tamu penulis, admin, dan pemilik villa |

Tamu dapat mengirim salah satu atau keduanya secara terpisah dalam urutan apa pun. Ulasan langsung terbit tanpa moderasi. Beranda menampilkan tiga ulasan terbaru, beserta nama depan, inisial bila tersedia, bulan menginap, nilai, dan komentar. Rata-rata dihitung dari semua ulasan yang terbit. Hindari mencantumkan data pribadi dalam komentar publik.

Admin dan pemilik membaca kiriman melalui **Ulasan dan masukan**. Tamu dengan ulasan lama yang masih tertahan atau pernah ditolak dapat memilih **Terbitkan ulasan saya** untuk menerbitkan nilai dan komentar aslinya.

## Operasional

- **Katalog dan destinasi.** Pengunjung dapat membuka [katalog kamar](http://localhost:8000/unit-villa) dan [daftar destinasi](http://localhost:8000/destinasi). Admin mengelola nama dan deskripsi destinasi dalam bahasa Indonesia dan Inggris, foto, urutan, visibilitas, serta jarak opsional. Contoh input jarak adalah 300 m atau 1,5 km. Tiga destinasi aktif pertama tampil di beranda.
- **Bahasa.** Pilihan ID/EN disimpan dalam sesi. Bahasa awal adalah Indonesia. Komentar tamu ditampilkan dalam bahasa penulis.
- **Notifikasi.** Ikon lonceng membuka pemberitahuan aplikasi. Pengguna bisa memfilter, membuka, atau menandai pesan sudah dibaca. Admin dan pemilik menerima pemberitahuan ketika tamu mengirim masukan pribadi atau menerbitkan ulasan.
- **Laporan.** Admin dan pemilik dapat memfilter laporan reservasi dan pembayaran berdasarkan periode. Laporan reservasi menggunakan tanggal check-in. Laporan pembayaran memakai waktu pelunasan dan waktu refund terkonfirmasi. Reservasi beberapa kamar dihitung satu kali.

### Penjadwal Laravel

| Perintah | Jadwal | Fungsi |
| --- | --- | --- |
| `php artisan app:reconcile-payments` | Setiap menit | Menyinkronkan status pembayaran dan menindaklanjuti tagihan kedaluwarsa |
| `php artisan app:invite-stay-reviews` | Setiap jam pada menit 00 WITA | Mengundang tamu yang memenuhi syarat dan belum memberikan rating, termasuk yang sudah mengirim masukan pribadi |

Formulir tersedia sesuai tanggal meskipun undangan belum masuk. Proses undangan pertama juga mencakup reservasi lama yang memenuhi syarat. Gunakan `php artisan schedule:list` untuk melihat jadwal. Di server, arahkan cron ke direktori aplikasi dan jalankan `php artisan schedule:run` setiap menit. Gunakan satu mekanisme penjadwalan per lingkungan.

### Kendala yang sering ditemui

| Gejala | Yang perlu diperiksa |
| --- | --- |
| Kamar tampil tetapi belum bisa dipesan | Cek kapasitas, tarif, jumlah tamu, dan benturan tanggal di jadwal admin. |
| Foto unggahan tidak tampil | Periksa tautan `public/storage`, akses baca berkas, dan `APP_URL`. |
| Tampilan belum diperbarui | Pastikan Vite berjalan atau jalankan `npm run build`. Jika server Vite sudah berhenti, periksa apakah penanda `public/hot` masih menunjuk ke proses lama. |
| Status pembayaran belum berubah | Periksa kredensial Sandbox, URL webhook, dan scheduler. Gunakan tombol pembaruan status dari detail reservasi. |
| Form ulasan belum muncul | Cek akun pemesan, sumber online, status dikonfirmasi, pembayaran lunas, tanggal check-in WITA, dan apakah ulasan sudah dikirim. |

## Dokumentasi teknis

| Area | Referensi |
| --- | --- |
| Rute dan pembatasan akses | [Rute web](routes/web.php), [peran pengguna](app/Enums/UserRole.php), [akun demo](database/seeders/DatabaseSeeder.php) |
| Kamar dan kalender | [VillaUnit](app/Models/VillaUnit.php), [VillaAvailability](app/Services/VillaAvailability.php), [aturan reservasi](app/Models/Reservation.php) |
| Pembayaran dan notifikasi | [PaymentService](app/Services/PaymentService.php), [pemicu notifikasi](app/Services/ReservationNotificationService.php), [jadwal](routes/console.php) |
| Ulasan dan privasi | [StayReviewController](app/Http/Controllers/StayReviewController.php), [formulir tamu](resources/views/reservations/stay-review.blade.php), [publikasi](app/Models/StayReview.php) |
| Data dan laporan | [Migrasi](database/migrations), [seeder](database/seeders), [ReportService](app/Services/ReportService.php) |

### Pengujian dan pemeriksaan kode

Gunakan environment pengujian yang terisolasi. [phpunit.xml](phpunit.xml) mengatur SQLite dalam memori. Pastikan konfigurasi pengujian mengarah ke database uji sebelum menjalankan Pest.

```bash
php artisan config:clear
vendor/bin/pest --compact
vendor/bin/pint --dirty
npm run build
```

Integrasi yang masih perlu diverifikasi di lingkungan demo mencakup pengiriman webhook langsung melalui HTTPS, refund API Sandbox, dan undangan terjadwal. Alur ulasan per peran serta tampilan desktop dan seluler perlu diperiksa sebelum demonstrasi.
