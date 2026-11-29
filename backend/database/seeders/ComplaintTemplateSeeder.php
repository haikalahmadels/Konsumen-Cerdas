<?php

namespace Database\Seeders;

use App\Models\ComplaintTemplate;
use Illuminate\Database\Seeder;

// F6 draft templates (Claude, 2026-11-29). PERLU DIVERIFIKASI TIM BERSAMA DOSEN (PRD F6): every article cited below
// follows the wording already used in the F2 modules (UU No. 8/1999 Pasal 4, 7, 8, 19, 45, 52) and claims no more
// than those articles say. Idempotent by name; existing rows (and admin edits or deletions) are never overwritten.
class ComplaintTemplateSeeder extends Seeder
{
    private const CLOSING = <<<'TXT'
        Bukti yang saya lampirkan: {{daftar_bukti}}.

        Atas perhatian dan kerja sama Bapak/Ibu, saya ucapkan terima kasih.

        Hormat saya,


        {{nama_pengirim}}
        {{kontak_pengirim}}
        TXT;

    private const ORDER = <<<'TXT'
        Nomor pesanan: {{nomor_pesanan}}
        Tanggal transaksi: {{tanggal_transaksi}}
        Produk: {{nama_produk}}
        Nilai transaksi: Rp{{nominal}}
        Masalah: {{jenis_masalah}}
        TXT;

    public function run(): void
    {
        foreach ($this->templates() as $t) {
            ComplaintTemplate::withTrashed()->firstOrCreate(['name' => $t['name']], [...$t, 'is_active' => true]);
        }
    }

