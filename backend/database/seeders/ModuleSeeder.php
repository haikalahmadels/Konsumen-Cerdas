<?php

namespace Database\Seeders;

use App\Models\EduModule;
use Illuminate\Database\Seeder;

// Draft copy lives in seeders/modules/<slug>.md so the team can edit text without touching PHP.
class ModuleSeeder extends Seeder
{
    public const MODULES = [
        ['hak-konsumen-dasar', '9 Hak Dasar Konsumen', 'hak_konsumen', 4, 'Kenali sembilan hak kamu sebagai konsumen menurut Pasal 4 UU Perlindungan Konsumen, berikut kewajibanmu.'],
        ['kewajiban-penjual', 'Kewajiban Penjual dan Barang yang Dilarang', 'hak_konsumen', 4, 'Apa yang wajib dilakukan penjual, barang apa yang dilarang dijual, dan kapan kamu berhak atas ganti rugi.'],
        ['ciri-toko-berisiko', 'Mengenali Toko Online Berisiko', 'toko_berisiko', 5, 'Tiga tanda toko fiktif yang bisa kamu cek dalam dua menit: usia toko, kontak, dan kewajaran harga.'],
        ['metode-pembayaran-aman', 'Memilih Metode Pembayaran yang Aman', 'toko_berisiko', 4, 'Kenapa bayar lewat sistem platform lebih aman, dan kenapa transfer ke rekening pribadi sangat berisiko.'],
        ['mengenali-ulasan-palsu', 'Cara Mengenali Ulasan Palsu', 'ulasan_palsu', 4, 'Pola ulasan yang dibeli atau dibuat sendiri, dan cara membaca ulasan dengan lebih cerdas.'],
        ['langkah-komplain', 'Langkah Komplain Saat Dirugikan', 'cara_komplain', 5, 'Urutan langkah komplain dari penjual, platform, layanan pengaduan, sampai BPSK.'],
    ];

    public function run(): void
    {
        foreach (self::MODULES as $i => [$slug, $title, $category, $minutes, $summary]) {
            // withTrashed: slugs stay unique across soft-deleted rows, so reseeding revives instead of duplicating
            $module = EduModule::withTrashed()->updateOrCreate(['slug' => $slug], [
                'title' => $title,
                'category' => $category,
                'summary' => $summary,
                'content' => trim(file_get_contents(__DIR__."/modules/{$slug}.md")),
                'reading_minutes' => $minutes,
                'sort_order' => $i + 1,
                'is_published' => true,
            ]);
            if ($module->trashed()) {
                $module->restore();
            }
        }
    }
}
