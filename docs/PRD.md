# Product Requirements Document (PRD)
# KonsumenCerdas

**Sistem Informasi Edukasi dan Penilaian Risiko Toko Online Berbasis Web untuk Meningkatkan Literasi Digital Konsumen E-Commerce**

| Atribut | Keterangan |
| --- | --- |
| Versi dokumen | 1.0 (draf) |
| Tanggal | 27 November 2026 |
| Program studi | Sistem Informasi |
| Jenis proyek | Capstone Project Literasi Digital |
| Lingkungan rilis | Lokal (localhost), tanpa hosting |
| Dokumen terkait | `TECH_STACK.md`, `ERD.md`, `API.md` |

---

## 1. Latar Belakang

Belanja online sudah menjadi kebiasaan sehari-hari, termasuk bagi mahasiswa. Tapi kemudahan ini datang bersama risiko: toko fiktif, ulasan dan rating palsu, ajakan transaksi di luar platform, dan permintaan transfer ke rekening pribadi. Banyak konsumen belum tahu cara mengenali tanda-tanda ini. Mereka juga sering tidak tahu hak apa saja yang dilindungi undang-undang dan bagaimana cara mengajukan komplain.

KonsumenCerdas menggabungkan alat praktis (penilaian risiko toko dan generator surat komplain) dengan edukasi (materi hak konsumen dan simulasi ulasan palsu). Efektivitasnya diukur dengan pre-test dan post-test.

> **Catatan untuk tim:** Lengkapi bagian ini di BAB 1 laporan dengan data dari sumber resmi, misalnya statistik pengaduan konsumen e-commerce dan survei literasi digital nasional. Cantumkan sumbernya. Jangan menulis angka tanpa rujukan.

## 2. Pernyataan Masalah

1. Konsumen kesulitan menilai apakah sebuah toko online dapat dipercaya sebelum bertransaksi.
2. Konsumen sulit membedakan ulasan dan rating asli dari yang palsu.
3. Konsumen belum memahami hak-haknya menurut UU No. 8 Tahun 1999 tentang Perlindungan Konsumen, dan tidak tahu cara menyusun komplain yang efektif.
4. Belum ada data terpusat yang mudah dipahami tentang modus penjual bermasalah dan kategori produk yang paling berisiko.

## 3. Tujuan dan Metrik Keberhasilan

| Tujuan | Metrik | Target |
| --- | --- | --- |
| Meningkatkan kemampuan mengenali toko dan ulasan tidak terpercaya | Rata-rata N-gain pre-test → post-test | ≥ 0,3 (kategori sedang) |
| Membuktikan peningkatan yang signifikan secara statistik | Paired t-test atau Wilcoxon | p < 0,05 |
| Sistem mudah digunakan | Skor System Usability Scale (SUS) | ≥ 68 |
| Risk scorer dapat diandalkan | Recall kategori "Tinggi" pada 40 kasus berlabel | ≥ 0,80 |
| Seluruh fitur berfungsi | Skenario black-box testing lulus | 100% fitur inti |
| Jumlah peserta evaluasi memadai | Peserta yang menyelesaikan pre-test, post-test, dan SUS | ≥ 30 orang |

## 4. Persona Pengguna

### 4.1 Persona utama: Mahasiswa pengguna marketplace

| Atribut | Keterangan |
| --- | --- |
| Nama contoh | Rina, 20 tahun, mahasiswi semester 5 |
| Kebiasaan | Belanja online 2–4 kali per bulan (pakaian, gadget, kebutuhan kos) |
| Perilaku | Mudah tergiur harga murah dan diskon besar, cenderung percaya rating bintang 5 |
| Pengalaman buruk | Pernah ditawari "harga lebih murah kalau transfer langsung" lewat WhatsApp |
| Kebutuhan | Cara cepat menilai toko sebelum membayar, dan tahu harus berbuat apa kalau tertipu |
| Perangkat | Laptop dan smartphone (UI harus responsif) |

### 4.2 Persona pendukung: Admin (tim pengelola)

Admin mengelola indikator dan bobot risk scorer, materi edukasi, bank soal, bank ulasan simulasi, dan template surat. Admin juga memoderasi laporan komunitas dan memantau hasil evaluasi.

### 4.3 Aktor sistem

