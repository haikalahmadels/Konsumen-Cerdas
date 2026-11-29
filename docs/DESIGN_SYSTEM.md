# Design System
# KonsumenCerdas · Gaya "Teduh"

| Atribut | Keterangan |
| --- | --- |
| Versi dokumen | 1.0 (draf) |
| Tanggal | 28 November 2026 |
| Platform | Aplikasi web responsif (Vue 3 + Tailwind CSS 4), bukan aplikasi mobile native |
| Tema | Terang dan gelap |
| Dokumen terkait | `PRD.md`, `TECH_STACK.md`, `ERD.md`, `API.md` |

---

## 1. Tujuan dan Rasa yang Dituju

Pengguna utama adalah mahasiswa seperti Rina, yang membuka KonsumenCerdas tepat **sebelum membayar**, sering kali dalam keadaan ragu. Tampilan harus membuat dia merasa:

1. **Aman dan percaya.** Seperti apoteker yang ramah: tenang, jelas, dan tidak menggurui.
2. **Tidak ditakut-takuti.** Kabar buruk ("Risiko Tinggi") disampaikan dengan tenang dan selalu disertai langkah berikutnya.
3. **Senang.** Ada gerak kecil, maskot, dan apresiasi yang membuat belajar terasa ringan.

### 1.1 Prinsip desain

| Prinsip | Artinya di layar |
| --- | --- |
| Tenang lebih dulu | Tidak ada warna merah, getar, kedip, atau suara. Risiko tertinggi memakai oranye hangat. |
| Selalu ada jalan keluar | Setiap hasil, error, dan halaman kosong punya satu tombol tindakan utama. |
| Seimbang, bukan menghakimi | Hasil Cek Toko menampilkan tanda bahaya **dan** hal yang sudah baik. |
| Apresiasi kebiasaan baik | Puji tindakannya ("Untung kamu cek dulu"), bukan menyalahkan pengguna. |
| Gerak punya makna | Animasi menjelaskan perubahan (skor terisi, item masuk), bukan hiasan. |
| Jujur dan rendah hati | Disclaimer selalu terlihat. Bahasa "indikasi", bukan "vonis". |

### 1.2 Anti-tujuan (dianggap gagal walau berfungsi)

- Pengguna panik atau merasa bodoh saat melihat hasil.
- Tampilan terasa seperti game yang meremehkan topik penipuan.
- Animasi memperlambat orang yang sedang buru-buru, atau mengganggu saat mengerjakan tes.
- Teks sulit dibaca di ponsel atau di mode gelap.

---

## 2. Warna

Semua warna didefinisikan sebagai **token semantik** (CSS custom property). Komponen tidak boleh memakai kode hex langsung, sehingga mode gelap cukup mengganti nilai token.

### 2.1 Token tema terang dan gelap

| Token | Terang | Gelap | Dipakai untuk |
| --- | --- | --- | --- |
| `--bg` | `#F2F8F6` | `#0F1E1C` | Latar halaman |
| `--surface` | `#FFFFFF` | `#16302C` | Kartu, panel, form |
| `--surface-muted` | `#E4F2EE` | `#1D3B36` | Kartu rekomendasi modul, latar input |
| `--border` | `#DCEBE7` | `#2A4A44` | Garis pemisah, trek gauge |
| `--text` | `#163B36` | `#E3F1EE` | Teks utama |
| `--text-muted` | `#4A6662` | `#9DB8B3` | Teks sekunder, keterangan |
| `--primary` | `#1F7A6C` | `#5CC4B0` | Tombol utama, tautan, menu aktif |
| `--on-primary` | `#FFFFFF` | `#0F1E1C` | Teks di atas tombol utama |
| `--primary-soft` | `#8FC9BC` | `#3E8F80` | Badan Kiko, aksen dekoratif |
| `--accent` | `#F2A65A` | `#F4A672` | Paruh Kiko, sorotan kecil |
| `--focus` | `#1F7A6C` | `#5CC4B0` | Cincin fokus keyboard |

### 2.2 Warna tingkat risiko

| Tingkat | Token | Teks (terang) | Latar badge (terang) | Teks (gelap) | Grafik/gauge |
| --- | --- | --- | --- | --- | --- |
| Rendah | `--risk-low` | `#24693F` | `#E2F3E9` | `#7FD39F` | `#4FB37A` |
| Sedang | `--risk-mid` | `#8A5A00` | `#FFF3CF` | `#F2CD6B` | `#E8B93A` |
| Tinggi | `--risk-high` | `#A4501A` | `#FFE9D6` | `#F4A672` | `#E98B4A` |

