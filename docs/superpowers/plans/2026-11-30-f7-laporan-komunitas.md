# F7 Laporan Komunitas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Signed-in users report a fraud they experienced (platform, category, mode, chronology, optional loss and store name); admins approve or reject each report with a note; only approved reports reach the public dashboard, and store names are never shown to anyone but admins.

**Architecture:** `fraud_modes` (master, ERD §4.2) and `community_reports` (ERD §4.8) in one migration. `CommunityReportController` (store, mine) and `Admin\ReportModerationController` (index, update). `DashboardService` fills the F4 placeholders it already has (`approved_reports`, monthly `reports`, `top_fraud_modes`, `moderation.pending_reports`). Frontend: report form, "Laporan saya", admin moderation page, a pending-reports card on the admin dashboard. `StatistikView` already renders reports and fraud modes; it needs no change.

**Tech Stack:** Laravel 13, Pest; Vue 3, design-system components.

**Spec:** `docs/PRD.md` §6 F7, §11 risk table; `docs/API.md` §1.6, §4.1 (`/fraud-modes`), §10, §11.1, §12.1 (`moderation`), §12.7; `docs/ERD.md` §4.2 `fraud_modes`, §4.8, §9. **Decisions (2026-11-30, defaults; correct me):**
- **Daily limit counted in the database**, not a cache throttle: a report created by the same user in the last 24 hours (rolling) counts; the 6th → 429 `TOO_MANY_REQUESTS` "Batas 5 laporan per hari tercapai. Coba lagi besok." Survives a cache clear and is testable.
- **Store name** is returned to its reporter in `/me/community-reports` (API.md §10.2 shows it; it is their own input) and to admins. It is never in `/stats`, never in logs.
- **Moderation is final in the API** (an admin may re-moderate: approved ↔ rejected, overwriting `reviewed_by/at`); the dashboard always reads the current status.
- **Demo reports:** `DemoDataSeeder` adds 40 `is_seed` reports, ~75% approved, no store name, reporter = the first admin (so seed rows never count as research participants).
- **Fraud modes:** 6 seeded in `MasterSeeder` (idempotent by name). Admin CRUD for master data (API.md 61–72) stays out of F7: it covers platforms and categories too and has no F7 user story.
- **Kiko: none** (DESIGN_SYSTEM §8.1 lists no report moment; the success state is text plus a toast).

## Global Constraints

- Report body (API.md §10.1): `platform_id`, `product_category_id`, `fraud_mode_id` required and existing; `chronology` required string 30–1,000 chars (after trim); `loss_amount` optional number 0–999,999,999; `store_name` optional string ≤ 150. New reports are `pending`. 201 message exactly: "Terima kasih. Laporan Anda akan ditinjau admin sebelum masuk statistik."
- Moderation (API.md §12.7): `status` required `approved|rejected`; `admin_note` required when `rejected`, ≤ 500 chars; sets `reviewed_by` = admin id, `reviewed_at` = now. List `status` filter default `pending`; rows include `store_name`, `user {id, name}`, `reviewed_by`, `reviewed_at`.
- Only `approved` reports are counted anywhere in `/stats`; `real_only` excludes `is_seed` reports the same way it excludes seed assessments; reports are bucketed by `created_at` inside the period.
- Dates ISO 8601 with offset; all copy Indonesian; store-name field hint: "Tidak wajib. Hanya terlihat oleh admin."
- Fraud modes (seed, ERD §4.2 examples first): Barang tidak dikirim; Transfer di luar platform; Barang palsu/KW; Barang tidak sesuai deskripsi; Akun atau toko palsu; Phishing atau tautan palsu — each with a one-sentence description.

## Review Focus

1. **Store name leak**: `/stats` JSON and the public fraud-mode list never contain `store_name` or a reporter's name, even when approved reports carry them. Task 2.
2. **Status bypass**: a client sending `status: "approved"` (or `reviewed_by`) on POST still gets `pending` and no reviewer. Task 1.
3. **Limit edge**: the 5th report in 24 h succeeds, the 6th is 429, a report 25 h old no longer counts; another user is unaffected. Task 1.
4. **Whitespace chronology**: 40 spaces + "abc" fails the 30-char minimum (trimmed length). Task 1.
5. **Rejected without a note / non-admin moderation**: 422 and 403. Task 2.

---

### Task 1: Schema, fraud modes and report API