| Aktor | Deskripsi |
| --- | --- |
| Pengunjung | Belum login. Bisa memakai risk scorer, membaca materi, mencoba simulasi, membuat surat, dan melihat statistik publik. |
| Pengguna | Sudah login. Semua akses pengunjung ditambah riwayat penilaian, pre-test/post-test, kuesioner SUS, dan laporan komunitas. |
| Admin | Mengelola konten dan konfigurasi, memoderasi laporan, dan melihat dashboard lengkap. |

## 5. Ruang Lingkup

### 5.1 Termasuk (in scope)

- Aplikasi web dengan backend Laravel REST API dan frontend Vue 3, berjalan di lokal.
- 8 modul fitur (F0–F7) seperti dijelaskan di Bagian 6.
- Penyimpanan data di MySQL.
- Evaluasi efektivitas (pre-test, post-test, SUS) yang terintegrasi di aplikasi.

### 5.2 Tidak termasuk (out of scope)

- Hosting atau deployment ke server publik.
- Scraping atau integrasi API ke marketplace. Data toko diisi manual oleh pengguna.
- Verifikasi otomatis identitas toko atau rekening.
- Aplikasi mobile native. Versi web dibuat responsif sebagai gantinya.
- Model machine learning. Penilaian memakai kuesioner terbobot.
- Nasihat hukum. Surat komplain hanya template bantu.
- Antarmuka multibahasa. Aplikasi hanya berbahasa Indonesia.

## 6. Kebutuhan Fungsional

Prioritas memakai metode **MoSCoW**: Must, Should, Could. Fitur **Must** wajib selesai di Sprint 1. Fitur **Should** dikerjakan di Sprint 2 dan boleh dipangkas jika waktu tidak cukup.

| Kode | Fitur | Prioritas |
| --- | --- | --- |
| F0 | Autentikasi & Manajemen Konten (Admin) | Must |
| F1 | Risk Scorer (Penilaian Risiko Toko) | Must |
| F2 | Materi Edukasi | Must |
| F3 | Pre-test, Post-test & Kuesioner SUS | Must |
| F4 | Dashboard Analitik | Must |
| F5 | Simulasi Ulasan Palsu | Should |
| F6 | Generator Surat Komplain | Should |
| F7 | Laporan Komunitas | Should |

### F0 — Autentikasi & Manajemen Konten

**User stories**

- **US-0.1** Sebagai pengunjung, saya ingin mendaftar dengan nama, email, dan password agar bisa mengikuti tes dan menyimpan riwayat.
- **US-0.2** Sebagai pengguna, saya ingin login dan logout dengan aman.
- **US-0.3** Sebagai admin, saya ingin mengelola (CRUD) indikator, opsi jawaban, materi, soal, ulasan simulasi, template surat, dan daftar modus penipuan.

**Acceptance criteria**

- [ ] Email harus unik dan password minimal 8 karakter.
- [ ] Password disimpan dalam bentuk hash (bcrypt, bawaan Laravel).
- [ ] Registrasi menampilkan persetujuan (informed consent) penggunaan data untuk penelitian, dan wajib dicentang.
- [ ] Endpoint admin menolak pengguna non-admin dengan status 403.
- [ ] Indikator yang dinonaktifkan tidak muncul di kuesioner, tetapi data lamanya tetap tersimpan.

### F1 — Risk Scorer

**User stories**

- **US-1.1** Sebagai pengunjung, saya ingin menjawab beberapa pertanyaan tentang sebuah toko lalu mendapat tingkat risikonya, sebelum saya membayar.
- **US-1.2** Sebagai pengguna, saya ingin tahu **alasan** di balik skor agar bisa belajar mengenali tanda bahayanya sendiri.
- **US-1.3** Sebagai pengguna login, saya ingin melihat riwayat penilaian saya.

**Acceptance criteria**

- [ ] Form berisi 6 indikator (Bagian 7). Setiap indikator wajib dijawab dan memakai satu pilihan jawaban.
- [ ] Pengguna juga memilih platform dan kategori produk. Nama toko boleh diisi, tetapi tidak wajib.
- [ ] Hasil menampilkan skor 0–100, kategori (Rendah, Sedang, atau Tinggi), penjelasan untuk setiap indikator bernilai ≥ 50, saran tindakan, dan tautan ke modul edukasi terkait.
- [ ] Aturan red flag override berjalan sesuai Bagian 7.4 (satu red flag → minimal Sedang, dua red flag → Tinggi).
- [ ] Hasil selalu mencantumkan disclaimer: *"Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan."*
- [ ] Penilaian oleh pengunjung disimpan anonim (`user_id = null`).
- [ ] Hasil penilaian hanya bisa dibuka oleh pemiliknya atau oleh admin.
- [ ] Skor dihitung dengan bobot dari database, bukan bobot yang ditulis langsung di kode.