Di mode gelap, latar badge memakai `--surface-muted` dan teksnya memakai kolom "Teks (gelap)". Bentuk grafik/gauge di mode gelap juga memakai kolom "Teks (gelap)".

**Arti skor** (dari PRD bagian 7.3): makin tinggi skor, makin tinggi risikonya. 0–30 Rendah, di atas 30 sampai 60 Sedang, di atas 60 Tinggi. Busur gauge terisi dari kiri ke kanan sebesar skor, dan warnanya mengikuti **kategori akhir**, bukan posisi skor. Contoh skor 35 di mockup berkategori Tinggi karena aturan override (`is_overridden`).

### 2.2a Warna error

Error form, `Toast` error, dan halaman error **tidak** memakai warna risiko, supaya salah ketik tidak terlihat seperti peringatan penipuan.

| Token | Terang | Gelap |
| --- | --- | --- |
| `--error` | `#8E3B6B` (kontras 7,03 di atas putih) | `#E9A3C9` (kontras 7,06 di atas `#16302C`) |

Error selalu disertai ikon dan teks penjelasan.

**Aturan:** warna risiko tidak pernah berdiri sendiri. Selalu ada label teks ("Risiko Tinggi") dan ikon, supaya tetap terbaca oleh pengguna buta warna.

### 2.3 Kontras yang sudah diperiksa (WCAG AA, teks normal ≥ 4,5)

| Pasangan | Rasio |
| --- | --- |
| Putih di atas `#1F7A6C` (tombol utama) | 5,17 |
| `#1F7A6C` di atas `#F2F8F6` (tautan) | 4,81 |
| `#4A6662` di atas `#F2F8F6` (teks sekunder) | 5,80 |
| `#24693F` di atas `#E2F3E9` (badge Rendah) | 5,76 |
| `#8A5A00` di atas `#FFF3CF` (badge Sedang) | 5,35 |
| `#A4501A` di atas `#FFE9D6` (badge Tinggi) | 4,78 |
| `#0F1E1C` di atas `#5CC4B0` (tombol utama, gelap) | 8,16 |
| `#9DB8B3` di atas `#16302C` (teks sekunder, gelap) | 6,66 |
| `#7FD39F` / `#F2CD6B` / `#F4A672` di atas `#16302C` (risiko, gelap) | 7,85 / 9,19 / 7,06 |
| `#7FD39F` / `#F4A672` di atas `#1D3B36` (badge, gelap) | 6,77 / 6,09 |

Warna kolom "Grafik/gauge" hanya dipakai untuk bentuk (busur, batang), **bukan** untuk teks.

### 2.4 Warna grafik dashboard (Chart.js)

Diperbarui 29 November 2026 (F4). Palet lama (`--primary`, `#E8B93A`, `#6C8EBF`, `#B07CC6`, `#8FC9BC`) **gagal** validator dataviz: terlalu terang atau terlalu pucat, dan pasangan ungu–biru hanya ΔE 2,4 untuk buta warna protan. Palet penggantinya diambil dari palet acuan dataviz dan divalidasi terhadap permukaan kita sendiri:

| Slot | Terang (permukaan `#FFFFFF`) | Gelap (permukaan `#16302C`) | Dipakai untuk |
| --- | --- | --- | --- |
| 1 | `#257de0` | `#338ced` | Seri tunggal (batang, garis), seri pertama |
| 2 | `#f47230` | `#e76624` | Seri kedua (mis. penilaian vs laporan, pre vs post) |

Hasil `validate_palette.js`: kedua tema **ALL CHECKS PASS** (CVD ΔE ≥ 26, normal ΔE ≥ 33). Di tema terang, slot 2 hanya 2,88:1 terhadap permukaan, jadi setiap grafik **wajib** punya label teks atau tampilan tabel. Komponen `ChartPanel` selalu menyediakan tabel.

Aturan:

