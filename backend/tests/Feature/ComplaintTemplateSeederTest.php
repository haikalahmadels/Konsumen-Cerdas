<?php

use App\Models\ComplaintTemplate;
use App\Services\ComplaintLetterService;
use Database\Seeders\ComplaintTemplateSeeder;

beforeEach(fn () => $this->seed(ComplaintTemplateSeeder::class));

it('seeds 5 active templates covering every target', function () {
    expect(ComplaintTemplate::active()->count())->toBe(5)
        ->and(ComplaintTemplate::distinct()->pluck('target')->sort()->values()->all())->toBe(['lembaga', 'penjual', 'platform']);
});

it('gives every template a usable body and a legal basis', function () {
    $svc = new ComplaintLetterService;
    foreach (ComplaintTemplate::all() as $t) {
        $ph = $svc->placeholders($t->body);
        expect(count($ph))->toBeGreaterThanOrEqual(8)
            ->and($ph)->toContain('nama_pengirim', 'kronologi')
            ->and($svc->invalidPlaceholders($t->body))->toBe([])
            ->and($t->legal_basis)->toContain('UU No. 8 Tahun 1999')
            ->and(mb_strlen($t->name))->toBeLessThanOrEqual(100);
    }
});

it('is idempotent and keeps admin edits', function () {
    $t = ComplaintTemplate::first();
    $t->update(['is_active' => false, 'body' => 'Diubah admin {{nama_pengirim}}']);
    ComplaintTemplate::latest('id')->first()->delete();
    $this->seed(ComplaintTemplateSeeder::class);
    expect(ComplaintTemplate::withTrashed()->count())->toBe(5)
        ->and($t->fresh()->is_active)->toBeFalse()
        ->and($t->fresh()->body)->toBe('Diubah admin {{nama_pengirim}}');
});
