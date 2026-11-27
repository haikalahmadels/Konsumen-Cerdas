# KonsumenCerdas

Sistem informasi edukasi dan penilaian risiko toko online untuk meningkatkan literasi digital konsumen e-commerce. Capstone Literasi Digital, Sistem Informasi.

- `backend/`: REST API Laravel 13 (`http://localhost:8000/api/v1`)
- `frontend/`: SPA Vue 3 + Vite (`http://localhost:5173`)
- `docs/`: PRD, tech stack, ERD, dokumentasi API, design system, dan rencana implementasi

## Yang perlu diinstal (Windows)

1. **Laragon (Full)**: PHP 8.3 atau lebih baru, MySQL 8, Composer. Cek dengan `php -v` dan `composer -V`.
2. **Node.js 22 LTS** atau lebih baru. Cek dengan `node -v`.
3. **Git for Windows**.

## Menjalankan pertama kali

Buka Laragon, klik **Start All**, lalu buat database kosong bernama `konsumencerdas` (lewat HeidiSQL, atau dari terminal: `mysql -uroot -e "CREATE DATABASE konsumencerdas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`).

```bash
git clone https://github.com/haikalahmadels/Konsumen-Cerdas.git
cd Konsumen-Cerdas

# Backend
cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve            # http://localhost:8000

# Frontend (terminal baru)
cd frontend
npm install
copy .env.example .env
npm run dev                  # http://localhost:5173
```

Pengguna Git Bash: ganti `copy` dengan `cp`.

## Akun bawaan (hanya untuk lokal)

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@konsumencerdas.test` | `password` |
| Pengguna | `user@konsumencerdas.test` | `password` |

## Menjalankan tes

```bash
cd backend && php artisan test     # Pest, memakai SQLite in-memory (tidak butuh MySQL)
cd frontend && npm test            # Vitest
```

Wajib lulus sebelum merge ke `dev` (lihat `docs/TECH_STACK.md` §7).

## Halaman bantu

- `http://localhost:5173/design`: semua komponen design system (hanya saat `npm run dev`).

## Alur kerja Git

`main` (stabil), `dev` (integrasi), `feature/<kode>-<nama>`. Kerjakan di branch fitur, buka Pull Request ke `dev`, minta review 1 anggota, lalu merge. Detail di `docs/TECH_STACK.md` §7.
