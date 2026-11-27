# Design System Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the `frontend/` Vue 3 app foundation that implements `docs/DESIGN_SYSTEM.md`: tokens, light/dark theme, motion utilities, all 16 components, Kiko, layouts, and a `/design` showcase page. Feature pages (F0–F7) are out of scope and get their own plans.

**Architecture:** Vite + Vue 3 SPA in `frontend/` (monorepo layout from TECH_STACK §5). Design tokens live as CSS custom properties in one stylesheet and are mapped into Tailwind 4 via `@theme inline`; components only use token classes. Behavior with logic (theme, count-up, reveal, risk mapping, chart colors) lives in small composables/utilities with Vitest unit tests; components get component tests with `@vue/test-utils`.

**Tech Stack:** Vue 3 (`<script setup>`), Vite, Vue Router 4, Tailwind CSS 4 (`@tailwindcss/vite`), `@fontsource/plus-jakarta-sans`, `lucide-vue-next`, Chart.js + `vue-chartjs`, Vitest + `@vue/test-utils` + `jsdom` (test tooling added by this plan; TECH_STACK names no frontend test runner).

**Spec:** `docs/DESIGN_SYSTEM.md` (read alongside this plan). Context: `docs/PRD.md` §7.3 (score bands), `docs/TECH_STACK.md` §5 (folder layout), §7 (conventions).

## Global Constraints

- Node.js 22 LTS or newer. Frontend runs at `http://localhost:5173`.
- Font: Plus Jakarta Sans 400/600/700/800 only, self-hosted via `@fontsource/plus-jakarta-sans`. Fallback `system-ui, sans-serif`.
- Components never use raw hex; only token classes / `var(--token)`.
- No red anywhere. Risk High = orange (`--risk-high`); errors = plum `--error` (`#8E3B6B` light, `#E9A3C9` dark).
- No emoji as icons; icons come from `lucide-vue-next`.
- Text contrast ≥ 4.5:1 in both themes (DESIGN_SYSTEM §2.3).
- Motion durations as tokens: `--dur-micro` 150ms, `--dur-base` 250ms, `--dur-enter` 400ms; gauge fill 1400ms; enter easing `cubic-bezier(.2,.8,.2,1)`; only `transform`/`opacity` animate.
- `prefers-reduced-motion: reduce` → no animation, final state shown, Kiko still.
- Theme: `light | dark | system` (default `system`), stored in `localStorage` key `kc-theme`, every access in `try/catch`; class `dark` on `<html>`.
- Score bands (PRD §7.3): `≤ 30` rendah, `≤ 60` sedang, else tinggi; displayed level always comes from the API's `risk_level` (override-aware), never recomputed for display.
- Disclaimer copy exactly: "Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan."
- UI text Indonesian, code identifiers English, Vue components PascalCase (TECH_STACK §7).
- Touch targets ≥ 44×44 px; min supported width 360 px; no horizontal page scroll.
- Every UI/UX decision not pinned here or in the spec goes through the `ui-ux-pro-max` skill first.

## Review Focus

1. **`localStorage` unavailable** (private window, blocked storage) → theme falls back to system, no exception. Test in Task 3.
2. **System theme changes while app is open with `system` selected** → app follows live. Test in Task 3.
3. **Score at a band edge / decimal** (30, 30.5, 60, 60.01) and **`riskLevel` from API disagreeing with score** (override) → gauge color follows `riskLevel`. Test in Task 6.
4. **Reduced motion on** → count-up returns the final value immediately; reveal elements visible at once. Test in Task 4.
5. **Keyboard-only use of `OptionCard` group** → arrow keys move selection, Space/Enter select, focus visible. Test in Task 7.

---

### Task 1: Scaffold `frontend/` with tooling

**Files:**
- Create: `frontend/` (via `npm create vite@latest frontend -- --template vue`), `frontend/vite.config.js`, `frontend/vitest.config.js` (or `test` block in vite config), `frontend/.env.example`, `.gitignore` (repo root)
- Test: `frontend/src/__tests__/smoke.spec.js`

**Interfaces:**
- Produces: `npm run dev`, `npm run build`, `npm test` (Vitest, jsdom env). Path alias `@` → `frontend/src`.

