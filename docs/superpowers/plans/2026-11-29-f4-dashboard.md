# F4 Dashboard Analitik Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A public statistics page (risk distribution, monthly trend, risky product categories, most-flagged indicators, fraud modes once F7 exists) with a date range and a "real data only" filter, and an admin evaluation dashboard (pre vs post, N-gain distribution, per-competency averages, SUS), both readable without colour and with a table view.

**Architecture:** One `DashboardService` builds both payloads with aggregate SQL (no per-row PHP loops over assessments); controllers stay thin. Panels whose source tables belong to later features (`community_reports` → F7, `review_attempts` → F5) are detected with `Schema::hasTable` and returned as zero / empty / `null`, the same pattern F3 uses for the simulation requirement. Frontend renders Chart.js (already installed) through one small `ChartPanel` wrapper that always pairs a chart with an accessible data table.

**Tech Stack:** Laravel 13, Pest; Vue 3, Chart.js + vue-chartjs (installed in the design-system plan), design-system components.

**Spec:** `docs/PRD.md` §6 F4; `docs/API.md` §11.1 (`GET /stats`), §12.1 (`GET /admin/stats`); `docs/ERD.md` §9 (`DemoDataSeeder`); `docs/DESIGN_SYSTEM.md` §2.4 (to be replaced), §6 (`StatCard`, `SeedDataBadge`). **Decisions made 2026-11-29:**
- **Chart palette replaced.** The DESIGN_SYSTEM §2.4 palette fails the dataviz validator (lightness band, chroma floor, violet↔blue ΔE 2.4 for protan). New palette = dataviz reference categorical, validated against our own surfaces: slot 1 `#257de0` / dark `#338ced`, slot 2 `#f47230` / dark `#e76624` (both modes ALL PASS; light slot 2 has a contrast WARN → direct labels or table view are mandatory, which `ChartPanel` provides). Single-series bar charts use slot 1 only. Task 1 runs the validator again and updates DESIGN_SYSTEM §2.4 and `chartTheme.js`.
- **Risk distribution is not a donut.** Part-to-whole pies are flagged high accessibility risk (UI/UX Pro Max) and the risk colours fail categorical separation; the panel is three labelled horizontal bars, each row led by the existing `RiskBadge` (icon + text), percentage and count as text. Colour is secondary.
- **UI/UX Pro Max vs dataviz conflict** ("each bar a distinct colour"): dataviz wins — colour follows the entity, a single series is one hue. Bars are sorted descending (UI/UX Pro Max).
- **Scope:** fraud-mode panel, `approved_reports`, report counts in the trend and `moderation` (admin) wait for F7; `simulation` (admin) waits for F5. `DemoDataSeeder` seeds assessments now (reports in F7).

## Global Constraints

- `GET /stats` and `GET /admin/stats` shapes exactly as API.md §11.1 / §12.1; numbers as JSON numbers; months `YYYY-MM`.
- Query: `from`, `to` (`YYYY-MM-DD`, default last 6 months to today, `to ≥ from`, max range 24 months → 422 "Rentang tanggal maksimal 24 bulan."), `real_only` boolean (default false). Range is inclusive and uses the app timezone (Asia/Jakarta).
- Public stats never contain `store_name`, user ids or any per-assessment row. `contains_seed_data` true when any seed row is inside the range and `real_only` is false.
- `top_indicators.high_value_count` = answers with `risk_value_snapshot ≥ 50`; name = indicator short name (Task 2 adds `short_name` to the response from a fixed map: I1 Usia toko, I2 Kontak & alamat, I3 Pola ulasan, I4 Metode pembayaran, I5 Kewajaran harga, I6 Ajakan di luar platform — not a schema change; deleted indicators still counted).
- `risky_categories`: average `total_score` per product category, only categories with ≥ 3 assessments in range (fewer is noise), sorted desc, top 5.
- Admin evaluation counts and averages include **participants only** (`role = user`), consistent with the F3 export; `avg_n_gain` = mean of per-participant `n_gain` (null gains excluded); `n_gain_distribution` uses the F3 categories; `by_competency` averages per-participant competency scores.
- Every chart: title, legend for ≥ 2 series (and direct labels when ≤ 4), hover tooltip, a "Lihat tabel" toggle that shows the same numbers in a `<table>`, an `aria-label` summary on the canvas container, colours from `chartTheme(isDark)`, re-rendered on theme change. One axis per chart. Dates shown with `id-ID` month names.
- Empty range → each panel shows an inline empty message (no Kiko: dashboard is not a Kiko moment, DESIGN_SYSTEM §8.1).
- All copy Indonesian; UI/UX decisions not pinned here go through `ui-ux-pro-max`; chart decisions follow the `dataviz` skill (load it before writing chart code).

## Review Focus

