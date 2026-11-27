# Tech Stack
# KonsumenCerdas

| Atribut | Keterangan |
| --- | --- |
| Versi dokumen | 1.0 (draf) |
| Tanggal | 27 November 2026 |
| Arsitektur | REST API (Laravel) + Single Page Application (Vue 3) |
| Lingkungan | Lokal di Windows 10/11, tanpa hosting |
| Dokumen terkait | `PRD.md`, `ERD.md`, `API.md` |

---

## 1. Ringkasan

KonsumenCerdas terdiri dari dua aplikasi dalam **satu repository (monorepo)**:

- **`backend/`**: Laravel 13 sebagai REST API. Backend mengembalikan data JSON dan menangani semua logika bisnis (risk scorer, skor tes, agregasi dashboard, pembuatan PDF).
- **`frontend/`**: Vue 3 sebagai Single Page Application (SPA). Frontend menampilkan antarmuka dan memanggil API lewat HTTP.

Keduanya berjalan di laptop Windows: backend di `http://localhost:8000` dan frontend di `http://localhost:5173`, dengan database MySQL dari Laragon.

```
┌───────────────────────────┐   HTTP/JSON + Bearer token   ┌───────────────────────────┐
│  Frontend (Vue 3 SPA)     │ ───────────────────────────▶ │  Backend (Laravel 13 API) │
│  localhost:5173           │ ◀─────────────────────────── │  localhost:8000/api/v1    │
│  Vue Router · Pinia ·     │                              │  Routes → Middleware →    │
│  Axios · Tailwind ·       │                              │  Controller → Service →   │
│  Chart.js                 │                              │  Model (Eloquent)         │
└───────────────────────────┘                              └─────────────┬─────────────┘
                                                                         │
                                                           ┌─────────────▼─────────────┐
                                                           │  MySQL 8 (Laragon)        │
                                                           │  database: konsumencerdas │
                                                           └───────────────────────────┘
```

## 2. Daftar Teknologi

### 2.1 Backend

| Komponen | Teknologi | Versi | Fungsi |
| --- | --- | --- | --- |
| Bahasa | PHP | 8.3 atau lebih baru | Wajib untuk Laravel 13 |
| Framework | Laravel | 13.x | REST API, ORM, validasi, migration |
| Autentikasi API | Laravel Sanctum | bawaan `install:api` | Token Bearer untuk SPA |
| ORM | Eloquent | bawaan Laravel | Akses database tanpa query SQL manual |
| Format respons | API Resources | bawaan Laravel | Struktur JSON yang konsisten |
| Validasi | Form Request | bawaan Laravel | Validasi input di server |
| Otorisasi | Policy + middleware `role` | bawaan Laravel | Hak akses Pengguna dan Admin |
| PDF | `barryvdh/laravel-dompdf` | terbaru | Unduhan surat komplain |
| Ekspor CSV | `fputcsv` + `StreamedResponse` | bawaan PHP/Laravel | Ekspor hasil evaluasi, tanpa paket tambahan |
| Rate limiting | `RateLimiter` | bawaan Laravel | Membatasi login dan laporan |
| Testing | Pest | terbaru | Unit test scorer dan N-gain, feature test endpoint |
| Package manager | Composer | 2.x | Instalasi dependensi PHP |

### 2.2 Frontend

| Komponen | Teknologi | Versi | Fungsi |
| --- | --- | --- | --- |
| Framework | Vue | 3.x (Composition API, `<script setup>`) | Antarmuka SPA |
| Build tool | Vite | terbaru | Dev server cepat dan build |
| Routing | Vue Router | 4.x | Navigasi halaman dan route guard (login, admin, pre-test) |
| State management | Pinia | terbaru | Menyimpan data login, token, dan progres pengguna |
| HTTP client | Axios | terbaru | Memanggil API, dengan interceptor untuk token |
| Styling | Tailwind CSS | 4.x (`@tailwindcss/vite`) | UI responsif |
| Grafik | Chart.js + `vue-chartjs` | terbaru | Grafik dashboard |
| Runtime | Node.js | 22 LTS atau lebih baru | Menjalankan Vite dan npm |

### 2.3 Database dan Lingkungan Lokal

| Komponen | Teknologi | Fungsi |
| --- | --- | --- |
| Database | MySQL 8 | Penyimpanan data |
| Server lokal | **Laragon** (Windows) | Satu paket berisi PHP, MySQL, Composer, terminal, dan HeidiSQL |
| Klien database | HeidiSQL (bawaan Laragon) | Melihat tabel dan menjalankan query |
| Uji API | Postman | Menguji endpoint dan menyimpan koleksi API |
| Editor | Visual Studio Code | Pengembangan |
| Version control | Git + GitHub | Kolaborasi tim |

> **Catatan lisensi Laragon:** Mulai Laragon 7, aplikasi ini berlisensi. Penggunaan **non-komersial** tetap gratis dengan versi tanpa lisensi, tetapi akan muncul popup lisensi saat Laragon atau layanannya dijalankan. Capstone termasuk penggunaan non-komersial, jadi popup cukup ditutup. Alternatifnya adalah Laravel Herd (gratis), tetapi MySQL di Herd hanya tersedia di versi Pro. Kalau memakai Herd, MySQL harus diinstal terpisah.

