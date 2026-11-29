<?php

namespace Database\Seeders;

use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

// Platforms, categories and the F7 fraud modes (ERD §4.2). Idempotent by name; admin edits are kept.
class MasterSeeder extends Seeder
{
    private const FRAUD_MODES = [
        'Barang tidak dikirim' => 'Pembeli sudah membayar tetapi barang tidak pernah dikirim.',
        'Transfer di luar platform' => 'Penjual meminta pembayaran langsung ke rekening atau e-wallet, di luar sistem pembayaran platform.',
        'Barang palsu/KW' => 'Barang yang diterima tiruan, padahal diiklankan asli.',
        'Barang tidak sesuai deskripsi' => 'Barang berbeda dari foto atau keterangan, atau datang dalam keadaan rusak.',
        'Akun atau toko palsu' => 'Toko atau akun meniru toko resmi atau orang lain untuk menarik pembeli.',
        'Phishing atau tautan palsu' => 'Pembeli dikirimi tautan atau diminta kode OTP untuk mencuri akun atau saldo.',
    ];

    public function run(): void
    {
        foreach (['Marketplace', 'Media sosial', 'Website mandiri', 'Aplikasi chat'] as $name) {
            Platform::firstOrCreate(['name' => $name]);
        }
        foreach (['Elektronik & gadget', 'Fashion', 'Kecantikan', 'Tiket & voucher', 'Makanan', 'Lainnya'] as $name) {
            ProductCategory::firstOrCreate(['name' => $name]);
        }
        foreach (self::FRAUD_MODES as $name => $description) {
            FraudMode::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
