# SampahKita

Sistem informasi bank sampah berbasis Laravel untuk pengelolaan nasabah dan transaksi setoran.

## Fitur

- Registrasi nasabah, login, logout, dan dashboard sesuai peran `admin` atau `user`.
- Pendaftaran nasabah berstatus menunggu dan baru dapat login setelah admin menyetujui.
- Pendaftaran nasabah Kampung Darakan Barat dengan pilihan RT 31, RT 57, atau RT 35 serta ringkasan saldo per RT untuk admin.
- Dashboard admin menampilkan total berat setoran yang disetujui, dikelompokkan berdasarkan jenis sampah.
- Buku besar saldo mencatat setoran, penahanan penarikan, dan pengembalian saldo.
- Laporan setoran yang disetujui dapat difilter berdasarkan tanggal, RT, dan jenis sampah, lalu diunduh sebagai CSV.
- Bukti setoran dapat dicetak oleh nasabah pemilik transaksi atau admin.
- Penjualan ke pengepul dicatat dengan harga dan berat; stok tersedia dihitung dari setoran disetujui dikurangi penjualan.
- Dashboard admin untuk melihat, menambah, mengubah, dan menghapus akun nasabah, serta meninjau persetujuan pendaftar.
- Penghapusan akun nasabah dengan riwayat setoran diblokir agar catatan transaksi tetap terjaga; akun dapat dinonaktifkan dengan mengubah statusnya.
- Pengajuan satu setoran berisi beberapa jenis sampah, dengan estimasi nilai gabungan, catatan, dan bukti setoran bersama.
- Dashboard admin untuk meninjau pengajuan, menyetujui atau menolak setoran, serta melihat ringkasan operasional.
- Saldo nasabah dikreditkan setelah setoran disetujui; setoran yang sudah diproses tidak dapat dikreditkan kembali.
- Riwayat setoran nasabah dan katalog jenis sampah beserta harga per kilogram.
- Permintaan penarikan saldo dengan persetujuan admin dan pengiriman payout melalui Xendit.

## Menjalankan aplikasi

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

Pastikan koneksi database pada `.env` sudah sesuai dengan lingkungan lokal.

## Membuat akun admin

Pendaftaran dari halaman web selalu membuat akun berperan sebagai `user`. Untuk membuat akun admin secara aman, isi email dan password unik minimal 12 karakter di `.env`. Nama bersifat opsional dan default-nya `Administrator`:

```dotenv
BANK_SAMPAH_ADMIN_EMAIL="admin@contoh.test"
BANK_SAMPAH_ADMIN_PASSWORD="ganti-dengan-password-unik"
```

Atur `BANK_SAMPAH_ADMIN_NAME="Administrator"` jika ingin menentukan nama lain. Jalankan `php artisan config:clear` lalu `php artisan db:seed`. Seeder akan membuat atau memperbarui akun tersebut sebagai `admin`; jangan commit password ke repository. Biarkan variabel email dan password kosong jika tidak ingin membuat akun admin dari seeder. Seeder aman dijalankan berulang kali dan tidak membuat akun demo dengan email tetap. Peran akun lama `nasabah` otomatis dikonversi menjadi `user` saat migrasi. Migrasi status akun mempertahankan akun yang sudah ada sebagai aktif, sedangkan pendaftaran baru berstatus menunggu persetujuan.

## Penarikan saldo via Xendit

Fitur payout menggunakan Xendit Payout API. Buat Secret API Key **Development** pada dashboard Xendit, aktifkan izin `Write` untuk fitur money-out, lalu isi `XENDIT_SECRET_KEY` pada `.env`. Development key digunakan untuk simulasi; gunakan Live key hanya setelah akun bisnis dan layanan payout disetujui Xendit. Endpoint API tetap `https://api.xendit.co` untuk kedua mode. Jangan pernah mengirim API key ke chat atau commit ke repository.

Atur `BANK_SAMPAH_WITHDRAWAL_MINIMUM=10000` dan isi `BANK_SAMPAH_WITHDRAWAL_FEE` dengan biaya tetap yang sudah dikonfirmasi untuk konfigurasi payout Anda. Biaya ini ditahan dari saldo nasabah di luar nominal yang dikirim; permintaan dinonaktifkan sampai biaya dikonfigurasi. Tarif Xendit dapat berbeda berdasarkan tujuan rekening, jadi verifikasi tarif aktual pada akun Xendit Anda.

Nasabah mengirim permintaan, lalu saldo nominal plus biaya ditahan. Admin menyetujui sebelum aplikasi mengirim payout bank IDR ke Xendit. Status awal payout dapat berupa antrean/pemrosesan; admin harus memeriksa status sebenarnya di dashboard Xendit sebelum memperbarui status secara manual. Penolakan atau kegagalan mengembalikan saldo yang ditahan. Aplikasi memakai idempotency key agar percobaan ulang tidak membuat payout ganda. Simulasi dan detail status tersedia di dokumentasi [Xendit Payout Test Scenarios](https://docs.xendit.co/docs/test-scenarios-payouts.md) dan [Payout Status Lifecycle](https://docs.xendit.co/docs/payout-status-lifecycle.md).

Untuk sinkronisasi status otomatis, buat callback webhook Xendit ke `/webhooks/xendit` dan set `XENDIT_CALLBACK_TOKEN` sama dengan Callback Verification Token pada dashboard Xendit. Webhook divalidasi dengan token callback, status gagal mengembalikan saldo hanya sekali, dan webhook yang sudah selesai tidak diproses ulang.

Saat mendaftar, nasabah wajib memilih RT 31, RT 57, atau RT 35. Admin juga dapat menetapkan atau memperbarui RT nasabah lama melalui **Kelola nasabah → Ubah**. Akun lama yang belum dilengkapi RT ditampilkan terpisah sebagai **RT belum ditentukan** sampai admin memperbarui datanya. Daftar pilihan RT diatur pada `config/bank-sampah.php`.

Dashboard admin menampilkan ringkasan operasional, pengelolaan nasabah, dan persetujuan setoran. Pendaftar hanya dapat login setelah admin menyetujui akun di menu **Kelola nasabah**. Nasabah melihat saldo dan riwayat setoran. Akses setiap fitur dibatasi di sisi server berdasarkan role.

## ## Fitur keamanan dan operasional

- Verifikasi email dan OTP 2FA untuk admin.
- PIN penarikan 6 digit, perubahan kata sandi, dan pengelolaan sesi perangkat.
- Audit log untuk status akun dan setoran.
- Jadwal setoran nasabah.
- Kelola kategori sampah, harga, riwayat harga, dan status aktif.
- Sinkronisasi status payout Xendit berkala.
- Backup SQLite dan foto setoran ke arsip ZIP dengan retensi.
- CAPTCHA Cloudflare Turnstile yang aktif bila credential dikonfigurasi.
- PWA, tema gelap, dan pemilihan foto melalui kamera HP.
- Adapter konfigurasi SMS dan WhatsApp melalui endpoint API.

Jalankan scheduler Laravel agar sinkronisasi payout dan backup harian aktif:

```powershell
php artisan schedule:work
```

Untuk produksi, tambahkan satu cron pada Windows Task Scheduler atau service hosting untuk menjalankan `php artisan schedule:run` setiap menit.

```bash
php artisan test
```

Riwayat saldo dan buku besar hanya mencatat perubahan setelah migrasi fitur diterapkan; saldo lama tetap dipertahankan dan tidak dibuatkan riwayat historis palsu. Menu **Laporan setoran**, **Penjualan pengepul**, dan riwayat saldo dapat diakses melalui dashboard admin.

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