- [ ] **Step 1:** If the repo is not a git repo, run `git init` at the repo root; add `.gitignore` with `node_modules/`, `dist/`, `.env`, `.superpowers/`.
- [ ] **Step 2:** Scaffold Vite Vue app in `frontend/`; install `vue-router@4 tailwindcss @tailwindcss/vite @fontsource/plus-jakarta-sans lucide-vue-next chart.js vue-chartjs` and dev deps `vitest @vue/test-utils jsdom`. Add `"test": "vitest run"` script.
- [ ] **Step 3:** Write `smoke.spec.js`: mounts `App.vue`, asserts `wrapper.exists()`.
- [ ] **Step 4:** Run `npm test` → PASS; run `npm run build` → exits 0.
- [ ] **Step 5:** `.env.example` contains `VITE_API_BASE_URL=http://localhost:8000/api/v1`. Set `<html lang="id">` in `index.html`.
- [ ] **Step 6:** Commit `chore: scaffold frontend with vite, tailwind 4, vitest`.

### Task 2: Design tokens + contrast guard

**Files:**
- Create: `frontend/src/assets/main.css`, `frontend/src/design/tokens.js`, `frontend/src/design/contrast.js`
- Modify: `frontend/src/main.js` (import `main.css` and `@fontsource/plus-jakarta-sans/{400,600,700,800}.css`)
- Test: `frontend/src/design/__tests__/contrast.spec.js`