1. **Range edges and timezone**: an assessment at 2026-11-30 23:30 WIB counts in November and in a range ending 2026-11-30; `from > to`, malformed dates and > 24 months → 422 field errors. Test in Task 2.
2. **Seed vs real data**: `real_only=true` removes every seeded row from every panel; `contains_seed_data` false then. Test in Task 2.
3. **No personal data leaks** through public stats (store names, emails, user ids). Test in Task 2.
4. **Admin evaluation with gaps**: participant with pre only, pre = 100 (null gain), admin attempts present → averages ignore what they must ignore. Test in Task 3.
5. **Chart colour only**: every chart's information is available as text (labels, table) — a test asserts the table view lists the same numbers. Test in Task 5.

---

### Task 1: Validated chart palette

**Files:**
- Modify: `frontend/src/design/chartTheme.js`, `frontend/src/design/__tests__/chartTheme.spec.js`, `docs/DESIGN_SYSTEM.md` §2.4

**Interfaces:**
- `chartTheme(isDark)` → `{ series: [slot1, slot2], single: slot1, grid, label, tooltip: { bg, text }, font }` (risk colours removed from the chart theme: risk rows use `RiskBadge`).

- [ ] **Step 1:** Run `node <dataviz>/scripts/validate_palette.js "#257de0,#f47230" --mode light --surface "#FFFFFF"` and `"#338ced,#e76624" --mode dark --surface "#16302C"`; record output in the ledger (must be ALL PASS).
- [ ] **Step 2: Write failing tests:** light series `['#257de0', '#f47230']`, dark `['#338ced', '#e76624']`, `single` equals slot 1, grid/label from tokens.
- [ ] **Step 3:** FAIL. **Step 4:** Implement; replace DESIGN_SYSTEM §2.4 with the new palette, the validator results and the "colour is secondary, tables always available" rule. **Step 5:** PASS (update the design showcase chart if it referenced removed keys).
- [ ] **Step 6:** Commit `feat(f4): adopt a validated chart palette`.

### Task 2: Public stats API and demo data

**Files:**
- Create: `app/Services/DashboardService.php`, `app/Http/Requests/StatsRequest.php`, `app/Http/Controllers/Api/V1/StatsController.php`, `database/seeders/DemoDataSeeder.php`
- Modify: `routes/api.php` (`GET /stats`), `DatabaseSeeder` (call `DemoDataSeeder` last)
- Test: `tests/Feature/PublicStatsTest.php`, `tests/Feature/DemoDataSeederTest.php`

**Interfaces:**
- `DashboardService::publicStats(Carbon $from, Carbon $to, bool $realOnly): array` (API.md §11.1 shape; `approved_reports` 0, report trend 0 and `top_fraud_modes` [] while `community_reports` is absent).
- `DemoDataSeeder`: 150 assessments with `is_seed = 1`, `user_id = null`, spread over the last 6 months, realistic mix (≈ 40% rendah / 30% sedang / 30% tinggi), answers with snapshots computed through `RiskScoringService`, deterministic (`mt_srand(2026)`), idempotent (deletes previous `is_seed` assessments first — seed rows only).

- [ ] **Step 1: Write failing tests:** shape and keys exactly as API.md; counts match fixtures for distribution, trend (months with zero included), risky categories (≥ 3 rule, desc), top indicators (desc, short names); default range = last 6 months; 23:30 WIB edge case; 422 for bad/oversized/reversed ranges; `real_only` removes seed rows and flips `contains_seed_data`; JSON never contains `store_name`, `@`, or `user_id`; demo seeder creates 150 seed rows deterministically and reruns to 150 without touching non-seed rows.
- [ ] **Step 2:** FAIL. **Step 3:** Implement (aggregate queries; `DATE_FORMAT`/`strftime` difference handled by grouping months in PHP from a `selectRaw` of dates, or by a driver switch — choose one and test on both SQLite and MySQL). **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f4): add public stats api and demo data`.

### Task 3: Admin stats API

**Files:**
- Modify: `DashboardService` (`adminStats`), `routes/api.php` (`GET /admin/stats`), create `Admin/StatsController.php`
- Test: `tests/Feature/Admin/AdminStatsTest.php`

**Interfaces:**
- `adminStats(Carbon $from, Carbon $to): array` → API.md §12.1 with `evaluation` filled; `simulation` null until `review_attempts` exists; `moderation` null until `community_reports` exists. Range applies to attempt `submitted_at`.

- [ ] **Step 1: Write failing tests:** participants counts (registered/pre/post/sus) exclude admins; averages and `avg_n_gain` from fixtures (one pre-only, one pre=100 null gain, one admin) equal hand-computed values; distribution counts; `by_competency` per-participant averages; non-admin → 403.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f4): add admin evaluation stats api`.

### Task 4: Chart building blocks

