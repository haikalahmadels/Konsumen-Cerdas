<?php

// DRAFT instrument: validate with experts + 15–20 person trial (PRD §10) before evaluation.

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\TestAnswer;
use Illuminate\Database\Seeder;

// Each item: [competency, case_content, question_text, explanation, [A, B, C, D], correct label].
// Stores and people are fictional. Content mirrors the F2 modules.
// Distractors are kept plausible and about as long as the key, so "pick the longest option" does not work
// (guarded by QuestionSeederTest).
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
                ['Nama toko yang terdengar seperti toko diskon', 'Foto produk yang terlihat sangat profesional dan rapi', 'Harga sangat murah dari toko yang baru', 'Toko menjual ponsel keluaran terbaru'], 'C'],
            ['toko_berisiko',
                'Saat kamu bertanya lewat chat platform, penjual "FashionKita" menjawab: "Kak, lanjut di WhatsApp saja ya, ada harga khusus member."',
                'Apa langkah paling tepat?',
                'Ajakan pindah ke luar platform membuat transaksi kehilangan perlindungan pembeli. Tetap bertransaksi di dalam platform.',
                ['Tetap chat dan bayar lewat platform resmi saja', 'Pindah ke WhatsApp agar dapat harga member', 'Minta foto KTP penjual sebelum pindah ke WhatsApp', 'Bayar sebagian dulu lewat transfer sebagai tanda jadi'], 'A'],
            ['toko_berisiko',
                'Penjual tiket konser di media sosial meminta pembayaran ke rekening atas nama pribadi dan menawarkan potongan 15% kalau transfer hari ini.',
                'Mengapa permintaan ini berisiko tinggi?',
                'Transfer ke rekening pribadi tidak dilindungi sistem platform. Jika tiket tidak dikirim, uang sangat sulit ditarik kembali.',
                ['Potongan 15% terlalu kecil untuk tiket konser', 'Uang tidak dilindungi sistem pembayaran platform', 'Konser bisa saja dibatalkan oleh penyelenggara', 'Transfer antarbank dikenai biaya administrasi'], 'B'],
            ['toko_berisiko',
                'Toko "GadgetPrima" tidak mencantumkan alamat. Satu-satunya kontak adalah nomor WhatsApp, dan tidak ada tanda terverifikasi dari platform.',
                'Apa risiko utama dari kondisi ini?',
                'Tanpa alamat dan kontak resmi, penjual sulit dimintai tanggung jawab kalau ada masalah.',
                ['Pengiriman barang akan memakan waktu lebih lama', 'Harga barang biasanya lebih mahal dari toko lain', 'Toko tidak bisa menerima pembayaran lewat COD', 'Penjual sulit dimintai tanggung jawab bila ada masalah'], 'D'],
            ['toko_berisiko',
                'Toko A: aktif 3 tahun, ulasan bervariasi dengan foto asli, bayar lewat checkout platform. Toko B: aktif 2 minggu, harga 40% lebih murah, minta transfer langsung.',
                'Toko mana yang lebih aman dan mengapa?',
                'Rekam jejak panjang, ulasan yang bervariasi, dan pembayaran lewat sistem platform menunjukkan risiko lebih rendah. Harga murah saja tidak cukup.',
                ['Toko B, karena harga 40% lebih murah lebih menguntungkan', 'Toko A, karena rekam jejak dan cara bayarnya', 'Keduanya sama aman selama barangnya sama', 'Toko B, karena transfer langsung lebih cepat diproses'], 'B'],

            // ulasan_palsu (5)
            ['ulasan_palsu',
                'Produk "Earbuds X2" punya 120 ulasan bintang 5. Hampir semuanya diunggah pada tanggal yang sama dan isinya sangat pendek.',
                'Apa kesimpulan paling tepat?',
                'Banyak ulasan seragam dalam waktu berdekatan adalah ciri umum ulasan yang dibeli atau dibuat sendiri.',
                ['Produk ini sedang sangat diminati pembeli', 'Toko ini baru mengadakan promo besar-besaran', 'Kemungkinan besar ulasannya dibeli atau dibuat palsu', 'Tidak ada yang mencurigakan dari pola tersebut'], 'C'],
            ['ulasan_palsu',
                'Ulasan: "Mantap banget!!! Recommended seller, pokoknya the best, pasti order lagi!!!"',
                'Mengapa ulasan ini patut dicurigai?',
                'Ulasan ini tidak menyebut satu pun detail produk. Pujian umum seperti ini bisa ditempel di produk apa saja.',
                ['Tidak menyebut detail produk sama sekali', 'Memakai kata "seller" dalam bahasa Inggris', 'Memberi bintang 5 untuk toko tersebut', 'Lebih pendek dari ulasan pembeli lain'], 'A'],
            ['ulasan_palsu',
                'Empat ulasan untuk sebuah tas.',
                'Ulasan mana yang paling mungkin asli?',
                'Ulasan asli biasanya menyebut detail nyata, termasuk kekurangan kecil, dan menjelaskan pengalaman memakai.',
                ['"Bagus banget!!! Recommended seller, mantap jiwa pokoknya!!!"', '"Mantap seller, fast respon, barang original, the best pokoknya"', '"Produk original 100%, pengiriman kilat, bakal order lagi kak"', '"Jahitannya rapi, tapi warnanya sedikit lebih gelap dari foto."'], 'D'],
            ['ulasan_palsu',
                'Sebagian besar ulasan sebuah toko ditulis oleh akun yang baru dibuat dan tidak punya riwayat belanja lain.',
                'Apa arti pola ini?',
                'Akun baru tanpa riwayat yang mengulas bersamaan sering dipakai untuk membuat ulasan palsu.',
                ['Toko baru saja membuka cabang di kota lain', 'Ulasannya mungkin dibuat oleh akun-akun palsu', 'Sebagian besar pembeli toko ini masih remaja', 'Platform sedang memberi hadiah bagi pengulas baru'], 'B'],
            ['ulasan_palsu',
                'Kamu ingin membeli sepatu dan melihat rating 4,9 dari 2.000 ulasan.',
                'Cara membaca ulasan yang paling cermat adalah …',
                'Ulasan terbaru, ulasan bintang 2–3, dan foto asli pembeli memberi gambaran paling jujur. Angka rating saja mudah dimanipulasi.',
                ['Lihat angka rating, karena 4,9 dari 2.000 ulasan sudah cukup', 'Baca ulasan terbaru, bintang 2–3, dan foto pembeli', 'Baca beberapa ulasan teratas yang ditandai paling membantu', 'Pilih toko dengan jumlah ulasan terbanyak di kategori itu'], 'B'],

            // hak_konsumen (4)
            ['hak_konsumen',
                'Dina membeli sepatu bersol tebal sesuai foto, tetapi yang datang bersol tipis dan berbeda warna. Penjual bilang "foto hanya ilustrasi".',
                'Hak Dina menurut Pasal 4 UU No. 8 Tahun 1999 yang dilanggar adalah …',
                'Pasal 4 huruf c memberi hak atas informasi yang benar, jelas, dan jujur, dan huruf h memberi hak atas penggantian jika barang tidak sesuai perjanjian.',
                ['Hak atas informasi yang benar dan hak atas penggantian', 'Hak untuk memilih jasa kurir yang mengantar pesanan', 'Hak untuk membatalkan pesanan sebelum dikemas penjual', 'Tidak ada, karena penjual sudah menyebut foto hanya ilustrasi'], 'A'],
            ['hak_konsumen',
                'Setiap kali Raka menyampaikan keluhan, penjual memblokir akunnya.',
                'Hak konsumen mana yang paling jelas dilanggar?',
                'Pasal 4 huruf d memberi konsumen hak untuk didengar pendapat dan keluhannya.',
                ['Hak atas kenyamanan dan keamanan memakai barang', 'Hak untuk didengar pendapat dan keluhannya', 'Hak untuk menentukan harga barang yang dibeli', 'Hak untuk mendapat pembinaan dan pendidikan konsumen'], 'B'],
            ['hak_konsumen',
                'Sebelum memakai blender baru, Sari langsung memasukkan es batu besar tanpa membaca petunjuk, padahal petunjuk melarangnya.',
                'Kewajiban konsumen (Pasal 5) mana yang tidak dipenuhi Sari?',
                'Pasal 5 mewajibkan konsumen membaca dan mengikuti informasi serta petunjuk pemakaian demi keamanan dan keselamatan.',
                ['Membayar sesuai nilai tukar yang disepakati', 'Beritikad baik dalam melakukan transaksi pembelian', 'Membaca dan mengikuti petunjuk pemakaian', 'Mengikuti upaya penyelesaian sengketa secara patut'], 'C'],
            ['hak_konsumen',
                'Power bank dijual dengan label "20.000 mAh", tetapi hasil uji menunjukkan kapasitasnya jauh di bawah itu.',
                'Menurut Pasal 8 UU No. 8 Tahun 1999, perbuatan penjual ini …',
                'Pasal 8 melarang pelaku usaha memperdagangkan barang yang tidak sesuai dengan label, keterangan, iklan, atau promosinya.',
                ['Boleh, karena kapasitas power bank biasanya berbeda sedikit', 'Boleh, asalkan penjual memberikan garansi satu tahun', 'Hanya dilarang jika pembeli belum membayar pesanannya', 'Dilarang, karena tidak sesuai label dan keterangannya'], 'D'],

            // langkah_komplain (4)
            ['langkah_komplain',
                'Kamu menerima barang yang berbeda dari pesanan. Pembayaran dilakukan lewat checkout platform.',
                'Langkah pertama yang paling tepat adalah …',
                'Kumpulkan bukti lalu hubungi penjual secara tertulis. Kalau tidak ada penyelesaian, ajukan komplain lewat fitur pengembalian platform.',
                ['Langsung melapor ke polisi dengan membawa barangnya', 'Beri ulasan bintang 1 dulu agar penjual cepat merespons', 'Kumpulkan bukti lalu hubungi penjual secara tertulis', 'Simpan barangnya dan tunggu penjual menghubungi lebih dulu'], 'C'],
            ['langkah_komplain',
                'Kamu sedang menyiapkan komplain atas barang rusak.',
                'Bukti mana yang paling penting disimpan?',
                'Bukti bayar, nomor pesanan, chat dengan penjual, dan video membuka paket menjadi dasar komplain di jalur mana pun.',
                ['Foto barang yang rusak dan kemasan luarnya saja', 'Bukti bayar, nomor pesanan, chat, dan video buka paket', 'Ulasan pembeli lain yang mengalami masalah serupa dengan toko itu', 'Nomor telepon kurir dan foto alamat pengiriman pada paket'], 'B'],
            ['langkah_komplain',
                'Penjual dan platform tidak menyelesaikan masalahmu. Kamu ingin menempuh jalur di luar pengadilan.',
                'Pernyataan yang benar tentang BPSK adalah …',
                'Menurut Pasal 45, penyelesaian di luar pengadilan dipilih secara sukarela oleh para pihak. BPSK bisa membantu lewat mediasi, konsiliasi, atau arbitrase.',
                ['Wajib ditempuh sebelum mengajukan komplain lewat platform', 'Hanya bisa dipakai untuk transaksi di atas Rp10 juta', 'Bagian dari kepolisian yang menangani penipuan online', 'Pilihan sukarela untuk penyelesaian di luar pengadilan'], 'D'],
            ['langkah_komplain',
                'Bima baru sadar barangnya rusak 10 hari setelah transaksi. Ia ragu karena pernah membaca "ganti rugi 7 hari".',
                'Apa arti tenggang 7 hari dalam Pasal 19?',
                'Tenggang 7 hari adalah kewajiban penjual untuk memberi ganti rugi, bukan batas waktu bagi pembeli untuk komplain.',
                ['Itu kewajiban penjual, bukan batas waktu pembeli untuk komplain', 'Hak Bima sudah hangus karena lewat dari 7 hari transaksi', 'Bima harus menunggu 7 hari lagi sebelum boleh komplain', 'Penjual boleh menolak semua komplain setelah lewat 7 hari'], 'A'],
        ];
    }
}
