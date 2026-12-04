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
  - Media bisa lewat `url` atau upload `file`.
  - Pengiriman bisa diatur dengan `schedule` (unix timestamp), `delay` (`5` atau `5-15`), dan `countryCode`.
- **Broadcast.** Kirim ke grup kontak, semua kontak, atau daftar manual, dengan jeda acak. Progres per penerima bisa dipantau, dan broadcast bisa dihentikan.
- **Kontak.** Grup dan variabel per kontak, plus impor CSV (`nomor,nama,grup,var1,...`).
- **Autoreply.** Pencocokan sama persis, mengandung, diawali, atau semua pesan. Bisa per perangkat atau untuk semua perangkat, dengan opsi hanya chat pribadi.
- **Laporan.** Status pesan: pending, sent, delivered, read, failed, atau received. Bisa difilter dan diekspor ke CSV.
- **Webhook pelanggan.** Meneruskan pesan masuk dan status pesan, ditandatangani `X-Gateway-Signature` (HMAC token perangkat).
- **Kuota.** Hanya dipotong untuk pesan yang berhasil terkirim. Kalau pengiriman gagal, kuota dikembalikan.

## Menjalankan (Laragon / Windows)

```bat
start.bat
```

`start.bat` membuka GOWA, `php artisan serve`, queue worker, dan scheduler. Setelah itu buka http://127.0.0.1:8000.

Tanpa `start.bat`, jalankan keempat proses ini secara manual:

```sh
cd gowa/src && whatsapp.exe rest          # mesin WhatsApp, port 3100
php artisan serve --port=8000             # web + API
php artisan queue:work --tries=1          # WAJIB: pesan dikirim oleh worker
php artisan schedule:work                 # sinkron status perangkat tiap 5 menit
```

Build ulang GOWA dengan `go build -tags purego -o whatsapp.exe .` di folder `gowa/src`. Tag `purego` dipakai karena Windows ini tidak punya compiler C untuk CGO.

### Instal dari awal

```sh
composer install
cp .env.example .env && php artisan key:generate
# Isi GOWA_PASSWORD = password di gowa/src/.env (APP_BASIC_AUTH=gateway:PASSWORD)
php artisan migrate --seed      # membuat paket + akun admin (password dicetak di terminal)
php artisan storage:link
```

## Konfigurasi penting (`.env`)

| Kunci | Arti |
|---|---|
| `GOWA_URL`, `GOWA_USERNAME`, `GOWA_PASSWORD` | Alamat dan basic auth mesin GOWA. Harus sama dengan `gowa/src/.env`. |
| `GOWA_CALLBACK_URL` | Alamat Laravel yang dipanggil GOWA untuk webhook. Kalau diubah, jalankan `php artisan gateway:sync-devices --webhooks`. |
| `GATEWAY_COUNTRY_CODE` | Pengganti awalan `0` (default `62`). |
| `GATEWAY_DEFAULT_PACKAGE` | Paket untuk pendaftar baru. |
| `GATEWAY_ALLOW_PRIVATE_URLS` | `false` (default) menolak URL media/webhook ke IP lokal/privat, untuk mencegah SSRF. |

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
