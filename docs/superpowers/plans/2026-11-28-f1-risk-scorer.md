# F1 Risk Scorer Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A visitor answers 6 weighted questions about a store and gets a 0–100 score, a Rendah/Sedang/Tinggi category with red-flag overrides, reasons, and next steps; signed-in users keep a history; admins edit indicators, options and AHP weights.

**Architecture:** Backend follows TECH_STACK §4: Form Request → thin Controller → `RiskScoringService` (all math and override rules) → Eloquent → API Resource. Weights and option values live in the DB and are snapshotted into `assessment_answers`. Frontend: a URL-driven stepper (`/cek-toko?langkah=N`) builds the answers, posts once, and routes to `/cek-toko/hasil/:uuid`, which renders the DESIGN_SYSTEM §6.1 result layout. Admin pages live under `AdminLayout` at `/admin/indikator`.

**Tech Stack:** Laravel 13, Pest, Sanctum (from F0); Vue 3, Pinia, Axios client and design-system components (from design-system and F0 plans).

**Spec:** `docs/PRD.md` §6 F1, §7; `docs/API.md` §1, §4.1 (platforms, product-categories only), §5, §12.4–12.5; `docs/ERD.md` §4.2–4.3, §7; `docs/DESIGN_SYSTEM.md` §6.1, §8. **Decisions made 2026-11-28 (override the PRD where they differ; Task 6 updates the docs):**
- **Red-flag floor:** exactly one of `personal_account` (I4) / `off_platform` (I6) → category at least **Sedang**; both → **Tinggi**. `is_overridden = true` only when the rule actually raised the category.
- **I5 gets 4 options:** Wajar → 0 · ≤20% di bawah pasar → 30 · 21–40% di bawah pasar → 60 · >40% di bawah pasar → 90. Total options = 22.
- **Scope:** F1 includes admin CRUD for indicators, options and weights (API #37–44). Admin CRUD for platforms/categories/fraud modes (#61–72) and `GET /fraud-modes` move to F7. F1 creates the bare `edu_modules` table (ERD §4.4 columns, no endpoints) only because `risk_indicators.edu_module_id` references it; F2 owns its content and endpoints. Until F2 seeds modules, `recommended_modules` is `[]`.

## Global Constraints

- Score: `Σ(weight × risk_value)`, rounded to 2 decimals; bands `≤ 30` rendah, `≤ 60` sedang, else tinggi (PRD §7.3).
- Active weights must sum to 1.0000 ± 0.0001, else `POST /assessments` → 422 `{ message: "Bobot indikator belum valid. Hubungi admin.", code: "WEIGHTS_SUM_INVALID" }`.
- Level messages (PRD §7.3, exact): rendah "Relatif aman. Tetap gunakan pembayaran resmi platform." · sedang "Waspada. Cek ulang ulasan dan identitas toko sebelum membayar." · tinggi "Sebaiknya jangan bertransaksi. Ada beberapa tanda bahaya."
- Override reasons (exact): both "Penjual meminta transfer ke rekening pribadi dan mengajak bertransaksi di luar platform." · I4 only "Penjual meminta transfer ke rekening pribadi, jadi risikonya minimal Sedang." · I6 only "Penjual mengajak bertransaksi di luar platform, jadi risikonya minimal Sedang."
- Disclaimer copy as in DESIGN_SYSTEM; `store_name` never returned by public endpoints (only `/me/assessments` and admin).
- `GET /risk-indicators` never sends weight, risk_value, explanation, red_flag_key.
- Public IDs are UUIDs (`assessments.uuid`); route model binding by `uuid`.
- Rate limit `POST /assessments` 30/min per IP.
- Snapshot rule: changing weights/options never changes stored assessments.
- Frontend: one question per step on every width (PRD §8 "maks 1 layar per langkah"); step in the URL query `langkah` so browser Back goes to the previous step (UI/UX Pro Max: back-button); `StepProgress` visible; answers survive a refresh within the session (`sessionStorage` key `kc-cek-toko`, try/catch); Kiko moods on the result page: rendah `happy`, sedang `thinking`, tinggi `caution`; admin weights edited all at once (UI/UX Pro Max: bulk edit), tables become cards below `md` (UI/UX Pro Max: table handling).
- No emoji icons; Lucide only. All copy Indonesian.

## Seed data (IndicatorSeeder, exact)

Weights are the PRD initial values; final values come from AHP via the admin weights page. Options listed as `label → risk_value [red_flag_key]: explanation` (explanation only for values ≥ 50).

| Code | Question | Description (hint) | Weight |
| --- | --- | --- | --- |
| I1 | Sudah berapa lama akun atau toko ini aktif? | Lihat keterangan "Bergabung sejak" di profil toko. | 0.15 |
| I2 | Seberapa jelas kontak dan alamat toko? | Cek apakah ada alamat, nomor yang bisa dihubungi, dan tanda terverifikasi. | 0.15 |
| I3 | Bagaimana pola ulasan toko ini? | Baca beberapa ulasan terbaru, perhatikan tanggal dan isinya. | 0.20 |
| I4 | Metode pembayaran apa yang diminta? | Lihat cara bayar yang ditawarkan penjual. | 0.25 |
| I5 | Bagaimana harga dibandingkan harga pasar? | Bandingkan dengan 2–3 toko lain untuk produk yang sama. | 0.15 |
| I6 | Apakah penjual mengajak bertransaksi di luar platform? | Misalnya diajak lanjut lewat WhatsApp, DM, atau telepon. | 0.10 |

- I1: 2 tahun atau lebih → 0 · 1–2 tahun → 20 · 3–12 bulan → 50: "Toko yang baru beberapa bulan belum punya rekam jejak yang bisa dicek." · Kurang dari 3 bulan → 80: "Toko sangat baru. Banyak toko fiktif hanya aktif beberapa minggu lalu menghilang." · Tidak bisa dicek → 60: "Usia toko tidak bisa dipastikan, jadi rekam jejaknya tidak bisa dinilai."
- I2: Lengkap dan terverifikasi → 0 · Sebagian → 40 · Hanya nomor WhatsApp atau tidak ada → 80: "Tanpa alamat dan kontak resmi, penjual sulit dimintai tanggung jawab kalau ada masalah."
- I3: Bervariasi dan ada foto asli → 0 · Sedikit ulasan → 40 · Tidak ada ulasan → 60: "Belum ada pembeli lain yang bisa menjadi bukti toko ini terpercaya." · Banyak ulasan singkat seragam dalam waktu berdekatan → 80: "Ulasan yang mirip dan muncul bersamaan adalah ciri ulasan yang dibeli atau dibuat sendiri."
- I4: Sistem resmi platform atau rekber → 0 · COD → 20 · E-wallet atau transfer ke akun atas nama toko di luar sistem → 60: "Pembayaran di luar sistem platform tidak dilindungi jaminan uang kembali." · Transfer ke rekening pribadi → 100 `personal_account`: "Transfer ke rekening pribadi tidak dilindungi sistem platform. Uang sulit ditarik kembali jika barang tidak dikirim."
- I5: Wajar → 0 · Sedikit di bawah pasar (≤ 20%) → 30 · Cukup jauh di bawah pasar (21–40%) → 60: "Harga yang jauh lebih murah dari toko lain patut dicurigai, terutama untuk barang bermerek." · Jauh di bawah pasar (> 40%) → 90: "Harga yang terlalu murah adalah umpan paling umum toko fiktif."
- I6: Tidak ada → 0 · Ada → 100 `off_platform`: "Ajakan pindah ke WhatsApp atau DM membuat transaksi kehilangan perlindungan platform."

`MasterSeeder` (F1 part): platforms Marketplace, Media sosial, Website mandiri, Aplikasi chat; product categories Elektronik & gadget, Fashion, Kecantikan, Tiket & voucher, Makanan, Lainnya.

## Review Focus

1. **Answers that don't match the indicators**: missing indicator, duplicate indicator, option belonging to another indicator, inactive indicator, soft-deleted option → 422 with a field error, nothing stored. Test in Task 4.
2. **Weights edited so they no longer sum to 1** (single-indicator PUT) → public scoring blocked with `WEIGHTS_SUM_INVALID`, old results still open unchanged. Test in Task 4 and Task 5.
3. **Admin changes weights/options after results exist** → old result shows old weights/values/score. Test in Task 5.
4. **Someone opens a result by guessing** (numeric id, other user's UUID while signed in) → numeric id 404; any valid UUID opens (by design, API §5.3) but `store_name` is never in that response. Test in Task 4.
5. **User refreshes or presses Back mid-questionnaire** → stays on the same step with earlier answers kept; Back returns to the previous step, not off-site. Test in Task 7.

---

### Task 1: Master data and bare `edu_modules`

**Files:**
- Create: migrations `create_platforms_table`, `create_product_categories_table`, `create_edu_modules_table`; models `Platform`, `ProductCategory`, `EduModule` (SoftDeletes); `MasterSeeder`; `app/Http/Controllers/Api/V1/MasterController.php`; `app/Http/Resources/NamedResource.php`
- Modify: `routes/api.php`, `DatabaseSeeder.php`
- Test: `tests/Feature/MasterDataTest.php`

**Interfaces:**
- Produces: `GET /platforms`, `GET /product-categories` → `{ data: [{ id, name }] }` ordered by id, no pagination, public.
- Produces: `EduModule` model + table per ERD §4.4 (all columns, soft delete), no routes.

- [ ] **Step 1: Write failing tests:** after `MasterSeeder`, `/platforms` returns the 4 names in order and only `id`/`name` keys; `/product-categories` returns 6; running the seeder twice keeps counts (use `firstOrCreate`).
- [ ] **Step 2:** `php artisan test` → FAIL.
- [ ] **Step 3:** Implement; migrations ordered per ERD §8 (`edu_modules` before indicators).
- [ ] **Step 4:** `php artisan test` → PASS.
- [ ] **Step 5:** Commit `feat(f1): add platforms, product categories and edu_modules table`.

### Task 2: Indicators, options, seeder, `GET /risk-indicators`

**Files:**
- Create: migrations `create_risk_indicators_table`, `create_indicator_options_table` (ERD §4.3, soft delete both, `indicator_options.risk_indicator_id` cascade); models `RiskIndicator` (`options()` hasMany ordered by `sort_order`, `scopeActive`), `IndicatorOption`; `IndicatorSeeder`; `RiskIndicatorController` (public); `PublicIndicatorResource`
- Test: `tests/Feature/RiskIndicatorTest.php`

**Interfaces:**
- Produces: `GET /risk-indicators` → active indicators by `sort_order`, each `{ id, code, question, description, options: [{ id, label }] }`.
- Produces: seeded data exactly as "Seed data" above (6 indicators, 22 options, sort_order 1..n).

- [ ] **Step 1: Write failing tests:** seeded counts 6/22; weights sum to 1.0000; response JSON for I5 has 4 options in order; response never contains keys `weight`, `risk_value`, `explanation`, `red_flag_key` (assert recursively on the decoded array); an inactive indicator and a soft-deleted option are not listed.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f1): add risk indicators, options and seeder`.

### Task 3: `RiskScoringService`

**Files:**
- Create: `app/Services/RiskScoringService.php`, `app/Exceptions/WeightsSumInvalidException.php` (render → 422 with code `WEIGHTS_SUM_INVALID`)
- Test: `tests/Unit/RiskScoringServiceTest.php` (pure, no DB: pass plain arrays)

**Interfaces:**
- Produces: `RiskScoringService::score(array $answers): array` where each answer is `['weight' => float, 'risk_value' => int, 'red_flag_key' => ?string]`; returns `['total_score' => float, 'base_level' => string, 'risk_level' => string, 'is_overridden' => bool, 'override_reason' => ?string]`.
- Produces: `RiskScoringService::levelFor(float $score): string`, `RiskScoringService::assertWeightsValid(array $weights): void` (throws `WeightsSumInvalidException`), constants `MESSAGES` (level → message) and `OVERRIDE_REASONS` (`both`, `personal_account`, `off_platform`).

- [ ] **Step 1: Write failing tests:**
  - `levelFor`: 0→rendah, 30→rendah, 30.01→sedang, 60→sedang, 60.01→tinggi, 100→tinggi.
  - API.md example (all 0 except I4=100 `personal_account` w .25 and I6=100 `off_platform` w .10) → total 35.0, base sedang, risk tinggi, overridden true, reason both.
  - only I4 = 100 → total 25.0, base rendah, risk **sedang**, overridden true, reason personal_account.
  - only I6 = 100 → total 10.0 → sedang, reason off_platform.
  - I6 flag but score already 70 (tinggi) → stays tinggi, `is_overridden` false, reason null.
  - one flag with score 45 (sedang) → sedang, not overridden.
  - weights `[0.15,0.15,0.20,0.25,0.15,0.10]` valid; `[0.15,0.15,0.20,0.25,0.15,0.11]` throws; `0.99995` sum valid (tolerance).
  - rounding: weights `[0.1210,0.1385,0.2044,0.2967,0.1263,0.1131]` with risk values `[50,40,60,60,0,0]` → Σ = 6.05 + 5.54 + 12.264 + 17.802 = 41.656 → `total_score` 41.66, level sedang.
- [ ] **Step 2:** `php artisan test --filter=RiskScoringServiceTest` → FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f1): add risk scoring service with red-flag floor`.

### Task 4: Assessments API

**Files:**
- Create: migrations `create_assessments_table`, `create_assessment_answers_table` (as ERD §8 example); models `Assessment` (uuid on creating, `getRouteKeyName(): 'uuid'`, `scopeRealData`), `AssessmentAnswer`; `StoreAssessmentRequest`; `AssessmentController` (`store`, `show`, `mine`); `AssessmentResource`, `AssessmentSummaryResource`
- Modify: `routes/api.php`, `AppServiceProvider` (limiter `assessments` 30/min per IP)
- Test: `tests/Feature/AssessmentTest.php`

**Interfaces:**
- Consumes: `RiskScoringService` (Task 3), seeded indicators (Task 2), masters (Task 1), F0 auth.
- `POST /assessments` (Publik+: `auth('sanctum')->user()` sets `user_id` when a valid token is sent) → 201 `AssessmentResource`. Inside one DB transaction: load active indicators + chosen options, `assertWeightsValid`, `score`, insert assessment + 6 answers with snapshots.
- `StoreAssessmentRequest` rules: `platform_id` exists, `product_category_id` exists, `store_name` nullable string max 150, `answers` array; custom `after()` validation: exactly one answer per active indicator (no missing, no duplicate, no inactive), each option exists (not soft-deleted) and belongs to its indicator. Error key `answers` with message "Jawab semua pertanyaan dengan pilihan yang tersedia."
- `AssessmentResource` → API.md §5.2 shape: `uuid, total_score, risk_level, is_overridden, message, override_reason, disclaimer, platform{id,name}, product_category{id,name}, answers[{code, question, option, weight, risk_value, weighted_score}] (from snapshots, indicator order), reasons[{code, explanation}] (risk_value_snapshot ≥ 50, explanation from the option), recommended_modules[{slug,title}] (distinct, from indicators of the reasons with published edu_module), created_at`. No `store_name`. Floats as JSON numbers.
- `GET /assessments/{assessment:uuid}` → 200 same resource; `GET /me/assessments` (auth) → paginated `AssessmentSummaryResource` (`uuid,total_score,risk_level,is_overridden,platform,product_category,store_name,created_at`), newest first, `?risk_level=` filter, `per_page` ≤ 50.

- [ ] **Step 1: Write failing tests:**
  - guest POST with the API.md §5.2 body (IDs looked up by code/label, not hardcoded) → 201, `total_score` 35.0, `risk_level` tinggi, `is_overridden` true, 2 reasons (I4, I6), `user_id` null, no `store_name` key, 6 answer rows with snapshots.
  - with a user token → `user_id` set; appears in `/me/assessments` with `store_name`; another user's list does not include it.
  - each invalid shape from Review Focus 1 → 422 `errors.answers`, nothing inserted.
  - weights edited to sum 1.01 → 422 `code: WEIGHTS_SUM_INVALID`; an existing result still opens.
  - `GET /assessments/{uuid}` → 200 without `store_name`; `GET /assessments/1` → 404 `NOT_FOUND`.
  - 31st POST in a minute → 429.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f1): add assessments api with snapshots`.

### Task 5: Admin indicators, options, weights

**Files:**
- Create: `app/Http/Controllers/Api/V1/Admin/RiskIndicatorController.php`, `Admin/IndicatorOptionController.php`; requests `StoreRiskIndicatorRequest`, `UpdateWeightsRequest`, `StoreIndicatorOptionRequest`; `AdminIndicatorResource` (full fields incl. options with `risk_value, explanation, red_flag_key, sort_order`)
- Modify: `routes/api.php` (inside the F0 admin group, `weights` route registered before `apiResource`, per API.md Lampiran A)
- Test: `tests/Feature/Admin/RiskIndicatorAdminTest.php`

**Interfaces:**
- API.md §12.4–12.5 exactly: `GET /admin/risk-indicators` (all incl. inactive, `meta.weight_total` of active), `POST`, `PUT /{id}`, `DELETE /{id}` (soft, 204), `PUT /admin/risk-indicators/weights` (`weights[{id,weight}]`, `consistency_ratio` < 0.10, optional `note`; must cover exactly the active indicators; sum 1 ± 0.0001; 422 `WEIGHTS_SUM_INVALID` or field error on CR), `POST /admin/risk-indicators/{id}/options`, `PUT /admin/indicator-options/{id}`, `DELETE /admin/indicator-options/{id}` (soft, 204).
- Validation: `code` max 5 unique (ignoring self), `question` max 255, `weight` 0–1 with ≤ 4 decimals, `edu_module_id` exists; option `label` required max 255, `risk_value` 0–100 int, `red_flag_key` in `personal_account,off_platform` or null. CR message: "Consistency ratio harus di bawah 0,10."

- [ ] **Step 1: Write failing tests:** user token → 403 on every route; admin list includes inactive + full option fields and `meta.weight_total`; weights PUT with the API.md §12.4 example → 200 and new weights stored; CR 0.12 → 422; missing an active indicator → 422; sum 0.9 → 422 `WEIGHTS_SUM_INVALID`; **after** a weights change an existing assessment's `GET` still returns the old weights and score (Review Focus 3); DELETE indicator hides it from `/risk-indicators` but old assessments still render its answer; option CRUD works and soft-deleted option is not accepted by `POST /assessments`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f1): add admin indicators, options and weights api`.