    private function templates(): array
    {
        $order = self::ORDER;
        $closing = self::CLOSING;

        return [
            [
                'name' => 'Komplain barang tidak dikirim ke penjual',
                'target' => 'penjual',
                'legal_basis' => 'UU No. 8 Tahun 1999 Pasal 4 huruf h dan Pasal 19',
                'body' => <<<TXT
                    Kepada Yth.
                    Pengelola Toko {{nama_toko}}
                    di {{platform}}

                    Dengan hormat,

                    Saya, {{nama_pengirim}}, menyampaikan komplain atas pesanan berikut:

                    {$order}

                    Kronologi:
                    {{kronologi}}

                    Sampai surat ini dikirim, barang tersebut belum saya terima. Pasal 4 huruf h UU No. 8 Tahun 1999 tentang Perlindungan Konsumen memberi konsumen hak atas kompensasi, ganti rugi, dan/atau penggantian apabila barang yang diterima tidak sesuai dengan perjanjian atau tidak sebagaimana mestinya. Pasal 19 mewajibkan pelaku usaha memberi ganti rugi atas kerugian konsumen, antara lain berupa pengembalian uang atau penggantian barang yang setara.

                    Oleh karena itu, saya meminta: {{tuntutan}}.

                    Mohon tanggapan Bapak/Ibu dalam waktu {{batas_waktu_hari}} hari sejak surat ini diterima. Apabila tidak ada tanggapan, saya akan meneruskan komplain ini kepada {{platform}} dan, bila perlu, kepada Badan Penyelesaian Sengketa Konsumen (BPSK).

                    {$closing}
                    TXT,
            ],
            [
                'name' => 'Komplain barang tidak sesuai atau rusak ke penjual',
                'target' => 'penjual',
                'legal_basis' => 'UU No. 8 Tahun 1999 Pasal 4 huruf h, Pasal 7, Pasal 8, dan Pasal 19',
                'body' => <<<TXT
                    Kepada Yth.
                    Pengelola Toko {{nama_toko}}
                    di {{platform}}

                    Dengan hormat,

                    Saya, {{nama_pengirim}}, menyampaikan komplain atas pesanan berikut:

                    {$order}

                    Kronologi:
                    {{kronologi}}

                    Barang yang saya terima tidak sesuai dengan keterangan pada halaman produk atau dalam keadaan rusak. Pasal 7 UU No. 8 Tahun 1999 tentang Perlindungan Konsumen mewajibkan pelaku usaha beritikad baik serta memberi informasi yang benar, jelas, dan jujur. Pasal 8 melarang pelaku usaha memperdagangkan barang yang tidak sesuai dengan janji yang dinyatakan dalam label, keterangan, iklan, atau promosinya. Pasal 4 huruf h dan Pasal 19 memberi saya hak atas ganti rugi, antara lain berupa pengembalian uang atau penggantian barang yang setara.

                    Oleh karena itu, saya meminta: {{tuntutan}}.

                    Mohon tanggapan Bapak/Ibu dalam waktu {{batas_waktu_hari}} hari sejak surat ini diterima. Apabila tidak ada tanggapan, saya akan meneruskan komplain ini kepada {{platform}} dan, bila perlu, kepada Badan Penyelesaian Sengketa Konsumen (BPSK).

                    {$closing}
                    TXT,
            ],
            [
                'name' => 'Laporan penjual tidak merespons ke platform',
                'target' => 'platform',
                'legal_basis' => 'UU No. 8 Tahun 1999 Pasal 4 huruf d dan huruf h',
                'body' => <<<TXT
                    Kepada Yth.
                    Tim Layanan Pelanggan {{platform}}

                    Dengan hormat,

                    Saya, {{nama_pengirim}}, pengguna {{platform}}, melaporkan kendala atas transaksi dengan toko {{nama_toko}} sebagai berikut:

                    {$order}

                    Kronologi:
                    {{kronologi}}

                    Saya sudah menghubungi penjual pada {{tanggal_komplain_penjual}}, tetapi sampai surat ini dikirim belum ada tanggapan. Pasal 4 huruf d UU No. 8 Tahun 1999 tentang Perlindungan Konsumen memberi konsumen hak untuk didengar pendapat dan keluhannya, dan Pasal 4 huruf h memberi hak atas kompensasi, ganti rugi, dan/atau penggantian apabila barang tidak sesuai dengan perjanjian atau tidak sebagaimana mestinya.

                    Saya memohon bantuan {{platform}} untuk menindaklanjuti laporan ini sesuai prosedur penyelesaian kendala yang berlaku, dengan tuntutan: {{tuntutan}}.

                    Mohon tanggapan dalam waktu {{batas_waktu_hari}} hari sejak laporan ini diterima.

                    {$closing}
                    TXT,
            ],
            [
                'name' => 'Permintaan pengembalian dana ke platform',
                'target' => 'platform',
                'legal_basis' => 'UU No. 8 Tahun 1999 Pasal 4 huruf h dan Pasal 19',
                'body' => <<<TXT
                    Kepada Yth.
                    Tim Layanan Pelanggan {{platform}}

                    Dengan hormat,

                    Saya, {{nama_pengirim}}, mengajukan permintaan pengembalian dana atas transaksi dengan toko {{nama_toko}} sebagai berikut:

                    {$order}
                    Metode pembayaran: {{metode_pembayaran}}

                    Kronologi:
                    {{kronologi}}

                    Pasal 4 huruf h UU No. 8 Tahun 1999 tentang Perlindungan Konsumen memberi konsumen hak atas kompensasi, ganti rugi, dan/atau penggantian apabila barang yang diterima tidak sesuai dengan perjanjian atau tidak sebagaimana mestinya. Pasal 19 menyebut pengembalian uang sebagai salah satu bentuk ganti rugi yang wajib diberikan pelaku usaha.

                    Dengan ini saya memohon: {{tuntutan}}.

                    Mohon tanggapan dalam waktu {{batas_waktu_hari}} hari sejak permintaan ini diterima.

                    {$closing}
                    TXT,
            ],
            [
                'name' => 'Pengaduan sengketa konsumen ke BPSK',
                'target' => 'lembaga',
                'legal_basis' => 'UU No. 8 Tahun 1999 Pasal 4, Pasal 19, Pasal 45, dan Pasal 52',
                'body' => <<<TXT
                    Kepada Yth.
                    Ketua Badan Penyelesaian Sengketa Konsumen (BPSK) {{kota_bpsk}}

                    Dengan hormat,

                    Saya yang bertanda tangan di bawah ini:
                    Nama: {{nama_pengirim}}
                    Alamat: {{alamat_pengirim}}
                    Kontak: {{kontak_pengirim}}

                    mengajukan pengaduan sengketa konsumen terhadap pelaku usaha toko {{nama_toko}} di {{platform}}, atas transaksi berikut:

                    {$order}

                    Kronologi:
                    {{kronologi}}

                    Upaya penyelesaian yang sudah saya lakukan:
                    {{upaya_sebelumnya}}

                    Pasal 4 dan Pasal 19 UU No. 8 Tahun 1999 tentang Perlindungan Konsumen memberi konsumen hak atas ganti rugi atas kerugian yang dialami. Pasal 45 menyatakan sengketa konsumen dapat diselesaikan di luar pengadilan berdasarkan pilihan sukarela para pihak, dan Pasal 52 memberi BPSK tugas antara lain menerima pengaduan konsumen.

                    Melalui surat ini saya memohon BPSK {{kota_bpsk}} untuk memfasilitasi penyelesaian sengketa ini, dengan tuntutan: {{tuntutan}}.

                    {$closing}
                    TXT,
            ],
        ];
    }
}