## 3. Alasan Pemilihan Teknologi

### 3.1 Backend: Laravel vs alternatif

| Kriteria | **Laravel (dipilih)** | Express.js (Node) | Django (Python) |
| --- | --- | --- | --- |
| Penguasaan tim | Sudah dikuasai | Perlu belajar | Perlu belajar |
| Fitur bawaan (auth, ORM, migration, validasi) | Lengkap | Harus dirakit dari banyak paket | Lengkap |
| Kecocokan dengan MySQL dan server lokal Windows | Sangat baik (Laragon) | Baik | Baik |
| Struktur kode untuk tim pemula | Konvensi jelas (MVC) | Bebas, rawan berantakan | Konvensi jelas |
| Referensi berbahasa Indonesia | Sangat banyak | Banyak | Sedang |

### 3.2 Frontend: Vue vs alternatif

| Kriteria | **Vue 3 (dipilih)** | React | Blade (tanpa SPA) |
| --- | --- | --- | --- |
| Kurva belajar | Landai, template mirip HTML | Lebih curam (JSX, banyak pilihan library) | Paling landai |
| Kecocokan dengan arsitektur REST API | Sangat baik | Sangat baik | Kurang, karena halaman di-render server |
| Pemisahan kerja backend/frontend | Jelas | Jelas | Tercampur |
| Nilai untuk dokumen API dan sidang | Tinggi | Tinggi | Rendah |

### 3.3 Autentikasi: token Bearer vs cookie SPA

Sanctum mendukung dua cara. Kita memakai **token Bearer** karena lebih sederhana dijalankan di lokal dengan dua port berbeda dan mudah diuji di Postman.

| Aspek | **Token Bearer (dipilih)** | Cookie SPA |
| --- | --- | --- |
| Setup di lokal (dua port) | Sederhana | Perlu konfigurasi CORS, stateful domain, dan CSRF |
| Uji di Postman | Mudah, cukup header `Authorization` | Lebih rumit |
| Keamanan | Token di `localStorage` rentan XSS | Lebih aman (cookie httpOnly) |

Risiko XSS dikurangi dengan tidak pernah merender HTML dari input pengguna (Vue meng-escape teks secara default, jadi `v-html` tidak boleh dipakai untuk input pengguna) dan dengan masa berlaku token 7 hari. Jika sistem nanti di-hosting, autentikasi sebaiknya dipindah ke cookie SPA.

### 3.4 Database: MySQL vs alternatif

MySQL dipilih karena sudah tersedia di Laragon, didukung penuh oleh Laravel, dan umum diajarkan di prodi SI. PostgreSQL juga layak, tetapi tidak memberi keuntungan berarti untuk skala proyek ini.

## 4. Pola Arsitektur Backend

Setiap request melewati lapisan berikut:

```
Request → routes/api.php → Middleware (auth:sanctum, role, throttle, pretest.done)
        → Controller (tipis) → Form Request (validasi)
        → Service (logika bisnis) → Model Eloquent → MySQL
        → API Resource (format JSON) → Response
```

| Lapisan | Aturan |
| --- | --- |
| Controller | Hanya menerima request, memanggil Service, dan mengembalikan Resource. Tidak ada rumus di sini. |
| Form Request | Semua validasi input. Pesan error memakai bahasa Indonesia. |
| Service | Semua logika: `RiskScoringService`, `TestScoringService`, `DashboardService`, `LetterService`, `ReviewSimulationService`. |
| Model | Relasi, cast, dan scope (misalnya `scopeApproved`, `scopeRealData`). |
| Resource | Menentukan field yang dikirim ke frontend. Field sensitif seperti `store_name` hanya dikirim untuk admin. |
| Policy | Aturan kepemilikan, misalnya hanya pemilik atau admin yang boleh melihat hasil penilaian. |

## 5. Struktur Repository

```
konsumencerdas/
├── backend/                          # Laravel 13 (REST API)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/          # AssessmentController, TestController, ...
│   │   │   ├── Controllers/Api/V1/Admin/    # IndicatorController, ReportModerationController, ...
│   │   │   ├── Middleware/                  # EnsureRole, EnsurePretestDone
│   │   │   ├── Requests/                    # StoreAssessmentRequest, SubmitTestRequest, ...
│   │   │   └── Resources/                   # AssessmentResource, ModuleResource, ...
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Services/                        # RiskScoringService, TestScoringService, ...
│   ├── database/
│   │   ├── migrations/
│   │   ├── factories/
│   │   └── seeders/                         # IndicatorSeeder, ModuleSeeder, QuestionSeeder,
│   │                                        # ReviewCaseSeeder, DemoDataSeeder, AdminSeeder
│   ├── resources/views/pdf/                 # template Blade khusus untuk PDF surat
│   ├── routes/api.php
│   ├── tests/Unit/                          # RiskScoringServiceTest, TestScoringServiceTest
│   ├── tests/Feature/                       # tes endpoint
│   └── .env.example
├── frontend/                         # Vue 3 + Vite (SPA)
│   ├── src/
│   │   ├── api/                             # axios instance + fungsi per modul (assessments.js, ...)
│   │   ├── components/                      # komponen UI yang dipakai ulang
│   │   ├── layouts/                         # PublicLayout, AdminLayout
│   │   ├── router/index.js                  # route + guard (auth, admin, pretest)
│   │   ├── stores/                          # auth.js, progress.js (Pinia)
│   │   ├── views/                           # halaman: CekToko, Hasil, Edukasi, Simulasi, ...
│   │   └── main.js
│   ├── .env.example
│   └── package.json
├── docs/                             # PRD.md, TECH_STACK.md, ERD.md, API.md, koleksi Postman
└── README.md                         # panduan instalasi
```

