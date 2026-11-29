<?php

namespace Database\Seeders;

use App\Models\EduModule;
use App\Models\ReviewCase;
use Illuminate\Database\Seeder;

// F5 draft bank (Claude, 2026-11-29; to be reviewed by the team). All shops, products and reviewers are fictional.
// Fake and real reviews are mixed in length, stars and tone so no surface cue gives the answer away, and no text is
// reused from the F3 test bank (ReviewCaseSeederTest checks both).
class ReviewCaseSeeder extends Seeder
{
    private const ULASAN = 'mengenali-ulasan-palsu';

    private const BAYAR = 'metode-pembayaran-aman';

    // [reviewer, product, rating, text, posted_label, is_fake, red_flags, explanation, module slug]
    private const CASES = [
        // ---- fake (15)
        ['nadia', 'Rice Cooker Mini Hana 1L', 5, 'Barang sampai, mantap pokoknya. Seller ramah, packing aman, harga bersahabat. Bintang lima buat toko ini!', '1 dari 40 ulasan hari ini', true,
            ['pujian_generik', 'tanpa_detail_produk', 'waktu_berdekatan'], 'Ulasan ini tidak menyebut apa pun tentang rice cooker, misalnya waktu memasak atau ukuran. Ulasan ini juga satu dari 40 ulasan yang masuk pada hari yang sama, pola yang sering muncul saat ulasan dibeli.', self::ULASAN],
        ['bimo', 'Serum Wajah Lumi Glow 30 ml', 5, 'Kualitas premium, terbaik di kelasnya, wajib punya! Dijamin tidak akan menyesal, buruan checkout sebelum kehabisan stok!!', '2 bulan lalu', true,
            ['bahasa_promosi', 'tanda_seru_berlebihan', 'tanpa_detail_produk'], 'Kalimatnya terdengar seperti iklan ("wajib punya", "buruan checkout"), bukan pengalaman memakai serum. Tidak ada cerita soal tekstur, aroma, atau hasil di kulit.', self::ULASAN],
        ['citra', 'Speaker Bluetooth Ondo S5', 5, 'Baterainya awet sampai 12 jam dan bass-nya terasa. Kalau mau lebih murah, chat aku lewat WA yang ada di bio, ada harga khusus.', '1 bulan lalu', true,
            ['ajakan_di_luar_platform'], 'Ulasan ini memang menyebut detail produk, tetapi mengajak pembeli bertransaksi lewat WhatsApp. Transaksi di luar platform tidak dilindungi, dan ajakan seperti ini sering dipakai penipu.', self::BAYAR],
        ['dimas', 'Setrika Uap Kirana', 1, 'Jangan beli di sini, barangnya jelek. Mending ke Toko Sinar Jaya Elektrik, lebih murah dan cepat sampai. Aku sudah pindah ke sana.', '3 minggu lalu', true,
            ['menyebut_pesaing', 'tanpa_detail_produk'], 'Ulasan ini tidak menjelaskan apa yang rusak dari setrikanya, tetapi langsung mempromosikan toko lain. Ulasan negatif palsu kadang dibuat pesaing untuk menarik pembeli.', self::ULASAN],
        ['eka', 'Sepatu Lari Arka Run 2', 5, 'Solnya tebal dan empuk, ukurannya pas di kaki. Toko terpercaya, sukses terus kak, nanti beli lagi warna lain.', 'Akun baru · 12 ulasan hari ini', true,
            ['akun_baru'], 'Isinya masuk akal, tetapi akun ini baru dibuat dan langsung menulis 12 ulasan dalam sehari. Akun seperti ini sering dipakai untuk menaikkan rating toko.', self::ULASAN],
        ['fajar', 'Kaos Kaki Olahraga Gerak isi 3', 2, 'Barangnya bagus sekali, sesuai deskripsi, pengiriman cepat, penjual ramah. Puas banget belanja di sini, recommended.', '20 jam lalu', true,
            ['rating_tidak_sesuai_isi', 'pujian_generik', 'tanpa_detail_produk'], 'Isinya pujian penuh, tetapi bintangnya hanya dua. Isi dan rating yang bertolak belakang, ditambah pujian umum tanpa detail, adalah tanda ulasan yang ditulis asal-asalan atau dibuat massal.', self::ULASAN],
        ['gita', 'Jam Tangan Sabda Classic', 5, 'Dipakai ke kondangan, semua orang langsung tanya belinya di mana!!! Kualitas JUARA, harga MURAH, WAJIB punya satu!!!', '2 minggu lalu', true,
            ['tanda_seru_berlebihan', 'bahasa_promosi'], 'Ada sedikit cerita pemakaian, tetapi sisanya huruf kapital, tanda seru, dan kalimat ajakan seperti iklan ("WAJIB punya"). Pembeli asli jarang menulis seperti ini, dan tidak ada informasi soal tali, ukuran, atau ketepatan jamnya.', self::ULASAN],
        ['hendra', 'Krim Malam Teja Bright', 5, 'Produk ini benar-benar mengubah hidup saya. Formula canggihnya bekerja dalam 3 hari, kulit langsung cerah. Nomor satu di Indonesia.', '4 bulan lalu', true,
            ['bahasa_promosi'], 'Klaim "mengubah hidup", "bekerja dalam 3 hari", dan "nomor satu di Indonesia" adalah bahasa iklan. Pembeli asli biasanya bercerita lebih hati-hati dan menyebut kekurangan.', self::ULASAN],
        ['indah', 'Tumbler Kalis 750 ml', 4, 'Tahan dingin sampai sore, tutupnya rapat. Mau diskon 30%? Transfer langsung ke rekening aku saja, nanti dikirim lebih cepat.', '6 hari lalu', true,
            ['ajakan_di_luar_platform'], 'Detail produknya meyakinkan, tetapi ada ajakan transfer langsung ke rekening pribadi. Uangmu tidak dilindungi platform kalau barang tidak dikirim.', self::BAYAR],
        ['joko', 'Gantungan Baju Rapi isi 10', 5, 'Terima kasih, paket sudah diterima dengan baik. Semoga tokonya makin sukses dan berkah selalu.', 'Kalimat sama di 30 ulasan', true,
            ['ulasan_berulang', 'tanpa_detail_produk'], 'Kalimat yang persis sama muncul di 30 ulasan lain di toko ini. Ulasan yang disalin berulang hampir pasti dibuat massal, bukan ditulis pembeli satu per satu.', self::ULASAN],
        ['kevin', 'Kipas Angin Bayu 16 inci', 3, 'Anginnya lumayan, tapi masih kalah jauh dari Kipas Sejuk Pro yang dijual Toko Angin Segar. Cari di sana saja, lebih awet.', '3 minggu lalu', true,
            ['menyebut_pesaing'], 'Ulasan ini lebih sibuk mengarahkan pembeli ke toko lain daripada menilai kipasnya. Menyebut nama toko pesaing dengan ajakan pindah adalah tanda ulasan pesanan.', self::ULASAN],
        ['lina', 'Blender Putar 2 liter', 5, 'Pisaunya tajam, buat jus jambu halus banget dan tidak berisik. Recommended!', '1 dari 50 ulasan dalam 1 jam', true,
            ['waktu_berdekatan'], 'Isinya terdengar wajar, tetapi ulasan ini satu dari 50 ulasan yang masuk dalam satu jam. Lonjakan ulasan dalam waktu singkat adalah pola khas ulasan yang dibeli.', self::ULASAN],
        ['maya', 'Powerbank Daya 10.000 mAh', 1, 'Penipu! Barang tidak dikirim. Mending belanja di Toko Maju Terus, di sana aman dan lebih murah.', 'Akun dibuat kemarin · 9 ulasan', true,
            ['akun_baru', 'menyebut_pesaing'], 'Akun baru yang langsung menulis banyak ulasan, ditambah ajakan pindah ke toko lain, menunjukkan ulasan ini dibuat untuk menjatuhkan toko.', self::ULASAN],
        ['niko', 'Tas Ransel Jelajah 25L', 5, 'Harga murah tapi kualitas bintang lima, investasi terbaik tahun ini. Klik beli sekarang juga, stok terbatas, promo hanya hari ini!', '1 minggu lalu', true,
            ['bahasa_promosi', 'tanpa_detail_produk'], 'Ajakan "klik beli sekarang" dan "promo hanya hari ini" adalah kalimat penjual, bukan pembeli. Tidak ada cerita tentang tas itu sendiri.', self::ULASAN],
        ['oki', 'Lampu Meja Terang LED', 4, 'Cahayanya bisa diatur tiga tingkat, cocok untuk belajar malam. Toko amanah, sukses selalu, semoga makin laris.', 'Akun baru · 15 ulasan sepekan', true,
            ['akun_baru'], 'Detailnya bisa saja benar, tetapi akun ini baru dibuat dan menulis 12 ulasan dalam sehari. Cek juga riwayat pengulas, bukan hanya isi ulasannya.', self::ULASAN],

        // ---- real (15)
        ['putri', 'Panci Presto Dahlia 5L', 5, 'Daging sapi empuk dalam 30 menit. Karet pengamannya agak susah dipasang pertama kali, tapi setelah baca buku panduan jadi bisa. Mantap!', '2 minggu lalu', false,
            [], 'Ulasan ini asli. Ada hasil yang terukur (30 menit), ada kekurangan kecil, dan ada cerita cara mengatasinya.', self::ULASAN],
        ['rafi', 'Kaos Polos Rumi Cotton', 4, 'Ukuran L pas di badan saya (tinggi 172 cm). Bahannya adem, tapi setelah dua kali cuci sedikit menyusut. Masih layak dibeli.', '1 bulan lalu', false,
            [], 'Ulasan ini asli. Pengulas memberi konteks ukuran tubuh, pengalaman setelah mencuci, dan kekurangan yang jujur.', self::ULASAN],
        ['sari', 'Earphone Kabel Nada E1', 3, 'Suaranya jernih untuk podcast, tapi bass kurang. Kabel kirinya mulai putus-putus setelah sebulan. Sesuai harga.', '3 jam lalu', false,
            [], 'Ulasan ini asli. Bintang tiga sesuai dengan isinya: ada kelebihan, ada kerusakan setelah sebulan pemakaian.', self::ULASAN],
        ['tono', 'Gunting Dapur Tajam 8', 2, 'Pengiriman telat 5 hari dari estimasi. Guntingnya sendiri cukup tajam dan pegangannya nyaman. Bintang dua karena kurirnya.', '2 bulan lalu', false,
            [], 'Ulasan ini asli. Pengulas memisahkan masalah pengiriman dari kualitas barang dan menjelaskan alasan bintangnya.', self::ULASAN],
        ['umi', 'Mukena Katun Teduh', 5, 'Akhirnya nemu mukena yang tidak panas! Bahannya tipis tapi tidak menerawang, tasnya muat di tas kerja. Ibu saya minta dibelikan satu lagi.', '2 bulan lalu', false,
            [], 'Ulasan ini asli. Meski antusias dan memakai tanda seru, isinya penuh detail pemakaian sehari-hari.', self::ULASAN],
        ['vina', 'Set Piring Keramik Asri isi 6', 5, 'Paket datang dibungkus bubble wrap tebal, piringnya utuh semua. Warnanya hijau sage persis seperti di foto. Suka!', '5 jam lalu', false,
            [], 'Ulasan ini asli. Pengulas menyebut kondisi paket dan mencocokkan warna barang dengan foto.', self::ULASAN],
        ['wawan', 'Mouse Nirkabel Klik M2', 4, 'Klik-nya senyap, cocok dipakai di perpustakaan. Baterai AA tidak termasuk, jadi siapkan sendiri. Scroll-nya agak keras di awal.', '3 minggu lalu', false,
            [], 'Ulasan ini asli. Ada informasi praktis (baterai tidak termasuk) yang hanya diketahui pembeli sungguhan.', self::ULASAN],
        ['yuni', 'Charger Cepat Volta 20W', 1, 'Charger yang datang tidak cocok untuk HP saya, padahal deskripsi bilang bisa semua tipe. Sudah ajukan pengembalian lewat aplikasi.', '4 hari lalu', false,
            [], 'Ulasan ini asli. Keluhannya spesifik, dan pengulas menyelesaikannya lewat fitur pengembalian resmi, bukan mengajak pindah toko.', self::ULASAN],
        ['zahra', 'Sandal Jinjit Empuk', 5, 'Ini pertama kali saya belanja online. Ukuran 38 pas, solnya empuk. Penjual sempat konfirmasi warna lewat chat aplikasi.', 'Akun baru · 1 ulasan', false,
            [], 'Ulasan ini asli. Ulasan pertama dari akun baru tidak otomatis palsu: isinya detail dan komunikasinya tetap di dalam aplikasi.', self::ULASAN],
        ['agus', 'Botol Minum Kalis 500 ml', 4, 'Enak dibawa naik sepeda karena ringan. Sayang stikernya mudah terkelupas. Tapi airnya tetap dingin sampai siang!', '1 dari 3 ulasan hari ini', false,
            [], 'Ulasan ini asli. Pengulas menyebut cara pakai, kekurangan kecil, dan hasil yang bisa dicek.', self::ULASAN],
        ['bella', 'Bantal Tidur Lelap', 3, 'Empuk di hari pertama, tapi setelah seminggu mulai kempis di bagian tengah. Untuk harga segini masih wajar, jangan berharap awet.', '2 minggu lalu', false,
            [], 'Ulasan ini asli. Ada perubahan kualitas setelah dipakai seminggu, sesuatu yang hanya tahu orang yang benar-benar memakainya.', self::ULASAN],
        ['candra', 'Kopi Bubuk Lereng 250 g', 5, 'Sudah tiga kali beli di toko ini. Rasanya konsisten, sedikit asam, cocok untuk V60. Tanggal kedaluwarsanya masih panjang.', '6 hari lalu', false,
            [], 'Ulasan ini asli. Pembeli berulang yang menyebut rasa, cara seduh, dan tanggal kedaluwarsa memberi informasi yang berguna.', self::ULASAN],
        ['desi', 'Lampu Tidur Purnama', 4, 'Warnanya hangat, tidak menyilaukan. Ada sedikit goresan di alasnya, sudah saya foto dan penjual menawarkan potongan harga.', 'Ulasan pertama · 5 hari lalu', false,
            [], 'Ulasan ini asli. Pengulas melaporkan cacat kecil apa adanya dan bagaimana penjual menanganinya.', self::ULASAN],
        ['erik', 'Jaket Parasut Rimba', 2, 'Ukurannya kekecilan! Saya ikut tabel ukuran tapi XL terasa seperti L. Bahan dan resletingnya bagus, jadi saya tukar ukuran saja.', '1 bulan lalu', false,
            [], 'Ulasan ini asli. Keluhannya jelas (ukuran tidak sesuai tabel), tetapi tetap adil menyebut bagian yang bagus.', self::ULASAN],
        ['fitri', 'Buku Catatan Lembar A5', 5, 'Kertasnya tebal, tinta pulpen gel tidak tembus ke halaman belakang. Dapat bonus pembatas buku juga. Sudah pesan lagi untuk adik.', 'Akun baru · 2 ulasan', false,
            [], 'Ulasan ini asli. Bintang lima didukung detail yang bisa dicek, seperti ketebalan kertas dan tinta yang tidak tembus.', self::ULASAN],
    ];

    public function run(): void
    {
        $modules = EduModule::pluck('id', 'slug');
        // fixed shuffle: ids must not follow the fake/real grouping of the list above
        $cases = self::CASES;
        mt_srand(2911);
        shuffle($cases); // shuffle() draws from the mt_srand-seeded generator
        mt_srand();

        foreach ($cases as [$reviewer, $product, $rating, $text, $label, $fake, $flags, $explanation, $slug]) {
            $fields = [
                'reviewer_name' => $reviewer,
                'product_name' => $product,
                'rating' => $rating,
                'posted_label' => $label,
                'is_fake' => $fake,
                'red_flags' => $fake ? $flags : null,
                'explanation' => $explanation,
                'edu_module_id' => $modules[$slug] ?? null,
            ];
            $existing = ReviewCase::withTrashed()->where('review_text', $text)->first();
            if (! $existing) {
                ReviewCase::create([...$fields, 'review_text' => $text, 'is_active' => true]);
            } elseif (! $existing->items()->whereNotNull('answer_is_fake')->exists()) {
                $existing->update($fields); // keeps is_active and soft deletes chosen by the admin
            } // answered cases are frozen, same rule as the admin form
        }
    }
}