**Interfaces:**
- Produces: CSS vars from DESIGN_SYSTEM §2.1, §2.2 (`--risk-low|mid|high`, `--risk-*-bg`, `--risk-*-shape`), §2.2a (`--error`), §4 (radius `--radius-sm|md|lg`, shadows `--shadow-card|raised`), §7 durations. Tailwind classes: `bg-bg bg-surface bg-surface-muted text-text text-text-muted bg-primary text-on-primary border-border text-error text-risk-low|mid|high bg-risk-*-bg rounded-sm|md|lg shadow-card|raised font-sans`.
- Produces: `tokens.js` exports `light` and `dark` objects `{ [tokenName]: hex }` (single source used by the test and by Task 11's chart theme); `contrast.js` exports `contrastRatio(fgHex: string, bgHex: string): number`.

- [ ] **Step 1: Write failing test** `contrast.spec.js`:
  - `contrastRatio('#FFFFFF','#1F7A6C')` ≈ 5.17 (toBeCloseTo, 1).
  - For each pair in DESIGN_SYSTEM §2.3 (text on surface/bg, on-primary on primary, risk text on risk bg, error on surface; light and dark), `contrastRatio(...) >= 4.5`, read from `tokens.js`.
- [ ] **Step 2:** `npm test` → FAIL (module missing).
- [ ] **Step 3:** Implement `contrastRatio` (WCAG relative luminance) and `tokens.js` with every value from §2.1/§2.2/§2.2a. Write `main.css`: `@import "tailwindcss"; @custom-variant dark (&:where(.dark, .dark *));`, `:root{…}`, `.dark{…}` with the same values, `@theme inline` mapping (pattern in §12), `body{background:var(--bg);color:var(--text)}`, `:focus-visible{outline:2px solid var(--focus);outline-offset:2px}`, and the reduced-motion block (`*{animation:none!important;transition:none!important}`).
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add color, type, radius, motion tokens with contrast test`.

### Task 3: Theme (`useTheme`, no-flash script, `ThemeToggle`)

**Files:**
- Create: `frontend/src/composables/useTheme.js`, `frontend/src/components/ThemeToggle.vue`
- Modify: `frontend/index.html` (inline script in `<head>`)
- Test: `frontend/src/composables/__tests__/useTheme.spec.js`, `frontend/src/components/__tests__/ThemeToggle.spec.js`

**Interfaces:**
- Produces: `useTheme(): { mode: Ref<'light'|'dark'|'system'>, isDark: Ref<boolean>, setMode(m) }` — module-level singleton state; toggles `document.documentElement.classList` `dark`; listens to `matchMedia('(prefers-color-scheme: dark)')` change while `mode==='system'`.
- Produces: `<ThemeToggle />` — 3-option segmented control (Terang / Gelap / Ikuti sistem), `role="radiogroup"`, Lucide `Sun`, `Moon`, `Monitor` icons + visible text.

- [ ] **Step 1: Write failing tests:**
  - `setMode('dark')` → `<html>` has class `dark`, `localStorage.getItem('kc-theme')==='dark'`.
  - stored `'light'` on init → no `dark` class.
  - no stored value + mocked `matchMedia` dark → `isDark.value===true`.
  - `localStorage.getItem` throws → init does not throw, mode `'system'`.
  - mode `system`, fire media change to dark → `dark` class added.
  - ThemeToggle: clicking "Gelap" calls through and marks that option `aria-checked="true"`.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement. The `index.html` head script does the same read (`try/catch`) and adds `dark` before the app bundle loads.
- [ ] **Step 4:** `npm test` → PASS. Manual: set dark, reload → no white flash.
- [ ] **Step 5:** Commit `feat(design): add light/dark/system theme`.

### Task 4: Motion utilities

**Files:**
- Create: `frontend/src/composables/useReducedMotion.js`, `frontend/src/composables/useCountUp.js`, `frontend/src/directives/reveal.js`
- Modify: `frontend/src/main.js` (register `v-reveal`), `frontend/src/assets/main.css` (`.reveal` / `.reveal-in` classes)
- Test: `frontend/src/composables/__tests__/useCountUp.spec.js`, `frontend/src/directives/__tests__/reveal.spec.js`

**Interfaces:**
- Produces: `useReducedMotion(): Ref<boolean>`.
- Produces: `useCountUp(target: Ref<number>, { duration = 800 } = {}): { value: Ref<number>, start(): void }` — animates via `requestAnimationFrame`, ease-out, from 0 when `start()` is called.
- Deferred to feature plans (they belong to specific pages): module-complete confetti, "Tersalin ✓" copy button, hero parallax, module reading-progress bar. They must use these tokens and `useReducedMotion`.
- Produces: directive `v-reveal` (optional binding `{ delay: number }` ms) — adds `.reveal`, then `.reveal-in` once on first intersection (`IntersectionObserver`, threshold 0.15), then unobserves. `.reveal` = `opacity:0; transform:translateY(16px)`, `.reveal-in` transitions over `--dur-enter`.

- [ ] **Step 1: Write failing tests:**
  - useCountUp with fake timers/rAF: after `start()` and full duration, `value === target`; midway `0 < value < target`.
  - reduced motion mocked true → after `start()`, `value === target` immediately.
  - reveal: mock `IntersectionObserver`; trigger intersect → element gets `reveal-in` and `unobserve` was called; second intersect is a no-op.
  - reveal with reduced motion → element gets `reveal-in` on mount, no observer created.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add reveal directive, count-up, reduced-motion`.

### Task 5: Base components

**Files:**
- Create in `frontend/src/components/`: `BaseButton.vue`, `BaseCard.vue`, `Disclaimer.vue`, `SeedDataBadge.vue`, `Skeleton.vue`, `EmptyState.vue`, `Toast.vue`, `ToastHost.vue`; `frontend/src/composables/useToast.js`
- Test: `frontend/src/components/__tests__/base.spec.js`, `frontend/src/composables/__tests__/useToast.spec.js`

**Interfaces:**
- `BaseButton` props: `variant: 'primary'|'secondary'|'ghost'='primary'`, `size: 'md'|'lg'='md'`, `loading=false`, `disabled=false`, `block=false`, `to?: string` (renders `RouterLink`). Min height 44px, `cursor-pointer`, hover brighten, `:active` `scale(.96)` over `--dur-micro`. When `loading`: `aria-busy="true"`, disabled, width unchanged.
- `BaseCard` props: `variant: 'default'|'muted'|'interactive'`.
- `Disclaimer`: no props; renders the exact disclaimer copy.
- `SeedDataBadge`: no props; text "Sebagian data adalah data contoh".
- `Skeleton` props: `shape: 'line'|'card'|'chart'`, `delay=300` (ms before visible); wrapper sets `aria-busy="true"`.
- `EmptyState` props: `title`, `description`, `actionLabel?`, `actionTo?`, `mood?: KikoMood` (renders `KikoMascot` from Task 8 when given; slot `mascot` until Task 8 lands is acceptable).
- `useToast(): { toasts: Ref<Toast[]>, show({ type:'success'|'info'|'error', message, duration=4000 }), dismiss(id) }`. `ToastHost` renders list; `error` uses `role="alert"`/`aria-live="assertive"`, others `aria-live="polite"`; position bottom on `<md`, top-right on `md+`; each toast has a close button with `aria-label="Tutup"`.

- [ ] **Step 1: Write failing tests:** BaseButton loading → has `aria-busy="true"` and `disabled`; Disclaimer text equals exact copy; Skeleton not rendered before 300ms, rendered after (fake timers); useToast auto-removes after 4000ms; error toast has `role="alert"`.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement with token classes only.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add base components and toast`.

### Task 6: Risk components

**Files:**
- Create: `frontend/src/design/risk.js`, `frontend/src/components/RiskBadge.vue`, `RiskGauge.vue`, `ReasonItem.vue`
- Test: `frontend/src/design/__tests__/risk.spec.js`, `frontend/src/components/__tests__/risk.spec.js`

**Interfaces:**
- `risk.js`: `levelFromScore(score: number): 'rendah'|'sedang'|'tinggi'` (`≤30`, `≤60`, else); `RISK_META: Record<level, { label: 'Risiko Rendah'|'Risiko Sedang'|'Risiko Tinggi', icon: LucideComponent, cssVar: '--risk-low'|'--risk-mid'|'--risk-high' }>`.
- `RiskBadge` props: `level` (required). Icon + label, colors from `RISK_META`.
- `RiskGauge` props: `score: number` (0–100), `level` (required, from API). Half-circle SVG; arc length ∝ score; arc stroke = level's shape token; number counts up via `useCountUp` over 1400ms; `role="img"` with `aria-label="Skor risiko {score} dari 100, kategori {Rendah|Sedang|Tinggi}"`; emits `done` after animation; an `aria-live="polite"` region announces the label on `done`.
- `ReasonItem` props: `variant: 'warning'|'positive'`, `title`, `text?`. Lucide `AlertTriangle` / `CheckCircle2`.

- [ ] **Step 1: Write failing tests:**
  - `levelFromScore`: 0→rendah, 30→rendah, 30.5→sedang, 60→sedang, 60.01→tinggi, 100→tinggi.
  - RiskGauge `score=35 level='tinggi'` → aria-label contains "35 dari 100, kategori Tinggi" and arc uses `var(--risk-high-shape)`.
  - RiskBadge renders "Risiko Sedang" for `sedang`.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add risk badge, gauge, reason item`.

### Task 7: Input and content components

**Files:**
- Create in `frontend/src/components/`: `OptionCard.vue`, `OptionGroup.vue`, `StepProgress.vue`, `ModuleCard.vue`, `StatCard.vue`
- Test: `frontend/src/components/__tests__/options.spec.js`, `frontend/src/components/__tests__/content.spec.js`

**Interfaces:**
- `OptionGroup` props: `modelValue`, `options: { value, label }[]`, `name`, `state?: Record<value,'correct'|'incorrect'>`; emits `update:modelValue`. `role="radiogroup"`; roving tabindex; ArrowDown/ArrowRight next, ArrowUp/ArrowLeft previous (wrap), Space/Enter select.
- `OptionCard` (used by OptionGroup) props: `label`, `selected`, `state?`. `role="radio"`, `aria-checked`. Selected: border `--primary` + animated `Check` icon (scale 0→1). Incorrect: border `--risk-high`, no shake.
- `StepProgress` props: `current: number`, `total: number`. Shows "Langkah {current} dari {total}", bar width transitions over `--dur-base`; `role="progressbar"` with `aria-valuenow/max`.
- `ModuleCard` props: `title`, `category`, `summary`, `readingMinutes`, `completed=false`, `to`.
- `StatCard` props: `label`, `value: number`, `suffix?`. Value uses `useCountUp` (800ms) started on first visibility (`v-reveal`-style observer).

- [ ] **Step 1: Write failing tests:** ArrowDown from first option moves focus and selection to second; ArrowUp on first wraps to last; Space emits `update:modelValue`; exactly one option has `tabindex="0"`; StepProgress `current=2 total=4` shows "Langkah 2 dari 4" and `aria-valuenow="2"`.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add option group, step progress, module and stat cards`.

### Task 8: Kiko mascot

**Files:**
- Create: `frontend/src/components/KikoMascot.vue`
- Test: `frontend/src/components/__tests__/KikoMascot.spec.js`

**Interfaces:**
- Props: `mood: 'greet'|'happy'|'thinking'|'caution'|'ready'|'proud'|'encourage'|'confused'` (required), `size: number = 56`. Exported type name `KikoMood`.
- Inline SVG, `aria-hidden="true"`, colors from `--primary-soft`, `--accent`, `--text`, `--surface`. Base shape and per-mood eyes/brows/wings/motion follow `.superpowers/brainstorm/182-1795813238/content/kiko-momen.html` and DESIGN_SYSTEM §8.1.
- Idle loops (blink ~4s, bob/sway) stop after 10s (class removed via timeout) and are off under reduced motion. One-shot moves (greet wave, happy/proud hop) play once on mount.

- [ ] **Step 1: Write failing tests:** root `svg` has `aria-hidden="true"`; each of the 8 moods renders without error and sets `data-mood`; idle class present at mount and removed after 10000ms (fake timers); with reduced motion, no idle class at mount.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add Kiko mascot with 8 moods`.

### Task 9: Layouts and navigation per role

**Files:**
- Create: `frontend/src/layouts/PublicLayout.vue`, `frontend/src/layouts/AdminLayout.vue`, `frontend/src/components/AppHeader.vue`, `frontend/src/components/BottomNav.vue`, `frontend/src/components/AppFooter.vue`, `frontend/src/stores/session.js` (minimal reactive `{ role: 'guest'|'user'|'admin' }` placeholder until auth plan)
- Create: `frontend/src/router/index.js` (routes `/` and `/design` under PublicLayout)
- Test: `frontend/src/layouts/__tests__/nav.spec.js`

**Interfaces:**
- Consumes: `ThemeToggle` (Task 3), `BaseButton` (Task 5).
- `BottomNav` (visible `<md`): Beranda, Cek Toko, Edukasi, Simulasi, then **Masuk** (guest) or **Akun** (user). Each item: Lucide icon + text label, ≥44px, active item `--primary`, `aria-current="page"`.
- `AppHeader` (`md+`): logo, links Cek Toko · Edukasi · Simulasi · Surat Komplain · Statistik, `ThemeToggle` (icon variant), Masuk/Akun. After `scrollY > 16`: compact height + `--shadow-card`.
- `AppFooter`: links Surat Komplain, Statistik, Kebijakan Privasi; `ThemeToggle` on `<md` for guests.
- `PublicLayout`: content padding-bottom = bottom-nav height + `env(safe-area-inset-bottom)` on `<md`; padding-top = header height on `md+`.
- `AdminLayout`: sidebar `lg+`, drawer below; no Kiko.

- [ ] **Step 1: Write failing tests:** role guest → BottomNav last item text "Masuk"; role user → "Akun"; exactly 5 items; active route item has `aria-current="page"`; AppHeader gets compact class after a scroll event with `scrollY=20`.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add public/admin layouts and role-aware navigation`.

### Task 10: Chart theme

**Files:**
- Create: `frontend/src/design/chartTheme.js`
- Test: `frontend/src/design/__tests__/chartTheme.spec.js`

**Interfaces:**
- Consumes: `tokens.js` (Task 2), `useTheme` (Task 3).
- Produces: `chartTheme(isDark: boolean): { risk: { rendah, sedang, tinggi }, series: string[5], grid: string, label: string, font: { family: 'Plus Jakarta Sans' } }` — series order from DESIGN_SYSTEM §2.4; risk shapes light vs dark per §2.2.

- [ ] **Step 1: Write failing tests:** `chartTheme(false).risk.tinggi === '#E98B4A'`; `chartTheme(true).risk.tinggi === '#F4A672'`; `series.length === 5` and `series[0]` equals the theme's primary.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5:** Commit `feat(design): add chart theme from tokens`.

### Task 11: `/design` showcase + result-page reference + QA

**Files:**
- Create: `frontend/src/views/DesignShowcase.vue`, `frontend/src/views/demo/RiskResultDemo.vue`
- Modify: `frontend/src/router/index.js` (`/design` only when `import.meta.env.DEV`)

**Interfaces:**
- Consumes: every component from Tasks 3–10.
- `DesignShowcase`: sections Colors (swatches for both themes), Typography (all §3 tokens), Buttons, Cards, Risk (3 badges, gauge at 15/45/35-overridden), Options, StepProgress, Module/Stat cards, Toasts (buttons that fire each type), Skeleton, EmptyState, Kiko (all 8 moods), Chart (Chart.js doughnut of risk distribution using `chartTheme`, with an `sr-only` table of the same numbers).
- `RiskResultDemo`: the §6.1 order with mock API data `{ total_score: 35, risk_level: 'tinggi', is_overridden: true }`; desktop `lg` two columns, mobile one column; Kiko `caution`; reasons stagger 200ms after gauge `done`.

- [ ] **Step 1:** Implement both views.
- [ ] **Step 2:** `npm test` → all PASS; `npm run build` → exits 0.
- [ ] **Step 3: Manual QA** with `npm run dev`, at widths 360, 375, 768, 1024, 1440, light and dark: no horizontal scroll; all text readable; Tab reaches every control with visible ring; OS reduce-motion on → nothing animates; disclaimer visible without scrolling on 360 px result demo; no emoji in UI.
- [ ] **Step 4:** Run `ui-ux-pro-max` `references/pro-rules.md` Pre-Delivery Checklist against `/design`; fix any failures.
- [ ] **Step 5:** Commit `feat(design): add design showcase and result page reference`.
