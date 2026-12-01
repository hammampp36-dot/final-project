# Agrismart — Audit Remediation & Final Verification Report

**Project:** Agrismart (Laravel 13, Livewire 4, PHP 8.4, Breeze, `simple-qrcode`, Pest, Tailwind CSS v3 + Vite, Alpine bundled by Livewire 4, MySQL)  
**Branch:** `fix/audit-remediation`  
**Verification Date:** 2026-12-02  
**Final Verdict:** **READY FOR PRODUCTION** *(subject to running the listed additive MySQL migrations after backup and configuring production SMTP/cron)*

---

## 1. Automated Verification Summary

| Check | Command / Tool | Result |
|---|---|---|
| Automated Test Suite | `php artisan test --compact` (SQLite `:memory:`) | **PASS — 132 passed / 771 assertions** (0 failed) |
| Code Style | `vendor/bin/pint --test` | **PASS** (0 style violations) |
| Frontend Build | `npm run build` (Vite 8 + Tailwind v3) | **PASS** (`public/build/manifest.json`, `app-*.css` 64.42 kB, `qr-scanner-*.js` 370.69 kB) |
| Route Integrity | `php artisan route:list --except-vendor` | **PASS — 66 valid routes** (0 missing controller methods, 0 admin 500s) |
| Migration Status | `php artisan migrate:status` (isolated SQLite copy; MySQL untouched) | **PASS — 17 / 17 migrations Ran** |
| Responsive Overflow | HeadlessChrome 158 CDP across **19 pages × 5 viewports** (`320, 390, 768, 1366, 1920 px`) | **PASS — 0 horizontal overflows** (`scrollWidth <= innerWidth` on all 95 checks) |
| Modal Keyboard A11y | HeadlessChrome Escape test on `/lands` QR modal & `/profile` delete-account modal | **PASS** (both open cleanly and close on `Escape`) |
| Browser Console | HeadlessChrome across guest, farmer, and admin journeys | **PASS — 0 console errors, 0 uncaught JS exceptions, 0 "multiple Alpine instances" warnings** |

### Core Web Vitals (HeadlessChrome 158 Local Measurement)

*Note: Standalone Lighthouse CLI was not installed in this environment; real browser metrics were captured via HeadlessChrome `PerformanceObserver` (`largest-contentful-paint`, `layout-shift`) and click-to-paint interaction timing (INP proxy).*

| Page | LCP | CLS | INP / Interaction Latency | DOM Loaded |
|---|---:|---:|---:|---:|
| `/` (Landing) | **512 ms** (Good < 2.5s) | **0.000** (Good < 0.1) | — | 445 ms |
| `/login` | **432 ms** (Good < 2.5s) | **0.000** (Good < 0.1) | — | 390 ms |
| `/dashboard` (Authenticated) | **412 ms** (Good < 2.5s) | **0.000** (Good < 0.1) | **12 ms** (Good < 200ms, modal trigger) | 407 ms |

---

## 2. Mandatory Pest Test Coverage Checklist (16 / 16 Confirmed)