**Files:**
- Create: `frontend/src/components/ChartPanel.vue`, `frontend/src/components/BarList.vue`, `frontend/src/components/DateRangeFilter.vue`
- Test: `frontend/src/components/__tests__/charts.spec.js`

**Interfaces:**
- `ChartPanel` props: `title`, `summary` (aria text), `columns: string[]`, `rows: (string|number)[][]`, `empty: boolean`; default slot = the chart; "Lihat tabel"/"Sembunyikan tabel" toggle (`aria-expanded`) renders `<table>` with `<caption>` = title.
- `BarList` props: `items: { label, value, display?, badge? }[]`, `max?`, `color` (token or hex); horizontal labelled bars in HTML/CSS (not canvas), value as text at the end, sorted as given; `badge` slot for `RiskBadge`.
- `DateRangeFilter` v-model `{ from, to, realOnly }`: preset chips (3, 6, 12 bulan; `ChipGroup`), custom `<input type="date">` pair with labels, "Hanya data asli" checkbox; emits on change; one row above the charts, wraps on mobile.

- [ ] **Step 1: Write failing tests:** table toggle shows the same rows as given and sets `aria-expanded`; empty shows "Belum ada data untuk rentang ini."; BarList renders text values and widths proportional to `max`; DateRangeFilter preset "12 bulan" emits a range 12 months back from today, custom dates emit as typed, `to < from` shows an inline error and does not emit.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f4): add chart panel, bar list and date range filter`.

### Task 5: Public statistics page

**Files:**
- Create: `frontend/src/api/stats.js`, `frontend/src/views/StatistikView.vue`
- Modify: `router/index.js` (`/statistik`)
- Test: `frontend/src/views/__tests__/statistik.spec.js`

**Interfaces:**
- Layout (`lg` 12-col grid, 1 column on phones): filter row; `SeedDataBadge` when `contains_seed_data`; 2 `StatCard`s (Total penilaian, Persentase risiko tinggi); the "Laporan disetujui" card is added in F7 together with the fraud-mode panel; Risk distribution (`BarList` + `RiskBadge`, % + count); Monthly trend (Chart.js line, slot 1 assessments, slot 2 reports only when reports exist, 2px lines, ≥ 8px points, crosshair tooltip, `id-ID` month labels); Risky categories (`BarList`, slot 1, avg score as "54,2 · 48 penilaian"); Top indicators (`BarList`, slot 1); Top fraud modes (`BarList`) only when non-empty. Every panel inside `ChartPanel` with its table.
- Filter state in the URL query (`dari`, `sampai`, `asli`) so links are shareable and Back works.

- [ ] **Step 1: Write failing tests:** renders the two stat values from a fixture; seed badge only when `contains_seed_data`; table view of the risk panel lists rendah/sedang/tinggi counts; changing the preset updates the URL and refetches with `from/to`; fraud panel absent with `[]`; trend dataset count 1 when reports are all zero.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS; `npm run build` exits 0.
- [ ] **Step 5:** Commit `feat(f4): add public statistics page`.

### Task 6: Admin evaluation dashboard

**Files:**
- Create: `frontend/src/views/admin/DashboardAdminView.vue`
- Modify: `router/index.js` (`/admin` redirects to `/admin/dashboard`; layout link "Dashboard" first), `EvaluasiAdminView.vue` stays the export page
- Test: `frontend/src/views/admin/__tests__/dashboard.spec.js`

**Interfaces:**
- Participants funnel as 4 `StatCard`s (Terdaftar, Pre-test, Post-test, SUS); "Rata-rata pre vs post" grouped bar (Chart.js, slots 1–2, legend + direct labels, one axis 0–100) per competency; N-gain distribution `BarList` (tinggi/sedang/rendah, text labels); Average N-gain and SUS as `StatCard`s with category text ("0,46 · sedang", "76,3 · di atas 68"); simulation and moderation panels only when not null; same `DateRangeFilter` (without "data asli").

- [ ] **Step 1: Write failing tests:** stat values and category text from a fixture; grouped chart has 2 datasets with the two slot colours; table view lists per-competency pre/post; null sections not rendered.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(f4): add admin evaluation dashboard`.

### Task 7: End-to-end check

- [ ] **Step 1:** MySQL: `migrate` (no new tables expected) + `db:seed --class=DemoDataSeeder`; API + Vite.
- [ ] **Step 2:** API on MySQL: `/stats` default, 12-month, `real_only`, bad ranges; month grouping matches SQLite results for the same fixture; `/admin/stats` numbers vs the CSV export for the same participants.
- [ ] **Step 3:** Browser: `/statistik` and admin dashboard at 360/768/1440, light + dark: no overflow, legends/labels readable, tooltips, table toggles, theme switch re-colours charts, filters update URL and Back restores them. Screenshot each chart once and look for label collisions (dataviz step 7).
