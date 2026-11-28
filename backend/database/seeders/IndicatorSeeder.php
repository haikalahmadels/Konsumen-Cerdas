<?php

namespace Database\Seeders;

use App\Models\EduModule;
use App\Models\IndicatorOption;
use App\Models\RiskIndicator;
use Illuminate\Database\Seeder;

// Initial weights from PRD §7.2; final weights come from AHP via the admin weights page.
// Options: [label, risk_value, explanation (only for values >= 50), red_flag_key].
class IndicatorSeeder extends Seeder
{
    // Recommended module per indicator (F2). Looked up by slug; stays null when modules are not seeded.
    private const MODULE_FOR = [
        'I1' => 'ciri-toko-berisiko', 'I2' => 'ciri-toko-berisiko', 'I5' => 'ciri-toko-berisiko',
        'I4' => 'metode-pembayaran-aman', 'I6' => 'metode-pembayaran-aman',
        'I3' => 'mengenali-ulasan-palsu',
    ];

    public function run(): void
    {
        foreach ($this->indicators() as $i => [$code, $question, $description, $weight, $options]) {
            $indicator = RiskIndicator::updateOrCreate(
                ['code' => $code],
                [
                    'question' => $question,
                    'description' => $description,
                    'weight' => $weight,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'edu_module_id' => EduModule::where('slug', self::MODULE_FOR[$code])->value('id'),
                ],
            );

            foreach ($options as $j => [$label, $value, $explanation, $flag]) {
                IndicatorOption::updateOrCreate(
                    ['risk_indicator_id' => $indicator->id, 'label' => $label],
                    ['risk_value' => $value, 'explanation' => $explanation, 'red_flag_key' => $flag, 'sort_order' => $j + 1],
                );
            }
        }
    }

    private function indicators(): array
    {
        return [
            ['I1', 'Sudah berapa lama akun atau toko ini aktif?', 'Lihat keterangan "Bergabung sejak" di profil toko.', 0.15, [
                ['2 tahun atau lebih', 0, null, null],
                ['1–2 tahun', 20, null, null],
                ['3–12 bulan', 50, 'Toko yang baru beberapa bulan belum punya rekam jejak yang bisa dicek.', null],
                ['Kurang dari 3 bulan', 80, 'Toko sangat baru. Banyak toko fiktif hanya aktif beberapa minggu lalu menghilang.', null],
                ['Tidak bisa dicek', 60, 'Usia toko tidak bisa dipastikan, jadi rekam jejaknya tidak bisa dinilai.', null],
            ]],
            ['I2', 'Seberapa jelas kontak dan alamat toko?', 'Cek apakah ada alamat, nomor yang bisa dihubungi, dan tanda terverifikasi.', 0.15, [
                ['Lengkap dan terverifikasi', 0, null, null],
                ['Sebagian', 40, null, null],
                ['Hanya nomor WhatsApp atau tidak ada', 80, 'Tanpa alamat dan kontak resmi, penjual sulit dimintai tanggung jawab kalau ada masalah.', null],
            ]],
            ['I3', 'Bagaimana pola ulasan toko ini?', 'Baca beberapa ulasan terbaru, perhatikan tanggal dan isinya.', 0.20, [
                ['Bervariasi dan ada foto asli', 0, null, null],
                ['Sedikit ulasan', 40, null, null],
                ['Tidak ada ulasan', 60, 'Belum ada pembeli lain yang bisa menjadi bukti toko ini terpercaya.', null],
                ['Banyak ulasan singkat seragam dalam waktu berdekatan', 80, 'Ulasan yang mirip dan muncul bersamaan adalah ciri ulasan yang dibeli atau dibuat sendiri.', null],
            ]],
            ['I4', 'Metode pembayaran apa yang diminta?', 'Lihat cara bayar yang ditawarkan penjual.', 0.25, [
                ['Sistem resmi platform atau rekber', 0, null, null],
                ['COD', 20, null, null],
                ['E-wallet atau transfer ke akun atas nama toko di luar sistem', 60, 'Pembayaran di luar sistem platform tidak dilindungi jaminan uang kembali.', null],
                ['Transfer ke rekening pribadi', 100, 'Transfer ke rekening pribadi tidak dilindungi sistem platform. Uang sulit ditarik kembali jika barang tidak dikirim.', 'personal_account'],
            ]],
            ['I5', 'Bagaimana harga dibandingkan harga pasar?', 'Bandingkan dengan 2–3 toko lain untuk produk yang sama.', 0.15, [
                ['Wajar', 0, null, null],
                ['Sedikit di bawah pasar (≤ 20%)', 30, null, null],
                ['Cukup jauh di bawah pasar (21–40%)', 60, 'Harga yang jauh lebih murah dari toko lain patut dicurigai, terutama untuk barang bermerek.', null],
                ['Jauh di bawah pasar (> 40%)', 90, 'Harga yang terlalu murah adalah umpan paling umum toko fiktif.', null],
            ]],
            ['I6', 'Apakah penjual mengajak bertransaksi di luar platform?', 'Misalnya diajak lanjut lewat WhatsApp, DM, atau telepon.', 0.10, [
                ['Tidak ada', 0, null, null],
                ['Ada', 100, 'Ajakan pindah ke WhatsApp atau DM membuat transaksi kehilangan perlindungan platform.', 'off_platform'],
            ]],
        ];
    }
}
