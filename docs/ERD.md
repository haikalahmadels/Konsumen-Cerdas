# Entity Relationship Diagram (ERD)
# KonsumenCerdas

| Atribut | Keterangan |
| --- | --- |
| Versi dokumen | 1.1 (draf): kolom `uuid` ditambahkan di `assessments` dan `review_attempts` |
| Tanggal | 27 November 2026 |
| DBMS | MySQL 8 (engine InnoDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci`) |
| Jumlah tabel | 22 (21 tabel aplikasi + 1 tabel bawaan Sanctum) |
| Dokumen terkait | `PRD.md`, `TECH_STACK.md`, `API.md` |

---

## 1. Ringkasan

Database terdiri dari 22 tabel dalam 8 kelompok modul. Tiga keputusan desain utama:

1. **Snapshot bobot.** `assessment_answers` menyimpan salinan bobot dan nilai risiko saat penilaian dilakukan, sehingga skor lama tidak berubah ketika admin memperbarui bobot hasil AHP.
2. **Satu bank soal.** Pre-test dan post-test memakai tabel `questions` yang sama. Jenis tes dibedakan lewat `test_attempts.type`, dengan unique key (`user_id`, `type`).
3. **Soft delete untuk konten.** Indikator, opsi, modul, soal, ulasan simulasi, dan template surat memakai `deleted_at`, sehingga data historis tetap utuh.
4. **UUID untuk akses tanpa login.** `assessments` dan `review_attempts` punya kolom `uuid` yang dipakai sebagai ID di URL API. Pengunjung bisa membuka ulang hasilnya, tetapi orang lain tidak bisa menebak hasil milik orang lain lewat ID berurutan.

| Kelompok | Tabel |
| --- | --- |
| Pengguna | `users`, `personal_access_tokens` |
| Master/referensi | `platforms`, `product_categories`, `fraud_modes` |
| Risk Scorer (F1) | `risk_indicators`, `indicator_options`, `assessments`, `assessment_answers` |
| Edukasi (F2) | `edu_modules`, `module_progress` |
| Evaluasi (F3) | `questions`, `question_options`, `test_attempts`, `test_answers`, `sus_responses` |
| Simulasi Ulasan (F5) | `review_cases`, `review_attempts`, `review_attempt_items` |
| Surat Komplain (F6) | `complaint_templates`, `complaint_drafts` |
| Laporan Komunitas (F7) | `community_reports` |

## 2. Diagram Ringkas (relasi antar-entitas)

Notasi crow's foot: `||` tepat satu, `|o` nol atau satu, `|{` satu atau lebih, `o{` nol atau lebih.

```mermaid
erDiagram
    users |o--o{ assessments : "membuat"
    users ||--o{ personal_access_tokens : "memiliki"
    users ||--o{ module_progress : "menyelesaikan"
    users ||--o{ test_attempts : "mengerjakan"
    users ||--o| sus_responses : "mengisi"
    users |o--o{ review_attempts : "berlatih"
    users ||--o{ complaint_drafts : "menyimpan"
    users ||--o{ community_reports : "mengirim"
    users |o--o{ community_reports : "memoderasi"

    platforms ||--o{ assessments : "dipakai"
    platforms ||--o{ community_reports : "dipakai"
    product_categories ||--o{ assessments : "dipakai"
    product_categories ||--o{ community_reports : "dipakai"
    fraud_modes ||--o{ community_reports : "mengklasifikasi"

    risk_indicators ||--|{ indicator_options : "punya"
    assessments ||--|{ assessment_answers : "berisi"
    risk_indicators ||--o{ assessment_answers : "dijawab"
    indicator_options ||--o{ assessment_answers : "dipilih"

    edu_modules |o--o{ risk_indicators : "direkomendasikan"
    edu_modules |o--o{ review_cases : "direkomendasikan"
    edu_modules ||--o{ module_progress : "dicatat"

    questions ||--|{ question_options : "punya"
    test_attempts ||--o{ test_answers : "berisi"
    questions ||--o{ test_answers : "dijawab"
    question_options ||--o{ test_answers : "dipilih"

    review_attempts ||--|{ review_attempt_items : "berisi"
    review_cases ||--o{ review_attempt_items : "ditampilkan"

    complaint_templates ||--o{ complaint_drafts : "dipakai"
```

## 3. Diagram Lengkap (dengan atribut)

Kolom `created_at`, `updated_at`, dan `deleted_at` tidak ditampilkan di diagram supaya ringkas. Detailnya ada di Kamus Data (Bagian 4).

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum role "user, admin"
        boolean research_consent
        timestamp consent_at
    }
    personal_access_tokens {
        bigint id PK
        varchar tokenable_type
        bigint tokenable_id FK
        varchar name
        varchar token UK
        timestamp expires_at
    }
    platforms {
        bigint id PK
        varchar name UK
    }
    product_categories {
        bigint id PK
        varchar name UK
    }
    fraud_modes {
        bigint id PK
        varchar name UK
        text description
    }
    risk_indicators {
        bigint id PK
        varchar code UK "I1 sampai I6"
        varchar question
        text description
        decimal weight "0 sampai 1"
        tinyint sort_order
        boolean is_active
        bigint edu_module_id FK
    }
    indicator_options {
        bigint id PK
        bigint risk_indicator_id FK
        varchar label
        tinyint risk_value "0 sampai 100"
        text explanation
        varchar red_flag_key "nullable"
        tinyint sort_order
    }
    assessments {
        bigint id PK
        char uuid UK "ID publik di URL"
        bigint user_id FK "nullable"
        bigint platform_id FK
        bigint product_category_id FK
        varchar store_name "nullable, hanya admin"
        decimal total_score
        enum risk_level "rendah, sedang, tinggi"
        boolean is_overridden
        boolean is_seed
    }
    assessment_answers {
        bigint id PK
        bigint assessment_id FK
        bigint risk_indicator_id FK
        bigint indicator_option_id FK
        decimal weight_snapshot
        tinyint risk_value_snapshot
        decimal weighted_score
    }
    edu_modules {
        bigint id PK
        varchar title
        varchar slug UK
        enum category
        varchar summary
        longtext content
        tinyint reading_minutes
        tinyint sort_order
        boolean is_published
    }
    module_progress {
        bigint id PK
        bigint user_id FK
        bigint edu_module_id FK
        timestamp completed_at
    }
    questions {
        bigint id PK
        enum competency
        text case_content
        text question_text
        text explanation
        boolean is_active
    }
    question_options {
        bigint id PK
        bigint question_id FK
        char label "A sampai D"
        text option_text
        boolean is_correct
    }
    test_attempts {
        bigint id PK
        bigint user_id FK
        enum type "pre, post"
        json question_order "urutan soal yang dibagikan"
        decimal score
        decimal n_gain "hanya post"
        timestamp started_at
        timestamp submitted_at
    }
    test_answers {
        bigint id PK
        bigint test_attempt_id FK
        bigint question_id FK
        bigint question_option_id FK
        boolean is_correct
    }
    sus_responses {
        bigint id PK
        bigint user_id FK "unique"
        tinyint q1_to_q10 "10 kolom, 1 sampai 5"
        decimal sus_score
    }
    review_cases {
        bigint id PK
        varchar reviewer_name "fiktif"
        varchar product_name "fiktif"
        tinyint rating
        text review_text
        varchar posted_label
        boolean is_fake
        json red_flags
        text explanation
        bigint edu_module_id FK
        boolean is_active
    }
    review_attempts {
        bigint id PK
        char uuid UK "ID publik di URL"
        bigint user_id FK "nullable"
        tinyint total_items
        tinyint correct_count
        timestamp started_at
        timestamp finished_at
    }
    review_attempt_items {
        bigint id PK
        bigint review_attempt_id FK
        bigint review_case_id FK
        boolean answer_is_fake "nullable"
        boolean is_correct
    }
    complaint_templates {
        bigint id PK
        varchar name
        enum target "penjual, platform, lembaga"
        text body "berisi placeholder"
        text legal_basis
        boolean is_active
    }
    complaint_drafts {
        bigint id PK
        bigint user_id FK
        bigint complaint_template_id FK
        varchar title
        json form_data
    }
    community_reports {
        bigint id PK
        bigint user_id FK
        bigint platform_id FK
        bigint product_category_id FK
        bigint fraud_mode_id FK
        varchar store_name "nullable, hanya admin"
        text chronology
        decimal loss_amount "nullable"
        enum status "pending, approved, rejected"
        text admin_note
        bigint reviewed_by FK "users, nullable"
        timestamp reviewed_at
        boolean is_seed
    }

    users |o--o{ assessments : "membuat"
    users ||--o{ personal_access_tokens : "memiliki"
    users ||--o{ module_progress : "menyelesaikan"
    users ||--o{ test_attempts : "mengerjakan"
    users ||--o| sus_responses : "mengisi"
    users |o--o{ review_attempts : "berlatih"
    users ||--o{ complaint_drafts : "menyimpan"
    users ||--o{ community_reports : "mengirim"
    users |o--o{ community_reports : "memoderasi"
    platforms ||--o{ assessments : "dipakai"
    platforms ||--o{ community_reports : "dipakai"
    product_categories ||--o{ assessments : "dipakai"
    product_categories ||--o{ community_reports : "dipakai"
    fraud_modes ||--o{ community_reports : "mengklasifikasi"
    risk_indicators ||--|{ indicator_options : "punya"
    assessments ||--|{ assessment_answers : "berisi"
    risk_indicators ||--o{ assessment_answers : "dijawab"
    indicator_options ||--o{ assessment_answers : "dipilih"
    edu_modules |o--o{ risk_indicators : "direkomendasikan"
    edu_modules |o--o{ review_cases : "direkomendasikan"
    edu_modules ||--o{ module_progress : "dicatat"
    questions ||--|{ question_options : "punya"
    test_attempts ||--o{ test_answers : "berisi"
    questions ||--o{ test_answers : "dijawab"
    question_options ||--o{ test_answers : "dipilih"
    review_attempts ||--|{ review_attempt_items : "berisi"
    review_cases ||--o{ review_attempt_items : "ditampilkan"
    complaint_templates ||--o{ complaint_drafts : "dipakai"
```

> **Untuk laporan:** Tempel kode Mermaid di atas ke [mermaid.live](https://mermaid.live) lalu ekspor sebagai PNG atau SVG. Diagram juga otomatis tampil di GitHub dan di VS Code (dengan ekstensi Markdown Preview Mermaid Support).

## 4. Kamus Data

Konvensi yang berlaku untuk semua tabel:

- `id`: `BIGINT UNSIGNED AUTO_INCREMENT`, primary key.
- `created_at`, `updated_at`: `TIMESTAMP NULL`, diisi otomatis oleh Laravel. Kolom ini ada di semua tabel kecuali yang disebut lain.
- `deleted_at`: `TIMESTAMP NULL`, hanya di tabel yang ditandai **(soft delete)**.
- Foreign key default memakai `ON DELETE RESTRICT`, kecuali disebut lain.

### 4.1 Kelompok Pengguna

#### `users`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| name | VARCHAR(100) | NOT NULL | Nama tampilan |
| email | VARCHAR(150) | NOT NULL, UNIQUE | Email login |
| email_verified_at | TIMESTAMP | NULL | Bawaan Laravel, tidak dipakai di MVP |
| password | VARCHAR(255) | NOT NULL | Hash bcrypt |
| role | ENUM('user','admin') | NOT NULL, DEFAULT 'user' | Peran |
| research_consent | BOOLEAN | NOT NULL, DEFAULT 0 | Persetujuan data dipakai untuk penelitian |
| consent_at | TIMESTAMP | NULL | Waktu persetujuan |
| remember_token | VARCHAR(100) | NULL | Bawaan Laravel |

#### `personal_access_tokens`

Tabel bawaan Laravel Sanctum, dibuat oleh `php artisan install:api`. Kolom: `tokenable_type`, `tokenable_id` (relasi polimorfik ke `users`), `name`, `token` (UNIQUE, hash SHA-256), `abilities`, `last_used_at`, `expires_at`. Tabel ini tidak perlu diubah.

### 4.2 Kelompok Master/Referensi

#### `platforms`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| name | VARCHAR(50) | NOT NULL, UNIQUE | Marketplace, Media sosial, Website mandiri, Aplikasi chat |

#### `product_categories`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| name | VARCHAR(50) | NOT NULL, UNIQUE | Elektronik & gadget, Fashion, Kecantikan, Tiket & voucher, Makanan, Lainnya |

#### `fraud_modes`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| name | VARCHAR(100) | NOT NULL, UNIQUE | Misalnya "Barang tidak dikirim", "Transfer di luar platform", "Barang palsu/KW" |
| description | TEXT | NULL | Penjelasan modus |

### 4.3 Kelompok Risk Scorer (F1)

#### `risk_indicators` (soft delete)

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| code | VARCHAR(5) | NOT NULL, UNIQUE | I1 sampai I6 |
| question | VARCHAR(255) | NOT NULL | Pertanyaan yang tampil ke pengguna |
| description | TEXT | NULL | Petunjuk cara mengecek |
| weight | DECIMAL(5,4) | NOT NULL | Bobot 0–1. Total semua indikator aktif harus 1 (dicek di Service) |
| sort_order | TINYINT UNSIGNED | NOT NULL, DEFAULT 0 | Urutan tampil |
| is_active | BOOLEAN | NOT NULL, DEFAULT 1 | Indikator nonaktif tidak tampil di kuesioner |
| edu_module_id | BIGINT UNSIGNED | FK → edu_modules.id, NULL, ON DELETE SET NULL | Modul yang direkomendasikan |

#### `indicator_options` (soft delete)

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| risk_indicator_id | BIGINT UNSIGNED | FK → risk_indicators.id, NOT NULL, ON DELETE CASCADE | |
| label | VARCHAR(255) | NOT NULL | Teks pilihan jawaban |
| risk_value | TINYINT UNSIGNED | NOT NULL, CHECK 0–100 | Nilai risiko |
| explanation | TEXT | NULL | Alasan yang tampil di hasil jika nilainya ≥ 50 |
| red_flag_key | VARCHAR(30) | NULL | Penanda untuk aturan override: `personal_account` (I4) dan `off_platform` (I6) |
| sort_order | TINYINT UNSIGNED | NOT NULL, DEFAULT 0 | |

#### `assessments`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | Dipakai internal (relasi) |
| uuid | CHAR(36) | NOT NULL, UNIQUE | ID publik di URL API, dibuat otomatis saat insert |
| user_id | BIGINT UNSIGNED | FK → users.id, NULL, ON DELETE SET NULL | NULL berarti dibuat oleh pengunjung tanpa login |
| platform_id | BIGINT UNSIGNED | FK → platforms.id, NOT NULL | |
| product_category_id | BIGINT UNSIGNED | FK → product_categories.id, NOT NULL | |
| store_name | VARCHAR(150) | NULL | Opsional. Tidak pernah dikirim ke dashboard publik |
| total_score | DECIMAL(5,2) | NOT NULL | 0,00–100,00 |
| risk_level | ENUM('rendah','sedang','tinggi') | NOT NULL | Hasil setelah aturan override |
| is_overridden | BOOLEAN | NOT NULL, DEFAULT 0 | 1 jika kategori dinaikkan oleh aturan red flag |
| is_seed | BOOLEAN | NOT NULL, DEFAULT 0 | 1 untuk data contoh dari seeder |

Indeks: `INDEX (risk_level)` dan `INDEX (created_at)` untuk agregasi dashboard.

#### `assessment_answers`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| assessment_id | BIGINT UNSIGNED | FK → assessments.id, NOT NULL, ON DELETE CASCADE | |
| risk_indicator_id | BIGINT UNSIGNED | FK → risk_indicators.id, NOT NULL | |
| indicator_option_id | BIGINT UNSIGNED | FK → indicator_options.id, NOT NULL | |
| weight_snapshot | DECIMAL(5,4) | NOT NULL | Salinan bobot saat penilaian dibuat |
| risk_value_snapshot | TINYINT UNSIGNED | NOT NULL | Salinan nilai risiko saat penilaian dibuat |
| weighted_score | DECIMAL(5,2) | NOT NULL | `weight_snapshot × risk_value_snapshot` |

Constraint: `UNIQUE (assessment_id, risk_indicator_id)`, sehingga satu indikator hanya punya satu jawaban per penilaian.

### 4.4 Kelompok Edukasi (F2)

#### `edu_modules` (soft delete)

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| title | VARCHAR(150) | NOT NULL | |
| slug | VARCHAR(160) | NOT NULL, UNIQUE | Untuk URL, misalnya `hak-konsumen-dasar` |
| category | ENUM('hak_konsumen','toko_berisiko','ulasan_palsu','cara_komplain') | NOT NULL | |
| summary | VARCHAR(255) | NOT NULL | Ringkasan untuk kartu daftar modul |
| content | LONGTEXT | NOT NULL | Isi dalam format Markdown |
| reading_minutes | TINYINT UNSIGNED | NOT NULL, DEFAULT 5 | Estimasi waktu baca |
| sort_order | TINYINT UNSIGNED | NOT NULL, DEFAULT 0 | |
| is_published | BOOLEAN | NOT NULL, DEFAULT 1 | |

#### `module_progress`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL, ON DELETE CASCADE | |
| edu_module_id | BIGINT UNSIGNED | FK → edu_modules.id, NOT NULL, ON DELETE CASCADE | |
| completed_at | TIMESTAMP | NOT NULL | |

Constraint: `UNIQUE (user_id, edu_module_id)`.

### 4.5 Kelompok Evaluasi (F3)

#### `questions` (soft delete)

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| competency | ENUM('toko_berisiko','ulasan_palsu','hak_konsumen','langkah_komplain') | NOT NULL | Kompetensi yang diukur |
| case_content | TEXT | NULL | Studi kasus, misalnya deskripsi profil toko fiktif atau kumpulan ulasan |
| question_text | TEXT | NOT NULL | |
| explanation | TEXT | NULL | Pembahasan, ditampilkan setelah post-test |
| is_active | BOOLEAN | NOT NULL, DEFAULT 1 | |

#### `question_options`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| question_id | BIGINT UNSIGNED | FK → questions.id, NOT NULL, ON DELETE CASCADE | |
| label | CHAR(1) | NOT NULL | A, B, C, atau D. Hanya untuk tampilan, karena urutan diacak di frontend |
| option_text | TEXT | NOT NULL | |
| is_correct | BOOLEAN | NOT NULL, DEFAULT 0 | Tepat satu opsi benar per soal (dicek di Form Request admin) |

#### `test_attempts`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL, ON DELETE CASCADE | |
| type | ENUM('pre','post') | NOT NULL | |
| question_order | JSON | NOT NULL | Urutan soal dan opsi yang dibagikan, `[{question_id, option_ids: [...]}]`. Ditambahkan 29 November 2026 supaya tes yang dilanjutkan tampil dengan urutan yang sama dan jawaban dicek terhadap soal yang benar-benar dibagikan, walaupun admin mengubah bank soal di tengah tes. |
| score | DECIMAL(5,2) | NULL | 0–100. NULL sampai tes dikumpulkan |
| n_gain | DECIMAL(6,4) | NULL | Hanya diisi pada attempt `post` |
| started_at | TIMESTAMP | NOT NULL | |
| submitted_at | TIMESTAMP | NULL | |

Constraint: `UNIQUE (user_id, type)`, sehingga setiap orang hanya bisa mengerjakan satu pre-test dan satu post-test.

#### `test_answers`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| test_attempt_id | BIGINT UNSIGNED | FK → test_attempts.id, NOT NULL, ON DELETE CASCADE | |
| question_id | BIGINT UNSIGNED | FK → questions.id, NOT NULL | |
| question_option_id | BIGINT UNSIGNED | FK → question_options.id, NOT NULL | Pilihan pengguna |
| is_correct | BOOLEAN | NOT NULL | Diisi server saat tes dikumpulkan |

Constraint: `UNIQUE (test_attempt_id, question_id)`.

#### `sus_responses`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL, UNIQUE, ON DELETE CASCADE | Satu kali per pengguna |
| q1 … q10 | TINYINT UNSIGNED | NOT NULL, CHECK 1–5 | 10 kolom terpisah untuk 10 butir SUS |
| sus_score | DECIMAL(5,2) | NOT NULL | 0–100, dihitung server |

### 4.6 Kelompok Simulasi Ulasan (F5)

#### `review_cases` (soft delete)

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| reviewer_name | VARCHAR(50) | NOT NULL | Nama fiktif |
| product_name | VARCHAR(100) | NOT NULL | Nama produk fiktif |
| rating | TINYINT UNSIGNED | NOT NULL, CHECK 1–5 | |
| review_text | TEXT | NOT NULL | |
| posted_label | VARCHAR(30) | NULL | Misalnya "2 hari lalu" |
| is_fake | BOOLEAN | NOT NULL | Kunci jawaban |
| red_flags | JSON | NULL | Daftar tag, misalnya `["pujian_generik","tanpa_detail_produk"]` |
| explanation | TEXT | NOT NULL | Penjelasan yang tampil setelah menjawab |
| edu_module_id | BIGINT UNSIGNED | FK → edu_modules.id, NULL, ON DELETE SET NULL | Modul rekomendasi |
| is_active | BOOLEAN | NOT NULL, DEFAULT 1 | |

#### `review_attempts`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | Dipakai internal (relasi) |
| uuid | CHAR(36) | NOT NULL, UNIQUE | ID publik di URL API |
| user_id | BIGINT UNSIGNED | FK → users.id, NULL, ON DELETE SET NULL | NULL untuk pengunjung |
| total_items | TINYINT UNSIGNED | NOT NULL, DEFAULT 10 | |
| correct_count | TINYINT UNSIGNED | NOT NULL, DEFAULT 0 | |
| started_at | TIMESTAMP | NOT NULL | |
| finished_at | TIMESTAMP | NULL | Diisi saat semua item terjawab |

#### `review_attempt_items`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| review_attempt_id | BIGINT UNSIGNED | FK → review_attempts.id, NOT NULL, ON DELETE CASCADE | |
| review_case_id | BIGINT UNSIGNED | FK → review_cases.id, NOT NULL | |
| position | TINYINT UNSIGNED | NOT NULL | Urutan tampil 1–10 dalam sesi, supaya sesi yang dibuka ulang tetap berurutan sama (ditambahkan saat F5) |
| answer_is_fake | BOOLEAN | NULL | Jawaban pengguna. NULL berarti belum dijawab |
| is_correct | BOOLEAN | NULL | Diisi server |

Constraint: `UNIQUE (review_attempt_id, review_case_id)`. Tabel ini dipakai untuk menghitung red flag yang paling sering terlewat (F5 dan dashboard admin).

### 4.7 Kelompok Surat Komplain (F6)

#### `complaint_templates` (soft delete)

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| name | VARCHAR(100) | NOT NULL | Misalnya "Komplain barang tidak dikirim ke penjual" |
| target | ENUM('penjual','platform','lembaga') | NOT NULL | Tujuan surat |
| body | TEXT | NOT NULL | Isi dengan placeholder, misalnya `{{nama_pengirim}}`, `{{nomor_pesanan}}`, `{{nominal}}` |
| legal_basis | TEXT | NULL | Rujukan pasal UU No. 8 Tahun 1999 |
| is_active | BOOLEAN | NOT NULL, DEFAULT 1 | |

#### `complaint_drafts`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL, ON DELETE CASCADE | Hanya pengguna login yang memilih "Simpan draf" |
| complaint_template_id | BIGINT UNSIGNED | FK → complaint_templates.id, NOT NULL | |
| title | VARCHAR(150) | NOT NULL | Judul draf buatan pengguna |
| form_data | JSON | NOT NULL | Isian form (nilai placeholder) |

Surat yang tidak disimpan sebagai draf **tidak pernah masuk database**. PDF dibuat langsung dari data request.

### 4.8 Kelompok Laporan Komunitas (F7)

#### `community_reports`

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK | |
| user_id | BIGINT UNSIGNED | FK → users.id, NOT NULL, ON DELETE CASCADE | Pelapor |
| platform_id | BIGINT UNSIGNED | FK → platforms.id, NOT NULL | |
| product_category_id | BIGINT UNSIGNED | FK → product_categories.id, NOT NULL | |
| fraud_mode_id | BIGINT UNSIGNED | FK → fraud_modes.id, NOT NULL | |
| store_name | VARCHAR(150) | NULL | Opsional, hanya terlihat oleh admin |
| chronology | TEXT | NOT NULL | Maksimal 1.000 karakter (dicek di Form Request) |
| loss_amount | DECIMAL(12,2) | NULL | Perkiraan kerugian dalam rupiah |
| status | ENUM('pending','approved','rejected') | NOT NULL, DEFAULT 'pending' | |
| admin_note | TEXT | NULL | Alasan persetujuan atau penolakan |
| reviewed_by | BIGINT UNSIGNED | FK → users.id, NULL, ON DELETE SET NULL | Admin yang memoderasi |
| reviewed_at | TIMESTAMP | NULL | |
| is_seed | BOOLEAN | NOT NULL, DEFAULT 0 | |

Indeks: `INDEX (status, created_at)`.

## 5. Penjelasan Relasi Utama

| Relasi | Kardinalitas | Penjelasan |
| --- | --- | --- |
| users → assessments | 0..1 ke 0..N | Satu pengguna bisa membuat banyak penilaian. Penilaian oleh pengunjung tidak punya pengguna. |
| assessments → assessment_answers | 1 ke 1..N | Satu penilaian berisi satu jawaban untuk setiap indikator aktif (6 jawaban). |
| risk_indicators → indicator_options | 1 ke 1..N | Setiap indikator punya 2–5 pilihan jawaban. |
| users → test_attempts | 1 ke 0..2 | Maksimal satu `pre` dan satu `post`, dijaga oleh unique key. |
| test_attempts → test_answers | 1 ke 0..N | Satu jawaban per soal. |
| users → sus_responses | 1 ke 0..1 | SUS hanya diisi satu kali. |
| review_attempts → review_attempt_items | 1 ke 1..N | Satu sesi berisi 10 ulasan. |
| users → community_reports (pelapor) | 1 ke 0..N | |
| users → community_reports (moderator) | 0..1 ke 0..N | Kolom `reviewed_by` menunjuk ke admin. |
| edu_modules → risk_indicators / review_cases | 0..1 ke 0..N | Modul yang direkomendasikan di hasil penilaian dan hasil simulasi. |

## 6. Catatan Normalisasi

Rancangan ini memenuhi **bentuk normal ketiga (3NF)**, dengan tiga pengecualian yang disengaja:

| Pengecualian | Alasan |
| --- | --- |
| `weight_snapshot`, `risk_value_snapshot`, `weighted_score` di `assessment_answers` | Data historis harus tetap sama walaupun bobot atau nilai diubah setelah AHP. |
| `total_score` dan `risk_level` di `assessments`; `score` dan `n_gain` di `test_attempts`; `sus_score` di `sus_responses` | Nilai turunan disimpan agar query dashboard dan ekspor CSV cepat dan sederhana. Nilai dihitung ulang oleh Service setiap kali data sumbernya berubah. |
| Kolom JSON `red_flags` dan `form_data` | Isinya daftar atau struktur bebas yang tidak perlu di-query per elemen. |

## 7. Aturan Bisnis yang Dijaga di Level Aplikasi

| Aturan | Lokasi |
| --- | --- |
| Total bobot indikator aktif = 1,0000 | `RiskScoringService` dan Form Request admin |
| Aturan override: `personal_account` + `off_platform` → kategori `tinggi` | `RiskScoringService` |
| Tepat satu `is_correct = 1` per soal | Form Request admin soal |
| Post-test hanya bisa dimulai jika pre-test selesai, ≥ 3 modul selesai, ≥ 1 sesi simulasi selesai, dan ≥ 1 penilaian dibuat | `TestScoringService` + middleware |
| SUS hanya bisa diisi setelah post-test dikumpulkan | `SusController` |
| Hanya laporan `approved` yang dihitung di dashboard | Scope `CommunityReport::approved()` |
| Data seed bisa disaring | Scope `realData()` (`is_seed = 0`) |
| Route model binding `assessments` dan `review_attempts` memakai `uuid`, bukan `id` | `getRouteKeyName()` di Model |

## 8. Contoh Migration (acuan Backend Developer)

```php
// database/migrations/xxxx_create_assessments_table.php
Schema::create('assessments', function (Blueprint $table) {
    $table->id();
    $table->uuid('uuid')->unique();   // diisi di Model: static::creating(fn ($m) => $m->uuid = (string) Str::uuid())
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('platform_id')->constrained();
    $table->foreignId('product_category_id')->constrained();
    $table->string('store_name', 150)->nullable();
    $table->decimal('total_score', 5, 2);
    $table->enum('risk_level', ['rendah', 'sedang', 'tinggi']);
    $table->boolean('is_overridden')->default(false);
    $table->boolean('is_seed')->default(false);
    $table->timestamps();

    $table->index('risk_level');
    $table->index('created_at');
});

// database/migrations/xxxx_create_assessment_answers_table.php
Schema::create('assessment_answers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
    $table->foreignId('risk_indicator_id')->constrained();
    $table->foreignId('indicator_option_id')->constrained();
    $table->decimal('weight_snapshot', 5, 4);
    $table->unsignedTinyInteger('risk_value_snapshot');
    $table->decimal('weighted_score', 5, 2);
    $table->timestamps();

    $table->unique(['assessment_id', 'risk_indicator_id']);
});
```

**Urutan migration** (tabel yang dirujuk harus dibuat lebih dulu):

1. `users`, `personal_access_tokens`
2. `platforms`, `product_categories`, `fraud_modes`
3. `edu_modules`
4. `risk_indicators`, `indicator_options`
5. `assessments`, `assessment_answers`
6. `module_progress`
7. `questions`, `question_options`, `test_attempts`, `test_answers`, `sus_responses`
8. `review_cases`, `review_attempts`, `review_attempt_items`
9. `complaint_templates`, `complaint_drafts`
10. `community_reports`

## 9. Data Awal (Seeder)

| Seeder | Isi | Jumlah |
| --- | --- | --- |
| `AdminSeeder` | 1 admin dan 1 pengguna contoh | 2 baris |
| `MasterSeeder` | Platform dan kategori produk (modus penipuan di-seed oleh F7) | 4 / 6 baris |
| `ModuleSeeder` | Modul edukasi | ≥ 6 modul |
| `IndicatorSeeder` | 6 indikator dengan bobot awal dan opsinya (sesuai PRD Bagian 7.2) | 6 indikator, 22 opsi (I5 punya 4 opsi) |
| `QuestionSeeder` | Bank soal pre-test/post-test | 18 soal × 4 opsi |
| `ReviewCaseSeeder` | Ulasan sintetis untuk simulasi | ≥ 30 ulasan |
| `ComplaintTemplateSeeder` | Template surat | ≥ 3 (satu per target) |
| `DemoDataSeeder` | Penilaian dan laporan contoh dengan `is_seed = 1` | ± 150 penilaian, ± 40 laporan |