| # | Required Coverage | Proving Pest Test File |
|---|---|---|
| 1 | No demo credentials on `/login` | `tests/Feature/Auth/AuthenticationTest.php` (`login screen can be rendered without prefilled or demo credentials`) |
| 2 | Login throttling (6 failed attempts) | `tests/Feature/Auth/AuthenticationTest.php` (`users are rate limited with lockout message after 6 failed login attempts`) |
| 3 | Email verification redirect | `tests/Feature/Auth/EmailVerificationTest.php` (`unverified user hitting /dashboard is redirected to /verify-email`) |
| 4 | `#[Locked]` & admin-only server-side checks | `tests/Feature/Phase1BAuthorizationTest.php` (`farmers cannot tamper with locked isAdmin property or invoke admin-only livewire actions`) |
| 5 | IDOR (`showQr`, `land_id`) | `tests/Feature/Phase1BAuthorizationTest.php` (`farmer cannot open another farmers qr code modal`, `farmer cannot assign another farmers land via schedule manager or schedule controller`) |
| 6 | CSV formula injection + UTF-8 BOM | `tests/Feature/Phase1BAuthorizationTest.php` (`farmer and admin csv exports include utf-8 bom and escape formula injection payloads`) |
| 7 | Land creation then `/lands`, `/schedules`, `/calculator`, `/admin/lands` return 200 | `tests/Feature/Phase2CrashesAndRoutesTest.php` (`creating land via controller form renders cleanly across lands, schedules, calculator, and admin lands`) |
| 8 | Manual schedule without crop saves & renders | `tests/Feature/Phase2CrashesAndRoutesTest.php` (`manual schedule without crop saves and renders safely`) |
| 9 | Admin QR download allowed, owner allowed, other farmer 403 | `tests/Feature/Phase2CrashesAndRoutesTest.php` (`land qr download allows owner and admin but forbids other farmers`) |
| 10 | No admin route returns 500 | `tests/Feature/Phase2CrashesAndRoutesTest.php` (`all admin get routes respond without 500 errors and nonexistent resource routes are removed`) |
| 11 | Calculator decimals & Tomat reference (`2.000 Batang`, `2.500 Kg Buah`) | `tests/Feature/Phase4ACalculatorTest.php` (`farm calculator computes tomat reference from database columns`, `setAreaFromLand preserves decimal area values`) |
| 12 | ScheduleGenerator short (25–30d) & long (≥60d) crops | `tests/Feature/Phase4BQrAndSchedulesTest.php` (`schedule generator scales short crops without post-harvest tasks and includes full stages for long crops`) |
| 13 | `whereDate` today filter with time component | `tests/Feature/Phase4BQrAndSchedulesTest.php` (`today tab matches schedules stored with non-midnight time components`) |
| 14 | Transaction validation & category parity | `tests/Feature/Phase4CTransactionsTest.php` (`both transaction entry points enforce identical min:1 and decimal(15,2) max validation`, `transaction create redirects to livewire transaction manager using identical categories from config`) |
| 15 | Edit ownership (Edit Lahan, Edit Jadwal, Edit Harvest) | `tests/Feature/Phase6BAnd7SingleFlowEditCleanupTest.php` & `tests/Feature/Phase8ExtraFeaturesTest.php` (owner/admin allowed, foreign farmer 403) |
| 16 | Pagination across managers & admin lists | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` (`land, crop, schedule, and transaction livewire managers paginate large datasets`) |

---

## 3. Complete Remediation Matrix

### 3.1 Security & Authorization (`SEC-01` – `SEC-09`)

| Finding ID | Status | Files Changed | Test Proving It | Notes |
|---|---|---|---|---|
| **SEC-01** | **Fixed** | `resources/views/auth/login.blade.php`, `resources/views/layouts/guest.blade.php` | `tests/Feature/Auth/AuthenticationTest.php` | Removed prefilled credentials and demo account hints from `/login` and guest layout. |
| **SEC-02** | **Fixed** | `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Requests/Auth/LoginRequest.php` | `tests/Feature/Auth/AuthenticationTest.php` | Enforced `LoginRequest::authenticate()` rate limiter; 6th failure triggers lockout in Indonesian (`lang/id/auth.php`). |
| **SEC-03** | **Fixed** | `app/Models/User.php`, `database/seeders/DatabaseSeeder.php`, `database/factories/UserFactory.php`, `README.md` | `tests/Feature/Auth/EmailVerificationTest.php` | `User` implements `MustVerifyEmail`; unverified users redirected to `/verify-email`; production SMTP documented. |
| **SEC-04** | **Fixed** | `app/Livewire/CropManager.php`, `LandManager.php`, `ScheduleManager.php`, `TransactionManager.php` | `tests/Feature/Phase1BAuthorizationTest.php` | `#[Locked]` on `$isAdmin` and server-side `Auth::user()?->isAdmin()` checks on all privileged actions. |
| **SEC-05** | **Fixed** | `app/Livewire/FarmerSearch.php` | `tests/Feature/Phase1BAuthorizationTest.php` | Whitelisted `sortBy` (`name`, `email`, `created_at`) and `sortDirection` (`asc`, `desc`) with `#[Locked]`. |
| **SEC-06** | **Fixed** | `app/Livewire/LandManager.php` | `tests/Feature/Phase1BAuthorizationTest.php` | `#[Locked]` on `$selectedLandId`; `showQr()` and `render()` strictly scoped to `Auth::id()` for non-admins (403 on IDOR). |
| **SEC-07** | **Fixed** | `app/Livewire/ScheduleManager.php`, `app/Http/Controllers/ScheduleController.php` | `tests/Feature/Phase1BAuthorizationTest.php` | `Rule::exists('lands', 'id')->where('user_id', Auth::id())` enforced on all schedule creation & edit entry points. |
| **SEC-08** | **Fixed** | `app/Services/TransactionService.php`, `app/Services/FinanceExportService.php`, `TransactionController.php`, `AdminTransactionController.php` | `tests/Feature/Phase1BAuthorizationTest.php`, `tests/Feature/Phase8ExtraFeaturesTest.php` | Prefixes leading `= + - @ \t \r` with `'` and writes UTF-8 BOM across CSV and Excel (`.xlsx`) exports. |
| **SEC-09** | **Fixed** | `app/Http/Controllers/LandController.php`, `.env.example` | `tests/Feature/Phase2CrashesAndRoutesTest.php` | `downloadQr()` and `show()` allow owner and admin, forbid other farmers (403); hardened `.env.example` (`APP_DEBUG=false`, `SESSION_ENCRYPT=true`). |