### F2 — Materi Edukasi

**User stories**

- **US-2.1** Sebagai pengguna, saya ingin membaca materi singkat tentang hak konsumen, ciri toko bermasalah, ciri ulasan palsu, dan cara komplain.
- **US-2.2** Sebagai pengguna login, saya ingin melihat modul mana yang sudah saya selesaikan.

**Acceptance criteria**

- [ ] Minimal 6 modul dalam 4 kategori: Hak Konsumen, Toko Berisiko, Ulasan Palsu, Cara Komplain.
- [ ] Setiap modul bisa dibaca dalam ≤ 5 menit dan memuat poin-poin kunci serta contoh kasus.
- [ ] Tombol "Tandai selesai" mencatat progres pengguna login.
- [ ] Modul bisa dibuka langsung dari halaman hasil risk scorer.

### F3 — Pre-test, Post-test & Kuesioner SUS

**User stories**

- **US-3.1** Sebagai peserta, saya ingin mengerjakan pre-test sebelum memakai sistem.
- **US-3.2** Sebagai peserta, saya ingin mengerjakan post-test setelah memakai sistem dan melihat peningkatan skor saya.
- **US-3.3** Sebagai peserta, saya ingin mengisi kuesioner kepuasan penggunaan (SUS).
- **US-3.4** Sebagai admin, saya ingin mengekspor hasil tes ke CSV untuk dianalisis di SPSS atau Excel.

**Acceptance criteria**

- [ ] Bank soal berisi 18 soal pilihan ganda berbasis studi kasus dalam 4 kompetensi (lihat Bagian 10).
- [ ] Pre-test dan post-test memakai soal yang sama dengan urutan soal dan pilihan yang diacak.
- [ ] Setiap pengguna hanya bisa mengerjakan pre-test sekali dan post-test sekali.
- [ ] Modul edukasi dan simulasi terkunci sampai pre-test selesai.
- [ ] Post-test terbuka setelah pengguna menyelesaikan minimal 3 modul, 1 sesi simulasi, dan 1 penilaian toko.
- [ ] Skor dihitung otomatis (0–100). N-gain dihitung setelah post-test selesai.
- [ ] Kuesioner SUS (10 butir, skala 1–5) terbuka setelah post-test, dan skornya dihitung otomatis.
- [ ] Admin dapat mengunduh CSV berisi `user_id`, skor pre, skor post, N-gain, skor SUS, dan skor per kompetensi.

> Catatan: Syarat "modul terkunci sampai pre-test selesai" hanya berlaku untuk pengguna login yang ikut evaluasi. Pengunjung tanpa login tetap bisa memakai fitur sebagai alat umum.

### F4 — Dashboard Analitik

**User stories**

- **US-4.1** Sebagai pengunjung, saya ingin melihat tren modus penipuan dan kategori produk berisiko agar lebih waspada.
- **US-4.2** Sebagai admin, saya ingin melihat hasil evaluasi (pre/post, N-gain, SUS) dalam satu layar.

**Acceptance criteria**

- [ ] Dashboard publik menampilkan kartu ringkasan (total penilaian, laporan yang disetujui), distribusi tingkat risiko, tren bulanan, 5 modus terbanyak, kategori produk dengan rata-rata skor tertinggi, dan indikator yang paling sering bernilai tinggi.
- [ ] Dashboard publik **tidak pernah** menampilkan nama toko atau data pribadi.
- [ ] Dashboard admin juga menampilkan rata-rata pre-test vs post-test, distribusi N-gain, skor SUS, akurasi simulasi ulasan, dan jumlah laporan yang menunggu moderasi.
- [ ] Filter rentang tanggal tersedia (default 6 bulan terakhir).
- [ ] Data seed ditandai `is_seed` dan bisa disembunyikan lewat filter "hanya data asli".

### F5 — Simulasi Ulasan Palsu

**User stories**

- **US-5.1** Sebagai pengguna, saya ingin berlatih menebak ulasan asli dan palsu, lalu langsung tahu alasannya.

**Acceptance criteria**