**Files:** migration `2026_11_29_000010_create_community_report_tables` (`fraud_modes`; `community_reports` exactly as ERD §4.8 incl. `INDEX(status, created_at)`); models `FraudMode`, `CommunityReport` (`scopeApproved`); `MasterSeeder` (+6 modes); `MasterController@fraudModes` + route `GET fraud-modes`; `StoreCommunityReportRequest`; `CommunityReportController@store|mine`; routes under `auth:sanctum`.
**Tests:** `MasterDataTest` (+ fraud-modes shape `id, name, description`, seeded 6, idempotent); `CommunityReportTest`: guest 401; valid → 201 with the exact message, row `pending`, `reviewed_by` null even when `status/reviewed_by` are sent; validation (missing ids, unknown id, chronology 29 chars / whitespace-padded / 1,001, loss −1 and 1,000,000,000, store 151); limit (5 ok, 6th 429 with code `TOO_MANY_REQUESTS`, a 25-hour-old report not counted, other user unaffected); `mine` returns only own reports, newest first, with nested names, `store_name`, `admin_note`, paginated.
- [ ] Failing tests → implement → pass → commit `feat(f7): add fraud modes and community report api`.

### Task 2: Moderation and dashboard numbers

**Files:** `ModerateReportRequest`; `Admin\ReportModerationController@index|update`; routes `GET admin/community-reports`, `PATCH admin/community-reports/{communityReport}`; `DashboardService` (approved count, monthly `reports`, `top_fraud_modes` top 5 desc `{fraud_mode, count}`, `moderation.pending_reports` — pending counts all, not date-filtered); `DemoDataSeeder` (+40 seed reports, rerun keeps 40, never touches non-seed reports); API.md notes for the decisions above.
**Tests:** `ReportModerationTest`: non-admin 403; default list = pending only, `?status=approved`, rows include `store_name` and `user`; approve sets reviewer/time; reject without note 422, with note 200; note 501 chars 422. `PublicStatsTest` (+): only approved reports counted in summary, trend and `top_fraud_modes`; `real_only` drops seed reports; JSON contains no store name. `AdminStatsTest` (+): `moderation.pending_reports`. `DemoDataSeederTest` (+): 40 seed reports, rerun → 40.
- [ ] Failing tests → implement → pass → commit `feat(f7): add report moderation and dashboard counts`.

### Task 3: Report form and "Laporan saya"

**Files:** `api/reports.js` (`getFraudModes`, `createReport`, `getMyReports`, `getAdminReports`, `moderateReport`); `views/lapor/LaporView.vue` (`/lapor`, `requiresAuth`); `views/akun/LaporanSayaView.vue` (`/akun/laporan`); router; Akun link "Laporan saya"; header link "Lapor" for signed-in users only, and a "Laporkan penipuan" button on `/statistik` (guests are sent to sign in by the existing guard).
**Behaviour:** one screen (PRD: ≤ 1 screen per step) — platform and category as `OptionGroup`, fraud mode as `OptionGroup` with each description as hint text, chronology textarea with live counter "x/1.000" and min 30 checked on submit, loss as numeric text (digits only, "Rp" prefix label), store name with the privacy hint; `FormErrorSummary` on 422; 429 shows the server message; success replaces the form with a status note + links "Lihat laporan saya" and "Kirim laporan lain". List shows status badge (Menunggu / Disetujui / Ditolak, text not colour only) and `admin_note` when present.
**Tests:** submit blocked with chronology < 30 (trimmed) and missing choices; sends numeric `loss_amount` or omits it; success state; 429 message shown; list renders statuses and note.
- [ ] Failing tests → implement → pass; build → commit `feat(f7): add report form and my reports`.

### Task 4: Admin moderation page

**Files:** `views/admin/LaporanAdminView.vue` (`/admin/laporan`, admin link "Laporan"); `DashboardAdminView` card "Laporan menunggu: N" linking to it.
**Behaviour:** status filter (Menunggu default / Disetujui / Ditolak); each report shows platform, category, mode, chronology, loss, store name (labelled "Nama toko (hanya admin)"), reporter name, date; actions "Setujui" and "Tolak" with an inline note field (required for Tolak, ≤ 500); the row leaves the pending list after moderation with a toast.
**Tests:** default loads `status=pending`; reject without note blocked client-side; approve calls `moderateReport(id, {status:'approved', admin_note:null})` and removes the row; dashboard card shows the pending count.
- [ ] Failing tests → implement → pass → commit `feat(f7): add admin report moderation page`.

### Task 5: End-to-end check

- [ ] MySQL `migrate` + `db:seed --class=MasterSeeder` (+ DemoDataSeeder only if the team wants demo reports locally); as the sample user submit a report (incl. a 6th → 429 via API); as admin approve one and reject one; `/statistik` shows the approved report in "Modus penipuan" and no store name in the network response; 360/1440 light + dark, no overflow; clean up test rows.