### Task 6: Update docs for the 2026-11-28 decisions

**Files:**
- Modify: `docs/PRD.md` §7.2 (I5 row 4 options), §7.4 (red-flag floor), §6 F1 acceptance line on override; `docs/ERD.md` §9 (`IndicatorSeeder` 22 options; `MasterSeeder` platforms/categories only, fraud modes in F7); `docs/API.md` §5.2 (add a sentence and example for the single-flag floor; error table row for `WEIGHTS_SUM_INVALID` already exists).

- [ ] **Step 1:** Edit the sections above so they match "Spec → Decisions" and "Seed data".
- [ ] **Step 2:** `grep -n "Sedikit di bawah pasar" docs/PRD.md` shows the 4-option row; no remaining "21 opsi" in `docs/ERD.md`.
- [ ] **Step 3:** Commit `docs: record red-flag floor and I5 options`.

### Task 7: Frontend Cek Toko stepper

**Files:**
- Create: `frontend/src/api/riskScorer.js`, `frontend/src/composables/useCekTokoDraft.js`, `frontend/src/views/cek-toko/CekTokoView.vue`
- Modify: `frontend/src/router/index.js` (`/cek-toko`)
- Test: `frontend/src/composables/__tests__/useCekTokoDraft.spec.js`, `frontend/src/views/__tests__/cek-toko.spec.js`