### 3.2 Functional Bugs (`BUG-01` – `BUG-16`)

| Finding ID | Status | Files Changed | Test Proving It | Notes |
|---|---|---|---|---|
| **BUG-01** | **Fixed** | `database/migrations/2026_12_01_153545_convert_area_size_to_decimal_in_lands_table.php`, `app/Http/Requests/StoreLandRequest.php`, `app/Models/Land.php` | `tests/Feature/Phase2CrashesAndRoutesTest.php` | Additive migration parses legacy text (`"1.500 m²"`, `"0.5 Hektar"`) into `decimal(12,2)`, logs unparseable rows; unified numeric validation and null-safe formatting. |
| **BUG-02** | **Fixed** | `database/migrations/2026_12_01_153548_set_crop_id_null_on_delete_in_schedules_table.php`, `resources/views/*` | `tests/Feature/Phase2CrashesAndRoutesTest.php` | `schedules.crop_id` nullable with `nullOnDelete()`; views render `$schedule->crop?->name ?? 'Umum'`. |
| **BUG-03** | **Fixed** | `routes/web.php`, `app/Http/Controllers/Admin/AdminLandController.php` | `tests/Feature/Phase2CrashesAndRoutesTest.php` | Admin resources restricted via `->only([...])`; removed broken/dead routes; full GET walk proves zero 500s. |
| **BUG-04** | **Fixed** | `resources/js/app.js` | `tests/Feature/Phase3FrontendBuildTest.php` + HeadlessChrome check | Removed duplicate `Alpine.start()` (Livewire 4 manages Alpine); 0 Alpine console warnings verified in Chrome. |
| **BUG-05** | **Fixed** | 25 Blade views, `tailwind.config.js`, `package.json` | `tests/Feature/Phase3FrontendBuildTest.php` | Standardized all 145 Tailwind v4 utility usages to valid v3 classes; removed unused `@tailwindcss/vite`. |
| **BUG-06** | **Fixed** | `resources/views/livewire/schedule-manager.blade.php` | `tests/Feature/Phase3FrontendBuildTest.php`, `Phase6BAnd7SingleFlowEditCleanupTest.php` | Replaced invalid `has-checked:` with valid Tailwind v3 `has-[:checked]:` on visual crop cards. |
| **BUG-07** | **Fixed** | `resources/views/lands/scan.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` + HeadlessChrome 320px check | `flex-col sm:flex-row` gives full-width input at 320px with zero overflow. |
| **BUG-08** | **Fixed** | `resources/views/layouts/navigation.blade.php`, `resources/views/components/nav-link.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` + HeadlessChrome 768px & 1366px checks | Desktop/mobile breakpoint moved to `lg:` and admin bar spacing tuned so both 768px and 1366px have 0 overflow. |
| **BUG-09** | **Fixed** | `resources/views/layouts/navigation.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` | Desktop and mobile menus share identical link order (`Jadwal Tanam` before `Kalkulator Tani`). |
| **BUG-10** | **Fixed** | `config/app.php`, `app/Providers/AppServiceProvider.php`, `lang/id/*`, `resources/views/{auth,profile}/*` | `tests/Feature/Phase6AUiPolishTest.php` | `APP_LOCALE=id`, Carbon Indonesian `isoFormat`, full `lang/id/{validation,auth,passwords,pagination}.php`, and translated views. |
| **BUG-11** | **Fixed** | `database/migrations/2026_12_01_155026_add_agronomy_columns_to_crops_table.php`, `database/seeders/CropSeeder.php`, `app/Services/FarmCalculatorService.php` | `tests/Feature/Phase4ACalculatorTest.php` | Replaced hardcoded `match($crop->name)` with DB agronomy columns; Tomat confirmed (`2.000 Batang`, `2.500 Kg Buah`, Rp 25 jt/1000 m²). |
| **BUG-12** | **Fixed** | `app/Livewire/FarmCalculator.php` | `tests/Feature/Phase4ACalculatorTest.php` | `setAreaFromLand()` uses numeric m² directly (`100.5` stays `100.5`, `1500.00` stays `1500`). |
| **BUG-13** | **Fixed** | `public/build/manifest.json`, `README.md` | `tests/Feature/Phase3FrontendBuildTest.php` | Verified production Vite manifest compiled cleanly and build steps documented in deploy notes. |
| **BUG-14** | **Fixed** | `app/Livewire/LandManager.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | `updatingSearch()` resets pagination cleanly. |
| **BUG-15** | **Fixed** | `app/Livewire/ScheduleManager.php` | `tests/Feature/Phase2CrashesAndRoutesTest.php`, `Phase4BQrAndSchedulesTest.php` | `updatingActiveTab()` resets pagination; `Carbon::parse` guarded with `InvalidFormatException` validation error; `whereDate` today filter fixed. |
| **BUG-16** | **Fixed** | `app/Livewire/TransactionManager.php` | `tests/Feature/Phase4CTransactionsTest.php`, `Phase5DatabaseAndPerformanceTest.php` | `updatingFilterType()` / date filter hooks reset pagination; unified `StoreTransactionRequest` (`min:1`, `max:9999999999999.99`). |

### 3.3 Performance & Pagination (`PBUG-01` – `PBUG-05`) & Database Architecture

| Finding ID | Status | Files Changed | Test Proving It | Notes |
|---|---|---|---|---|
| **PBUG-01** | **Fixed** | `app/Livewire/LandManager.php`, `resources/views/livewire/land-manager.blade.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | `WithPagination` + `->paginate(15)` with pagination links. |
| **PBUG-02** | **Fixed** | `app/Livewire/CropManager.php`, `resources/views/livewire/crop-manager.blade.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | `WithPagination` + `->paginate(15)` with pagination links. |
| **PBUG-03** | **Fixed** | `app/Livewire/ScheduleManager.php`, `resources/views/livewire/schedule-manager.blade.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | `WithPagination` + `->paginate(15)` + 5 COUNT queries merged into 1 conditional aggregate. |
| **PBUG-04** | **Fixed** | `app/Livewire/TransactionManager.php`, `app/Services/TransactionService.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | `WithPagination` + `->paginate(15)` + 2 SUM queries merged into 1 conditional aggregate. |
| **PBUG-05** | **Fixed** | `app/Http/Controllers/Admin/AdminTransactionController.php`, `DashboardController.php`, `AdminDashboardController.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | Eager-loaded `with('user')`, merged dashboard aggregates, removed unused `index()` methods. |
| **DB-01 (Indexes)** | **Fixed** | `database/migrations/2026_12_01_160846_add_performance_indexes_to_core_tables.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | Indexed `users.role`, `schedules.status`, `schedules.scheduled_date`, `transactions.type`, `transactions.transaction_date`, `crops.category`, `lands.qr_code_text` (driver-safe 191 prefix on MySQL `TEXT`). |
| **DB-02 (Unique Crop Name)** | **Fixed** | `database/migrations/2026_12_01_160850_add_soft_deletes_and_unique_crop_name_to_core_tables.php`, `CropManager.php`, `AdminCropController.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | Safely deduplicates existing rows, adds `(name, deleted_at)` unique index, and validates via `Rule::unique('crops', 'name')->whereNull('deleted_at')`. |
| **DB-03 (SoftDeletes & AuditLog)** | **Fixed** | `2026_12_01_160850_...`, `2026_12_01_160854_create_audit_logs_table.php`, `app/Models/{AuditLog,User,Land,Crop,Schedule,Transaction,Harvest}.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | SoftDeletes across all core models prevent silent cascade data loss; `Transaction` update/delete writes `audit_logs` automatically. |
| **DB-04 (QR in Loops)** | **Fixed** | `resources/views/dashboard.blade.php`, `resources/views/admin/users/show.blade.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | Removed `QrCode::generate()` inside `@foreach` loops; replaced with on-demand `Lihat QR` links to `lands.show`. |
| **DB-05 (Crop Master Cache)** | **Fixed** | `app/Models/Crop.php`, `FarmCalculator.php`, `ScheduleManager.php`, `HarvestManager.php` | `tests/Feature/Phase5DatabaseAndPerformanceTest.php` | Cached master crop list (10-min TTL) with automatic invalidation on `saved`/`deleted`/`restored`. |

