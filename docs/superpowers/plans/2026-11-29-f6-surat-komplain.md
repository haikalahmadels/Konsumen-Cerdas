# F6 Generator Surat Komplain Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A 4-step form (tujuan → transaksi → masalah & tuntutan → identitas & bukti) that fills a complaint-letter template, shows a live preview, copies the letter to the clipboard and downloads it as PDF. Nothing is stored unless a signed-in user chooses "Simpan draf". Admins manage the templates.

**Architecture:** `complaint_templates` and `complaint_drafts` (ERD §4.7). A `ComplaintLetterService` extracts placeholders (`{{nama}}`), fills them (missing → `[belum diisi]`), builds the subject and the fixed disclaimer. Preview and PDF are stateless endpoints; the PDF is rendered by `barryvdh/laravel-dompdf` (listed in TECH_STACK) from a Blade view. Drafts are a per-user resource.

**Tech Stack:** Laravel 13, Pest, dompdf; Vue 3, design-system components.

**Spec:** `docs/PRD.md` §6 F6; `docs/API.md` §9 (endpoints 23–30), §12 admin 57–60; `docs/ERD.md` §4.7, §9 seeders. **Decisions (2026-11-29, defaults; correct me):**
- **Content: Claude drafts 5 templates** (penjual ×2: barang tidak dikirim, barang tidak sesuai/rusak; platform ×2: penjual tidak merespons, permintaan pengembalian dana; lembaga ×1: pengaduan ke BPSK). Legal references to UU No. 8/1999 (Pasal 4, 7, 8, 19, 45, 52) follow the wording already used in the F2 modules and are marked **"perlu diverifikasi tim bersama dosen"** in the seeder, as the PRD requires.
- **Live preview via the API, debounced 400 ms**, so the letter text has one source (the server); the form never renders templates itself.
- **No browser storage of form data.** The letter contains names, phone numbers and order numbers; on a shared computer sessionStorage would leak it. Leaving the page asks for confirmation when the form is dirty; signed-in users can save a draft.
- **Form fields come from `placeholders`.** The frontend holds labels, step, input type and hints for the known placeholders; any unknown placeholder an admin adds appears in step 4 with a readable label, so new templates never break the form.
- **Kiko: none.** The letter is serious, and DESIGN_SYSTEM §8.1 lists no Kiko moment here.

## Global Constraints

- `placeholders`: names matching `[a-z_]{1,40}`, unique, in body order. `form_data` accepts only the template's placeholders (unknown keys → 422), values strings ≤ 1,000 chars; empty → `[belum diisi]` and listed in `missing_placeholders`.
- Substitution is plain text: user values never become template syntax (a value containing `{{x}}` stays literal) and are HTML-escaped in the PDF view.
- Disclaimer (fixed, server-side): "Surat ini adalah template bantu, bukan nasihat hukum. Untuk kasus yang rumit, konsultasikan dengan lembaga perlindungan konsumen." It appears in the preview, the copied text and the PDF.
- Preview and PDF write nothing to the database and never log `form_data`. Rate limits: preview `60,1`, pdf `10,1`. PDF filename `surat-komplain-<nomor_pesanan sanitised to [A-Za-z0-9-]>.pdf`, fallback `surat-komplain.pdf`.
- Only active templates are public; a draft keeps working if its template is later deactivated or soft-deleted (shows a note, PDF still works for the owner).
- Drafts: owner only (403 otherwise), `title` ≤ 150, same `form_data` rules, max 50 drafts per user (422 "Batas 50 draf tercapai.").
- Admin templates: `body` needs ≥ 1 placeholder; invalid placeholder names → 422 with the offending names.
- All copy Indonesian, formal letter register (Bapak/Ibu, "Dengan hormat").

## Review Focus

1. **Nothing stored** without "Simpan draf" (assert DB counts unchanged after preview/PDF). Task 2.
2. **Injection**: placeholder-in-value, HTML in values in the PDF, oversize values, unknown keys. Task 2.
3. **Draft ownership**. Task 3.
4. **Legal text** marked for verification; no claims beyond what the cited articles say. Task 1 (content) and final review.

---

### Task 1: Schema, service and templates

