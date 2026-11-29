# Alat penelitian

Skrip untuk pekerjaan evaluasi di PRD §7.5 dan §10. Butuh Python 3.10+ tanpa paket tambahan.

## AHP: bobot risk scorer

1. Minta 3–5 pakar mengisi 15 perbandingan berpasangan indikator I1–I6 (skala Saaty 1–9).
2. Salin `ahp_contoh.csv` menjadi `ahp_jawaban.csv`, satu baris per pakar. Isi `3` jika indikator kiri sedikit lebih penting, `1/3` jika indikator kanan yang sedikit lebih penting, `1` jika sama penting.
3. Jalankan dari folder proyek:

   ```
   python research/ahp.py research/ahp_jawaban.csv
   ```

4. Skrip menampilkan CR tiap pakar, CR gabungan, dan bobot final. Bobot hanya boleh dipakai jika CR gabungan < 0,10. Kalau ada pakar yang CR-nya ≥ 0,10, minta pakar itu meninjau ulang jawabannya.
5. Isi bobot dan CR di halaman admin **Bobot AHP**. Bobot sudah dibulatkan ke 4 desimal dan jumlahnya tepat 1.

`ahp_contoh.csv` berisi jawaban fiktif untuk mencoba skrip, bukan data penelitian. Jangan commit jawaban pakar asli jika berisi nama pakar; pakai kode seperti `P1`, `P2`.

Cek perhitungan: `python research/ahp.py --self-test`.

## Uji instrumen: validitas butir dan KR-20

Untuk uji coba soal ke 15–20 orang di luar sampel penelitian (PRD §10), sebelum evaluasi dimulai.

1. Susun CSV seperti `uji_coba_contoh.csv`: kolom `peserta` (kode, bukan nama), lalu `S1`, `S2`, ... berisi `1` jika benar dan `0` jika salah.
2. Jalankan:

   ```
   python research/instrumen.py research/uji_coba.csv
   ```

3. Skrip menampilkan untuk tiap butir: tingkat kesukaran (p), r point-biserial terhadap skor total, r terkoreksi, dan keputusan valid jika r hitung ≥ r tabel (α = 0,05, dua arah). Di bawahnya KR-20 untuk semua butir (target ≥ 0,70), dan KR-20 tanpa butir yang tidak valid.
4. Butir yang tidak valid direvisi bersama dosen. Instrumen final tetap 18 soal.

KR-20 dihitung dengan varians sampel (n − 1), jadi hasilnya sama dengan Cronbach's alpha di SPSS. `uji_coba_contoh.csv` adalah data fiktif; S17 dan S18 sengaja dibuat asal tebak sehingga terdeteksi tidak valid.

Cek perhitungan: `python research/instrumen.py --self-test`.

Kalau uji coba dikerjakan lewat aplikasi, unduh datanya di halaman admin **Data evaluasi → Jawaban per butir** (pilih pre-test, isi rentang tanggal uji coba). File itu sudah dalam format ini: kolom `peserta` berisi nomor pengguna, kolom `Q<id>` berisi 1 atau 0 per soal. Data dari kertas atau Google Form bisa disusun manual ke format yang sama.