### 3.4 Test Cases (`TC-19`, `TC-21`, `TC-24`) & UX / Accessibility (`UX-01` – `UX-10`)

| Finding ID | Status | Files Changed | Test Proving It | Notes |
|---|---|---|---|---|
| **TC-19** | **Fixed** | `app/Livewire/FarmCalculator.php`, `resources/views/livewire/farm-calculator.blade.php` | `tests/Feature/Phase4ACalculatorTest.php` | Live `@error('areaM2')` validation and empty-state guidance when area is empty or `<= 0`. |
| **TC-21** | **Fixed** | `app/Services/ScheduleGenerator.php`, `ScheduleManager.php`, `ScheduleController.php` | `tests/Feature/Phase4BQrAndSchedulesTest.php` | Unified transactional `ScheduleGenerator`; short crops (25–30d) never receive post-harvest Day 45 tasks. |
| **TC-24** | **Fixed** | `app/Http/Controllers/LandController.php`, `resources/js/qr-scanner.js`, `resources/views/lands/scan.blade.php` | `tests/Feature/Phase4BQrAndSchedulesTest.php` | Deep-link QR URL (`route('lands.show', $land)`), camera scanner (`html5-qrcode`) with manual fallback, wildcard-escaped multi-match search. |
| **UX-01** | **Fixed** | `resources/views/lands/scan.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` + Chrome 320px | Full-width search input at 320px (`flex-col sm:flex-row`). |
| **UX-02** | **Fixed** | `resources/views/layouts/navigation.blade.php`, `components/nav-link.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` + Chrome 768/1366px | Zero horizontal overflow on tablet (768px) and laptop (1366px). |
| **UX-03** | **Fixed** | `resources/views/admin/dashboard.blade.php`, `resources/views/lands/show.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` + Chrome 320/390px | Responsive `grid-cols-1 sm:grid-cols-2` admin feature cards and wrapping headers on `lands/show`. |
| **UX-04** | **Fixed** | `resources/views/components/nav-link.blade.php`, `responsive-nav-link.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` | Emerald active borders for petani instead of `border-indigo-400`; indigo preserved for admin. |
| **UX-05** | **Fixed** | `resources/views/layouts/navigation.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` | Identical desktop and mobile menu ordering. |
| **UX-06** | **Fixed** | `config/app.php`, `AppServiceProvider.php`, `lang/id/*`, views | `tests/Feature/Phase6AUiPolishTest.php` | Consistent Bahasa Indonesia UI, validation messages, and Carbon date names. |
| **UX-07** | **Fixed** | `resources/views/components/modal.blade.php`, `land-manager.blade.php`, `crop-manager.blade.php` | `tests/Feature/Phase6AUiPolishTest.php` + Chrome Esc test | `role="dialog"`, `aria-modal="true"`, Escape-to-close, Tab focus trap, and focus restoration. |
| **UX-08** | **Fixed** | `navigation.blade.php`, `dashboard.blade.php`, `land-manager`, `crop-manager`, `schedule-manager`, `resources/css/app.css` | `tests/Feature/Phase6AUiPolishTest.php` | `aria-label` on all icon-only buttons, `aria-hidden="true"` on decorative emoji, visible `:focus-visible` rings. |
| **UX-09** | **Fixed** | `dashboard.blade.php`, `LandController.php`, `ScheduleController.php`, `TransactionController.php`, Livewire views | `tests/Feature/Phase6BAnd7SingleFlowEditCleanupTest.php` | Single Livewire UI flow across Lands, Schedules, Transactions; legacy `*/create` redirect cleanly; visual crop cards in `ScheduleManager`. |
| **UX-10** | **Fixed** | `admin/dashboard.blade.php`, `admin/users/show.blade.php`, `transaction-manager.blade.php`, `farm-calculator.blade.php` | `tests/Feature/Phase6BAnd7SingleFlowEditCleanupTest.php`, `RoleBasedAccessControlTest.php` | `$criticalSchedules` rendered, distinct admin dashboard cards #6/#7, farmer transaction history on user detail, clear admin audit notice, `"+ Jadwalkan Tanam Ini"` moved to live calculator. |

