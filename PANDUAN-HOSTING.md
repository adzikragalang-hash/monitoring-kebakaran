# Panduan Hosting Monitoring Kebakaran

Panduan ini untuk mengunggah proyek Laravel ini ke hosting cPanel, termasuk ArenHost. Ikuti langkahnya berurutan. Nama menu dan lokasi folder bisa berbeda; gunakan nilai yang diberikan penyedia hosting.

> **Sebelum mulai:** agar semua fitur berjalan, hosting harus mendukung PHP 8.2+, MySQL/MariaDB, SSH/Terminal, Composer, Cron, document root ke folder `public`, dan proses WebSocket Reverb yang terus berjalan. Jika Reverb tidak didukung, situs mungkin terbuka tetapi pembaruan peta secara langsung tidak akan berfungsi. Tanyakan syarat ini kepada hosting sebelum membeli paket.

Panduan khusus untuk uji coba di ArenHost ada di [DEPLOYMENT-ARENHOST.md](./DEPLOYMENT-ARENHOST.md).

## 1. Siapkan hosting

Di cPanel:

1. Tambahkan domain atau subdomain.
2. Aktifkan SSL. Situs harus dapat dibuka dengan `https://`.
3. Buat database MySQL/MariaDB dan pengguna database. Berikan pengguna itu akses ke database, lalu catat nama database, nama pengguna, password, dan host database.
4. Pastikan PHP untuk website dan PHP CLI sama-sama versi 8.2 atau lebih baru. Pastikan ekstensi PDO MySQL tersedia.
5. Pastikan SSH/Terminal, Composer, dan Cron tersedia.
6. Tanyakan cara hosting menjalankan Reverb secara terus-menerus dan menyediakan alamat WebSocket publik `wss://`.
7. Jika memakai pengambilan data otomatis, pastikan koneksi keluar ke NASA FIRMS dan Telegram diizinkan. Himawari juga memerlukan koneksi FTPS ke JAXA, program `curl`, dan PHP `proc_open`.

## 2. Siapkan file proyek di komputer

Jalankan PowerShell dari folder proyek:

```powershell
Set-Location 'C:\xampp\htdocs\monitoring-kebakaran'
npm install

$env:VITE_REVERB_APP_KEY = 'KEY_PUBLIK_REVERB_DARI_HOSTING'
$env:VITE_REVERB_HOST = 'HOST_WEBSOCKET_PUBLIK'
$env:VITE_REVERB_PORT = '443'
$env:VITE_REVERB_SCHEME = 'https'

npm run build

Remove-Item Env:VITE_REVERB_APP_KEY
Remove-Item Env:VITE_REVERB_HOST
Remove-Item Env:VITE_REVERB_PORT
Remove-Item Env:VITE_REVERB_SCHEME
```

Ganti empat nilai `VITE_REVERB_*` dengan alamat dan key publik yang diberikan hosting. Setelah build berhasil, pastikan folder `public/build` tersedia.

Unggah source proyek, termasuk `artisan`, `composer.json`, `composer.lock`, `app`, `bootstrap`, `config`, `database/migrations`, `resources`, `routes`, dan `public`. Pastikan tiga file peta ini ikut terunggah:

- `public/geojson/kabupaten-boundaries.geojson`
- `public/geojson/kabupaten-areas.geojson`
- `public/geojson/perhutani-kph-bandung-utara.geojson`

Jangan unggah `.env` lokal, `node_modules`, file database lokal `database/database.sqlite`, backup SQL, atau log. Jangan mengunggah `vendor` jika Composer akan dijalankan di hosting.

## 3. Letakkan aplikasi dengan aman

Simpan source Laravel di luar folder publik. Contoh:

```text
/home/USERNAME/monitoring-kebakaran/       source aplikasi
/home/USERNAME/public_html/                folder publik domain
```

Cara terbaik adalah mengatur **document root** domain ke:

```text
/home/USERNAME/monitoring-kebakaran/public
```

Jangan arahkan domain ke folder source utama Laravel. Jika cPanel tidak mengizinkan document root diarahkan ke `public`, minta petunjuk resmi dari hosting. Jangan memindahkan `index.php` atau menyalin seluruh source ke `public_html` tanpa petunjuk yang benar.

## 4. Pasang dependency dan buat `.env`

Masuk ke folder aplikasi lewat SSH/Terminal. Ganti contoh path dengan path akun Anda:

```bash
cd /home/USERNAME/monitoring-kebakaran
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
```

Jika pemeriksaan menemukan ekstensi PHP yang belum tersedia, minta hosting mengaktifkannya sebelum lanjut.

