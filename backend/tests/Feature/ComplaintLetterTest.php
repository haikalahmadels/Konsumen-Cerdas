<?php

use App\Models\ComplaintDraft;
use App\Models\ComplaintTemplate;
use App\Models\User;
use Database\Seeders\ComplaintTemplateSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(ComplaintTemplateSeeder::class);
    $this->tpl = ComplaintTemplate::where('name', 'Komplain barang tidak dikirim ke penjual')->first();
});

function letterBody(array $form = [], ?int $id = null): array
{
    return ['complaint_template_id' => $id ?? test()->tpl->id, 'form_data' => [
        'nama_pengirim' => 'Rina Lestari', 'nomor_pesanan' => 'INV/20261120/0042', 'jenis_masalah' => 'Barang tidak dikirim', ...$form,
    ]];
}

// every write the request makes, so "nothing stored" is checked on all tables, not on two counts
function writesDuring(callable $fn): array
{
    $writes = [];
    DB::listen(function ($q) use (&$writes) {
        if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $q->sql)) {
            $writes[] = $q->sql;
        }
    });
    $fn();

    return $writes;
}

it('lists active templates with placeholders, filtered by target', function () {
    ComplaintTemplate::where('target', 'platform')->first()->update(['is_active' => false]);
    $res = $this->getJson('/api/v1/complaint-templates')->assertOk();
    expect($res->json('data'))->toHaveCount(4)
        ->and(array_keys($res->json('data.0')))->toBe(['id', 'name', 'target', 'placeholders', 'legal_basis'])
        ->and($res->json('data.0.placeholders'))->toContain('nama_pengirim', 'kronologi');
    expect($this->getJson('/api/v1/complaint-templates?target=lembaga')->json('data'))->toHaveCount(1);
    $this->getJson('/api/v1/complaint-templates?target=teman')->assertUnprocessable();
});

it('previews a letter, lists missing fields and stores nothing', function () {
    $writes = writesDuring(function () {
        $res = $this->postJson('/api/v1/complaint-letters/preview', letterBody(['nama_toko' => 'Toko A', 'kronologi' => '']))->assertOk();
        expect($res->json('data.subject'))->toBe('Komplain Pesanan INV/20261120/0042 – Barang Tidak Dikirim')
            ->and($res->json('data.body'))->toContain('Pengelola Toko Toko A', 'Saya, Rina Lestari,', "Kronologi:\n[belum diisi]")
            ->and($res->json('data.disclaimer'))->toContain('bukan nasihat hukum')
            ->and($res->json('data.missing_placeholders'))->toContain('kronologi', 'platform')
            ->and($res->json('data.missing_placeholders'))->not->toContain('nama_pengirim');
    });
    expect($writes)->toBe([])->and(ComplaintDraft::count())->toBe(0);
});

it('accepts an empty form', function () {
    $this->postJson('/api/v1/complaint-letters/preview', ['complaint_template_id' => $this->tpl->id, 'form_data' => []])
        ->assertOk()->assertJsonPath('data.subject', 'Komplain');
});

it('rejects bad form data', function (array $form, string $field) {
    $this->postJson('/api/v1/complaint-letters/preview', letterBody($form))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'unknown key' => [['tanggal_lahir' => 'x'], 'form_data'],
    'non-string' => [['nama_pengirim' => ['a']], 'form_data.nama_pengirim'],
    'too long' => [['kronologi' => str_repeat('a', 1001)], 'form_data.kronologi'],
    'value not a number' => [['nominal' => 'Contoh Isian'], 'form_data.nominal'],
    'value with separators' => [['nominal' => '350.000'], 'form_data.nominal'],
]);

it('rejects inactive, deleted or missing templates', function () {
    $this->tpl->update(['is_active' => false]);
    $this->postJson('/api/v1/complaint-letters/preview', letterBody())->assertUnprocessable()->assertJsonValidationErrors('complaint_template_id');
    $other = ComplaintTemplate::active()->first();
    $other->delete();
    $this->postJson('/api/v1/complaint-letters/preview', letterBody([], $other->id))->assertUnprocessable();
    $this->postJson('/api/v1/complaint-letters/preview', ['form_data' => []])->assertUnprocessable()->assertJsonValidationErrors('complaint_template_id');
});

it('lets a draft owner use a deactivated template, nobody else', function () {
    $owner = User::factory()->create();
    $owner->complaintDrafts()->create(['complaint_template_id' => $this->tpl->id, 'title' => 'x', 'form_data' => []]);
    $this->tpl->update(['is_active' => false]);
    $this->actingAs($owner, 'sanctum')->postJson('/api/v1/complaint-letters/preview', letterBody())->assertOk();
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/complaint-letters/preview', letterBody())->assertUnprocessable();
});

it('downloads a pdf with a safe filename and stores nothing', function () {
    $writes = writesDuring(function () {
        $res = $this->post('/api/v1/complaint-letters/pdf', letterBody(), ['Accept' => 'application/json'])->assertOk();
        expect($res->headers->get('Content-Type'))->toBe('application/pdf')
            ->and($res->headers->get('Content-Disposition'))->toContain('filename=surat-komplain-INV-20261120-0042.pdf')
            ->and(substr($res->getContent(), 0, 4))->toBe('%PDF');
    });
    expect($writes)->toBe([]);
    $res = $this->postJson('/api/v1/complaint-letters/pdf', letterBody(['nomor_pesanan' => '../"/']))->assertOk();
    expect($res->headers->get('Content-Disposition'))->toContain('filename=surat-komplain.pdf');
});

it('escapes html from values in the pdf view', function () {
    $html = view('pdf.complaint-letter', [
        'subject' => 'S', 'body' => "<b>tebal</b>\nbaris dua", 'disclaimer' => 'D',
    ])->render();
    expect($html)->toContain('&lt;b&gt;tebal&lt;/b&gt;<br />')->not->toContain('<b>tebal</b>');
});
