# Dokumentasi API
# KonsumenCerdas REST API v1

| Atribut | Keterangan |
| --- | --- |
| Versi dokumen | 1.0 (draf) |
| Tanggal | 27 November 2026 |
| Base URL | `http://localhost:8000/api/v1` |
| Format | JSON (`Content-Type: application/json`, `Accept: application/json`) |
| Autentikasi | Laravel Sanctum, token Bearer |
| Dokumen terkait | `PRD.md`, `TECH_STACK.md`, `ERD.md`, `KonsumenCerdas.postman_collection.json` |

---

## Daftar Isi

1. [Konvensi Umum](#1-konvensi-umum)
2. [Ringkasan Endpoint](#2-ringkasan-endpoint)
3. [Auth & Profil](#3-auth--profil)
4. [Data Master](#4-data-master)
5. [Risk Scorer (F1)](#5-risk-scorer-f1)
6. [Edukasi (F2)](#6-edukasi-f2)
7. [Tes & SUS (F3)](#7-tes--sus-f3)
8. [Simulasi Ulasan (F5)](#8-simulasi-ulasan-f5)
9. [Surat Komplain (F6)](#9-surat-komplain-f6)
10. [Laporan Komunitas (F7)](#10-laporan-komunitas-f7)
11. [Dashboard Publik (F4)](#11-dashboard-publik-f4)
12. [Admin](#12-admin)

---

## 1. Konvensi Umum

### 1.1 Header

Setiap request mengirim header berikut:

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>        # hanya untuk endpoint yang butuh login
```

`Accept: application/json` wajib dikirim. Tanpa header ini, Laravel akan membalas error validasi dengan redirect HTML, bukan JSON.

### 1.2 Tingkat akses

| Label | Arti | Middleware |
| --- | --- | --- |
| **Publik** | Tanpa login | — |
| **Publik+** | Tanpa login, tetapi jika token dikirim, data dikaitkan ke pengguna tersebut | — (controller membaca `auth('sanctum')->user()`) |
| **Pengguna** | Wajib login (peran `user` atau `admin`) | `auth:sanctum` |
| **Admin** | Wajib login dengan peran `admin` | `auth:sanctum`, `role:admin` |

### 1.3 Format respons sukses

Format mengikuti bawaan Laravel API Resource.

**Objek tunggal**

```json
{
  "data": { "id": 1, "name": "Marketplace" }
}
```

**Daftar dengan pagination** (`?page=1&per_page=15`, maksimal `per_page` adalah 50)

```json
{
  "data": [ { "...": "..." } ],
  "links": { "first": "...?page=1", "last": "...?page=4", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "last_page": 4, "per_page": 15, "total": 52 }
}
```

### 1.4 Format respons error

**Validasi gagal (422)**, format bawaan Laravel:

```json
{
  "message": "Email wajib diisi. (dan 1 kesalahan lainnya)",
  "errors": {
    "email": ["Email wajib diisi."],
    "password": ["Password minimal 8 karakter."]
  }
}
```

**Error aturan bisnis.** Ditambahkan field `code` supaya frontend bisa membedakan kasus:

```json
{
  "message": "Selesaikan pre-test terlebih dahulu.",
  "code": "PRETEST_REQUIRED"
}
```

### 1.5 Kode status dan kode error

| HTTP | `code` | Kapan terjadi |
| --- | --- | --- |
| 200 | — | Berhasil |
| 201 | — | Data baru berhasil dibuat |
| 204 | — | Berhasil, tanpa isi respons (logout, hapus) |
| 401 | `UNAUTHENTICATED` | Token tidak ada, salah, atau kedaluwarsa |
| 403 | `FORBIDDEN` | Peran tidak berhak, atau data milik orang lain |
| 403 | `PRETEST_REQUIRED` | Pengguna login belum menyelesaikan pre-test |
| 403 | `POSTTEST_LOCKED` | Syarat membuka post-test belum terpenuhi |
| 403 | `SUS_LOCKED` | Post-test belum dikumpulkan |
| 404 | `NOT_FOUND` | Data tidak ditemukan |
| 409 | `TEST_ALREADY_SUBMITTED` | Tes jenis ini sudah pernah dikumpulkan |
| 409 | `SUS_ALREADY_SUBMITTED` | SUS sudah pernah diisi |
| 409 | `ITEM_ALREADY_ANSWERED` | Item simulasi sudah dijawab |
| 422 | — | Validasi input gagal (lihat `errors`) |
| 422 | `WEIGHTS_SUM_INVALID` | Total bobot indikator aktif ≠ 1,0000 |
| 429 | `TOO_MANY_REQUESTS` | Melewati batas rate limit |
| 500 | `SERVER_ERROR` | Kesalahan server |

### 1.6 Rate limit

| Endpoint | Batas |
| --- | --- |
| `POST /auth/login` | 5 per menit per kombinasi email dan IP |
| `POST /auth/register` | 10 per menit per IP (cukup untuk satu kelas yang mendaftar bersamaan lewat satu jaringan kampus) |
| `POST /assessments` | 30 per menit per IP |
| `POST /community-reports` | 5 per hari per pengguna |
| Endpoint lain | 60 per menit per pengguna atau IP |

### 1.7 Format data

| Jenis | Format | Contoh |
| --- | --- | --- |
| Tanggal dan waktu | ISO 8601 dengan zona waktu | `"2026-11-27T10:15:00+07:00"` |
| Tanggal (filter) | `YYYY-MM-DD` | `?from=2026-06-01` |
| Desimal | Angka JSON (bukan string) | `69.5` |
| Uang | Angka dalam rupiah, tanpa pemisah | `350000` |
| Boolean | `true` / `false` | |

---

## 2. Ringkasan Endpoint

Total ada **74 endpoint**: 33 untuk pengguna/publik (#1–33) dan 41 untuk admin (#34–74).

| # | Method | Endpoint | Akses | Fungsi |
| --- | --- | --- | --- | --- |
| **Auth & Profil** | | | | |
| 1 | POST | `/auth/register` | Publik | Registrasi |
| 2 | POST | `/auth/login` | Publik | Login, mendapatkan token |
| 3 | POST | `/auth/logout` | Pengguna | Mencabut token |
| 4 | GET | `/auth/me` | Pengguna | Data pengguna yang login |
| 5 | GET | `/me/progress` | Pengguna | Status alur evaluasi |
| **Data Master** | | | | |
| 6 | GET | `/platforms` | Publik | Daftar platform |
| 7 | GET | `/product-categories` | Publik | Daftar kategori produk |
| 8 | GET | `/fraud-modes` | Publik | Daftar modus penipuan |
| **Risk Scorer** | | | | |
| 9 | GET | `/risk-indicators` | Publik | Pertanyaan kuesioner dan pilihannya |
| 10 | POST | `/assessments` | Publik+ | Mengirim jawaban, mendapatkan skor |
| 11 | GET | `/assessments/{uuid}` | Publik | Membuka ulang hasil penilaian |
| 12 | GET | `/me/assessments` | Pengguna | Riwayat penilaian |
| **Edukasi** | | | | |
| 13 | GET | `/modules` | Publik | Daftar modul |
| 14 | GET | `/modules/{slug}` | Publik* | Isi modul |
| 15 | POST | `/modules/{slug}/complete` | Pengguna | Menandai modul selesai |
| **Tes & SUS** | | | | |
| 16 | POST | `/tests/{type}/attempts` | Pengguna | Memulai atau melanjutkan tes |
| 17 | POST | `/test-attempts/{id}/submit` | Pengguna | Mengumpulkan jawaban tes |
| 18 | GET | `/me/test-results` | Pengguna | Hasil pre-test, post-test, N-gain |
| 19 | POST | `/sus-responses` | Pengguna | Mengirim kuesioner SUS |
| **Simulasi Ulasan** | | | | |
| 20 | POST | `/review-attempts` | Publik+* | Memulai sesi 10 ulasan |
| 21 | POST | `/review-attempts/{uuid}/answers` | Publik | Menjawab satu ulasan |
| 22 | GET | `/review-attempts/{uuid}` | Publik | Ringkasan hasil sesi |
| **Surat Komplain** | | | | |
| 23 | GET | `/complaint-templates` | Publik | Daftar template |
| 24 | POST | `/complaint-letters/preview` | Publik | Pratinjau teks surat |
| 25 | POST | `/complaint-letters/pdf` | Publik | Mengunduh surat sebagai PDF |
| 26 | GET | `/me/complaint-drafts` | Pengguna | Daftar draf |
| 27 | POST | `/me/complaint-drafts` | Pengguna | Menyimpan draf |
| 28 | GET | `/me/complaint-drafts/{id}` | Pengguna | Detail draf |
| 29 | PUT | `/me/complaint-drafts/{id}` | Pengguna | Mengubah draf |
| 30 | DELETE | `/me/complaint-drafts/{id}` | Pengguna | Menghapus draf |
| **Laporan Komunitas** | | | | |
| 31 | POST | `/community-reports` | Pengguna | Mengirim laporan |
| 32 | GET | `/me/community-reports` | Pengguna | Laporan saya dan statusnya |
| **Dashboard Publik** | | | | |
| 33 | GET | `/stats` | Publik | Semua panel dashboard publik |
| **Admin** | | | | |
| 34 | GET | `/admin/stats` | Admin | Dashboard admin dan hasil evaluasi |
| 35 | GET | `/admin/exports/evaluation` | Admin | Ekspor CSV hasil evaluasi |
| 36 | GET | `/admin/users` | Admin | Daftar peserta dan progresnya |
| 37–41 | GET, POST, PUT, DELETE, PUT | `/admin/risk-indicators`, `/admin/risk-indicators/{id}`, `/admin/risk-indicators/weights` | Admin | CRUD indikator dan update bobot massal |
| 42–44 | POST, PUT, DELETE | `/admin/risk-indicators/{id}/options`, `/admin/indicator-options/{id}` | Admin | CRUD opsi jawaban |
| 45–48 | GET, POST, PUT, DELETE | `/admin/modules` … | Admin | CRUD modul edukasi |
| 49–52 | GET, POST, PUT, DELETE | `/admin/questions` … | Admin | CRUD soal tes |
| 53–56 | GET, POST, PUT, DELETE | `/admin/review-cases` … | Admin | CRUD ulasan simulasi |
| 57–60 | GET, POST, PUT, DELETE | `/admin/complaint-templates` … | Admin | CRUD template surat |
| 61–72 | GET, POST, PUT, DELETE | `/admin/platforms`, `/admin/product-categories`, `/admin/fraud-modes` … | Admin | CRUD data master (4 endpoint × 3 tabel) |
| 73 | GET | `/admin/community-reports` | Admin | Daftar laporan untuk moderasi |
| 74 | PATCH | `/admin/community-reports/{id}` | Admin | Menyetujui atau menolak laporan |

\* Jika request membawa token pengguna yang **belum** menyelesaikan pre-test, endpoint ini membalas `403 PRETEST_REQUIRED`. Pengunjung tanpa token tetap bisa mengakses.

---

## 3. Auth & Profil

### 3.1 `POST /auth/register`

Mendaftarkan pengguna baru dan langsung mengembalikan token. **Akses:** Publik.

**Body**

| Field | Tipe | Wajib | Aturan |
| --- | --- | --- | --- |
| name | string | Ya | Maksimal 100 karakter |
| email | string | Ya | Format email, unik, maksimal 150 karakter |
| password | string | Ya | Minimal 8 karakter |
| password_confirmation | string | Ya | Harus sama dengan `password` |
| research_consent | boolean | Ya | Harus `true` |

```json
{
  "name": "Rina Lestari",
  "email": "rina@mail.test",
  "password": "rahasia123",
  "password_confirmation": "rahasia123",
  "research_consent": true
}
```

**Respons 201**

```json
{
  "data": {
    "user": {
      "id": 12,
      "name": "Rina Lestari",
      "email": "rina@mail.test",
      "role": "user",
      "research_consent": true,
      "created_at": "2026-11-27T10:15:00+07:00"
    },
    "token": "12|Xk9vQ2p...",
    "token_type": "Bearer",
    "expires_at": "2026-12-04T10:15:00+07:00"
  }
}
```

**Error:** 422 (email sudah terdaftar, password tidak cocok, consent bernilai `false`), 429.

### 3.2 `POST /auth/login`

**Akses:** Publik.

**Body**

```json
{ "email": "rina@mail.test", "password": "rahasia123" }
```

**Respons 200:** sama dengan respons register.

**Error 422** (email atau password salah):

```json
{
  "message": "Email atau password salah.",
  "errors": { "email": ["Email atau password salah."] }
}
```

Error lain: 429.

### 3.3 `POST /auth/logout`

Mencabut token yang sedang dipakai. **Akses:** Pengguna. **Respons:** 204.

### 3.4 `GET /auth/me`

**Akses:** Pengguna.

**Respons 200**

```json
{
  "data": {
    "id": 12,
    "name": "Rina Lestari",
    "email": "rina@mail.test",
    "role": "user",
    "research_consent": true,
    "created_at": "2026-11-27T10:15:00+07:00"
  }
}
```

### 3.5 `GET /me/progress`

Status alur evaluasi. Frontend memakainya untuk route guard dan untuk menampilkan checklist langkah. **Akses:** Pengguna.

**Respons 200**

```json
{
  "data": {
    "pretest_done": true,
    "modules_completed": 2,
    "modules_required": 3,
    "simulation_done": true,
    "assessments_count": 1,
    "posttest_unlocked": false,
    "posttest_done": false,
    "sus_done": false,
    "next_step": "Selesaikan 1 modul edukasi lagi untuk membuka post-test."
  }
}
```

`posttest_unlocked` bernilai `true` jika `pretest_done`, `modules_completed ≥ 3`, `simulation_done`, dan `assessments_count ≥ 1` semuanya terpenuhi.

---

## 4. Data Master

### 4.1 `GET /platforms` · `GET /product-categories` · `GET /fraud-modes`

**Akses:** Publik. Ketiganya tanpa pagination.

**Respons 200** (contoh `/fraud-modes`)

```json
{
  "data": [
    { "id": 1, "name": "Barang tidak dikirim", "description": "Pembeli sudah membayar tetapi barang tidak pernah dikirim." },
    { "id": 2, "name": "Transfer di luar platform", "description": "Penjual meminta pembayaran langsung ke rekening atau e-wallet." }
  ]
}
```

`/platforms` dan `/product-categories` hanya berisi `id` dan `name`.

---

## 5. Risk Scorer (F1)

### 5.1 `GET /risk-indicators`

Daftar indikator aktif beserta pilihan jawabannya, diurutkan menurut `sort_order`. **Akses:** Publik.

Bobot, nilai risiko, dan penjelasan **tidak dikirim** di endpoint ini. Tujuannya supaya pengguna menjawab jujur, bukan memilih jawaban demi skor tertentu.

**Respons 200**

```json
{
  "data": [
    {
      "id": 1,
      "code": "I1",
      "question": "Sudah berapa lama akun atau toko ini aktif?",
      "description": "Lihat keterangan 'Bergabung sejak' di profil toko.",
      "options": [
        { "id": 1, "label": "2 tahun atau lebih" },
        { "id": 2, "label": "1–2 tahun" },
        { "id": 3, "label": "3–12 bulan" },
        { "id": 4, "label": "Kurang dari 3 bulan" },
        { "id": 5, "label": "Tidak bisa dicek" }
      ]
    }
  ]
}
```

### 5.2 `POST /assessments`

Mengirim jawaban kuesioner. Server menghitung skor dengan `RiskScoringService`, menyimpan hasilnya, lalu mengembalikan hasil lengkap. **Akses:** Publik+ (jika token dikirim, penilaian disimpan atas nama pengguna).

**Body**

| Field | Tipe | Wajib | Aturan |
| --- | --- | --- | --- |
| platform_id | integer | Ya | Ada di tabel `platforms` |
| product_category_id | integer | Ya | Ada di tabel `product_categories` |
| store_name | string | Tidak | Maksimal 150 karakter |
| answers | array | Ya | Satu item untuk **setiap** indikator aktif |
| answers.*.risk_indicator_id | integer | Ya | Indikator aktif, tidak boleh duplikat |
| answers.*.indicator_option_id | integer | Ya | Opsi milik indikator tersebut |

```json
{
  "platform_id": 2,
  "product_category_id": 1,
  "store_name": "Gadget Murah Official",
  "answers": [
    { "risk_indicator_id": 1, "indicator_option_id": 1 },
    { "risk_indicator_id": 2, "indicator_option_id": 6 },
    { "risk_indicator_id": 3, "indicator_option_id": 9 },
    { "risk_indicator_id": 4, "indicator_option_id": 16 },
    { "risk_indicator_id": 5, "indicator_option_id": 17 },
    { "risk_indicator_id": 6, "indicator_option_id": 21 }
  ]
}
```

**Respons 201**

Contoh ini menunjukkan aturan override (PRD §7.4). Skor 35 seharusnya masuk kategori "Sedang", tetapi karena ada transfer ke rekening pribadi **dan** ajakan bertransaksi di luar platform, kategorinya dinaikkan menjadi "Tinggi".

Jika hanya **satu** red flag muncul, kategori minimal "Sedang". Contohnya, hanya I4 = "Transfer ke rekening pribadi" dengan jawaban lain aman menghasilkan `total_score: 25.0`, `risk_level: "sedang"`, `is_overridden: true`, dan `override_reason: "Penjual meminta transfer ke rekening pribadi, jadi risikonya minimal Sedang."`. Jika skor sudah setinggi atau melebihi batas bawahnya, `is_overridden` bernilai `false` dan `override_reason` bernilai `null`.

```json
{
  "data": {
    "uuid": "9f3c2a1e-6b7d-4c21-9a0e-2f5d8c1b7e44",
    "total_score": 35.0,
    "risk_level": "tinggi",
    "is_overridden": true,
    "message": "Sebaiknya jangan bertransaksi. Ada beberapa tanda bahaya.",
    "override_reason": "Penjual meminta transfer ke rekening pribadi dan mengajak bertransaksi di luar platform.",
    "disclaimer": "Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan.",
    "platform": { "id": 2, "name": "Media sosial" },
    "product_category": { "id": 1, "name": "Elektronik & gadget" },
    "answers": [
      { "code": "I1", "question": "Sudah berapa lama akun atau toko ini aktif?", "option": "2 tahun atau lebih", "weight": 0.15, "risk_value": 0, "weighted_score": 0.0 },
      { "code": "I2", "question": "Seberapa jelas kontak dan alamat toko?", "option": "Lengkap dan terverifikasi", "weight": 0.15, "risk_value": 0, "weighted_score": 0.0 },
      { "code": "I3", "question": "Bagaimana pola ulasan toko ini?", "option": "Bervariasi dan ada foto asli", "weight": 0.20, "risk_value": 0, "weighted_score": 0.0 },
      { "code": "I4", "question": "Metode pembayaran apa yang diminta?", "option": "Transfer ke rekening pribadi", "weight": 0.25, "risk_value": 100, "weighted_score": 25.0 },
      { "code": "I5", "question": "Bagaimana harga dibandingkan harga pasar?", "option": "Wajar", "weight": 0.15, "risk_value": 0, "weighted_score": 0.0 },
      { "code": "I6", "question": "Apakah penjual mengajak bertransaksi di luar platform?", "option": "Ada", "weight": 0.10, "risk_value": 100, "weighted_score": 10.0 }
    ],
    "reasons": [
      { "code": "I4", "explanation": "Transfer ke rekening pribadi tidak dilindungi sistem platform. Uang sulit ditarik kembali jika barang tidak dikirim." },
      { "code": "I6", "explanation": "Ajakan pindah ke WhatsApp atau DM membuat transaksi kehilangan perlindungan platform." }
    ],
    "recommended_modules": [
      { "slug": "metode-pembayaran-aman", "title": "Memilih Metode Pembayaran yang Aman" }
    ],
    "created_at": "2026-11-27T10:20:00+07:00"
  }
}
```

`store_name` tidak dikembalikan di respons ini maupun di endpoint publik lain. Field ini hanya terlihat oleh admin.

**Error:** 422 (indikator tidak lengkap, opsi bukan milik indikatornya, ID tidak ditemukan), 429.

### 5.3 `GET /assessments/{uuid}`

Membuka ulang hasil penilaian. Respons sama dengan 5.2 (status 200). **Akses:** Publik. Siapa pun yang memegang UUID bisa membuka hasilnya. Frontend menyimpan UUID di `localStorage` agar hasil bisa dibuka lagi setelah refresh.

**Error:** 404.

### 5.4 `GET /me/assessments`

Riwayat penilaian milik pengguna, dengan pagination dan diurutkan dari yang terbaru. **Akses:** Pengguna.

**Query:** `page`, `per_page`, `risk_level` (opsional: `rendah`, `sedang`, atau `tinggi`).

**Respons 200**

```json
{
  "data": [
    {
      "uuid": "9f3c2a1e-6b7d-4c21-9a0e-2f5d8c1b7e44",
      "total_score": 35.0,
      "risk_level": "tinggi",
      "is_overridden": true,
      "platform": { "id": 2, "name": "Media sosial" },
      "product_category": { "id": 1, "name": "Elektronik & gadget" },
      "store_name": "Gadget Murah Official",
      "created_at": "2026-11-27T10:20:00+07:00"
    }
  ],
  "links": { "...": "..." },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 1 }
}
```

Di endpoint ini `store_name` dikirim, karena data tersebut milik pengguna sendiri.

---

## 6. Edukasi (F2)

### 6.1 `GET /modules`

**Akses:** Publik. **Query:** `category` (opsional: `hak_konsumen`, `toko_berisiko`, `ulasan_palsu`, `cara_komplain`).

**Respons 200**

```json
{
  "data": [
    {
      "id": 1,
      "slug": "hak-konsumen-dasar",
      "title": "9 Hak Dasar Konsumen",
      "category": "hak_konsumen",
      "summary": "Kenali hak Anda menurut UU Perlindungan Konsumen.",
      "reading_minutes": 4,
      "is_completed": false
    }
  ]
}
```

`is_completed` hanya bernilai `true` atau `false` jika request membawa token. Tanpa token, nilainya `null`.

### 6.2 `GET /modules/{slug}`

**Akses:** Publik* (lihat catatan di Bagian 2).

**Respons 200**

```json
{
  "data": {
    "id": 1,
    "slug": "hak-konsumen-dasar",
    "title": "9 Hak Dasar Konsumen",
    "category": "hak_konsumen",
    "summary": "Kenali hak Anda menurut UU Perlindungan Konsumen.",
    "content": "## Hak atas kenyamanan dan keamanan\n\n...",
    "reading_minutes": 4,
    "is_completed": false
  }
}
```

`content` berformat Markdown. Frontend mengubahnya ke HTML dengan library seperti `markdown-it`, lalu membersihkannya dengan DOMPurify.

**Error:** 403 `PRETEST_REQUIRED`, 404.

### 6.3 `POST /modules/{slug}/complete`

Menandai modul selesai. Endpoint ini idempoten: memanggilnya dua kali tidak menghasilkan error. **Akses:** Pengguna. Tanpa body.

**Respons 200**

```json
{
  "data": { "slug": "hak-konsumen-dasar", "completed_at": "2026-11-27T10:40:00+07:00", "modules_completed": 3 }
}
```

**Error:** 403 `PRETEST_REQUIRED`, 404.

---

## 7. Tes & SUS (F3)

### 7.1 `POST /tests/{type}/attempts`

Memulai tes. Jika pengguna sudah punya attempt yang belum dikumpulkan, server mengembalikan attempt yang sama (fitur lanjutkan tes). Soal dan pilihan diacak per attempt. **Akses:** Pengguna.

**Parameter path:** `type` bernilai `pre` atau `post`.

**Respons 201** (attempt baru) atau **200** (melanjutkan attempt lama)

```json
{
  "data": {
    "attempt_id": 41,
    "type": "pre",
    "started_at": "2026-11-27T10:25:00+07:00",
    "total_questions": 18,
    "questions": [
      {
        "id": 7,
        "competency": "toko_berisiko",
        "case_content": "Toko 'ElektroHemat' bergabung 1 bulan lalu, belum punya ulasan, dan menjual ponsel 50% di bawah harga pasar.",
        "question_text": "Tanda bahaya mana yang paling kuat dari toko ini?",
        "options": [
          { "id": 27, "option_text": "Harga yang jauh di bawah pasar" },
          { "id": 25, "option_text": "Nama toko yang mengandung kata 'Hemat'" },
          { "id": 28, "option_text": "Toko menjual ponsel" },
          { "id": 26, "option_text": "Toko memakai foto produk" }
        ]
      }
    ]
  }
}
```

Kunci jawaban (`is_correct`) dan pembahasan **tidak pernah dikirim** di endpoint ini.

**Error**

| HTTP | `code` | Kondisi |
| --- | --- | --- |
| 409 | `TEST_ALREADY_SUBMITTED` | Tes jenis ini sudah dikumpulkan |
| 403 | `PRETEST_REQUIRED` | Memulai `post` sebelum `pre` selesai |
| 403 | `POSTTEST_LOCKED` | Syarat post-test belum terpenuhi, dengan field `requirements` |
| 422 | — | `type` bukan `pre` atau `post` |

Contoh `POSTTEST_LOCKED`:

```json
{
  "message": "Post-test belum terbuka.",
  "code": "POSTTEST_LOCKED",
  "requirements": {
    "modules_completed": { "current": 2, "required": 3, "met": false },
    "simulation_done": { "met": true },
    "assessments_count": { "current": 1, "required": 1, "met": true }
  }
}
```

### 7.2 `POST /test-attempts/{id}/submit`

Mengumpulkan semua jawaban. Server menilai jawaban, menyimpan skor, dan menghitung N-gain untuk post-test. **Akses:** Pengguna, hanya pemilik attempt.

**Body**

| Field | Tipe | Wajib | Aturan |
| --- | --- | --- | --- |
| answers | array | Ya | Satu item untuk setiap soal di attempt |
| answers.*.question_id | integer | Ya | Soal milik attempt ini, tidak duplikat |
| answers.*.question_option_id | integer | Ya | Opsi milik soal tersebut |

```json
{
  "answers": [
    { "question_id": 7, "question_option_id": 27 },
    { "question_id": 3, "question_option_id": 11 }
  ]
}
```

**Respons 200** (contoh post-test: 14 dari 18 soal benar, skor pre-test 50,00)

```json
{
  "data": {
    "attempt_id": 58,
    "type": "post",
    "score": 77.78,
    "correct_count": 14,
    "total_questions": 18,
    "by_competency": [
      { "competency": "toko_berisiko", "correct": 4, "total": 5 },
      { "competency": "ulasan_palsu", "correct": 4, "total": 5 },
      { "competency": "hak_konsumen", "correct": 3, "total": 4 },
      { "competency": "langkah_komplain", "correct": 3, "total": 4 }
    ],
    "pretest_score": 50.0,
    "n_gain": 0.5556,
    "n_gain_category": "sedang",
    "submitted_at": "2026-12-03T14:05:00+07:00"
  }
}
```

Skor dihitung sebagai `correct_count / total_questions × 100`. Untuk pre-test, field `pretest_score`, `n_gain`, dan `n_gain_category` bernilai `null`.

**Error:** 403 `FORBIDDEN` (bukan pemilik attempt), 409 `TEST_ALREADY_SUBMITTED`, 422 (jawaban tidak lengkap atau opsi tidak cocok dengan soalnya).

### 7.3 `GET /me/test-results`

**Akses:** Pengguna. Pembahasan soal baru dikirim setelah post-test dikumpulkan.

**Respons 200**

```json
{
  "data": {
    "pre": { "score": 50.0, "submitted_at": "2026-11-27T10:50:00+07:00" },
    "post": { "score": 77.78, "submitted_at": "2026-12-03T14:05:00+07:00" },
    "n_gain": 0.5556,
    "n_gain_category": "sedang",
    "review": [
      {
        "question_id": 7,
        "question_text": "Tanda bahaya mana yang paling kuat dari toko ini?",
        "your_option": "Harga yang jauh di bawah pasar",
        "correct_option": "Harga yang jauh di bawah pasar",
        "is_correct": true,
        "explanation": "Harga jauh di bawah pasar dari toko baru tanpa ulasan adalah pola umum toko fiktif."
      }
    ]
  }
}
```

Jika tes belum dikerjakan, `pre` atau `post` bernilai `null`, dan `review` berupa array kosong sampai post-test dikumpulkan.

### 7.4 `POST /sus-responses`

**Akses:** Pengguna.

**Body:** `q1` sampai `q10`, masing-masing integer 1–5 dan wajib diisi.

```json
{ "q1": 4, "q2": 2, "q3": 4, "q4": 2, "q5": 4, "q6": 2, "q7": 4, "q8": 2, "q9": 4, "q10": 2 }
```

**Respons 201**

```json
{ "data": { "sus_score": 75.0, "created_at": "2026-12-03T14:10:00+07:00" } }
```

Rumus: butir ganjil dihitung `nilai − 1`, butir genap dihitung `5 − nilai`. Hasilnya dijumlahkan lalu dikalikan 2,5. Pada contoh di atas: (5 × 3) + (5 × 3) = 30, lalu 30 × 2,5 = 75.

**Error:** 403 `SUS_LOCKED`, 409 `SUS_ALREADY_SUBMITTED`, 422.

---

## 8. Simulasi Ulasan (F5)

### 8.1 `POST /review-attempts`

Memulai sesi berisi 10 ulasan acak dari bank yang aktif. **Akses:** Publik+* (lihat catatan di Bagian 2). Tanpa body.

**Respons 201**

```json
{
  "data": {
    "uuid": "2b8e7f10-1c3a-4d55-8a6b-0e9f3d2c4a71",
    "total_items": 10,
    "started_at": "2026-11-27T11:00:00+07:00",
    "items": [
      {
        "position": 1,
        "reviewer_name": "d***a",
        "product_name": "Earbuds Nirkabel X2",
        "rating": 5,
        "review_text": "Kualitas premium, terbaik di kelasnya, wajib punya! Dijamin tidak akan menyesal!!",
        "posted_label": "2 jam lalu"
      }
    ]
  }
}
```

`is_fake`, `red_flags`, dan `explanation` tidak dikirim sebelum item dijawab. ID ulasan (`review_case_id`) juga tidak pernah dikirim ke browser, karena urutan ID bisa membocorkan jawaban; item dirujuk dengan `position` (1–10) di dalam sesi. *(Diubah saat F5.)*

### 8.2 `POST /review-attempts/{uuid}/answers`

Menjawab satu ulasan. **Akses:** Publik (cukup memegang UUID).

**Body**

```json
{ "position": 1, "answer_is_fake": true }
```

**Respons 200**

```json
{
  "data": {
    "position": 1,
    "is_correct": true,
    "is_fake": true,
    "red_flags": [
      { "tag": "pujian_generik", "label": "Pujian umum tanpa isi" },
      { "tag": "tanpa_detail_produk", "label": "Tidak menyebut detail produk" }
    ],
    "explanation": "Ulasan tidak menyebut satu pun fitur earbuds. Isinya hanya pujian umum yang bisa ditempel di produk apa saja.",
    "answered_count": 1,
    "correct_count": 1,
    "is_finished": false
  }
}
```

**Error:** 404 (UUID tidak ada, atau item bukan bagian dari sesi ini), 409 `ITEM_ALREADY_ANSWERED`, 422.

`red_flags` berisi `tag` dan `label` (kosakata tetap di `App\Support\RedFlags`), supaya frontend tidak perlu menyimpan daftar label sendiri. *(Diubah saat F5.)*

### 8.3 `GET /review-attempts/{uuid}`

Ringkasan sesi. Setelah `is_finished = true`, respons juga berisi analisis red flag. **Akses:** Publik.

Respons juga berisi `started_at` dan `items` (urutan tetap, kolom sama seperti 8.1 ditambah `result`). `result` bernilai `null` untuk ulasan yang belum dijawab, dan berisi `answer_is_fake`, `is_correct`, `is_fake`, `red_flags`, `explanation` untuk yang sudah dijawab. Dengan ini sesi bisa dilanjutkan setelah halaman dimuat ulang. *(Ditambahkan saat F5.)*

**Respons 200**

```json
{
  "data": {
    "uuid": "2b8e7f10-1c3a-4d55-8a6b-0e9f3d2c4a71",
    "total_items": 10,
    "answered_count": 10,
    "correct_count": 7,
    "is_finished": true,
    "missed_red_flags": [
      { "tag": "waktu_berdekatan", "label": "Banyak ulasan di waktu berdekatan", "missed": 2 },
      { "tag": "akun_baru", "label": "Akun pengulas baru", "missed": 1 }
    ],
    "recommended_modules": [
      { "slug": "mengenali-ulasan-palsu", "title": "Cara Mengenali Ulasan Palsu" }
    ],
    "finished_at": "2026-11-27T11:08:00+07:00"
  }
}
```

---

## 9. Surat Komplain (F6)

### 9.1 `GET /complaint-templates`

**Akses:** Publik. **Query:** `target` (opsional: `penjual`, `platform`, `lembaga`).

**Respons 200**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Komplain barang tidak dikirim ke penjual",
      "target": "penjual",
      "placeholders": ["nama_pengirim", "kontak_pengirim", "nama_toko", "platform", "nomor_pesanan", "tanggal_transaksi", "nama_produk", "nominal", "jenis_masalah", "kronologi", "tuntutan", "batas_waktu_hari", "daftar_bukti"],
      "legal_basis": "UU No. 8 Tahun 1999 Pasal 4 dan Pasal 19"
    }
  ]
}
```

`placeholders` diambil server dari pola `{{...}}` di dalam `body` template. Frontend memakainya untuk membangun form.

### 9.2 `POST /complaint-letters/preview`

Menggabungkan template dengan isian pengguna, lalu mengembalikan teks surat. Data **tidak disimpan**. **Akses:** Publik.

**Body**

| Field | Tipe | Wajib | Aturan |
| --- | --- | --- | --- |
| complaint_template_id | integer | Ya | Template aktif |
| form_data | object | Ya | Kunci sesuai `placeholders`. Setiap nilai berupa string, maksimal 1.000 karakter |

```json
{
  "complaint_template_id": 1,
  "form_data": {
    "nama_pengirim": "Rina Lestari",
    "kontak_pengirim": "rina@mail.test",
    "nama_toko": "Gadget Murah Official",
    "platform": "Marketplace",
    "nomor_pesanan": "INV/20261120/0042",
    "tanggal_transaksi": "20 November 2026",
    "nama_produk": "Earbuds Nirkabel X2",
    "nominal": "350000",
    "jenis_masalah": "Barang tidak dikirim",
    "kronologi": "Saya membayar pada 20 November 2026. Sampai hari ini status pesanan belum berubah dan penjual tidak membalas pesan.",
    "tuntutan": "Pengembalian dana penuh",
    "batas_waktu_hari": "7",
    "daftar_bukti": "Bukti pembayaran, tangkapan layar percakapan"
  }
}
```

**Respons 200**

```json
{
  "data": {
    "subject": "Komplain Pesanan INV/20261120/0042 – Barang Tidak Dikirim",
    "body": "Kepada Yth.\nPengelola Toko Gadget Murah Official\n\nDengan hormat,\n\nSaya, Rina Lestari, ...",
    "disclaimer": "Surat ini adalah template bantu, bukan nasihat hukum.",
    "missing_placeholders": []
  }
}
```

`missing_placeholders` berisi daftar placeholder yang belum diisi. Placeholder yang kosong tetap ditampilkan di surat sebagai `[belum diisi]`.

### 9.3 `POST /complaint-letters/pdf`

Body sama dengan 9.2. **Akses:** Publik.

**Respons 200:** file biner dengan header berikut:

```http
Content-Type: application/pdf
Content-Disposition: attachment; filename="surat-komplain-INV-20261120-0042.pdf"
```

Di frontend, panggil endpoint ini dengan Axios `responseType: 'blob'`, lalu buat tautan unduhan dari blob tersebut.

### 9.4 Draf surat: `/me/complaint-drafts`

**Akses:** Pengguna, dan hanya untuk draf milik sendiri.

| Method | Endpoint | Body | Respons |
| --- | --- | --- | --- |
| GET | `/me/complaint-drafts` | — | 200, daftar draf dengan pagination |
| POST | `/me/complaint-drafts` | `title`, `complaint_template_id`, `form_data` | 201 |
| GET | `/me/complaint-drafts/{id}` | — | 200 |
| PUT | `/me/complaint-drafts/{id}` | `title`, `complaint_template_id`, `form_data` | 200 |
| DELETE | `/me/complaint-drafts/{id}` | — | 204 |

**Contoh respons POST 201**

```json
{
  "data": {
    "id": 5,
    "title": "Komplain earbuds November",
    "complaint_template": { "id": 1, "name": "Komplain barang tidak dikirim ke penjual", "target": "penjual", "placeholders": ["nama_pengirim", "..."], "legal_basis": "UU No. 8 Tahun 1999 Pasal 4 huruf h dan Pasal 19" },
    "template_active": true,
    "form_data": { "nama_pengirim": "Rina Lestari", "...": "..." },
    "created_at": "2026-11-27T11:20:00+07:00",
    "updated_at": "2026-11-27T11:20:00+07:00"
  }
}
```

**Error:** 403 (draf milik orang lain), 404, 422 (termasuk "Batas 50 draf tercapai.").

`form_data` memakai aturan yang sama dengan 9.2. Draf tetap bisa dibuka, diubah, dan diunduh sebagai PDF oleh pemiliknya walaupun template-nya sudah dinonaktifkan atau dihapus admin (`template_active: false`). Untuk 9.2 dan 9.3, template nonaktif hanya diterima dari pengguna login yang punya draf dengan template tersebut.

---

## 10. Laporan Komunitas (F7)

### 10.1 `POST /community-reports`

**Akses:** Pengguna. Rate limit 5 laporan per hari.

**Body**

| Field | Tipe | Wajib | Aturan |
| --- | --- | --- | --- |
| platform_id | integer | Ya | Ada di `platforms` |
| product_category_id | integer | Ya | Ada di `product_categories` |
| fraud_mode_id | integer | Ya | Ada di `fraud_modes` |
| chronology | string | Ya | 30–1.000 karakter |
| loss_amount | number | Tidak | 0–999.999.999 |
| store_name | string | Tidak | Maksimal 150 karakter |

```json
{
  "platform_id": 2,
  "product_category_id": 1,
  "fraud_mode_id": 2,
  "chronology": "Penjual menawarkan diskon tambahan jika saya transfer langsung ke rekening pribadi. Setelah transfer, akun penjual menghilang.",
  "loss_amount": 350000,
  "store_name": "Gadget Murah Official"
}
```

**Respons 201**

```json
{
  "data": {
    "id": 33,
    "status": "pending",
    "message": "Terima kasih. Laporan Anda akan ditinjau admin sebelum masuk statistik.",
    "created_at": "2026-11-27T11:30:00+07:00"
  }
}
```

**Error:** 422, 429 (`TOO_MANY_REQUESTS`, "Batas 5 laporan per hari tercapai. Coba lagi besok."). Batas dihitung dari laporan pengguna di database dalam 24 jam terakhir, bukan dari cache. `status`, `admin_note`, dan `reviewed_by` dari request diabaikan; laporan baru selalu `pending`.

### 10.2 `GET /me/community-reports`

**Akses:** Pengguna. Pagination tersedia.

**Respons 200**

```json
{
  "data": [
    {
      "id": 33,
      "platform": { "id": 2, "name": "Media sosial" },
      "product_category": { "id": 1, "name": "Elektronik & gadget" },
      "fraud_mode": { "id": 2, "name": "Transfer di luar platform" },
      "store_name": "Gadget Murah Official",
      "chronology": "Penjual menawarkan diskon tambahan ...",
      "loss_amount": 350000,
      "status": "approved",
      "admin_note": null,
      "created_at": "2026-11-27T11:30:00+07:00"
    }
  ],
  "links": { "...": "..." },
  "meta": { "...": "..." }
}
```

---

## 11. Dashboard Publik (F4)

### 11.1 `GET /stats`

Semua panel dashboard publik dalam satu request. Datanya agregat, tanpa nama toko dan tanpa data pribadi. **Akses:** Publik.

**Query**

| Parameter | Default | Keterangan |
| --- | --- | --- |
| from | 6 bulan lalu | `YYYY-MM-DD` |
| to | hari ini | `YYYY-MM-DD` |
| real_only | `false` | `true` untuk mengabaikan data seed (`is_seed = 1`) |

**Respons 200** (angka hanya contoh)

```json
{
  "data": {
    "period": { "from": "2026-06-01", "to": "2026-11-27", "real_only": false },
    "summary": {
      "total_assessments": 184,
      "approved_reports": 41,
      "high_risk_percentage": 32.6
    },
    "risk_distribution": [
      { "risk_level": "rendah", "count": 71 },
      { "risk_level": "sedang", "count": 53 },
      { "risk_level": "tinggi", "count": 60 }
    ],
    "monthly_trend": [
      { "month": "2026-06", "assessments": 12, "reports": 3 },
      { "month": "2026-07", "assessments": 20, "reports": 5 }
    ],
    "top_fraud_modes": [
      { "fraud_mode": "Transfer di luar platform", "count": 14 },
      { "fraud_mode": "Barang tidak dikirim", "count": 11 }
    ],
    "risky_categories": [
      { "product_category": "Elektronik & gadget", "avg_score": 54.2, "assessments": 48 },
      { "product_category": "Tiket & voucher", "avg_score": 51.7, "assessments": 19 }
    ],
    "top_indicators": [
      { "code": "I4", "name": "Metode pembayaran", "high_value_count": 63 },
      { "code": "I3", "name": "Pola ulasan", "high_value_count": 57 }
    ],
    "contains_seed_data": true
  }
}
```

`top_indicators.high_value_count` adalah jumlah jawaban dengan `risk_value_snapshot ≥ 50`. Jika `contains_seed_data` bernilai `true`, frontend wajib menampilkan label "Sebagian data adalah data contoh".

---

## 12. Admin

Semua endpoint di bagian ini memakai prefix `/admin` dan middleware `auth:sanctum` + `role:admin`. Request dari non-admin dibalas `403 FORBIDDEN`.

### 12.1 `GET /admin/stats`

Panel tambahan khusus admin. Query sama dengan `/stats`.

**Respons 200**

```json
{
  "data": {
    "evaluation": {
      "participants": { "registered": 42, "pretest_done": 38, "posttest_done": 33, "sus_done": 32 },
      "avg_pretest": 52.4,
      "avg_posttest": 74.1,
      "avg_n_gain": 0.4559,
      "n_gain_distribution": [
        { "category": "tinggi", "count": 6 },
        { "category": "sedang", "count": 19 },
        { "category": "rendah", "count": 8 }
      ],
      "by_competency": [
        { "competency": "toko_berisiko", "avg_pre": 55.0, "avg_post": 78.8 },
        { "competency": "ulasan_palsu", "avg_pre": 46.7, "avg_post": 72.1 }
      ],
      "avg_sus": 76.3
    },
    "simulation": {
      "sessions_finished": 57,
      "avg_accuracy": 68.4,
      "most_missed_red_flags": [
        { "tag": "waktu_berdekatan", "label": "Banyak ulasan di waktu berdekatan", "missed": 49 }
      ]
    },
    "moderation": { "pending_reports": 4 }
  }
}
```

Angka di atas hanya contoh. Nilai `avg_n_gain` adalah rata-rata N-gain per peserta, bukan N-gain dari rata-rata skor.

### 12.2 `GET /admin/exports/evaluation`

Mengunduh CSV hasil evaluasi untuk dianalisis di SPSS atau Excel.

**Query:** `completed_only` (default `true`: hanya peserta yang sudah menyelesaikan pre-test dan post-test).

**Respons 200**

```http
Content-Type: text/csv; charset=UTF-8
Content-Disposition: attachment; filename="evaluasi-konsumencerdas-2026-12-10.csv"
```

```csv
user_id,pre_score,post_score,n_gain,n_gain_category,sus_score,pre_toko_berisiko,post_toko_berisiko,pre_ulasan_palsu,post_ulasan_palsu,pre_hak_konsumen,post_hak_konsumen,pre_langkah_komplain,post_langkah_komplain
12,50.00,77.78,0.5556,sedang,75.00,40.00,80.00,40.00,80.00,75.00,75.00,50.00,75.00
```

File ini tidak berisi nama atau email. Skor per kompetensi berskala 0–100.

### 12.3 `GET /admin/users`

Daftar peserta beserta progresnya. **Query:** `page`, `per_page`, `search` (nama atau email).

**Respons 200**

```json
{
  "data": [
    {
      "id": 12,
      "name": "Rina Lestari",
      "email": "rina@mail.test",
      "role": "user",
      "progress": { "pretest_done": true, "modules_completed": 4, "simulation_done": true, "posttest_done": true, "sus_done": true },
      "created_at": "2026-11-27T10:15:00+07:00"
    }
  ],
  "links": { "...": "..." },
  "meta": { "...": "..." }
}
```

### 12.4 Indikator dan bobot risk scorer

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/admin/risk-indicators` | Semua indikator (aktif dan nonaktif) dengan opsi **lengkap**: `risk_value`, `explanation`, `red_flag_key`, serta `weight_total` di `meta` |
| POST | `/admin/risk-indicators` | Membuat indikator baru |
| PUT | `/admin/risk-indicators/{id}` | Mengubah indikator |
| DELETE | `/admin/risk-indicators/{id}` | Soft delete |
| PUT | `/admin/risk-indicators/weights` | Update semua bobot sekaligus (hasil AHP) |

**Body POST/PUT `/admin/risk-indicators`**

| Field | Tipe | Wajib | Aturan |
| --- | --- | --- | --- |
| code | string | Ya | Maksimal 5 karakter, unik |
| question | string | Ya | Maksimal 255 karakter |
| description | string | Tidak | |
| weight | number | Ya | 0–1, maksimal 4 desimal |
| sort_order | integer | Tidak | |
| is_active | boolean | Tidak | Default `true` |
| edu_module_id | integer | Tidak | Ada di `edu_modules` |

Perubahan bobot satu per satu boleh membuat total ≠ 1. Dalam kondisi itu, `POST /assessments` akan menolak dengan `422 WEIGHTS_SUM_INVALID` sampai bobot diperbaiki. Gunakan endpoint `weights` untuk mengubah semua bobot sekaligus.

**`PUT /admin/risk-indicators/weights`**

```json
{
  "weights": [
    { "id": 1, "weight": 0.1210 },
    { "id": 2, "weight": 0.1385 },
    { "id": 3, "weight": 0.2044 },
    { "id": 4, "weight": 0.2967 },
    { "id": 5, "weight": 0.1263 },
    { "id": 6, "weight": 0.1131 }
  ],
  "consistency_ratio": 0.064,
  "note": "Hasil AHP 4 pakar, Desember 2026"
}
```

Aturan: harus mencakup semua indikator aktif, total bobot = 1,0000 (toleransi ±0,0001), dan `consistency_ratio` < 0,10. Bobot di contoh ini hanya ilustrasi.

**Respons 200:** daftar indikator dengan bobot baru.

**Error:** 422 `WEIGHTS_SUM_INVALID`, atau 422 jika `consistency_ratio` ≥ 0,10.

Penilaian lama tidak berubah, karena skornya memakai `weight_snapshot` (lihat ERD).

### 12.5 Opsi jawaban indikator

| Method | Endpoint | Body |
| --- | --- | --- |
| POST | `/admin/risk-indicators/{id}/options` | `label` (wajib), `risk_value` (wajib, 0–100), `explanation`, `red_flag_key` (`personal_account`, `off_platform`, atau `null`), `sort_order` |
| PUT | `/admin/indicator-options/{id}` | Sama dengan POST |
| DELETE | `/admin/indicator-options/{id}` | — (soft delete, respons 204) |

### 12.6 CRUD konten

Kelima sumber daya berikut memakai pola yang sama:

| Method | Pola endpoint | Respons |
| --- | --- | --- |
| GET | `/admin/{resource}` | 200, dengan pagination dan query `search` |
| POST | `/admin/{resource}` | 201 |
| PUT | `/admin/{resource}/{id}` | 200 |
| DELETE | `/admin/{resource}/{id}` | 204 |

**Field per sumber daya**

| `{resource}` | Field body (* = wajib) | Validasi khusus |
| --- | --- | --- |
| `modules` | `title`*, `slug`*, `category`*, `summary`*, `content`*, `reading_minutes`, `sort_order`, `is_published` | `slug` unik, huruf kecil dan tanda hubung |
| `questions` | `competency`*, `case_content`, `question_text`*, `explanation`, `is_active`, `options`* (array `{label, option_text, is_correct}`) | Tepat 4 opsi, tepat 1 `is_correct = true` |
| `review-cases` | `reviewer_name`*, `product_name`*, `rating`* (1–5), `review_text`*, `posted_label`, `is_fake`*, `red_flags` (array string), `explanation`*, `edu_module_id`, `is_active` | Nama dan produk harus fiktif (pemeriksaan manual oleh admin) |
| `complaint-templates` | `name`*, `target`* (`penjual`, `platform`, `lembaga`), `body`*, `legal_basis`, `is_active` | `body` minimal berisi 1 placeholder `{{...}}` |
| `platforms`, `product-categories`, `fraud-modes` | `name`* (+ `description` untuk `fraud-modes`) | `name` unik. DELETE ditolak dengan 409 jika data masih dipakai |

**Contoh POST `/admin/questions`**

```json
{
  "competency": "ulasan_palsu",
  "case_content": "Toko A punya 120 ulasan bintang 5 yang semuanya diunggah pada tanggal yang sama.",
  "question_text": "Apa kesimpulan paling tepat?",
  "explanation": "Banyak ulasan di waktu berdekatan adalah ciri umum ulasan yang dibeli.",
  "is_active": true,
  "options": [
    { "label": "A", "option_text": "Toko sangat populer", "is_correct": false },
    { "label": "B", "option_text": "Ulasan kemungkinan tidak asli", "is_correct": true },
    { "label": "C", "option_text": "Produk pasti berkualitas", "is_correct": false },
    { "label": "D", "option_text": "Tidak ada yang mencurigakan", "is_correct": false }
  ]
}
```

### 12.7 Moderasi laporan

**`GET /admin/community-reports`**

Query: `status` (`pending`, `approved`, `rejected`; default `pending`), `page`, `per_page`.

Respons berisi semua field laporan, **termasuk** `store_name` dan `user` (`id`, `name`), ditambah `reviewed_by` dan `reviewed_at`.

**`PATCH /admin/community-reports/{id}`**

```json
{ "status": "approved", "admin_note": "Kronologi jelas dan sesuai modus." }
```

| Field | Aturan |
| --- | --- |
| status | Wajib, bernilai `approved` atau `rejected` |
| admin_note | Wajib jika `status = rejected`, maksimal 500 karakter |

**Respons 200:** laporan yang sudah diperbarui, dengan `reviewed_by` dan `reviewed_at` terisi.

Daftar diurutkan dari laporan terlama (antrean). Laporan yang sudah dimoderasi boleh dimoderasi ulang; `/stats` selalu memakai status terakhir dan hanya menghitung `approved`. `moderation.pending_reports` di `/admin/stats` menghitung seluruh antrean, tanpa filter tanggal.

---

## Lampiran A. Penamaan Route Laravel

```php
// routes/api.php (ringkas)
Route::prefix('v1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('platforms', [MasterController::class, 'platforms']);
    Route::get('product-categories', [MasterController::class, 'productCategories']);
    Route::get('fraud-modes', [MasterController::class, 'fraudModes']);

    Route::get('risk-indicators', [RiskIndicatorController::class, 'index']);
    Route::post('assessments', [AssessmentController::class, 'store'])->middleware('throttle:assessments');
    Route::get('assessments/{assessment:uuid}', [AssessmentController::class, 'show']);

    Route::get('modules', [EduModuleController::class, 'index']);
    Route::get('modules/{module:slug}', [EduModuleController::class, 'show'])->middleware('pretest.done.if.auth');

    Route::post('review-attempts', [ReviewAttemptController::class, 'store'])->middleware('pretest.done.if.auth');
    Route::get('review-attempts/{reviewAttempt:uuid}', [ReviewAttemptController::class, 'show']);
    Route::post('review-attempts/{reviewAttempt:uuid}/answers', [ReviewAttemptController::class, 'answer']);

    Route::get('complaint-templates', [ComplaintTemplateController::class, 'index']);
    Route::post('complaint-letters/preview', [ComplaintLetterController::class, 'preview']);
    Route::post('complaint-letters/pdf', [ComplaintLetterController::class, 'pdf']);

    Route::get('stats', [StatsController::class, 'public']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::get('me/progress', [ProgressController::class, 'show']);
        Route::get('me/assessments', [AssessmentController::class, 'mine']);
        Route::post('modules/{module:slug}/complete', [EduModuleController::class, 'complete'])->middleware('pretest.done');
        Route::post('tests/{type}/attempts', [TestController::class, 'start'])->whereIn('type', ['pre', 'post']);
        Route::post('test-attempts/{testAttempt}/submit', [TestController::class, 'submit']);
        Route::get('me/test-results', [TestController::class, 'results']);
        Route::post('sus-responses', [SusController::class, 'store']);
        Route::apiResource('me/complaint-drafts', ComplaintDraftController::class);
        Route::post('community-reports', [CommunityReportController::class, 'store'])->middleware('throttle:reports');
        Route::get('me/community-reports', [CommunityReportController::class, 'mine']);

        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('stats', [Admin\StatsController::class, 'show']);
            Route::get('exports/evaluation', [Admin\ExportController::class, 'evaluation']);
            Route::get('users', [Admin\UserController::class, 'index']);
            Route::put('risk-indicators/weights', [Admin\RiskIndicatorController::class, 'updateWeights']);
            Route::apiResource('risk-indicators', Admin\RiskIndicatorController::class)->except('show');
            Route::post('risk-indicators/{riskIndicator}/options', [Admin\IndicatorOptionController::class, 'store']);
            Route::apiResource('indicator-options', Admin\IndicatorOptionController::class)->only(['update', 'destroy']);
            Route::apiResource('modules', Admin\EduModuleController::class)->except('show');
            Route::apiResource('questions', Admin\QuestionController::class)->except('show');
            Route::apiResource('review-cases', Admin\ReviewCaseController::class)->except('show');
            Route::apiResource('complaint-templates', Admin\ComplaintTemplateController::class)->except('show');
            Route::apiResource('platforms', Admin\PlatformController::class)->except('show');
            Route::apiResource('product-categories', Admin\ProductCategoryController::class)->except('show');
            Route::apiResource('fraud-modes', Admin\FraudModeController::class)->except('show');
            Route::get('community-reports', [Admin\ReportModerationController::class, 'index']);
            Route::patch('community-reports/{communityReport}', [Admin\ReportModerationController::class, 'update']);
        });
    });
});
```

`PUT risk-indicators/weights` didaftarkan **sebelum** `apiResource('risk-indicators')`, supaya kata `weights` tidak dianggap sebagai `{id}`.

## Lampiran B. Pemetaan Endpoint ke User Story (PRD)

| User story | Endpoint |
| --- | --- |
| US-0.1, US-0.2 | 1–4 |
| US-0.3 | 37–72 |
| US-1.1, US-1.2 | 9, 10, 11 |
| US-1.3 | 12 |
| US-2.1, US-2.2 | 13, 14, 15 |
| US-3.1, US-3.2 | 5, 16, 17, 18 |
| US-3.3 | 19 |
| US-3.4 | 35 |
| US-4.1 | 33 |
| US-4.2 | 34 |
| US-5.1 | 20, 21, 22 |
| US-6.1 | 23–30 |
| US-7.1 | 31, 32 |
| US-7.2 | 73, 74 |
