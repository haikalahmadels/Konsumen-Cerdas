<?php

use App\Models\ComplaintTemplate;
use App\Services\ComplaintLetterService;

beforeEach(function () {
    $this->svc = new ComplaintLetterService;
    $this->tpl = new ComplaintTemplate([
        'name' => 'Uji', 'target' => 'penjual',
        'body' => "Kepada {{nama_toko}}\nSaya {{nama_pengirim}}, pesanan {{nomor_pesanan}}.\n{{ kronologi }}\nHormat saya, {{nama_pengirim}}",
    ]);
});

it('extracts placeholders in body order, unique, allowing inner spaces', function () {
    expect($this->svc->placeholders($this->tpl->body))->toBe(['nama_toko', 'nama_pengirim', 'nomor_pesanan', 'kronologi']);
});

it('reports malformed placeholder names separately', function () {
    $body = '{{nama}} {{Nama}} {{nama-toko}} {{}} {{'.str_repeat('a', 41).'}}';
    expect($this->svc->placeholders($body))->toBe(['nama'])
        ->and($this->svc->invalidPlaceholders($body))->toBe(['Nama', 'nama-toko', '', str_repeat('a', 41)]);
});

it('fills values and marks missing ones', function () {
    $out = $this->svc->render($this->tpl, ['nama_toko' => 'Toko A', 'nama_pengirim' => 'Rina', 'kronologi' => '  ']);
    expect($out['body'])->toBe("Kepada Toko A\nSaya Rina, pesanan [belum diisi].\n[belum diisi]\nHormat saya, Rina")
        ->and($out['missing_placeholders'])->toBe(['nomor_pesanan', 'kronologi'])
        ->and($out['disclaimer'])->toBe(ComplaintLetterService::DISCLAIMER);
});

it('writes the transaction value with thousand separators', function () {
    $tpl = new ComplaintTemplate(['name' => 'Uji', 'target' => 'penjual', 'body' => 'Nilai: Rp{{nominal}}']);
    expect($this->svc->render($tpl, ['nominal' => '1350000'])['body'])->toBe('Nilai: Rp1.350.000')
        ->and($this->svc->render($tpl, ['nominal' => ''])['body'])->toBe('Nilai: Rp[belum diisi]');
});

it('keeps template syntax inside values literal', function () {
    $out = $this->svc->render($this->tpl, ['nama_toko' => '{{nama_pengirim}}', 'nama_pengirim' => 'Rina']);
    expect($out['body'])->toStartWith('Kepada {{nama_pengirim}}');
});

it('builds the subject from the order number and the problem', function () {
    $tpl = new ComplaintTemplate(['name' => 'Uji', 'target' => 'penjual', 'body' => '{{nomor_pesanan}} {{jenis_masalah}}']);
    expect($this->svc->render($tpl, ['nomor_pesanan' => 'INV/20261120/0042', 'jenis_masalah' => 'barang tidak dikirim'])['subject'])
        ->toBe('Komplain Pesanan INV/20261120/0042 – Barang Tidak Dikirim')
        ->and($this->svc->render($tpl, ['jenis_masalah' => 'barang rusak'])['subject'])->toBe('Komplain – Barang Rusak')
        ->and($this->svc->render($tpl, [])['subject'])->toBe('Komplain');
});
