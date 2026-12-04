# MyGateway

WhatsApp API gateway multi-user bergaya Fonnte. Dibangun dengan Laravel 13 di atas mesin
[GOWA](https://github.com/aldinokemal/go-whatsapp-web-multidevice) (folder `gowa/`).

```
Klien / aplikasi pelanggan ──► Laravel :8000 (akun, token, kuota, antrean, dashboard)
                                   │  basic auth, X-Device-Id
                                   ▼
                              GOWA :3100 (hanya localhost) ──► WhatsApp
                                   │  webhook per perangkat, HMAC
                                   ▼
                     Laravel /api/gowa/webhook/{id} ──► autoreply, laporan, webhook pelanggan
```

## Fitur

- **Akun SaaS.** Registrasi mendapat paket default (`Free`). Ada paket dengan kuota, batas perangkat, dan masa aktif. Admin mengaktifkan atau memperpanjang paket dari panel.
- **Multi perangkat.** Login dengan scan QR atau kode pairing. Setiap perangkat punya token API sendiri.
- **API ala Fonnte.** Endpoint: `/api/send`, `/validate`, `/status`, `/device`, `/get-whatsapp-group`, `/qr`, `/disconnect`.
  - Target dalam format `nomor|nama|var1`, dan bisa banyak target sekaligus.
  - Pesan mendukung `{name}`, `{var1}`, dan spintax `{a|b}`.
  - Media (gambar, video, PDF, dokumen) dikirim sebagai upload `file` multipart, maks 20 MB. Parameter `url` tidak didukung.
  - Pengiriman bisa diatur dengan `schedule` (unix timestamp), `delay` (`5` atau `5-15`), dan `countryCode`.
- **Broadcast.** Kirim ke grup kontak, semua kontak, atau daftar manual, dengan jeda acak. Progres per penerima bisa dipantau, dan broadcast bisa dihentikan.
- **Template pesan.** Menu Template Pesan berisi panduan `{name}`, `{var1}`, spintax, dan format WhatsApp, plus template siap pakai (pesanan, resi, tagihan, promo, jadwal, undangan, ulasan, OTP) yang bisa langsung dipakai di Kirim Pesan atau Broadcast. Template ada di `app/Support/TemplateLibrary.php`.
- **Kontak.** Grup dan variabel per kontak, plus impor CSV (`nomor,nama,grup,var1,...`).
- **Autoreply.** Pencocokan sama persis, mengandung, diawali, atau semua pesan. Bisa per perangkat atau untuk semua perangkat, dengan opsi hanya chat pribadi.
- **Laporan.** Status pesan: pending, sent, delivered, read, failed, atau received. Bisa difilter dan diekspor ke CSV.
- **Webhook pelanggan.** Meneruskan pesan masuk dan status pesan, ditandatangani `X-Gateway-Signature` (HMAC token perangkat).
- **Kuota.** Hanya dipotong untuk pesan yang berhasil terkirim. Kalau pengiriman gagal, kuota dikembalikan.
- **Watermark.** Pesan pelanggan (bukan admin) diberi satu baris _Dikirim via MyGateway_ · link web di bawah pesan atau caption, dipisah satu baris kosong. Teks, link, dan on/off diatur admin di menu Pengaturan. Laporan menyimpan pesan asli tanpa watermark.
- **Logo.** Admin bisa mengunggah logo (PNG/JPG/WebP, maks 5 MB) di menu Pengaturan. Logo tampil di sidebar, halaman masuk/daftar, halaman depan, dan sebagai ikon tab. Butuh `php artisan storage:link`.

## Instal di komputer baru (Windows)

Kode mesin GOWA sudah ada di folder `gowa/`, jadi tidak perlu meng-clone repo GOWA terpisah.

### 1. Siapkan software

| Software | Versi | Catatan |
|---|---|---|
| PHP | 8.4+ | Ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `fileinfo` aktif. [Laragon](https://laragon.org) sudah menyediakan semuanya. Di `php.ini`, set `upload_max_filesize` dan `post_max_size` minimal `25M` agar lampiran sampai 20 MB bisa diunggah (bawaan PHP hanya 2M/8M). |
| Composer | 2.x | |
| Go | 1.26+ (lihat `gowa/src/go.mod`) | Hanya untuk mem-build `whatsapp.exe` sekali. Unduh di https://go.dev/dl |
| Git | | |

Node.js tidak wajib. Tailwind dan Alpine dimuat dari CDN.

### 2. Ambil kode

```bat
git clone https://github.com/hadr37/mygateway.git
cd mygateway
composer install
```

Kalau memakai Laragon, clone ke `C:\laragon\www\`.

### 3. Konfigurasi Laravel

```bat
copy .env.example .env
php artisan key:generate
```

Buat satu password acak untuk koneksi Laravel ke GOWA:

```bat
php -r "echo bin2hex(random_bytes(16));"
```

Masukkan hasilnya ke `.env`:

```dotenv
GOWA_PASSWORD=<password-acak>
GATEWAY_ADMIN_EMAIL=admin@mygateway.test
GATEWAY_ADMIN_PASSWORD=<password-admin-pilihanmu>
```

Kalau `GATEWAY_ADMIN_PASSWORD` dikosongkan, password admin dibuat acak dan dicetak di terminal saat langkah 5.

### 4. Konfigurasi GOWA

Buat file `gowa/src/.env` berisi berikut. Password di `APP_BASIC_AUTH` **harus sama** dengan `GOWA_PASSWORD` di langkah 3.

```dotenv
APP_PORT=3100
APP_HOST=127.0.0.1
APP_DEBUG=false
APP_OS=MyGateway
APP_BASIC_AUTH=gateway:<password-acak>
APP_UI_ENABLED=true
MCP_ENABLED=false

DB_URI=file:storages/whatsapp.db?_foreign_keys=on

# Tanpa webhook global: setiap perangkat mendapat webhook bertanda tangan dari Laravel.
WHATSAPP_WEBHOOK=
WHATSAPP_CHAT_STORAGE=true
WHATSAPP_AUTO_DOWNLOAD_MEDIA=false
WHATSAPP_ACCOUNT_VALIDATION=true
```

Jangan pakai `gowa/src/.env.example` mentah-mentah: isinya contoh dari proyek GOWA (port 3000, webhook ke webhook.site), bukan untuk MyGateway.

### 5. Database

```bat
type nul > database\database.sqlite
php artisan migrate --seed
php artisan storage:link
```

`--seed` membuat paket dan akun admin. Catat email dan password admin yang dicetak.

### 6. Jalankan

```bat
start.bat
```

Saat pertama dijalankan, `start.bat` mem-build `gowa\src\whatsapp.exe` dengan Go (butuh internet untuk mengunduh dependensi Go). Setelah itu buka http://127.0.0.1:8000, login sebagai admin, lalu tambahkan perangkat dan scan QR dari WhatsApp di HP.

## Menjalankan sehari-hari

```bat
start.bat     :: menyalakan semua proses di background
stop.bat      :: mematikan semuanya
```

`start.bat` menjalankan empat proses tanpa jendela terminal: GOWA (port 3100), `php artisan serve` (port 8000), queue worker, dan scheduler. Output tiap proses masuk ke `storage\logs\gowa.log`, `web.log`, `queue.log`, dan `scheduler.log` (plus `*-error.log`).

Tanpa `start.bat`, jalankan keempat proses ini secara manual:

```sh
cd gowa/src && whatsapp.exe rest          # mesin WhatsApp, port 3100
php artisan serve --port=8000             # web + API
php artisan queue:work --tries=1          # WAJIB: pesan dikirim oleh worker
php artisan schedule:work                 # sinkron status perangkat tiap 5 menit
```

Build ulang GOWA dengan `go build -tags purego -o whatsapp.exe .` di folder `gowa/src`. Tag `purego` dipakai agar tidak butuh compiler C (CGO) di Windows.

### Memperbarui GOWA

Folder `gowa/` dimasukkan dengan git subtree dari [go-whatsapp-web-multidevice](https://github.com/aldinokemal/go-whatsapp-web-multidevice). Untuk pindah ke rilis baru (ganti nomor versinya):

```sh
git subtree pull --prefix=gowa https://github.com/aldinokemal/go-whatsapp-web-multidevice.git v9.13.0 --squash
```

Setelah itu jalankan `stop.bat`, hapus `gowa\src\whatsapp.exe`, lalu `start.bat` untuk mem-build ulang.

### Pindah komputer tanpa scan QR ulang

Data sesi WhatsApp tidak ada di Git. Untuk memindahkannya, matikan aplikasi dengan `stop.bat` di kedua komputer, lalu salin:

- `gowa\src\storages\` (sesi WhatsApp)
- `database\database.sqlite` (akun, perangkat, kontak, laporan)
- `storage\app\private\media\` (lampiran yang diunggah, dipakai pesan terjadwal dan autoreply)
- `storage\app\public\branding\` (logo yang diunggah admin)
- `.env` dan `gowa\src\.env`

## Konfigurasi penting (`.env`)

| Kunci | Arti |
|---|---|
| `GOWA_URL`, `GOWA_USERNAME`, `GOWA_PASSWORD` | Alamat dan basic auth mesin GOWA. Harus sama dengan `gowa/src/.env`. |
| `GOWA_CALLBACK_URL` | Alamat Laravel yang dipanggil GOWA untuk webhook. Kalau diubah, jalankan `php artisan gateway:sync-devices --webhooks`. |
| `GATEWAY_COUNTRY_CODE` | Pengganti awalan `0` (default `62`). |
| `GATEWAY_DEFAULT_PACKAGE` | Paket untuk pendaftar baru. |
| `GATEWAY_ALLOW_PRIVATE_URLS` | `false` (default) menolak URL webhook ke IP lokal/privat, untuk mencegah SSRF. |

## Sebelum produksi

- Ganti SQLite ke MySQL (`DB_CONNECTION=mysql`), lalu jalankan worker dan scheduler dengan Supervisor atau NSSM sebagai service.
- Pasang HTTPS dan set `APP_ENV=production`, `APP_DEBUG=false`.
- Port 3100 (GOWA) jangan dibuka ke internet. Hanya Laravel yang boleh mengaksesnya.
- Tailwind dan Alpine dimuat dari CDN. Untuk produksi sebaiknya di-build lewat Vite.
- Pembayaran otomatis belum ada. Paket diaktifkan admin secara manual.

## Test

```sh
php artisan test
```
