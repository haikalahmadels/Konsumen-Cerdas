<?php

namespace App\Support;

// Fixed red-flag vocabulary for F5 reviews: tag => label shown to users. Admin input is validated against it.
final class RedFlags
{
    public const LABELS = [
        'pujian_generik' => 'Pujian umum tanpa isi',
        'tanpa_detail_produk' => 'Tidak menyebut detail produk',
        'tanda_seru_berlebihan' => 'Tanda seru dan huruf kapital berlebihan',
        'akun_baru' => 'Akun pengulas baru tanpa riwayat',
        'waktu_berdekatan' => 'Banyak ulasan di waktu berdekatan',
        'ajakan_di_luar_platform' => 'Ajakan bertransaksi di luar platform',
        'rating_tidak_sesuai_isi' => 'Bintang tidak sesuai isi ulasan',
        'bahasa_promosi' => 'Bahasa seperti iklan',
        'menyebut_pesaing' => 'Menjelekkan toko lain',
        'ulasan_berulang' => 'Kalimat sama dengan ulasan lain',
    ];

    public static function tags(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(string $tag): string
    {
        return self::LABELS[$tag] ?? $tag;
    }
}