- Satu seri memakai satu warna (slot 1). Warna mengikuti entitas, bukan peringkat.
- Seri ketiga atau lebih: jalankan validator dulu sebelum menambah slot.
- Tingkat risiko (Rendah/Sedang/Tinggi) tidak diwarnai di grafik. Ketiga warna risiko gagal cek pembedaan kategorikal, jadi distribusi risiko ditampilkan sebagai batang berlabel `RiskBadge` (ikon + teks), dengan persentase dan jumlah sebagai teks.
- Garis grid memakai `--border`, label sumbu memakai `--text-muted`, dan tooltip memakai `--surface`/`--text`. Grafik dirender ulang saat tema berganti.
- Satu sumbu per grafik. Tidak memakai donut atau pie (risiko aksesibilitas tinggi).

---

## 3. Tipografi

**Font:** Plus Jakarta Sans (Google Fonts), bobot 400, 600, 700, 800. Cadangan: `system-ui, sans-serif`. Font dipasang lokal lewat paket `@fontsource/plus-jakarta-sans` agar tetap tampil tanpa internet saat demo.

| Token | Ponsel | Desktop | Bobot | Dipakai untuk |
| --- | --- | --- | --- | --- |
| `display` | 28/34 | 40/48 | 800 | Judul hero beranda |
| `h1` | 24/30 | 32/40 | 800 | Judul halaman |
| `h2` | 20/28 | 24/32 | 700 | Judul bagian |
| `h3` | 17/24 | 18/26 | 700 | Judul kartu |
| `body` | 15/24 | 16/26 | 400 | Teks utama, isi modul |
| `small` | 13/20 | 14/20 | 400–600 | Keterangan, label form |
| `caption` | 12/16 | 12/16 | 600 | Badge, disclaimer |
| `score` | 32 | 40 | 800 | Angka skor di gauge |

Format: ukuran/tinggi baris dalam px. Panjang baris isi modul maksimal ±70 karakter (`max-width: 68ch`).

---

## 4. Ruang, Bentuk, dan Bayangan

| Kategori | Token |
| --- | --- |
| Jarak (kelipatan 4) | `4, 8, 12, 16, 20, 24, 32, 40, 48, 64` px |
| Gutter samping | Ponsel 16 px, tablet 24 px, desktop 32 px |
| Lebar konten maksimal | 1120 px; isi modul 720 px |
| Radius | `sm` 8 px (input kecil), `md` 14 px (tombol, kartu kecil), `lg` 20 px (panel), `full` (badge, pill) |
| Bayangan | `card`: `0 2px 8px rgb(22 59 54 / .06)`; `raised`: `0 8px 24px rgb(22 59 54 / .10)` |

Di mode gelap bayangan hampir tidak terlihat. Pemisahan diganti dengan `--surface` yang lebih terang dari `--bg` dan `border` 1 px `--border`.

---

## 5. Responsivitas

Mengikuti breakpoint bawaan Tailwind, dengan pendekatan **mobile-first**. Lebar minimum yang didukung: 360 px.

| Breakpoint | Lebar | Tata letak |
| --- | --- | --- |
| dasar | < 640 px | Satu kolom. Navigasi bawah (5 ikon: Beranda, Cek Toko, Edukasi, Simulasi, Akun). Tombol utama selebar layar. |
| `sm` | ≥ 640 px | Satu kolom, kartu modul dua per baris. |
| `md` | ≥ 768 px | Navigasi pindah ke atas. Kartu modul tiga per baris. |
| `lg` | ≥ 1024 px | Halaman hasil dua kolom: kiri skor + Kiko, kanan alasan + tindakan. Dashboard grid 12 kolom. |

- Target sentuh minimal 44 × 44 px.
- Form bertahap menampilkan satu langkah per layar di ponsel (sesuai PRD bagian 8).
- Tidak ada scroll horizontal di halaman mana pun. Tabel admin dibungkus kontainer yang bisa digulir sendiri.

---

## 6. Komponen

Nama komponen Vue memakai `PascalCase` (konvensi TECH_STACK). Semua komponen dasar berada di `frontend/src/components/`.