- [ ] Bank berisi minimal 30 ulasan sintetis dengan nama toko dan produk fiktif.
- [ ] Satu sesi berisi 10 ulasan acak, dan pengguna memilih "Asli" atau "Palsu".
- [ ] Setelah menjawab, sistem menampilkan jawaban benar, penjelasan, dan red flag yang disorot.
- [ ] Di akhir sesi tampil skor dan rekomendasi modul untuk red flag yang paling sering terlewat.
- [ ] Tidak ada fitur yang menghasilkan atau mengekspor ulasan.

### F6 — Generator Surat Komplain

**User stories**

- **US-6.1** Sebagai konsumen yang dirugikan, saya ingin membuat surat komplain yang rapi tanpa harus menulisnya dari nol.

**Acceptance criteria**

- [ ] Form bertahap dengan 4 langkah: tujuan surat (penjual, platform, atau lembaga penyelesaian sengketa), detail transaksi, jenis masalah dan tuntutan, identitas dan bukti.
- [ ] Pratinjau surat diperbarui setiap kali isi form berubah.
- [ ] Surat dapat disalin ke clipboard dan diunduh sebagai PDF.
- [ ] Template merujuk pasal UU No. 8 Tahun 1999 yang relevan. Rujukan pasal diverifikasi tim bersama dosen.
- [ ] Data surat **tidak disimpan** di server kecuali pengguna login memilih "Simpan draf".
- [ ] Setiap surat memuat disclaimer bahwa surat ini bukan nasihat hukum.

### F7 — Laporan Komunitas

**User stories**

- **US-7.1** Sebagai pengguna, saya ingin melaporkan modus penipuan yang saya alami agar orang lain waspada.
- **US-7.2** Sebagai admin, saya ingin memoderasi laporan sebelum datanya masuk dashboard.

**Acceptance criteria**

- [ ] Form berisi platform, kategori produk, modus (dari daftar), kronologi (maksimal 1.000 karakter), perkiraan kerugian (opsional), dan nama toko (opsional).
- [ ] Laporan baru berstatus `pending`. Admin dapat mengubahnya menjadi `approved` atau `rejected` disertai catatan.
- [ ] Hanya laporan `approved` yang dihitung di dashboard.
- [ ] Nama toko hanya terlihat oleh admin.
- [ ] Pengiriman laporan dibatasi maksimal 5 per hari per pengguna.

## 7. Spesifikasi Risk Scorer

### 7.1 Rumus

```
Skor = Σ (wᵢ × sᵢ)     dengan Σ wᵢ = 1 dan 0 ≤ sᵢ ≤ 100
```

`wᵢ` adalah bobot indikator ke-i, dan `sᵢ` adalah nilai risiko dari jawaban yang dipilih.

### 7.2 Indikator dan bobot awal

Bobot di tabel ini hanyalah **contoh awal**. Bobot final ditentukan dengan AHP (Bagian 7.5).

| Kode | Indikator | Bobot awal | Pilihan jawaban → nilai risiko |
| --- | --- | --- | --- |
| I1 | Usia akun/toko | 0,15 | ≥ 2 tahun → 0 · 1–2 tahun → 20 · 3–12 bulan → 50 · < 3 bulan → 80 · tidak bisa dicek → 60 |
| I2 | Kejelasan kontak & alamat | 0,15 | Lengkap & terverifikasi → 0 · Sebagian → 40 · Hanya nomor WhatsApp / tidak ada → 80 |
| I3 | Pola ulasan | 0,20 | Bervariasi & ada foto asli → 0 · Sedikit ulasan → 40 · Tidak ada ulasan → 60 · Banyak ulasan singkat seragam dalam waktu berdekatan → 80 |
| I4 | Metode pembayaran | 0,25 | Sistem resmi platform/rekber → 0 · COD → 20 · E-wallet/transfer ke akun atas nama toko di luar sistem → 60 · Transfer ke rekening pribadi → 100 |
| I5 | Kewajaran harga | 0,15 | Wajar → 0 · Sedikit di bawah pasar (≤ 20%) → 30 · Cukup jauh di bawah pasar (21–40%) → 60 · Jauh di bawah pasar (> 40%) → 90 |
| I6 | Ajakan transaksi di luar platform | 0,10 | Tidak ada → 0 · Ada → 100 |

I1–I4 diambil langsung dari judul proyek. I5 dan I6 ditambahkan karena keduanya modus umum penipuan online.

### 7.3 Kategori risiko