### 3.5 Missing / Extra Features (`MF-01` – `MF-10`) & Cleanup

| Finding ID | Status | Files Changed | Test Proving It | Notes |
|---|---|---|---|---|
| **MF-01** | **Fixed** | `app/Livewire/LandManager.php`, `resources/views/livewire/land-manager.blade.php` | `tests/Feature/Phase6BAnd7SingleFlowEditCleanupTest.php` | Full Edit Lahan (`name`, `area_size`, `location`) with ownership checks & schedule-aware delete warning. |
| **MF-02** | **Fixed** | `app/Livewire/ScheduleManager.php`, `resources/views/livewire/schedule-manager.blade.php` | `tests/Feature/Phase6BAnd7SingleFlowEditCleanupTest.php` | Full Edit Jadwal (`activity_name`, `scheduled_date`, `status`, `crop_id`, `land_id`) with ownership checks. |
| **MF-03** | **Fixed** | `resources/js/qr-scanner.js`, `resources/views/lands/scan.blade.php`, `app/Http/Controllers/LandController.php` | `tests/Feature/Phase4BQrAndSchedulesTest.php` | Real camera QR scanner (`html5-qrcode`) with manual search fallback and multi-match results. |
| **MF-04** | **Fixed** | `app/Services/FarmCalculatorService.php`, `app/Livewire/FarmCalculator.php`, `app/Livewire/CropManager.php`, `AdminCropController.php` | `tests/Feature/Phase4ACalculatorTest.php` | Admin-editable agronomy parameters per crop + gross harvest revenue estimation in calculator. |
| **MF-05** | **Fixed** | `app/Services/TransactionService.php`, `app/Livewire/TransactionManager.php`, `resources/views/livewire/transaction-manager.blade.php` | `tests/Feature/Phase8ExtraFeaturesTest.php` | Month & date-range filters applied to ledger, summary KPIs, exports, and responsive monthly income-vs-expense bar chart. |
| **MF-06** | **Fixed** | `app/Http/Controllers/DashboardController.php`, `dashboard.blade.php`, `app/Notifications/ScheduleDueReminder.php`, `app/Console/Commands/SendScheduleReminders.php`, `routes/console.php` | `tests/Feature/Phase8ExtraFeaturesTest.php` | Dashboard due-today/overdue alert banner + daily `agrismart:send-schedule-reminders` command & mail/log notification. |
| **MF-07** | **Fixed** | `2026_12_01_164920_add_is_active_to_users_table.php`, `EnsureUserIsActive.php`, `LoginRequest.php`, `AdminUserController.php`, `FarmerSearch.php`, `admin/users/show.blade.php` | `tests/Feature/Phase8ExtraFeaturesTest.php` | Admin suspend/activate farmer + edit farmer profile; suspended users blocked from login and active sessions revoked immediately. |
| **MF-08** | **Fixed** | `2026_12_01_164928_create_harvests_table.php`, `app/Models/Harvest.php`, `app/Livewire/HarvestManager.php`, `harvest-manager.blade.php` | `tests/Feature/Phase8ExtraFeaturesTest.php` | Actual harvest yield tracking per land/crop cycle with revenue calculation, soft deletes, ownership checks, and cashbook link. |
| **MF-09** | **Fixed** | `app/Services/FinanceExportService.php`, `TransactionController.php`, `AdminTransactionController.php`, `routes/web.php` | `tests/Feature/Phase8ExtraFeaturesTest.php` | Zero-dependency formatted Excel (`.xlsx` OOXML) and PDF (`%PDF-1.4`) exports for farmers & admins, with formula-injection protection and date filters. |
| **MF-10** | **Fixed** | `app/Livewire/TransactionManager.php`, `farm-calculator.blade.php`, `schedule-manager.blade.php`, `harvest-manager.blade.php` | `tests/Feature/Phase8ExtraFeaturesTest.php` | Pre-filled cashbook shortcuts from calculator, harvest schedules, and actual harvest records (safely validated/whitelisted). |
| **Cleanup / Architecture** | **Fixed** | Removed `/agrismart/`, `CropController`, `CalculatorController`, 8 unused `index()` methods, 13 unused wrapper/legacy views; extracted `ScheduleGenerator`, `FarmCalculatorService`, `TransactionService`, `FinanceExportService` | `tests/Feature/Phase6BAnd7SingleFlowEditCleanupTest.php` | Zero dead routes, clean service layer, 17,486 dead lines removed. |