| Komponen | Varian / status | Catatan |
| --- | --- | --- |
| `BaseButton` | `primary`, `secondary` (garis), `ghost`; ukuran `md`, `lg`; status `loading`, `disabled` | Saat `loading`, teks diganti spinner kecil dan lebar tombol tidak berubah. |
| `BaseCard` | `default`, `muted`, `interactive` (bisa diklik) | `interactive` naik 2 px saat hover. |
| `RiskBadge` | `rendah`, `sedang`, `tinggi` | Ikon + teks, warna dari 2.2. |
| `RiskGauge` | Setengah lingkaran, skor 0–100 | Busur memakai warna grafik tingkat risiko. Ada `aria-label` "Skor risiko 35 dari 100, kategori Tinggi". |
| `ReasonItem` | `warning` (tanda bahaya), `positive` (yang sudah baik) | Dipakai di hasil Cek Toko dan simulasi. |
| `OptionCard` | Pilihan jawaban kuesioner/tes/simulasi; `selected`, `correct`, `incorrect` | Seluruh kartu bisa diklik dan dipakai dengan keyboard (radio group). |
| `StepProgress` | Form bertahap Cek Toko dan surat komplain | Menampilkan "Langkah 2 dari 4". |
| `ModuleCard` | `default`, `completed` | Kategori, waktu baca, centang jika selesai. |
| `StatCard` | Angka ringkasan dashboard | Angka berhitung naik saat terlihat. |
| `EmptyState` | Kosong, error, 404 | Boleh memakai Kiko (lihat Bagian 8). |
| `Toast` | `success`, `info`, `error` | Muncul di bawah (ponsel) atau kanan atas (desktop), hilang setelah 4 detik, bisa ditutup. |
| `Skeleton` | Baris, kartu, grafik | Pengganti spinner saat data dimuat. |
| `Disclaimer` | — | Teks `caption`, warna `--text-muted`, selalu terlihat tanpa harus scroll di halaman hasil. |
| `SeedDataBadge` | — | "Sebagian data adalah data contoh" di dashboard jika `contains_seed_data = true`. |
| `ThemeToggle` | Terang, gelap, ikuti sistem | Lihat Bagian 9. |
| `KikoMascot` | Prop `mood` (lihat Bagian 8) | Satu komponen SVG inline. |

### 6.1 Contoh penerapan: halaman hasil Cek Toko

Urutan dari atas ke bawah (ponsel), atau kiri lalu kanan (desktop `lg`):

1. Kiko + kalimat sesuai tingkat risiko.
2. `RiskGauge` + `RiskBadge`. Jika `is_overridden`, tampilkan satu baris: "Kategori dinaikkan karena ada 2 tanda bahaya sekaligus."
3. `Disclaimer`, langsung di bawah badge, supaya terbaca tanpa scroll di layar 360 px (tidak sticky).
4. Judul "Kenapa hasilnya begini?" lalu `ReasonItem` warning (indikator bernilai ≥ 50, sesuai PRD), kemudian `ReasonItem` positive (indikator bernilai 0). Indikator bernilai 1–49 tidak ditampilkan di daftar ini; rinciannya ada di bagian lipat "Lihat semua jawaban".
5. Kartu modul rekomendasi.
6. Tombol utama sesuai tingkat risiko (Rendah: "Lihat tips belanja aman", Sedang: "Cek ulang identitas toko", Tinggi: "Pelajari cara bayar aman"), tombol sekunder "Simpan hasil" atau "Sudah terlanjur bayar?" (ke surat komplain).

### 6.2 Navigasi per peran

| Peran | Ponsel (navigasi bawah) | Desktop (navigasi atas) |
| --- | --- | --- |
| Pengunjung | Beranda, Cek Toko, Edukasi, Simulasi, **Masuk** | Menu yang sama + tombol "Masuk" |
| Pengguna | Beranda, Cek Toko, Edukasi, Simulasi, **Akun** (riwayat, tes, laporan, draf surat, tema, keluar) | Menu + menu Akun |
| Admin | Memakai `AdminLayout` terpisah: sidebar di desktop, menu laci di ponsel. Tanpa Kiko. | |

Cek Toko, Edukasi, Simulasi, Surat Komplain, dan Statistik bisa dipakai tanpa login (PRD bagian 4.3). Untuk pengunjung, `ThemeToggle` ada di footer (ponsel) dan navigasi atas (desktop). Surat Komplain dan Statistik dibuka dari beranda dan footer di ponsel.

---

## 7. Gerak, Micro-interaction, dan Scroll Effect

### 7.1 Aturan dasar

| Aturan | Nilai |
| --- | --- |
| Durasi | Mikro 150 ms; transisi komponen 250 ms; masuk halaman/bagian 400 ms. Pengecualian: pengisian `RiskGauge` 1.400 ms. |
| Easing | Masuk: `cubic-bezier(.2,.8,.2,1)`. Keluar: `ease-in`, 150 ms. |
| Properti | Hanya `transform` dan `opacity` (ringan untuk ponsel). |
| Larangan | Getar, kedip, efek suara, animasi berulang tanpa henti di dekat teks yang sedang dibaca. |
| Reduced motion | Jika `prefers-reduced-motion: reduce`, semua animasi dan transisi dimatikan, elemen langsung tampil di keadaan akhir, dan Kiko diam. |