| Skor | Kategori | Pesan |
| --- | --- | --- |
| 0–30 | Rendah | Relatif aman. Tetap gunakan pembayaran resmi platform. |
| 31–60 | Sedang | Waspada. Cek ulang ulasan dan identitas toko sebelum membayar. |
| 61–100 | Tinggi | Sebaiknya jangan bertransaksi. Ada beberapa tanda bahaya. |

### 7.4 Aturan red flag (override)

Dua jawaban dianggap red flag: I4 = "Transfer ke rekening pribadi" dan I6 = "Ada". Aturannya (diperbarui 28 November 2026):

| Red flag yang muncul | Kategori minimal |
| --- | --- |
| Salah satu (I4 **atau** I6) | **Sedang** |
| Keduanya (I4 **dan** I6) | **Tinggi** |

Kategori hanya pernah dinaikkan, tidak pernah diturunkan. Jika aturan ini benar-benar menaikkan kategori dari hasil skornya, hasil diberi penanda `is_overridden = true` beserta alasannya.

Alasan aturan batas bawah: dengan bobot awal, toko yang hanya meminta transfer ke rekening pribadi mendapat skor 25 (Rendah). Untuk alat keamanan konsumen, hasil itu terlalu longgar, dan aturan ini tetap berlaku berapa pun bobot hasil AHP nanti.

### 7.5 Penentuan bobot final (AHP) dan validasi

1. 3–5 pakar mengisi kuesioner perbandingan berpasangan (skala Saaty 1–9, 15 pasang).
2. Jawaban digabung dengan rata-rata geometrik, lalu bobot dihitung dari eigenvector.
3. Bobot diterima hanya jika Consistency Ratio < 0,10 (RI untuk n = 6 adalah 1,24).
4. Validasi dengan 40 kasus berlabel (20 bermasalah, 20 terpercaya): laporkan confusion matrix, akurasi, presisi, dan recall.

## 8. Kebutuhan Non-Fungsional

| Kategori | Kebutuhan |
| --- | --- |
| Usability | UI responsif dari lebar 360 px (ponsel) sampai desktop. Bahasa sederhana. Formulir maksimal 1 layar per langkah. |
| Performa | Respons API di lokal < 500 ms untuk endpoint biasa dan < 1.500 ms untuk agregasi dashboard dan pembuatan PDF. |
| Keamanan | Autentikasi token (Laravel Sanctum), password di-hash, validasi semua input di server, otorisasi per peran, rate limiting pada login dan laporan, dan proteksi dari SQL injection lewat Eloquent. |
| Privasi (UU PDP No. 27/2022) | Data dikumpulkan seminimal mungkin. Ada informed consent dan halaman kebijakan privasi. Nama toko dan data surat tidak dipublikasikan. Ekspor penelitian memakai `user_id`, bukan nama atau email. |
| Aksesibilitas | Kontras warna memadai, semua kontrol bisa dipakai dengan keyboard, dan grafik punya label teks. |
| Maintainability | Logika bisnis ada di Service class. Bobot dan konten disimpan di database. Ada unit test untuk scorer dan N-gain. Kode dikelola dengan Git. |
| Portabilitas | Aplikasi bisa dijalankan di laptop anggota mana pun lewat panduan instalasi di README, dengan migration dan seeder. |

## 9. Alur Pengguna Utama

**Alur A: Cek toko (tanpa login)**

1. Pengunjung membuka beranda dan memilih **Cek Toko**.
2. Pengunjung memilih platform dan kategori produk, lalu menjawab 6 pertanyaan.
3. Sistem menampilkan skor, kategori, alasan, saran, dan tautan modul.
4. Opsional: pengunjung lanjut membuat surat komplain jika sudah dirugikan.

**Alur B: Peserta evaluasi**

1. Registrasi (dengan persetujuan riset), lalu login.
2. Mengerjakan pre-test.
3. Membaca minimal 3 modul, menyelesaikan 1 sesi simulasi ulasan, dan melakukan 1 penilaian toko.
4. Mengerjakan post-test dan melihat perbandingan skor.
5. Mengisi kuesioner SUS.

**Alur C: Admin**

1. Login sebagai admin dan membuka dashboard admin.
2. Memoderasi laporan yang berstatus `pending`.
3. Memperbarui bobot indikator setelah perhitungan AHP.
4. Mengekspor hasil evaluasi ke CSV.

## 10. Rencana Evaluasi

