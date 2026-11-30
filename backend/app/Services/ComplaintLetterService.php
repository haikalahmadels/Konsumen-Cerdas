<?php

namespace App\Services;

use App\Models\ComplaintTemplate;

// F6: fills complaint templates. Plain-text substitution in one pass, so a value is never read as template syntax.
class ComplaintLetterService
{
    public const DISCLAIMER = 'Surat ini adalah template bantu, bukan nasihat hukum. Untuk kasus yang rumit, konsultasikan dengan lembaga perlindungan konsumen.';

    public const MISSING = '[belum diisi]';

    private const TOKEN = '/\{\{(.*?)\}\}/s';

    private const NAME = '/^[a-z_]{1,40}$/';

    /** @return list<string> valid placeholder names in body order, without duplicates */
    public function placeholders(string $body): array
    {
        return array_values(array_unique(array_filter($this->tokens($body), fn ($n) => preg_match(self::NAME, $n))));
    }

    /** @return list<string> */
    public function invalidPlaceholders(string $body): array
    {
        return array_values(array_unique(array_filter($this->tokens($body), fn ($n) => ! preg_match(self::NAME, $n))));
    }

    /** @return array{subject: string, body: string, disclaimer: string, missing_placeholders: list<string>} */
    public function render(ComplaintTemplate $template, array $formData): array
    {
        $value = fn (string $name) => trim((string) ($formData[$name] ?? ''));
        $missing = array_values(array_filter($this->placeholders($template->body), fn ($n) => $value($n) === ''));

        $body = preg_replace_callback(self::TOKEN, function ($m) use ($value) {
            $name = trim($m[1]);
            if (! preg_match(self::NAME, $name)) {
                return $m[0];
            }

            if ($value($name) === '') {
                return self::MISSING;
            }

            // the request only lets digits through; the letter reads them as Rupiah with thousand separators
            return $name === 'nominal' && ctype_digit($value($name)) ? number_format((int) $value($name), 0, ',', '.') : $value($name);
        }, $template->body);

        $subject = 'Komplain';
        if ($value('nomor_pesanan') !== '') {
            $subject .= ' Pesanan '.$value('nomor_pesanan');
        }
        if ($value('jenis_masalah') !== '') {
            $subject .= ' – '.mb_convert_case($value('jenis_masalah'), MB_CASE_TITLE);
        }

        return ['subject' => $subject, 'body' => $body, 'disclaimer' => self::DISCLAIMER, 'missing_placeholders' => $missing];
    }

    private function tokens(string $body): array
    {
        preg_match_all(self::TOKEN, $body, $m);

        return array_map('trim', $m[1]);
    }
}