### 7.2 Micro-interaction

| Elemen | Perilaku |
| --- | --- |
| Tombol | Hover: sedikit lebih terang. Tekan: `scale(.96)`. |
| `OptionCard` | Dipilih: garis `--primary`, centang muncul dengan skala 0 → 1. |
| `StepProgress` | Batang bergeser halus saat pindah langkah; langkah baru masuk dari kanan. |
| Tandai modul selesai | Tombol berubah menjadi centang, dengan konfeti kecil hijau-mint (±12 partikel, 600 ms). Tanpa konfeti jika reduced motion. |
| Salin surat | Teks tombol menjadi "Tersalin ✓" selama 2 detik. |
| Jawaban simulasi | Benar: kartu berkilau lembut `--risk-low`. Salah: kartu diberi garis `--risk-high` tanpa getar, lalu penjelasan terbuka. |
| Skor Cek Toko | Busur gauge terisi dan angka berhitung dari 0 ke skor, lalu alasan muncul satu per satu (jeda 200 ms). |
| Pemuatan | `Skeleton` berdenyut pelan (opacity .6 ↔ 1, 1.200 ms). |

### 7.3 Scroll effect

| Efek | Di mana | Perilaku |
| --- | --- | --- |
| Reveal | Bagian dan kartu di beranda, daftar modul, dashboard | Masuk dari `translateY(16px)` + `opacity 0`, 400 ms, **sekali saja** per elemen. Kartu dalam satu grup berjeda 60 ms. |
| Count-up | `StatCard` di dashboard | Angka naik dari 0 dalam 800 ms saat kartu terlihat. |
| Header ringkas | Navigasi atas | Setelah scroll > 16 px: tinggi mengecil dan muncul bayangan tipis. |
| Parallax ringan | Hero beranda saja | Ilustrasi latar dan Kiko bergerak maksimal 24 px. Mati di layar < 768 px dan saat reduced motion. |
| Progres baca | Halaman isi modul | Garis tipis `--primary` di atas layar menunjukkan posisi baca. |

**Implementasi:** satu directive Vue `v-reveal` berbasis `IntersectionObserver`, dan satu composable `useCountUp`. Tidak perlu library animasi tambahan.

---

## 8. Maskot: Kiko

Kiko adalah burung hantu (lambang bijak dan waspada) berwarna `--primary-soft` dengan paruh `--accent`. Kiko berbicara dengan kalimat orang pertama, singkat, ramah, dan memakai "kamu".

### 8.1 Kapan Kiko muncul

Kiko **hanya** muncul di 8 momen penting berikut. Di halaman lain (isi modul, form surat, dashboard, admin) hanya logo yang tampil.

| # | Momen | `mood` | Gerak | Contoh kalimat |
| --- | --- | --- | --- | --- |
| 1 | Hero beranda | `greet` | Melambai sekali, lalu bergoyang pelan | "Halo! Mau cek toko sebelum bayar?" |
| 2 | Hasil Rendah | `happy` | Lompat kecil sekali, mata tersenyum | "Kelihatannya aman. Tetap bayar lewat sistem resmi, ya." |
| 3 | Hasil Sedang | `thinking` | Kepala miring | "Hmm, ada yang perlu dicek ulang." |
| 4 | Hasil Tinggi | `caution` | Alis serius tapi tenang, sayap "menahan", tidak melompat | "Tahan dulu, ya. Kita cek bareng." |
| 5 | Pembuka dan penutup tes | `ready` | Memegang kertas | "Santai, ini bukan ujian. Jawab sesuai yang kamu tahu." |
| 6 | Hasil post-test | `proud` (skor naik) / `encourage` (skor tetap atau turun) | `proud`: lompat + kilau. `encourage`: anggukan | "Skormu naik 28 poin!" / "Terima kasih sudah ikut. Yuk ulas lagi modulnya." |
| 7 | Ringkasan akhir simulasi | `happy` | Bergoyang senang | "7 dari 10! Yang sering terlewat: ulasan di waktu berdekatan." |
| 8 | Kosong / error / 404 | `confused` | Kepala miring, mata silang | "Ups, halamannya tersesat. Yuk kembali ke beranda." |