| Aspek | Metode |
| --- | --- |
| Desain | One-group pretest–posttest, minimal 30 peserta. Kelompok kontrol opsional sebagai penguat. |
| Instrumen | 18 soal studi kasus: mengenali toko berisiko (5), mengenali ulasan palsu (5), hak konsumen (4), langkah komplain (4). |
| Uji instrumen | Validitas isi oleh ahli. Uji coba ke 15–20 orang di luar sampel. Validitas butir dengan point-biserial dan reliabilitas dengan KR-20 (target ≥ 0,70). |
| Analisis | Shapiro–Wilk, lalu paired t-test (data normal) atau Wilcoxon (tidak normal). N-gain Hake: ≥ 0,7 tinggi, 0,3–0,7 sedang, < 0,3 rendah. |
| Usability | SUS 10 butir, skor 0–100, target ≥ 68. |
| Fungsional | Black-box testing per user story, ditambah unit test untuk `RiskScoringService` dan `TestScoringService`. |

## 11. Asumsi, Dependensi, dan Risiko

**Asumsi**

- Durasi pengerjaan sekitar 14 minggu dengan 4 anggota tim. Sesuaikan jika berbeda.
- Peserta evaluasi bisa direkrut dari lingkungan kampus.
- Pakar untuk AHP bersedia mengisi kuesioner pada minggu ke-3 sampai ke-4.

**Dependensi**

- Bobot final risk scorer bergantung pada hasil AHP.
- Instrumen tes harus lolos uji validitas sebelum evaluasi dimulai.

**Risiko**

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Nama toko di laporan dianggap tuduhan (pencemaran nama baik) | Tinggi | Nama toko hanya terlihat admin, dashboard menampilkan agregat, laporan dimoderasi, disclaimer di setiap hasil. |
| Kebocoran data pribadi | Tinggi | Minimisasi data, hashing, consent, dan surat tidak disimpan secara default. |
| Bobot scorer dipertanyakan penguji | Sedang | AHP dengan CR < 0,10, ditambah validasi 40 kasus. |
| Fitur tidak selesai tepat waktu | Sedang | Prioritas MoSCoW. F5–F7 boleh dipangkas. |
| Peserta evaluasi < 30 | Sedang | Mulai rekrut sejak minggu ke-8 dan siapkan cadangan. |
| Dashboard kosong karena data sedikit | Rendah | Seeder bertanda `is_seed` dan label "data contoh". |

## 12. Milestone

| Minggu | Fase | Keluaran |
| --- | --- | --- |
| 1–2 | Analisis & empati | Wawancara 5–8 calon pengguna, persona final, PRD final |
| 3–4 | Perancangan | Tech stack, ERD, dokumen API, wireframe, kuesioner AHP |
| 5–7 | Sprint 1 | F0–F4 berjalan end-to-end |
| 8–10 | Sprint 2 | F5–F7, penyempurnaan UI, unit test |
| 11–12 | Pengujian & evaluasi | Black-box testing, validasi scorer, pre/post-test, SUS |
| 13–14 | Laporan & sidang | Analisis data, laporan akhir, demo |

**Gate penting**

- Akhir minggu 4: rancangan disetujui dosen.
- Akhir minggu 7: MVP inti berjalan.
- Akhir minggu 10: feature freeze.
- Akhir minggu 12: data evaluasi lengkap.

## 13. Pertanyaan Terbuka

- [ ] Siapa 3–5 pakar untuk kuesioner AHP?
- [ ] Apakah evaluasi memakai kelompok kontrol?
- [ ] Berapa durasi capstone dan jumlah anggota yang sebenarnya?
- [ ] Apakah ada template laporan atau PRD khusus dari dosen?

## 14. Glosarium

| Istilah | Arti |
| --- | --- |
| AHP | Analytic Hierarchy Process, metode penentuan bobot lewat perbandingan berpasangan |
| CR | Consistency Ratio, ukuran konsistensi jawaban AHP |
| MoSCoW | Metode prioritas: Must, Should, Could, Won't |
| N-gain | Normalized gain, ukuran peningkatan skor relatif terhadap ruang peningkatan yang tersisa |
| Rekber | Rekening bersama, sistem pembayaran yang ditahan pihak ketiga sampai barang diterima |
| SUS | System Usability Scale, kuesioner 10 butir untuk mengukur kemudahan penggunaan |
| Red flag | Tanda bahaya yang mengindikasikan risiko penipuan |
