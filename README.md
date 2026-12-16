<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Panduan Hosting

Ikuti [Panduan Hosting](PANDUAN-HOSTING.md) untuk memindahkan aplikasi dari localhost ke production, termasuk backup database, konfigurasi `.env`, Cron, Reverb/WebSocket, dan checklist keamanan. Untuk langkah khusus cPanel/ArenHost, lihat [DEPLOYMENT-ARENHOST.md](DEPLOYMENT-ARENHOST.md).

## Menjalankan Monitoring Realtime

Atur koneksi Reverb pada `.env` menggunakan variabel `BROADCAST_CONNECTION`, `REVERB_*`, dan `VITE_REVERB_*`. Pastikan `FIRMS_MAP_KEY` juga sudah diisi.

Jalankan `composer run dev` untuk memulai web server, Vite, Reverb, dan Laravel scheduler. Scheduler FIRMS memeriksa data dua hari terakhir setiap lima menit; hotspot yang sudah tersimpan akan dilewati. Di production, jalankan Reverb sebagai proses persisten dan panggil `php artisan schedule:run` setiap menit melalui scheduler sistem. Data diterima setelah tersedia di NASA FIRMS, bukan langsung dari satelit.

Peta memuat maksimal 1.000 hotspot pada wilayah yang aktif dipantau, secara default menampilkan deteksi 24 jam terakhir, menyediakan filter periode dan provinsi yang aktif, dan menerima hotspot baru melalui channel WebSocket `hotspots`.

### Data kebakaran Himawari-9 dari JAXA P-Tree

Produk JAXA Himawari Wild Fire Level 2 (L2 WLF) sudah berisi deteksi hotspot, koordinat, level api, reliability, dan FRP; aplikasi tidak perlu memproses citra mentah. Simpan kredensial akun P-Tree di `.env` lokal sebagai `HIMAWARI_FTP_USER` dan `HIMAWARI_FTP_PASSWORD`. Pengunduhan menggunakan implicit FTPS (`ftps://`) melalui `curl` dan hanya menyimpan hasil olahan hotspot ke database; file CSV mentah diproses di memori.