### 8.2 Aturan Kiko

- Kiko **tidak pernah** muncul saat pengguna sedang mengerjakan soal tes, supaya tidak mengganggu dan tidak memengaruhi hasil penelitian.
- Paling banyak satu Kiko per layar.
- Ukuran: 56 px (ponsel, di samping teks), 84–120 px (desktop, hero, dan empty state).
- Gerak berulang (kedip setiap ±4 detik, goyang pelan) berhenti setelah 10 detik dan saat reduced motion.
- Kiko adalah ilustrasi dekoratif: `aria-hidden="true"`. Kalimat Kiko ditulis sebagai teks biasa agar terbaca pembaca layar.
- Kiko tetap sama di mode gelap; hanya warna badannya memakai token `--primary-soft` versi gelap.
- File: `frontend/src/components/KikoMascot.vue`, berupa SVG inline dengan bagian (mata, alis, sayap) yang berubah menurut `mood`. Bentuk dasar mengikuti mockup yang disetujui.

---

## 9. Mode Gelap

| Aturan | Keterangan |
| --- | --- |
| Pilihan | Tiga pilihan di `ThemeToggle`: Terang, Gelap, Ikuti sistem (default). |
| Penyimpanan | Pilihan disimpan di `localStorage` dengan kunci `kc-theme`. Akses dibungkus `try/catch`; jika gagal, ikuti sistem. |
| Penerapan | Class `dark` dipasang di `<html>`. Tailwind 4 memakai `@custom-variant dark (&:where(.dark, .dark *));`. |
| Tanpa kedip | Skrip kecil di `index.html` (sebelum app dimuat) membaca `kc-theme` dan memasang class `dark`, agar halaman tidak sempat tampil putih. |
| Gambar dan grafik | Grafik dirender ulang dengan warna tema baru. Ilustrasi memakai token, bukan warna tetap. |
| PDF surat komplain | Selalu tema terang (dicetak di kertas). |
| Lokasi toggle | Menu Akun (ponsel) dan ikon di navigasi atas (desktop). |

---

## 10. Aksesibilitas

- Kontras teks minimal 4,5:1 di kedua tema (Bagian 2.3).
- Semua kontrol bisa dipakai dengan keyboard. Cincin fokus: `outline: 2px solid var(--focus); outline-offset: 2px`, hanya pada `:focus-visible`.
- Pilihan jawaban memakai pola radio group (panah atas/bawah untuk berpindah).
- Grafik punya ringkasan teks atau tabel tersembunyi (`sr-only`) berisi angka yang sama.
- Pesan error form muncul di bawah field, dihubungkan dengan `aria-describedby`, dan tidak hanya mengandalkan warna.
- Skor dan hasil diumumkan lewat `aria-live="polite"` setelah animasi selesai.
- Bahasa halaman `lang="id"`.

---

## 11. Gaya Bahasa UI

| Aturan | Contoh |
| --- | --- |
| Sapa pengguna dengan "kamu", Kiko memakai "aku" | "Untung kamu cek dulu." |
| Kalimat pendek, satu ide | "Tahan dulu, ya." |
| Tombol berupa kata kerja yang spesifik | "Pelajari cara bayar aman", bukan "Lanjut" |
| Error menjelaskan apa yang terjadi dan apa yang bisa dilakukan | "Koneksi terputus. Coba lagi dalam beberapa detik." |
| Hindari kata yang menakutkan atau menuduh | "Tanda bahaya", bukan "Penipu!" |
| Disclaimer selalu sama persis dengan PRD | "Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan." |

---

## 12. Implementasi di Kode

| Bagian | Lokasi |
| --- | --- |
| Token warna, font, radius, bayangan | `frontend/src/assets/main.css`, di blok `@theme` Tailwind 4 + `:root` dan `.dark` untuk nilai tema |
| Komponen dasar | `frontend/src/components/` (Bagian 6) |
| Directive scroll reveal | `frontend/src/directives/reveal.js` |
| Composable | `frontend/src/composables/useCountUp.js`, `useTheme.js` |
| Maskot | `frontend/src/components/KikoMascot.vue` |
| Referensi mockup yang disetujui | Gaya A · Teduh: `.superpowers/brainstorm/182-1795813238/content/a-e-desktop.html` (baris A, desktop + ponsel) dan `kiko-momen.html` (8 ekspresi Kiko). Buka langsung di browser. |