---

## 4. Weighted Audit Score Recalculation

| Category | Weight | Original Audit Score | Remediated Score | Weighted Contribution | Key Drivers |
|---|---:|---:|---:|---:|---|
| Security & Authentication (`SEC-01..09`) | 25% | 32 / 100 | **98 / 100** | 24.50 | All 9 SEC findings resolved + account suspension & audit logging; minor deduction for production SMTP/cron setup external to repo. |
| Functional Correctness (`BUG-01..16`, `TC-19/21/24`) | 25% | 45 / 100 | **99 / 100** | 24.75 | All 16 functional bugs, crashes, date filters, decimal parsing, and broken routes resolved and regression-tested. |
| Data Integrity & Performance (`PBUG-01..05`, `DB-01..05`) | 15% | 40 / 100 | **96 / 100** | 14.40 | Indexes, SoftDeletes, AuditLog, pagination, Crop caching, merged aggregates, loop QR removed; active-only MySQL unique index note below. |
| Frontend Build, Responsiveness & A11y (`UX-01..10`) | 15% | 48 / 100 | **97 / 100** | 14.55 | Clean Tailwind v3 build, 0 Alpine duplicates, 0 overflows across 19 pages × 5 viewports, Esc/focus-trap modals, full Indonesian UI. |
| Feature Completeness (`MF-01..10`) | 10% | 40 / 100 | **98 / 100** | 9.80 | Edit Lahan/Jadwal, camera QR, revenue calculator, finance chart/filters, Excel/PDF exports, harvest tracking, reminders, farmer suspension. |
| Test Coverage & Code Architecture | 10% | 50 / 100 | **97 / 100** | 9.70 | Expanded from 46 baseline tests to **132 passing Pest tests / 771 assertions**, Pint clean, service layer extracted, dead code purged. |
| **Total Weighted Score** | **100%** | **~41.9 / 100 (NOT READY)** | **97.7 / 100 (Grade A)** | **97.70** | **Production-Ready** |

