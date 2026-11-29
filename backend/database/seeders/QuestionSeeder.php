<?php

// DRAFT instrument: validate with experts + 15–20 person trial (PRD §10) before evaluation.

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\TestAnswer;
use Illuminate\Database\Seeder;

// Each item: [competency, case_content, question_text, explanation, [A, B, C, D], correct label].
// Stores and people are fictional. Content mirrors the F2 modules.
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->questions() as [$competency, $case, $text, $explanation, $options, $correct]) {
            $existing = Question::withTrashed()->where('question_text', $text)->where('competency', $competency)->first();
            if ($existing && TestAnswer::where('question_id', $existing->id)->exists()) {
                continue; // answered questions are frozen research data: never rewrite, reactivate or restore them
            }
            $question = Question::withTrashed()->updateOrCreate(
                ['question_text' => $text, 'competency' => $competency],
                ['case_content' => $case, 'explanation' => $explanation, 'is_active' => true],
            );
            if ($question->trashed()) {
                $question->restore();
            }
            foreach (['A', 'B', 'C', 'D'] as $i => $label) {
                QuestionOption::updateOrCreate(
                    ['question_id' => $question->id, 'label' => $label],
                    ['option_text' => $options[$i], 'is_correct' => $label === $correct],
                );
            }
        }
    }

    private function questions(): array
    {
        return [
            // toko_berisiko (5)
            ['toko_berisiko',
                'Toko "ElektroHemat" bergabung 1 bulan lalu, belum punya ulasan, dan menjual ponsel keluaran terbaru 50% di bawah harga toko resmi.',
                'Tanda bahaya mana yang paling kuat dari toko ini?',
                'Harga jauh di bawah pasar dari toko yang sangat baru dan tanpa ulasan adalah pola umum toko fiktif. Nama toko dan foto produk tidak menunjukkan risiko.',
                ['Nama toko mengandung kata "Hemat"', 'Toko memakai foto produk yang rapi', 'Harga jauh di bawah pasar dari toko yang sangat baru', 'Toko menjual barang elektronik'], 'C'],
            ['toko_berisiko',
                'Saat kamu bertanya lewat chat platform, penjual "FashionKita" menjawab: "Kak, lanjut di WhatsApp saja ya, ada harga khusus member."',
                'Apa langkah paling tepat?',
                'Ajakan pindah ke luar platform membuat transaksi kehilangan perlindungan pembeli. Tetap bertransaksi di dalam platform.',
                ['Tetap bertransaksi lewat chat dan checkout platform', 'Pindah ke WhatsApp karena lebih cepat', 'Minta foto KTP penjual lewat WhatsApp', 'Transfer sebagian dulu sebagai tanda jadi'], 'A'],
            ['toko_berisiko',
                'Penjual tiket konser di media sosial meminta pembayaran ke rekening atas nama pribadi dan menawarkan potongan 15% kalau transfer hari ini.',
                'Mengapa permintaan ini berisiko tinggi?',
                'Transfer ke rekening pribadi tidak dilindungi sistem platform. Jika tiket tidak dikirim, uang sangat sulit ditarik kembali.',
                ['Karena potongan 15% terlalu kecil', 'Karena uang tidak dilindungi sistem platform dan sulit ditarik kembali', 'Karena konser belum tentu ramai', 'Karena transfer bank selalu dikenai biaya'], 'B'],
            ['toko_berisiko',
                'Toko "GadgetPrima" tidak mencantumkan alamat. Satu-satunya kontak adalah nomor WhatsApp, dan tidak ada tanda terverifikasi dari platform.',
                'Apa risiko utama dari kondisi ini?',
                'Tanpa alamat dan kontak resmi, penjual sulit dimintai tanggung jawab kalau ada masalah.',
                ['Pengiriman pasti lebih lama', 'Harga pasti lebih mahal', 'Barang pasti palsu', 'Penjual sulit dimintai tanggung jawab kalau ada masalah'], 'D'],
            ['toko_berisiko',
                'Toko A: aktif 3 tahun, ulasan bervariasi dengan foto asli, bayar lewat checkout platform. Toko B: aktif 2 minggu, harga 40% lebih murah, minta transfer langsung.',
                'Toko mana yang lebih aman dan mengapa?',
                'Rekam jejak panjang, ulasan yang bervariasi, dan pembayaran lewat sistem platform menunjukkan risiko lebih rendah. Harga murah saja tidak cukup.',
                ['Toko B, karena harganya lebih murah', 'Toko A, karena rekam jejak, ulasan, dan cara bayarnya lebih aman', 'Keduanya sama saja', 'Toko B, karena transfer langsung lebih cepat'], 'B'],

            // ulasan_palsu (5)
            ['ulasan_palsu',
                'Produk "Earbuds X2" punya 120 ulasan bintang 5. Hampir semuanya diunggah pada tanggal yang sama dan isinya sangat pendek.',
                'Apa kesimpulan paling tepat?',
                'Banyak ulasan seragam dalam waktu berdekatan adalah ciri umum ulasan yang dibeli atau dibuat sendiri.',
                ['Produk ini pasti berkualitas', 'Toko ini sangat populer', 'Ulasan kemungkinan tidak asli', 'Tidak ada yang mencurigakan'], 'C'],
            ['ulasan_palsu',
                'Ulasan: "Mantap banget!!! Recommended seller, pokoknya the best, pasti order lagi!!!"',
                'Mengapa ulasan ini patut dicurigai?',
                'Ulasan ini tidak menyebut satu pun detail produk. Pujian umum seperti ini bisa ditempel di produk apa saja.',
                ['Karena tidak menyebut detail produk sama sekali', 'Karena memakai bahasa santai', 'Karena memberi bintang 5', 'Karena terlalu pendek untuk dibaca'], 'A'],
            ['ulasan_palsu',
                'Empat ulasan untuk sebuah tas.',
                'Ulasan mana yang paling mungkin asli?',
                'Ulasan asli biasanya menyebut detail nyata, termasuk kekurangan kecil, dan menjelaskan pengalaman memakai.',
                ['"Bagus!!! Recommended!!!"', '"Mantap seller, fast respon, the best"', '"Produk original, pasti order lagi kak"', '"Jahitannya rapi, tapi warnanya sedikit lebih gelap dari foto. Muat laptop 14 inci."'], 'D'],
            ['ulasan_palsu',
                'Sebagian besar ulasan sebuah toko ditulis oleh akun yang baru dibuat dan tidak punya riwayat belanja lain.',
                'Apa arti pola ini?',
                'Akun baru tanpa riwayat yang mengulas bersamaan sering dipakai untuk membuat ulasan palsu.',
                ['Toko baru saja buka cabang', 'Ulasan mungkin dibuat oleh akun palsu', 'Pembeli toko ini masih muda', 'Platform sedang mengadakan promo'], 'B'],
            ['ulasan_palsu',
                'Kamu ingin membeli sepatu dan melihat rating 4,9 dari 2.000 ulasan.',
                'Cara membaca ulasan yang paling cermat adalah …',
                'Ulasan terbaru, ulasan bintang 2–3, dan foto asli pembeli memberi gambaran paling jujur. Angka rating saja mudah dimanipulasi.',
                ['Cukup melihat angka rating', 'Membaca ulasan terbaru, ulasan bintang 2–3, dan foto asli pembeli', 'Hanya membaca ulasan paling atas', 'Memilih toko dengan ulasan terbanyak'], 'B'],

            // hak_konsumen (4)
            ['hak_konsumen',
                'Dina membeli sepatu bersol tebal sesuai foto, tetapi yang datang bersol tipis dan berbeda warna. Penjual bilang "foto hanya ilustrasi".',
                'Hak Dina menurut Pasal 4 UU No. 8 Tahun 1999 yang dilanggar adalah …',
                'Pasal 4 huruf c memberi hak atas informasi yang benar, jelas, dan jujur, dan huruf h memberi hak atas penggantian jika barang tidak sesuai perjanjian.',
                ['Hak atas informasi yang benar dan hak atas penggantian', 'Hak untuk memilih kurir', 'Hak mendapat diskon', 'Tidak ada hak yang dilanggar karena foto hanya ilustrasi'], 'A'],
            ['hak_konsumen',
                'Setiap kali Raka menyampaikan keluhan, penjual memblokir akunnya.',
                'Hak konsumen mana yang paling jelas dilanggar?',
                'Pasal 4 huruf d memberi konsumen hak untuk didengar pendapat dan keluhannya.',
                ['Hak atas keamanan barang', 'Hak untuk didengar pendapat dan keluhannya', 'Hak memilih harga sendiri', 'Hak mendapat pendidikan konsumen'], 'B'],
            ['hak_konsumen',
                'Sebelum memakai blender baru, Sari langsung memasukkan es batu besar tanpa membaca petunjuk, padahal petunjuk melarangnya.',
                'Kewajiban konsumen (Pasal 5) mana yang tidak dipenuhi Sari?',
                'Pasal 5 mewajibkan konsumen membaca dan mengikuti informasi serta petunjuk pemakaian demi keamanan dan keselamatan.',
                ['Membayar sesuai nilai tukar', 'Beritikad baik saat bertransaksi', 'Membaca dan mengikuti petunjuk pemakaian', 'Mengikuti penyelesaian sengketa'], 'C'],
            ['hak_konsumen',
                'Power bank dijual dengan label "20.000 mAh", tetapi hasil uji menunjukkan kapasitasnya jauh di bawah itu.',
                'Menurut Pasal 8 UU No. 8 Tahun 1999, perbuatan penjual ini …',
                'Pasal 8 melarang pelaku usaha memperdagangkan barang yang tidak sesuai dengan label, keterangan, iklan, atau promosinya.',
                ['Boleh, karena kapasitas selalu berbeda sedikit', 'Boleh, asal ada garansi', 'Hanya salah jika pembeli belum membayar', 'Dilarang, karena barang tidak sesuai label dan keterangannya'], 'D'],

            // langkah_komplain (4)
            ['langkah_komplain',
                'Kamu menerima barang yang berbeda dari pesanan. Pembayaran dilakukan lewat checkout platform.',
                'Langkah pertama yang paling tepat adalah …',
                'Kumpulkan bukti lalu hubungi penjual secara tertulis. Kalau tidak ada penyelesaian, ajukan komplain lewat fitur pengembalian platform.',
                ['Langsung melapor ke polisi', 'Memberi ulasan bintang 1 tanpa menghubungi penjual', 'Mengumpulkan bukti lalu menghubungi penjual secara tertulis', 'Membuang barang dan melupakan masalahnya'], 'C'],
            ['langkah_komplain',
                'Kamu sedang menyiapkan komplain atas barang rusak.',
                'Bukti mana yang paling penting disimpan?',
                'Tangkapan layar produk, nomor pesanan, bukti bayar, chat dengan penjual, dan video membuka paket menjadi dasar komplain di jalur mana pun.',
                ['Hanya foto barang yang rusak', 'Tangkapan layar produk, nomor pesanan, bukti bayar, chat, dan video membuka paket', 'Ulasan pembeli lain', 'Foto kemasan luar saja'], 'B'],
            ['langkah_komplain',
                'Penjual dan platform tidak menyelesaikan masalahmu. Kamu ingin menempuh jalur di luar pengadilan.',
                'Pernyataan yang benar tentang BPSK adalah …',
                'Menurut Pasal 45, penyelesaian di luar pengadilan dipilih secara sukarela oleh para pihak. BPSK bisa membantu lewat mediasi, konsiliasi, atau arbitrase.',
                ['BPSK wajib dipakai sebelum ke platform', 'BPSK hanya untuk transaksi di atas Rp10 juta', 'BPSK adalah bagian dari kepolisian', 'BPSK adalah pilihan sukarela untuk penyelesaian di luar pengadilan'], 'D'],
            ['langkah_komplain',
                'Bima baru sadar barangnya rusak 10 hari setelah transaksi. Ia ragu karena pernah membaca "ganti rugi 7 hari".',
                'Apa arti tenggang 7 hari dalam Pasal 19?',
                'Tenggang 7 hari adalah kewajiban penjual untuk memberi ganti rugi, bukan batas waktu bagi pembeli untuk komplain.',
                ['Itu kewajiban penjual memberi ganti rugi, bukan batas waktu pembeli untuk komplain', 'Hak Bima sudah hangus setelah 7 hari', 'Bima harus menunggu 7 hari lagi', 'Penjual boleh menolak semua komplain setelah 7 hari'], 'A'],
        ];
    }
}