**Interfaces:**
- `riskScorer.js` (same `call()` pattern as `api/auth.js`): `getPlatforms()`, `getCategories()`, `getIndicators()`, `createAssessment(body)`, `getAssessment(uuid)`, `getMyAssessments(params)` (returns `{ data, meta }`).
- `useCekTokoDraft()`: `{ draft: Ref<{ platform_id, product_category_id, store_name, answers: Record<indicatorId, optionId> }>, reset() }`, persisted to `sessionStorage['kc-cek-toko']` (try/catch), cleared on successful submit.
- `CekTokoView`: step 0 = platform (`OptionGroup`), category (`OptionGroup`), optional store name (`BaseInput`, hint "Tidak wajib. Tidak akan ditampilkan ke publik."); steps 1..6 = one indicator each (question as `h1`/legend, description as hint, `OptionGroup`); `StepProgress current/total`; "Sebelumnya" / "Berikutnya" (disabled until answered) / last step "Lihat hasil" (loading). Step from `route.query.langkah` (clamped 0..6; invalid → 0); moving forward uses `router.push` so Back works; focus moves to the step heading on change. Errors: 422 → toast with API message and jump to step 0; `WEIGHTS_SUM_INVALID` → `EmptyState` mood `confused` "Penilaian sedang dalam perbaikan." Success → `router.push('/cek-toko/hasil/' + uuid)`.

