# Deployment ke ArenHost cPanel (uji coba)

Panduan ini memindahkan aplikasi Laravel dari localhost ke cPanel sambil mempertahankan MySQL, scheduler, Telegram, FIRMS, Himawari, dan Reverb/WebSocket. Jalankan dahulu di subdomain uji bila tersedia. Shared hosting dapat menghentikan proses WebSocket; periksa kembali koneksi setelah terminal ditutup dan setelah beberapa jam.

Jangan mengunggah `.env` lokal atau membagikan kredensial. Sesuaikan semua contoh path, hostname, dan port dengan nilai akun hosting.

## 1. Persiapan lokal dan backup

1. Pastikan aplikasi dan fitur yang akan dipindahkan bekerja di lokal.
2. Cadangkan database lokal dan simpan salinan sumber data yang dibutuhkan, termasuk file KMZ/GeoJSON Perhutani dan data wilayah administratif.
3. Periksa konfigurasi build Reverb di bagian 4 sebelum membuat aset produksi.
4. Dari PowerShell pada folder proyek, buat aset frontend:

   ```powershell
   npm install
   $env:VITE_REVERB_APP_KEY = "REVERB_APP_KEY_DARI_HOSTING"
   $env:VITE_REVERB_HOST = "HOST_WEBSOCKET_PUBLIK"
   $env:VITE_REVERB_PORT = "443"
   $env:VITE_REVERB_SCHEME = "https"
   npm run build
   Remove-Item Env:VITE_REVERB_APP_KEY, Env:VITE_REVERB_HOST, Env:VITE_REVERB_PORT, Env:VITE_REVERB_SCHEME
   ```

   Gunakan hostname dan port publik WebSocket yang disediakan untuk akun hosting. Jika endpoint menggunakan path WebSocket khusus, kode klien perlu dikonfigurasi untuk path itu sebelum build. Unggah hasil `public/build`; jangan unggah `node_modules`.

## 2. Siapkan cPanel

1. Aktifkan domain/subdomain dan SSL.
2. Buat database MySQL/MariaDB dan user database di cPanel, lalu berikan user hak akses ke database. Catat host, nama database, username lengkap, dan password.
3. Gunakan PHP 8.2 atau lebih baru dan ekstensi yang dibutuhkan Laravel 12. Pastikan PHP untuk domain dan PHP CLI yang dipakai Composer/Cron sesuai.
4. Siapkan akses SSH/Terminal, Cron Jobs, koneksi keluar HTTPS ke NASA FIRMS dan Telegram, serta FTPS ke JAXA jika Himawari digunakan. Himawari juga memerlukan `proc_open` dan program `curl`.
5. Simpan source aplikasi di luar `public_html`, bila pengaturan akun memungkinkan. Atur document root domain ke direktori `public` milik aplikasi. Jangan membuat `.env`, `vendor`, atau source Laravel dapat diunduh dari web.

## 3. Upload source dan dependency

1. Upload source proyek tanpa `.env` lokal, tanpa `node_modules`, dan dengan hasil build terbaru di `public/build`.
2. Masuk lewat SSH/Terminal ke direktori aplikasi, misalnya:

   ```bash
   cd /home/USERNAME/APLIKASI
   ```

3. Jalankan Composer menggunakan PHP CLI yang disediakan akun:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

4. Pastikan `storage` dan `bootstrap/cache` dapat ditulis oleh PHP. Jangan memberi izin tulis ke seluruh source.

## 4. Buat konfigurasi produksi

Buat `.env` baru di direktori privat aplikasi. Jangan menyalin `.env` lokal secara utuh. Isi nilai rahasia langsung di hosting:

```dotenv
APP_NAME="Monitoring Kebakaran"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN_ATAU_SUBDOMAIN
APP_TIMEZONE=Asia/Jakarta
SESSION_DRIVER=database
SESSION_LIFETIME=576000
SESSION_EXPIRE_ON_CLOSE=false
SESSION_SECURE_COOKIE=true

DB_CONNECTION=mysql
DB_HOST=HOST_DATABASE_CPANEL
DB_PORT=3306
DB_DATABASE=NAMA_DATABASE_CPANEL
DB_USERNAME=USER_DATABASE_CPANEL
DB_PASSWORD=PASSWORD_DATABASE

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=ID_UNIK
REVERB_APP_KEY=KEY_UNIK
REVERB_APP_SECRET=SECRET_UNIK

# Alamat yang dapat dicapai aplikasi Laravel untuk mengirim broadcast ke Reverb.
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

# Alamat dan port tempat proses Reverb menerima koneksi di server.
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080

# Nilai VITE_REVERB_* dimasukkan ke aset saat npm run build di komputer lokal.
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST=HOST_WEBSOCKET_PUBLIK
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https

FIRMS_MAP_KEY=API_KEY_FIRMS
TELEGRAM_BOT_TOKEN=TOKEN_BOT_TELEGRAM
TELEGRAM_CHAT_ID=CHAT_ID_TELEGRAM

HIMAWARI_FTP_HOST=ftp.ptree.jaxa.jp
HIMAWARI_FTP_USER=USER_P_TREE
HIMAWARI_FTP_PASSWORD=PASSWORD_P_TREE
```

Pastikan hosting mengalihkan seluruh HTTP ke HTTPS. `SESSION_SECURE_COOKIE=true` mencegah browser mengirim cookie sesi melalui HTTP; HSTS hanya dikirim aplikasi setelah koneksi HTTPS terdeteksi. Sesi login disetel 400 hari dan opsi “Ingat saya” aktif secara default, sehingga login dapat dipulihkan setelah sesi server kedaluwarsa. Gunakan hanya pada perangkat pribadi/tepercaya; logout manual tetap tersedia. Pembatasan login memakai cache Laravel (5 percobaan per pasangan akun/IP per menit dan 20 percobaan per IP per 10 menit), jadi gunakan cache bersama jika aplikasi berjalan di beberapa server. Jika hosting memakai reverse proxy, konfigurasi hanya proxy tepercaya agar Laravel menerima IP klien yang benar; jangan mempercayai header `X-Forwarded-For` dari sembarang sumber.

`REVERB_HOST`/`REVERB_PORT` di atas adalah target server-side untuk broadcast; `VITE_REVERB_HOST`/`VITE_REVERB_PORT` adalah alamat publik yang dipakai browser. Contoh `127.0.0.1:8080` dan `0.0.0.0:8080` berlaku hanya jika Reverb dan Laravel berada pada host yang sama dan mapping proxy hosting sesuai. Jika hosting memberikan hostname/port internal berbeda, sesuaikan nilai-nilai ini. Browser harus tersambung ke endpoint WSS publik melalui HTTPS/port 443.

`VITE_*` adalah nilai build-time. `VITE_REVERB_APP_KEY` harus sama dengan `REVERB_APP_KEY` di `.env` hosting; key ini dipakai browser dan akan terlihat di aset JavaScript. Jika host publik WebSocket berubah, atur nilai tersebut pada komputer lokal lalu jalankan ulang `npm run build` dan unggah ulang `public/build`. Jangan menaruh `REVERB_APP_SECRET`, token Telegram, password database, atau API key di variabel `VITE_*`.

Untuk instalasi baru, buat `APP_KEY` satu kali dengan `php artisan key:generate` setelah `.env` tersedia, kemudian simpan nilainya dengan aman. Jangan mengganti key pada aplikasi yang sudah memiliki data/sesi terenkripsi. Pastikan API key FIRMS tidak dicatat di log.

## 5. Migrasi database dan cache Laravel

Pastikan koneksi `.env` benar sebelum menjalankan perintah. Backup database hosting terlebih dahulu jika sudah ada data.

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Migrasi membuat struktur tabel, tetapi tidak menyalin data hotspot atau data lokal lainnya. Ekspor/impor data lokal secara terpisah jika perlu dipertahankan. Jangan menjalankan `migrate:fresh` pada database yang berisi data penting.

Jika aplikasi memerlukan symlink storage dan cPanel mengizinkannya:

```bash
php artisan storage:link
```

## 6. Uji web dan sumber data manual

1. Buka domain melalui HTTPS. Pastikan halaman peta, stylesheet, JavaScript, filter, data wilayah, dan layer Perhutani tampil.
2. Uji pengambilan FIRMS dari SSH:

   ```bash
   php artisan firms:fetch --days=2
   ```

3. Jika kredensial JAXA sudah diatur, uji Himawari:

   ```bash
   php artisan himawari:fetch --dry-run
   php artisan himawari:fetch
   ```

4. Periksa database dan `storage/logs`. Uji notifikasi Telegram lewat hotspot uji yang sesuai kriteria, lalu pastikan notifikasi tidak terkirim berulang untuk hotspot yang sama.

## 7. Jalankan dan uji Reverb

Jalankan Reverb dari direktori aplikasi menggunakan PHP CLI akun hosting:

```bash
php artisan reverb:start --host=0.0.0.0 --port=8080
```

Sesuaikan host/port dengan nilai internal serta reverse proxy WSS akun. Untuk tes awal, biarkan perintah tetap terbuka di Terminal cPanel. Buka peta dari browser, lalu Developer Tools → Network → WS. Koneksi harus berhasil melalui `wss://HOST_WEBSOCKET_PUBLIK:443` (atau endpoint/path publik yang disediakan).

Picu satu event hotspot baru dari proses ingest dan pastikan peta menerima event tanpa refresh. Jika koneksi gagal, cek log browser dan `storage/logs`, lalu pastikan konfigurasi client hasil build, broadcast Laravel, host/port Reverb, sertifikat SSL, dan proxy mengarah ke endpoint yang konsisten.

Untuk uji background, gunakan mekanisme yang diizinkan cPanel. Contoh pilot jika proses background diperbolehkan:

```bash
nohup php artisan reverb:start --host=0.0.0.0 --port=8080 >> storage/logs/reverb.log 2>&1 < /dev/null &
```

Jangan menganggap proses ini sebagai layanan 24/7: shared hosting dapat menghentikannya. Uji koneksi setelah terminal ditutup, setelah beberapa jam, serta setelah proses/server dimulai ulang. Bila berhenti, catat cara pemulihan yang didukung akun. Jangan menjalankan dua instance Reverb pada port yang sama.

## 8. Jadwalkan pengambilan data dengan Cron

Di cPanel → **Cron Jobs**, buat satu Cron yang berjalan setiap menit. Gunakan path PHP CLI dan path aplikasi yang sebenarnya:

```cron
* * * * * /PATH/PHP /home/USERNAME/APLIKASI/artisan schedule:run >> /home/USERNAME/APLIKASI/storage/logs/cron.log 2>&1
```

Proyek menjadwalkan FIRMS dan Himawari tiap lima menit di `routes/console.php`; Cron hanya perlu menjalankan `schedule:run` setiap menit. Jangan tambahkan Cron duplikat untuk pemanggilan yang sama. Setelah 10–15 menit, periksa `cron.log`, log scheduler khusus, database, serta dashboard.

## 9. Validasi sebelum menyatakan uji coba berhasil

- Domain HTTPS membuka aplikasi tanpa error dan `.env` tidak bisa diakses publik.
- Database hosting memiliki semua migrasi dan data yang memang ingin dipindahkan.
- FIRMS berhasil dijalankan manual dan otomatis melalui Cron.
- Himawari berhasil jika diaktifkan; uji ini juga memvalidasi FTPS, `proc_open`, dan `curl`.
- Notifikasi Telegram diterima dan tidak duplikat.
- Peta, filter, layer wilayah, serta petak Perhutani bekerja.
- Reverb menerima event melalui WSS publik dan browser mendapat hotspot baru tanpa refresh.
- Reverb tetap berjalan setelah SSH ditutup dan diuji berkala; catat bahwa stabilitas shared hosting mungkin terbatas.
- `APP_DEBUG=false`; rahasia tidak muncul dalam log, source publik, atau aset JavaScript.