Buat file `.env` baru di folder aplikasi. Jangan salin `.env` dari komputer. Isi nilai seperti berikut dengan data dari hosting:

```dotenv
APP_NAME="Monitoring Kebakaran"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN_ANDA
APP_TIMEZONE=Asia/Jakarta
SESSION_SECURE_COOKIE=true

APP_KEY=

DB_CONNECTION=mysql
DB_HOST=HOST_DATABASE
DB_PORT=3306
DB_DATABASE=NAMA_DATABASE
DB_USERNAME=USER_DATABASE
DB_PASSWORD=PASSWORD_DATABASE

SESSION_DRIVER=database
SESSION_LIFETIME=576000
SESSION_EXPIRE_ON_CLOSE=false
CACHE_STORE=database
QUEUE_CONNECTION=database

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=ID_REVERB_DARI_HOSTING
REVERB_APP_KEY=KEY_REVERB_DARI_HOSTING
REVERB_APP_SECRET=SECRET_REVERB_DARI_HOSTING
REVERB_HOST=HOST_REVERB_INTERNAL
REVERB_PORT=PORT_REVERB_INTERNAL
REVERB_SCHEME=http
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=PORT_REVERB_INTERNAL

FIRMS_MAP_KEY=API_KEY_FIRMS
TELEGRAM_BOT_TOKEN=TOKEN_BOT_TELEGRAM
TELEGRAM_CHAT_ID=CHAT_ID_TELEGRAM

HIMAWARI_FTP_HOST=ftp.ptree.jaxa.jp
HIMAWARI_FTP_USER=USER_JAXA
HIMAWARI_FTP_PASSWORD=PASSWORD_JAXA
```

Sesi dikonfigurasi untuk bertahan hingga 400 hari tanpa aktivitas, dan opsi “Ingat saya” aktif secara default agar login dapat dipulihkan setelah sesi server kedaluwarsa. Gunakan hanya pada perangkat pribadi/tepercaya; logout manual tetap tersedia. Cookie browser tetap memiliki batas masa berlaku.

Nilai `REVERB_HOST` dan `REVERB_PORT` dipakai Laravel untuk menghubungi Reverb. `REVERB_SERVER_HOST` dan `REVERB_SERVER_PORT` adalah tempat proses Reverb menerima koneksi. Gunakan nilai yang disediakan hosting—jangan menebak alamat atau port.

Alamat publik untuk browser sudah dimasukkan ke `public/build` saat langkah 2. `VITE_REVERB_APP_KEY` adalah key publik dan harus sama dengan `REVERB_APP_KEY`. Jangan masukkan secret Reverb, password, token Telegram, atau API key ke variabel `VITE_*`.

`FIRMS_MAP_KEY`, token Telegram, dan kredensial JAXA diperlukan hanya untuk layanan terkait. Jika layanan tidak dipakai, biarkan nilainya kosong. Himawari akan dilewati oleh scheduler jika kredensial JAXA tidak diisi.

Buat application key satu kali, setelah `.env` siap:

```bash
php artisan key:generate
```

Jangan jalankan lagi pada aplikasi yang sudah aktif karena dapat membuat data terenkripsi lama tidak bisa dibaca. Pastikan file `.env` tidak dapat diakses melalui web.

## 5. Siapkan database dan akun login

Untuk instalasi baru, pastikan `.env` berisi detail database hosting yang benar, lalu jalankan:

```bash
php artisan migrate --force
```

Untuk membawa data lama, pindahkan database secara terpisah sebelum menjalankan migrasi. Jika database lokal Anda MySQL/MariaDB, ekspor lewat phpMyAdmin lalu impor ke database hosting. Contoh `.env` proyek memakai SQLite; file `database/database.sqlite` tidak bisa langsung diimpor sebagai backup MySQL. Dalam hal ini, ekspor/pindahkan data dengan cara yang sesuai sebelum menghapus atau meninggalkan database lokal.

Jangan jalankan `php artisan migrate:fresh` pada database yang berisi data—perintah tersebut menghapus semua tabel. Jangan jalankan `php artisan db:seed` di hosting; seeder proyek membuat akun contoh `test@example.com`.

Jika database baru kosong, buat akun administrator dari SSH. Cara ini menyembunyikan password saat diketik:

```bash
read -r -p "Nama administrator: " ADMIN_NAME
read -r -p "Email administrator: " ADMIN_EMAIL
read -r -s -p "Password administrator: " ADMIN_PASSWORD
printf '\n'
export ADMIN_NAME ADMIN_EMAIL ADMIN_PASSWORD
php artisan tinker --execute '$name = getenv("ADMIN_NAME"); $email = getenv("ADMIN_EMAIL"); $password = getenv("ADMIN_PASSWORD"); if (strlen($password) < 12) { throw new RuntimeException("Password harus minimal 12 karakter."); } if (App\Models\User::where("email", $email)->exists()) { throw new RuntimeException("Email sudah terdaftar."); } App\Models\User::create(["name" => $name, "email" => $email, "password" => $password]); echo "Akun administrator berhasil dibuat.\n";'
$status=$?
unset ADMIN_NAME ADMIN_EMAIL ADMIN_PASSWORD
if [ "$status" -ne 0 ]; then
    echo "Akun gagal dibuat. Periksa pesan error di atas."
fi
```

Jangan menuliskan password langsung di perintah atau menyimpan password di file. Buat password yang kuat dan simpan dengan aman.

## 6. Aktifkan Laravel

Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis oleh PHP. Jangan menggunakan izin `777`.

Jalankan perintah berikut:

```bash
php artisan optimize:clear
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jika `migrate --force` sudah dijalankan di langkah 5, perintah migrasi di sini tidak perlu dijalankan ulang. Jika aplikasi membutuhkan file di `storage/app/public` dan hosting mendukung symlink, jalankan:

```bash
php artisan storage:link
```

## 7. Atur Cron untuk pengambilan data

Di cPanel, buka **Cron Jobs** dan buat satu tugas yang berjalan setiap menit. Ganti lokasi PHP dan path aplikasi dengan nilai dari hosting:

```cron
* * * * * /PATH/PHP /home/USERNAME/monitoring-kebakaran/artisan schedule:run >> /home/USERNAME/monitoring-kebakaran/storage/logs/cron.log 2>&1
```

Jadwal dalam `routes/console.php` akan menjalankan:

- Pengambilan FIRMS setiap lima menit.
- Pengambilan Himawari setiap lima menit jika kredensial JAXA tersedia.
- Worker antrean untuk klasifikasi area setiap menit.

Jadi, cukup buat **satu Cron** di atas. Jangan membuat Cron terpisah untuk masing-masing tugas aplikasi. Tunggu 10–15 menit, lalu periksa `storage/logs/cron.log`, log scheduler, dan dashboard.

## 8. Jalankan Reverb agar peta realtime

Reverb perlu proses yang terus berjalan. Jalankan sesuai petunjuk hosting, lalu pastikan proses tetap hidup setelah sesi SSH ditutup. Contoh uji sementara:

```bash
php artisan reverb:start --host=0.0.0.0 --port=PORT_REVERB_INTERNAL
```

Perintah ini bukan cara permanen jika proses berhenti saat terminal ditutup. Minta hosting mengatur proses tetap berjalan dan proxy WebSocket publik `wss://` menuju port internal Reverb. Jika shared hosting tidak menyediakan layanan ini, gunakan VPS/hosting yang mendukung WebSocket sebelum mengandalkan fitur realtime.

Di browser, buka Developer Tools → **Network** → **WS**. Pastikan koneksi ke alamat WebSocket publik berhasil. Jika alamat publik berubah, build ulang frontend pada langkah 2 dan unggah ulang `public/build`.

## 9. Tes sebelum situs dipakai

Buka domain dengan HTTPS, lalu pastikan:

- Login dan logout berfungsi.
- Peta, CSS/JavaScript, filter, GeoJSON, serta layer Perhutani tampil.
- Upload KMZ, ekspor dashboard, dan data yang dipindahkan berfungsi.
- Perintah `php artisan firms:fetch --days=2` berhasil jika FIRMS digunakan.
- Himawari berhasil jika kredensial JAXA sudah diatur.
- Cron berjalan dan data baru masuk.
- Telegram mengirim notifikasi jika dikonfigurasi.
- WebSocket terhubung dan hotspot baru muncul tanpa memuat ulang halaman.
- `APP_DEBUG=false`, HTTPS aktif, dan `.env` tidak dapat diunduh.
- `storage/logs` tidak memuat password, token, atau secret.

Jika ada error, periksa `storage/logs/laravel.log` dan log scheduler. Jangan mengaktifkan `APP_DEBUG=true` pada situs publik. Pastikan document root, `.env`, izin folder, dan alamat/port Reverb sudah benar sebelum mencoba ulang.

## Setelah hosting aktif

Simpan backup database secara berkala di tempat yang berbeda dari server hosting. Untuk memperbarui aplikasi, backup dahulu, unggah kode baru tanpa mengganti `.env`, jalankan Composer dan migrasi yang diperlukan, lalu build dan unggah `public/build` jika aset frontend berubah.