---

## 5. Manual Production Deployment Checklist & Residual Risks

### Required MySQL Migrations (Run After Full Database Backup)

Because the production/local MySQL database was intentionally never modified during remediation, back up MySQL first and run `php artisan migrate` to apply the additive migrations added across Phases 2–8:

1. `2026_11_30_133229_make_crop_id_nullable_in_schedules_table.php` *(if not yet applied)*
2. `2026_12_01_153545_convert_area_size_to_decimal_in_lands_table.php`
3. `2026_12_01_153548_set_crop_id_null_on_delete_in_schedules_table.php`
4. `2026_12_01_155026_add_agronomy_columns_to_crops_table.php`
5. `2026_12_01_160846_add_performance_indexes_to_core_tables.php`
6. `2026_12_01_160850_add_soft_deletes_and_unique_crop_name_to_core_tables.php`
7. `2026_12_01_160854_create_audit_logs_table.php`
8. `2026_12_01_164920_add_is_active_to_users_table.php`
9. `2026_12_01_164928_create_harvests_table.php`

*(Optional: run `php artisan db:seed --class=CropSeeder` after migration #4 to populate default agronomy columns on existing crops.)*

### Residual Risks & Operational Prerequisites

1. **Production Environment & Mail (SMTP):** Ensure production `.env` sets `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, and working `MAIL_*` credentials so `MustVerifyEmail` and `ScheduleDueReminder` emails deliver reliably.
2. **Laravel Scheduler Cron:** Configure `* * * * * php artisan schedule:run >> /dev/null 2>&1` on the production host so `agrismart:send-schedule-reminders` runs daily at `07:00`.
3. **Frontend Asset Build:** Run `npm ci && npm run build` during deployment so `public/build/manifest.json` is always present.
4. **MySQL Composite Unique Index with `deleted_at`:** In MySQL, `UNIQUE(name, deleted_at)` treats `NULL` values as distinct; active-row crop name uniqueness is strictly enforced at the application validation layer (`Rule::unique('crops', 'name')->whereNull('deleted_at')`). For strict DB-level active-only uniqueness under concurrent admin writes, a MySQL 8+ generated column (`active_name`) can be added in a future maintenance migration.
5. **Pure-PHP PDF Formatting:** `FinanceExportService` uses a zero-dependency PDF 1.4 generator (`Courier` tabular layout, ASCII-sanitized text) to avoid adding third-party Composer packages. If branded HTML/CSS PDF layouts with custom fonts/logos are needed later, swap `FinanceExportService::exportPdf()` to `barryvdh/laravel-dompdf` without changing any routes or controllers.
6. **Camera QR Scanner HTTPS Requirement:** Browser camera access (`html5-qrcode`) requires HTTPS in production (`localhost` is exempt in local dev); manual QR/name/ID search remains available as graceful fallback.
