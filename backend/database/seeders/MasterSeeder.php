<?php

namespace Database\Seeders;

use App\Models\Platform;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

// Fraud modes are seeded by F7 (community reports).
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Marketplace', 'Media sosial', 'Website mandiri', 'Aplikasi chat'] as $name) {
            Platform::firstOrCreate(['name' => $name]);
        }
        foreach (['Elektronik & gadget', 'Fashion', 'Kecantikan', 'Tiket & voucher', 'Makanan', 'Lainnya'] as $name) {
            ProductCategory::firstOrCreate(['name' => $name]);
        }
    }
}