**Files:** migration `000009_create_complaint_tables`; models `ComplaintTemplate`, `ComplaintDraft`; `app/Services/ComplaintLetterService.php` (`placeholders(body)`, `render(template, formData)` → `subject, body, disclaimer, missing_placeholders`); `database/seeders/ComplaintTemplateSeeder.php` (5 templates, idempotent by name); `DatabaseSeeder`.
**Tests:** `ComplaintLetterServiceTest` (extraction order/uniqueness, fill, missing, literal `{{x}}` in values, subject with/without order number), `ComplaintTemplateSeederTest` (5 active, 3 targets covered, each body has ≥ 8 placeholders incl. `nama_pengirim` and `kronologi`, every legal_basis mentions "UU No. 8 Tahun 1999").
- [ ] Failing tests → implement → pass → commit `feat(f6): add complaint templates and letter service`.

### Task 2: Public letter API and PDF

**Files:** `composer require barryvdh/laravel-dompdf`; `ComplaintTemplateController@index` (filter `target`), `ComplaintLetterController@preview|pdf`, `ComplaintLetterRequest`; `resources/views/pdf/complaint-letter.blade.php` (A4, Plus Jakarta Sans is not bundled in dompdf → DejaVu Sans, 11 pt, disclaimer footer); routes with throttles.
**Tests:** index lists active only with placeholders; preview fills and lists missing; unknown key / non-string / > 1,000 chars → 422; inactive template → 422; DB row counts unchanged after preview and PDF; PDF has `application/pdf`, sanitised filename, `%PDF` magic bytes; HTML in a value is escaped in the rendered view.
- [ ] Failing tests → implement → pass → commit `feat(f6): add letter preview and pdf api`.

### Task 3: Drafts and admin templates

**Files:** `ComplaintDraftController` (apiResource under auth), `ComplaintDraftRequest`; `Admin/ComplaintTemplateController` + request; routes.
**Tests:** CRUD own drafts, other user's → 403, 51st → 422, deactivated template still loads the draft (`template_active: false`); admin create/update/delete, placeholder validation, non-admin 403.
- [ ] Failing tests → implement → pass → commit `feat(f6): add complaint drafts and admin templates`.

### Task 4: Letter generator page

**Files:** `api/complaints.js`; `composables/placeholderFields.js` (label/step/type/hint map + fallback); `views/surat/SuratView.vue` (`/surat-komplain`, `?langkah=1..4` like Cek Toko, `?draf=<id>`); components `LetterPreview.vue` (pre-wrapped text, subject, disclaimer, "Salin surat", "Unduh PDF", missing count).
**Behaviour:** step 1 chooses target then template (cards with legal basis); steps 2–4 show only that template's fields with labels and hints; preview beside the form on `lg`, below a "Lihat pratinjau" toggle on phones; preview refreshes 400 ms after typing stops (stale responses ignored); copy → toast "Surat disalin."; PDF → blob download; "Simpan draf" for signed-in users (title prompt inline), guests see "Masuk untuk menyimpan draf"; leaving with unsaved changes asks for confirmation (router guard + `beforeunload`).
**Tests:** template choice moves to step 2 and the URL; only placeholder fields render, unknown placeholder gets a fallback label; typing triggers one debounced preview call; missing count shown; copy writes subject + body + disclaimer; guest sees the sign-in hint; draft load fills fields; leave guard when dirty.
- [ ] Failing tests → implement → pass; build → commit `feat(f6): add complaint letter generator`.

### Task 5: Drafts list and admin pages

**Files:** `views/akun/DraftSuratView.vue` (`/akun/draf-surat`, linked from Akun: open, delete with confirm); `views/admin/TemplateAdminView.vue`, `TemplateFormView.vue` (body textarea with a live list of detected placeholders); router + admin link "Template surat".
**Tests:** list/open/delete-confirm; admin form shows detected placeholders and blocks a body without any.
- [ ] Failing tests → implement → pass → commit `feat(f6): add draft list and admin template pages`.

### Task 6: End-to-end check

- [ ] MySQL `migrate` + seed templates; full letter as guest (preview updates, copy, PDF opens and shows the disclaimer); signed-in draft save/reopen/delete; 360/768/1440 light + dark, no overflow; confirm no `complaint_*` rows are written by preview/PDF.