- [ ] **Step 1: Write failing tests:** draft survives a re-created composable (simulated refresh) and `reset()` clears storage; storage throwing doesn't break the composable; view at `?langkah=3` renders the 3rd indicator; "Berikutnya" disabled until an option is chosen; choosing + next calls `router.push({ query: { langkah: 4 } })`; `?langkah=99` renders step 0; submit on last step posts `{ platform_id, product_category_id, store_name, answers: [{ risk_indicator_id, indicator_option_id }...] }` and pushes the result URL.
- [ ] **Step 2:** `npm test` → FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f1): add cek toko stepper`.

### Task 8: Result page and history

**Files:**
- Create: `frontend/src/views/cek-toko/HasilView.vue`, `frontend/src/views/RiwayatView.vue`
- Modify: `frontend/src/router/index.js` (`/cek-toko/hasil/:uuid`, `/akun/riwayat` requiresAuth), `frontend/src/views/AccountView.vue` (link "Riwayat cek toko")
- Test: `frontend/src/views/__tests__/hasil.spec.js`

**Interfaces:**
- `HasilView` loads `getAssessment(uuid)`; `Skeleton` while loading; 404 → `EmptyState` mood `confused` "Hasil tidak ditemukan." with action "Cek toko lain" → `/cek-toko`. Layout exactly DESIGN_SYSTEM §6.1 (reuse the structure of `RiskResultDemo.vue`): Kiko mood by level, `RiskGauge`, `RiskBadge`, override line when `is_overridden` (text = `override_reason`), `Disclaimer`, "Kenapa hasilnya begini?" warnings = `reasons`, positives = answers with `risk_value === 0` (title `"{question}: {option}"`), `<details>` "Lihat semua jawaban" listing all 6 answers, recommended modules (hidden when empty), primary button by level (Rendah "Lihat tips belanja aman" → `/edukasi`, Sedang "Cek ulang identitas toko" → `/edukasi`, Tinggi "Pelajari cara bayar aman" → `/edukasi`), secondary "Sudah terlanjur bayar?" → `/surat-komplain`, ghost "Cek toko lain" → `/cek-toko`.
- `RiwayatView`: list of `getMyAssessments` (cards: date `id-ID`, platform, category, store name, `RiskBadge`), "Muat lebih banyak" pagination, empty state mood `thinking` "Belum ada riwayat." → `/cek-toko`.

- [ ] **Step 1: Write failing tests:** tinggi + overridden response renders Kiko `caution`, the override reason, 2 warnings, positives from 0-value answers, disclaimer; rendah renders Kiko `happy` and no override line; 404 renders the empty state; recommended modules section absent when `[]`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS; `npm run build` exits 0.
- [ ] **Step 5:** Commit `feat(f1): add result page and assessment history`.

### Task 9: Admin indicator pages

**Files:**
- Create: `frontend/src/api/adminIndicators.js`, `frontend/src/views/admin/IndikatorView.vue`, `frontend/src/views/admin/BobotView.vue`
- Modify: `frontend/src/router/index.js` (`/admin` → `AdminLayout` with `meta.requiresAdmin`, children `indikator`, `indikator/bobot`; `/admin` redirects to `/admin/indikator`; layout `links` = Indikator, Bobot AHP), `AccountView` (admin link "Panel admin")
- Test: `frontend/src/views/admin/__tests__/bobot.spec.js`

**Interfaces:**
- `IndikatorView`: list of indicators (table `md+`, cards below) with code, question, weight, active state, option count; edit panel per indicator for `question`, `description`, `is_active`, `sort_order` and its options (`label`, `risk_value` number 0–100, `explanation`, `red_flag_key` select), add/delete option (delete asks `confirm` via an inline confirm row, not `window.confirm`). Field errors from 422 shown with `BaseInput` errors. Success → toast.
- `BobotView`: one number input per active indicator (`inputmode="decimal"`, step 0.0001), CR input, note; live total "Total bobot: 1,0000" (`id-ID` format) shown red-free: `text-risk-low` when within ±0.0001, `text-error` otherwise, with icon + text; submit disabled until valid total and CR < 0.10; explains that old results keep their weights.

- [ ] **Step 1: Write failing tests (BobotView):** total updates as inputs change; submit disabled at total 0.9; CR 0.12 shows "Consistency ratio harus di bawah 0,10." and disables submit; valid → calls `updateWeights({ weights, consistency_ratio, note })`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f1): add admin indicator and weight pages`.

### Task 10: End-to-end check

- [ ] **Step 1:** `php artisan migrate:fresh --seed` (MySQL if Laragon is running, otherwise SQLite override as in F0 and say so), `php artisan serve`, `npm run dev`.
- [ ] **Step 2:** As guest: complete Cek Toko with I4 = rekening pribadi only → result Sedang with the I4 floor reason; with I4 + I6 → Tinggi; all-safe answers → Rendah with Kiko happy. Refresh mid-way keeps answers; Back goes one step back.
- [ ] **Step 3:** As `user@konsumencerdas.test`: result appears in `/akun/riwayat` with store name; public result URL in a private window shows no store name.
- [ ] **Step 4:** As admin: change weights to the API.md §12.4 example → new assessments use them, the earlier result is unchanged; set one weight so total ≠ 1 via indicator edit → Cek Toko shows the maintenance state.
- [ ] **Step 5:** 360 / 768 / 1440 px, light and dark: no horizontal scroll, one question per screen on 360, focus visible, Back/refresh behaviour holds. Record results in the ledger; commit any fixes with tests.
