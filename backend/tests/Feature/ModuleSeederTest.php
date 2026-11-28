<?php

use App\Models\EduModule;
use App\Models\RiskIndicator;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

const MODULE_SLUGS = [
    'hak-konsumen-dasar', 'kewajiban-penjual', 'ciri-toko-berisiko',
    'metode-pembayaran-aman', 'mengenali-ulasan-palsu', 'langkah-komplain',
];

it('seeds 6 published modules covering all 4 categories in order', function () {
    expect(EduModule::orderBy('sort_order')->pluck('slug')->all())->toBe(MODULE_SLUGS);
    expect(EduModule::distinct()->pluck('category')->sort()->values()->all())
        ->toBe(['cara_komplain', 'hak_konsumen', 'toko_berisiko', 'ulasan_palsu']);
    expect(EduModule::where('is_published', false)->count())->toBe(0);
});

it('marks every module as a draft and follows the module structure', function (string $slug) {
    $content = EduModule::where('slug', $slug)->value('content');
    expect($content)->toStartWith('> Draf materi. Isi dan rujukan pasal perlu diperiksa tim dan dosen.')
        ->toContain('## Poin kunci')
        ->toContain('## Contoh kasus')
        ->toContain('## Yang bisa kamu lakukan');
    expect(str_word_count(strip_tags($content)))->toBeLessThanOrEqual(1000);
    expect(mb_strlen(EduModule::where('slug', $slug)->value('summary')))->toBeLessThanOrEqual(255);
})->with(MODULE_SLUGS);

it('cites the right articles', function () {
    expect(EduModule::where('slug', 'hak-konsumen-dasar')->value('content'))->toContain('Pasal 4')->toContain('Pasal 5');
    expect(EduModule::where('slug', 'kewajiban-penjual')->value('content'))->toContain('Pasal 7')->toContain('Pasal 8')->toContain('Pasal 19');
    expect(EduModule::where('slug', 'langkah-komplain')->value('content'))->toContain('Pasal 19')->toContain('Pasal 45')->toContain('BPSK');
});

it('links indicators to their modules', function () {
    $slugOf = fn (string $code) => RiskIndicator::where('code', $code)->first()->eduModule?->slug;
    expect([$slugOf('I1'), $slugOf('I2'), $slugOf('I5')])->toBe(array_fill(0, 3, 'ciri-toko-berisiko'));
    expect([$slugOf('I4'), $slugOf('I6')])->toBe(['metode-pembayaran-aman', 'metode-pembayaran-aman']);
    expect($slugOf('I3'))->toBe('mengenali-ulasan-palsu');
});

it('is idempotent', function () {
    $this->seed(DatabaseSeeder::class);
    expect(EduModule::count())->toBe(6);
});

it('does not present rekber as the safe option and warns about fake ones', function () {
    $c = EduModule::where('slug', 'metode-pembayaran-aman')->value('content');
    expect($c)->not->toContain('rekening bersama atau rekber')
        ->toContain('sistem pembayaran resmi platform')
        ->toContain('rekber palsu');
});

it('gives COD advice that matches platform rules', function () {
    $c = EduModule::where('slug', 'metode-pembayaran-aman')->value('content');
    expect($c)->not->toContain('memeriksa paket sebelum membayar')
        ->toContain('rekam video saat membuka paket');
});

it('does not claim cekrekening.id checks phone numbers', function () {
    expect(EduModule::where('slug', 'metode-pembayaran-aman')->value('content'))->not->toContain('nomor rekening atau nomor telepon');
});

it('explains the 7-day rule as the seller duty, not a buyer deadline', function (string $slug) {
    expect(EduModule::where('slug', $slug)->value('content'))->toContain('bukan batas waktu bagimu untuk komplain');
})->with(['kewajiban-penjual', 'langkah-komplain']);

it('points to the nearest BPSK and voluntary out-of-court settlement', function () {
    $c = EduModule::where('slug', 'langkah-komplain')->value('content');
    expect($c)->not->toContain('di kota atau kabupatenmu')->toContain('BPSK terdekat')->toContain('pilihan sukarela');
});
