<?php

namespace App\Support;

/**
 * Ready-made message templates shown on the Template Pesan page and in the
 * Kirim Pesan / Broadcast forms. They use the same placeholders that
 * MessageTemplate::render() fills: {name}, {var1}.. and {a|b} spintax.
 */
class TemplateLibrary
{
    /**
     * @return list<array{slug: string, title: string, category: string, body: string, variables: array<string, string>, sample: array{name: string, vars: list<string>}}>
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'konfirmasi-pesanan',
                'title' => 'Konfirmasi pesanan',
                'category' => 'Toko online',
                'body' => "{Halo|Hai} {name}, terima kasih sudah berbelanja di toko kami.\n\nPesanan *{var1}* sudah kami terima dan sedang {diproses|kami siapkan}. Kami kabari lagi saat pesanan dikirim ya.",
                'variables' => ['var1' => 'Nomor pesanan'],
                'sample' => ['name' => 'Budi', 'vars' => ['INV-0012']],
            ],
            [
                'slug' => 'info-pengiriman',
                'title' => 'Info pengiriman & resi',
                'category' => 'Toko online',
                'body' => "{Halo|Hai} {name}, pesanan *{var1}* sudah dikirim lewat {var2}.\n\nNomor resi: *{var3}*\n\nTerima kasih sudah berbelanja!",
                'variables' => ['var1' => 'Nomor pesanan', 'var2' => 'Nama kurir', 'var3' => 'Nomor resi'],
                'sample' => ['name' => 'Budi', 'vars' => ['INV-0012', 'JNE', 'JNE1234567890']],
            ],
            [
                'slug' => 'pengingat-tagihan',
                'title' => 'Pengingat tagihan',
                'category' => 'Tagihan',
                'body' => "{Halo|Selamat siang} {name}, kami mengingatkan tagihan sebesar *{var1}* jatuh tempo pada *{var2}*.\n\nAbaikan pesan ini jika sudah membayar. Terima kasih.",
                'variables' => ['var1' => 'Jumlah tagihan', 'var2' => 'Tanggal jatuh tempo'],
                'sample' => ['name' => 'Ibu Sari', 'vars' => ['Rp150.000', '10 Desember 2026']],
            ],
            [
                'slug' => 'promo-diskon',
                'title' => 'Promo diskon',
                'category' => 'Promosi',
                'body' => "{Halo|Hai} {name}! {Ada kabar gembira|Kabar baik nih}: diskon *{var1}* untuk semua produk sampai {var2}.\n\n{Yuk|Ayo} belanja sekarang sebelum kehabisan!\n\nBalas STOP jika tidak ingin menerima info promo.",
                'variables' => ['var1' => 'Besar diskon', 'var2' => 'Batas waktu promo'],
                'sample' => ['name' => 'Rina', 'vars' => ['20%', '31 Desember']],
            ],
            [
                'slug' => 'pengingat-jadwal',
                'title' => 'Pengingat jadwal / janji temu',
                'category' => 'Layanan',
                'body' => "{Halo|Hai} {name}, kami mengingatkan jadwal *{var1}* Anda pada *{var2}*.\n\nBalas YA untuk konfirmasi, atau hubungi kami jika ingin mengubah jadwal.",
                'variables' => ['var1' => 'Nama layanan', 'var2' => 'Tanggal dan jam'],
                'sample' => ['name' => 'Pak Andi', 'vars' => ['servis motor', 'Sabtu, 6 Desember pukul 10.00']],
            ],
            [
                'slug' => 'undangan-acara',
                'title' => 'Undangan acara',
                'category' => 'Acara',
                'body' => "Assalamu'alaikum {name},\n\nDengan hormat, kami mengundang Bapak/Ibu untuk hadir di *{var1}* pada {var2}, bertempat di {var3}.\n\n{Kehadiran Anda sangat berarti bagi kami|Besar harapan kami Anda dapat hadir}. Terima kasih.",
                'variables' => ['var1' => 'Nama acara', 'var2' => 'Hari, tanggal, dan jam', 'var3' => 'Tempat'],
                'sample' => ['name' => 'Bapak Ahmad', 'vars' => ['Pengajian Akbar', 'Ahad, 7 Desember pukul 08.00', 'Masjid Al-Ikhlas']],
            ],
            [
                'slug' => 'terima-kasih',
                'title' => 'Terima kasih & minta ulasan',
                'category' => 'Layanan',
                'body' => "Terima kasih {name} sudah menjadi pelanggan kami. {Bagaimana pengalaman Anda?|Apakah produknya sesuai harapan?}\n\nKami senang sekali jika Anda mau membalas pesan ini dengan masukan.",
                'variables' => [],
                'sample' => ['name' => 'Budi', 'vars' => []],
            ],
            [
                'slug' => 'kode-verifikasi',
                'title' => 'Kode verifikasi (OTP)',
                'category' => 'Sistem',
                'body' => "Kode verifikasi Anda: *{var1}*\n\nJangan berikan kode ini kepada siapa pun. Kode berlaku 5 menit.",
                'variables' => ['var1' => 'Kode OTP'],
                'sample' => ['name' => '', 'vars' => ['482915']],
            ],
        ];
    }

    /**
     * @return array{slug: string, title: string, category: string, body: string, variables: array<string, string>, sample: array{name: string, vars: list<string>}}|null
     */
    public static function find(?string $slug): ?array
    {
        return collect(self::all())->firstWhere('slug', $slug);
    }

    /** Body of a template, or null for an unknown slug. */
    public static function body(?string $slug): ?string
    {
        return self::find($slug)['body'] ?? null;
    }
}