## 6. Panduan Instalasi (Windows)

### 6.1 Perangkat lunak yang perlu diinstal

1. **Laragon (Full)**: PHP, MySQL, Composer, dan terminal Cmder. Pastikan `php -v` menunjukkan versi 8.3 atau lebih baru. Jika belum, tambahkan versi PHP baru lewat menu Laragon → PHP → Version.
2. **Node.js 22 LTS** atau lebih baru dari nodejs.org. Periksa dengan `node -v` dan `npm -v`.
3. **Git for Windows**.
4. **Visual Studio Code**, dengan ekstensi yang disarankan: Vue - Official, Laravel Extension Pack, Tailwind CSS IntelliSense, PHP Intelephense.
5. **Postman**.

### 6.2 Menjalankan proyek pertama kali

Jalankan perintah berikut di terminal Laragon (klik **Terminal** di Laragon) setelah menekan **Start All**:

```bash
# 1. Clone repository ke folder www Laragon
cd C:\laragon\www
git clone https://github.com/<organisasi>/konsumencerdas.git
cd konsumencerdas

# 2. Backend
cd backend
composer install
copy .env.example .env
php artisan key:generate
# buat database "konsumencerdas" lewat HeidiSQL, lalu sesuaikan .env
php artisan migrate --seed
php artisan serve            # berjalan di http://localhost:8000

# 3. Frontend (buka terminal baru)
cd C:\laragon\www\konsumencerdas\frontend
npm install
copy .env.example .env
npm run dev                  # berjalan di http://localhost:5173
```

### 6.3 Konfigurasi `.env`

**backend/.env**

```env
APP_NAME=KonsumenCerdas
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=konsumencerdas
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_TOKEN_EXPIRATION=10080   # menit (7 hari)
```

**frontend/.env**

```env
VITE_API_BASE_URL=http://localhost:8000/api/v1
```

CORS di `backend/config/cors.php` hanya mengizinkan `FRONTEND_URL`.

### 6.4 Akun bawaan dari seeder

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@konsumencerdas.test` | `password` |
| Pengguna | `user@konsumencerdas.test` | `password` |

Akun ini hanya untuk lingkungan lokal.

## 7. Konvensi Kerja Tim

| Aspek | Aturan |
| --- | --- |
| Branch | `main` (stabil, siap demo), `dev` (integrasi), `feature/<kode>-<nama>`, misalnya `feature/F1-risk-scorer` |
| Alur | Kerjakan di branch fitur, buat Pull Request ke `dev`, minta review 1 anggota, lalu merge. `dev` digabung ke `main` setiap akhir sprint. |
| Pesan commit | Format Conventional Commits: `feat: ...`, `fix: ...`, `docs: ...`, `test: ...` |
| Penamaan | Tabel `snake_case` jamak (`assessments`), Model `PascalCase` tunggal (`Assessment`), endpoint `kebab-case` jamak (`/community-reports`), komponen Vue `PascalCase` (`RiskResultCard.vue`) |
| Bahasa | Kode dan nama variabel dalam bahasa Inggris. Teks UI dan pesan error dalam bahasa Indonesia. |
| File rahasia | `.env` tidak boleh di-commit. Hanya `.env.example` yang masuk repository. |
| Testing | `php artisan test` wajib lulus sebelum merge ke `dev` |

## 8. Pembagian Peran yang Disarankan (4 orang)

| Peran | Tanggung jawab utama | Teknologi |
| --- | --- | --- |
| Project Manager & Analis | PRD, user stories, AHP, instrumen tes, koordinasi evaluasi | Dokumen, spreadsheet |
| Backend Developer | Migration, Model, Service, endpoint API, unit test | Laravel, MySQL, Pest, Postman |
| Frontend Developer | Halaman Vue, routing, integrasi API, komponen UI | Vue, Pinia, Axios, Tailwind |
| UI/UX & Data | Wireframe, desain visual, dashboard Chart.js, seeder konten, analisis statistik | Figma, Chart.js, SPSS/Excel |

## 9. Sumber

- [Laravel 13 Release Notes](https://laravel.com/docs/13.x/releases): Laravel 13 membutuhkan PHP 8.3 atau lebih baru.
- [Laragon FAQ](https://laragon.org/docs/faq.html): lisensi sejak Laragon 7, dan penggunaan non-komersial tetap gratis.
- [Laravel Herd](https://herd.laravel.com/): alternatif server lokal untuk Windows.