Status FIRMS dan Himawari-9 dihitung dengan kriteria sumber masing-masing. Ambang FRP untuk status potensi tinggi dapat diatur secara terpisah melalui `FIRMS_HIGH_FRP_THRESHOLD_MW` dan `HIMAWARI_HIGH_FRP_THRESHOLD_MW` (default keduanya 10 MW; nilai default belum dikalibrasi terhadap laporan lapangan). Pada produk JAXA, FRP tercatat dalam W/m² dan area grid dalam km²; aplikasi mengalikan keduanya untuk memperoleh FRP MW per grid sesuai spesifikasi [JAXA P-Tree L2 WLF](https://www.eorc.jaxa.jp/ptree/documents/README_Himawari_L2WLF.txt). Nilai antarproduk/sensor tetap tidak otomatis sebanding.

Jalankan migrasi database, lalu `php artisan himawari:fetch` untuk uji ingest manual. Scheduler memeriksa produk tiap lima menit dan mencari berkas enam jam terakhir, supaya dapat mengejar keterlambatan publikasi. File yang sudah berhasil diproses dicatat agar tidak diunduh ulang. Himawari L2 WLF mempunyai interval produk 10 menit, tetapi publikasinya dapat tertunda: saat integrasi diperiksa, berkas observasi 00:50 UTC mencatat waktu pemrosesan 04:00 UTC. Karena itu pengambilan ini tidak menjamin hotspot lebih realtime daripada FIRMS. Verifikasi ketentuan P-Tree yang berlaku untuk penggunaan dan penayangan hasil olahan.

Dashboard menampilkan waktu deteksi dari produk dan waktu hotspot masuk ke sistem (`fetched_at`). Waktu pertama kali produk tersedia di layanan penyedia belum dicatat oleh integrasi, sehingga ditampilkan sebagai "Tidak tercatat" dan tidak diperkirakan dari waktu deteksi atau waktu pemrosesan.

### Pengaturan wilayah monitoring

Buka **Pengaturan Monitoring** dari navigasi peta atau dashboard untuk memilih provinsi yang ditampilkan dan mengatur notifikasi Telegram per provinsi. Jawa Barat dan Banten aktif secara default. FIRMS dan Himawari mengumpulkan hotspot dari seluruh Indonesia dan menyimpannya di database. Pengayaan kabupaten/kecamatan/desa dijalankan di antrean setelah hotspot disimpan agar tidak menahan ingest nasional. Lookup Nominatim diberi jeda 1,5 detik dan cache 30 hari; ketersediaan tiap tingkat wilayah bergantung pada data OpenStreetMap. Untuk mencoba ulang hotspot yang belum lengkap pada provinsi tertentu, jalankan `php artisan hotspots:repair-regions --provinsi="Jawa Barat" --provinsi=Banten --provinsi="Jawa Timur" --provinsi="Jawa Tengah"`; pastikan scheduler/worker antrean aktif. Penggunaan Nominatim wajib mengikuti [kebijakan layanan](https://operations.osmfoundation.org/policies/nominatim/) (maksimal satu permintaan per detik, gunakan cache, dan tampilkan atribusi OpenStreetMap). Provinsi nonaktif disembunyikan dari peta, dashboard, dan ekspor; datanya tidak dihapus dan kembali terlihat ketika provinsi diaktifkan. Notifikasi Telegram tetap mengikuti pengaturan wilayah monitoring dan Telegram.

### Role akun

Semua akun yang sudah ada maupun akun baru mendapat role `admin` secara default. Admin dapat menggunakan peta dan dashboard, sedangkan hanya `super_admin` yang dapat membuka Pengaturan Sistem. Setelah migrasi, tetapkan super admin secara manual untuk akun tepercaya melalui Tinker:

```php
$user = \App\Models\User::where('email', 'alamat-akun@instansi.go.id')->firstOrFail();
$user->role = \App\Models\User::ROLE_SUPER_ADMIN;
$user->save();
```

Jalankan `php artisan tinker` untuk membuka prompt Tinker, lalu masukkan perintah di atas.

Batas provinsi untuk 38 provinsi Indonesia disertakan di `public/geojson/indonesia-provinces.geojson`; atribusi dan lisensi tersedia pada file pendampingnya. Area permintaan FIRMS mengikuti gabungan bounds seluruh provinsi Indonesia. Pastikan menjalankan `php artisan migrate` sebelum membuka halaman pengaturan.

#### Database batas administratif lokal

Untuk memperkaya koordinat secara lokal, batas kabupaten/kota, kecamatan, dan desa dari snapshot OpenStreetMap dapat diimpor untuk Jawa Barat, Banten, Jawa Timur, dan Jawa Tengah. Data tingkat kabupaten/kota mencakup semua wilayah; cakupan kecamatan dan desa di OpenStreetMap masih parsial, sehingga Nominatim tetap menjadi fallback untuk wilayah yang belum dipetakan.

Unduh arsip full-tier [territory-of-indonesia data 2026-11-15](https://github.com/rubichandrap/territory-of-indonesia/releases/tag/data-2026-11-15), verifikasi checksum, jalankan migrasi, lalu impor:

```powershell
$archive = "$env:TEMP\territory-of-indonesia-full.zip"
curl.exe --location --fail --output $archive "https://github.com/rubichandrap/territory-of-indonesia/releases/download/data-2026-11-15/territory-of-indonesia-full.zip"
if ((Get-FileHash -Algorithm SHA256 $archive).Hash.ToLowerInvariant() -ne "aec4ad3615978595ce10d1221e062751c7171ed08f928c65cf7b11543113d189") { throw "Checksum arsip batas wilayah tidak cocok." }
php artisan migrate --force
php artisan admin:import-osm-boundaries $archive
```

Importer hanya mengganti baris dari dataset ini untuk empat provinsi tersebut; data lain di tabel tidak dihapus. Data turunan berlisensi ODbL 1.0 dan harus mencantumkan atribusi **© OpenStreetMap contributors**. Jika database turunan didistribusikan, ketentuan share-alike ODbL berlaku. Sumber dan batas lisensi: [OpenStreetMap](https://www.openstreetmap.org/copyright) dan [territory-of-indonesia](https://github.com/rubichandrap/territory-of-indonesia/blob/main/LICENSE-DATA.md).

Deteksi dari beberapa satelit disatukan ke satu hotspot hanya jika koordinat (presisi 7 desimal) dan waktu deteksi sama persis. Nama satelit yang mendeteksinya ditampilkan bersama; koordinat atau waktu yang berbeda tetap menjadi hotspot terpisah.

### Peta kawasan Perhutani

Jalankan migrasi database, lalu impor setiap file KMZ. Nama file menjadi identitas dataset; impor ulang file yang sama akan memperbarui datanya tanpa menghapus KPH lain:

```powershell
php artisan migrate --force
Get-ChildItem ".\storage\app\private\perhutani-kmz\KPH_*_EVAPOT2025.kmz" | ForEach-Object {
    php artisan perhutani:import-kmz $_.FullName
}
```

Arsip KMZ sumber disimpan di `storage/app/private/perhutani-kmz`, bukan di folder publik. Setelah data berhasil diimpor, peta membaca petak dari database; file KMZ hanya diperlukan untuk backup atau impor ulang.

Perintah impor menyimpan geometri, atribut, serta warna garis dari style KML ke database. Layer “Kawasan Perhutani” tersedia pada peta utama; garis mengikuti warna pada KMZ, sedangkan kode petak muncul saat peta diperbesar dan detail petak ditampilkan saat poligon dipilih. Warna garis berasal dari style sumber KMZ, bukan penanda status kebakaran.

Pengguna yang sudah login juga dapat membuka popup **Perbarui KPH** dari halaman peta atau dashboard untuk memilih KPH yang akan diganti lalu mengunggah file KMZ (maksimal 30 MB), tanpa meninggalkan halaman. Pilihan harus sama persis dengan nama KPH di setiap petak dalam file; KPH lain tetap ada. Setelah impor, versi cache peta berubah sehingga browser memuat kawasan terbaru.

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