Contoh token:

```css
@import "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));

:root {
  --bg: #F2F8F6; --surface: #FFFFFF; --text: #163B36; --text-muted: #4A6662;
  --primary: #1F7A6C; --on-primary: #FFFFFF; --border: #DCEBE7;
}
.dark {
  --bg: #0F1E1C; --surface: #16302C; --text: #E3F1EE; --text-muted: #9DB8B3;
  --primary: #5CC4B0; --on-primary: #0F1E1C; --border: #2A4A44;
}
@theme inline {
  --font-sans: "Plus Jakarta Sans", system-ui, sans-serif;
  --color-bg: var(--bg); --color-surface: var(--surface); --color-text: var(--text);
  --color-primary: var(--primary); --color-on-primary: var(--on-primary);
}
```

Dengan ini kelas seperti `bg-surface text-text` otomatis berganti warna saat tema berubah.

---

## 13. Aturan Tambahan dari Audit UI/UX Pro Max

Hasil audit dokumen ini dengan plugin UI/UX Pro Max (v2.15.0), 28 November 2026. Aturan berikut **wajib** dan mengikat bagian lain.

| Aturan | Sumber pedoman | Penerapan |
| --- | --- | --- |
| Tanpa emoji sebagai ikon | Style Selection: "SVG icons (no emoji)" | Mockup memakai emoji hanya sebagai penanda sementara. Di kode, semua ikon (`ReasonItem`, kartu modul, navigasi) memakai Lucide SVG. |
| Error diumumkan | Accessibility: Error Messages | Pesan error form memakai `role="alert"`; `Toast` error memakai `aria-live="assertive"`. |
| Informasi tidak hanya lewat warna | Accessibility: Color Only | Sudah berlaku untuk risiko (2.2) dan error (2.2a): selalu warna + ikon + teks. |
| Navigasi tetap tidak menutupi konten | Navigation: Sticky Navigation | `body` diberi `padding-bottom` setinggi navigasi bawah + `env(safe-area-inset-bottom)` di ponsel, dan `padding-top` setinggi header di desktop. |
| Loading tidak berkedip | Feedback: Loading Indicators | `Skeleton` baru tampil jika data belum datang setelah 300 ms. Kontainer memakai `aria-busy="true"` selama memuat. |
| Konfirmasi setiap aksi | Interaction: Success Feedback | Simpan draf, kirim laporan, tandai modul selesai, dan salin surat selalu memberi `Toast` atau perubahan visual. |
| Penunjuk klik | Pre-Delivery Checklist | Semua elemen yang bisa diklik memakai `cursor: pointer`. |
| Durasi sebagai token | Animation: Duration Timing | Durasi di 7.1 didefinisikan sebagai token `--dur-micro` (150 ms), `--dur-base` (250 ms), `--dur-enter` (400 ms), bukan angka yang disalin ke tiap komponen. |
| Uji di 4 lebar layar | Pre-Delivery Checklist | 375, 768, 1024, 1440 px, ditambah 360 px (batas minimum PRD), di tema terang dan gelap. |

**Usulan plugin yang sengaja tidak diikuti:**

| Usulan | Alasan tidak dipakai |
| --- | --- |
| Font Lora + Raleway | Pengguna menetapkan Plus Jakarta Sans atau Poppins. |
| Primary biru `#2563EB`, CTA oranye | Pengguna memilih gaya A · Teduh (toska). Oranye tetap dipakai, tetapi hanya untuk risiko Tinggi. |
| Warna `destructive` merah `#DC2626` | Bertentangan dengan prinsip "tanpa merah"; diganti `--error` plum (2.2a). |
| Easing `back.out` (memantul) untuk daftar | Daftar alasan risiko bersifat informatif; pantulan terasa main-main. Tetap memakai easing 7.1. |

## 14. Yang Diserahkan ke Pengembang

- Detail bentuk SVG Kiko per `mood`, selama mengikuti bentuk dasar dan Bagian 8.
- Ikon: memakai satu set ikon garis yang konsisten (disarankan Lucide, paket `lucide-vue-next`).
- Tata letak halaman admin: memakai komponen yang sama, tanpa Kiko, prioritas fungsi di atas estetika.
- Ilustrasi tambahan di beranda, selama memakai token warna.
