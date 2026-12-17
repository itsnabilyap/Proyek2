# AGENTS.md

`@bucket.imy` is an Indonesian bouquet-shop app: a Laravel 13 storefront for customers plus an admin/owner dashboard. PHP 8.3, MySQL (Laragon), Blade + vanilla JS, Vite 8 + Tailwind 4.

## Environment and commands

- Prerequisites: PHP 8.3+, Composer, Node/npm, and a running MySQL. The local `.env` and `.env.example` use MySQL database `bucket_imy`; tests use in-memory SQLite via `phpunit.xml`.
- First setup: `composer setup` (composer install, copy `.env` if missing, key generate, `migrate --force`, `npm install --ignore-scripts`, `npm run build`).
- Dev: `composer dev` = `php artisan dev` = `artisan serve` + `queue:listen` + Vite via `concurrently` on Windows. It does **not** start the scheduler; run `php artisan schedule:work` in a second terminal.
- Blade uses `@vite`, so `php artisan serve` alone only renders styled pages after `npm run build`; use `npm run dev` while editing CSS/JS.
- Tests: `composer test`, or `php artisan test --filter=NamaTest` for one test. `phpunit.xml` forces in-memory SQLite, so tests never touch local MySQL.
- Formatting: `vendor/bin/pint` (Laravel preset; no `pint.json`). No CI, lint, typecheck, or pre-commit hooks are configured.
- Known baseline: `tests/Feature/ExampleTest` expects `/` to return 200, but `/` redirects to `/beranda` (302), so the suite currently reports 1 failure. Treat it as the stale placeholder test, not a regression.
- This is a git checkout (`main` tracks `origin/main`). `.env`, `cookie.txt`, `opencode.exe`, and `/public/build` are gitignored — never commit secrets or build output.
- `CLAUDE.md` is the stock Laravel Boost bootstrap (it asks to install Boost); it is not project guidance — follow this file instead.

## App map and conventions

- Keep user-facing copy, validation messages, comments, and domain naming in Indonesian (`pesanan`, `pelanggan`, `pengeluaran`). Locale is `id` (`APP_LOCALE` in `.env`; `config/app.php` defaults to `en`), timezone is `Asia/Jakarta` (`config/app.php`). Money is integer rupiah; display with `number_format`.
- All web routes are in `routes/web.php`; admin routes use the `admin` prefix and `admin.*` names. Authorization uses `role:admin,owner` plus nested `role:admin` / `role:owner` middleware, and the `kelola` (admin) / `kelola-toko` (owner) gates in `AppServiceProvider`.
- Customers log in at `/login` (only `role=pelanggan`); staff log in at `/admin/login` with username, password, and role. `StaffKeDashboard` redirects logged-in staff away from customer pages, so don't expose customer-only links/actions to staff.
- Order states, shipping tariffs, and cancellation live in `app/Models/Pesanan.php` (`STATUS`, `KURIR`, `KM_DASAR`, `hitungOngkir`, `batalkan`). Admin status changes must follow `Admin\PesananController::statusBerikutnya()` and send the current status as `dari` to prevent double advances. `kode_pesanan` (`BKT-0001`) is assigned after insert; never set it manually.
- Payment is Midtrans Core API (QRIS / BCA VA) through `MidtransService`. Successful settlement must go through `terapkanStatus()`: it is shared by the webhook and "Cek Status" and owns the order/stock/WhatsApp side effects. Webhook is `POST /midtrans/notification`, CSRF-exempt in `bootstrap/app.php`, and signature-checked before applying status.
- WhatsApp (Kirimi) and Geoapify (address search / road distance) are optional integrations. They must fail soft (log and continue), so checkout and orders still work when keys are missing or the external API is unreachable. If Geoapify routing fails, ongkir is estimated from the straight-line distance + 30% (`GeoapifyService::perkiraanKm`) instead of blocking courier checkout. `GEOAPIFY_KEY` stays server-side; only the optional `GEOAPIFY_PETA_KEY` may reach the browser for map tiles (otherwise checkout uses OSM tiles).
- Scheduler (`routes/console.php`): `pembayaran:sinkron`, `pesanan:batalkan-kedaluwarsa`, and `pesanan:ingatkan-bayar` run every minute. Locally use `schedule:work`. On cron-less InfinityFree set `TUGAS_SAAT_DIBUKA=true`; `JalankanTugasOtomatis` then runs the same jobs after responses, at most once per minute.
- Frontend is Tailwind 4 CSS-first: brand tokens and shared classes (`btn`, `field`, `panel`, `badge`, status colors) live in `resources/css/app.css` (`@theme`, `@layer components`); there is no `tailwind.config.js`. JS is vanilla in `resources/js/app.js` (no Vue/React/Alpine). Reuse existing tokens/classes instead of adding arbitrary colors or a new framework.
- Brand assets: `public/images/logo-bucket-imy.png` (transparent maroon, for light backgrounds) and `logo-bucket-imy-light.png` (white, for the dark admin/owner sidebar). Favicon and touch-icon tags come from `<x-favicon />` (`resources/views/components/favicon.blade.php`), backed by `public/favicon.ico` and `public/images/favicon-bucket-imy-*.png`.
- Uploads use `public/images/{produk,custom,toko,pengeluaran}` and `asset('images/...')`, never `Storage` or `storage:link`. This is deliberate for InfinityFree (no symlinks); don't migrate them to `storage/app/public`.

## Deployment

- Live target is InfinityFree at `https://bucketimy.freedev.app` (no cron, no symlinks, MySQL). Runbook: `deploy/infinityfree/PANDUAN.md`.
- Live path layout: `/htdocs` is the app root, but its `.htaccess` rewrites requests into `/htdocs/public`. Upload app code/views to `/htdocs/resources/...` etc., and public files (`favicon.ico`, `images/...`, `build/...`) to `/htdocs/public/...` — not directly under `/htdocs/`.
- FTP uploads are slow and flaky: direct overwrites can produce 0-byte files, and connections may time out or rate-limit. Upload changed files to a temp name in the same directory, rename with `RNFR`/`RNTO` (delete the old target first if rename refuses), then verify the downloaded size/hash matches local; clean up leftover temp files.
- CSS/JS changes require `npm run build`, then upload `public/build/assets/<hash>.css` (and JS if changed) plus `public/build/manifest.json` to `/htdocs/public/build/...`; new CSS classes only get generated by a fresh build. Blade changes recompile on mtime change; clear `/htdocs/storage/framework/views` only if the rendered view looks stale.
- `deploy/infinityfree/siapkan.ps1` builds a sibling `*-infinityfree` folder: `npm run build`, copies the working tree (including uncommitted files), runs production `composer install --no-dev`, copies images, writes `.env`, and strips tests/dev files. `ekspor-db.ps1` dumps local MySQL with `mysqldump` (Laragon) and zips it for phpMyAdmin import.
- `DatabaseSeeder` creates the admin and owner accounts (see file for credentials) and is not idempotent (`User::create`). Re-running `db:seed` on an existing database fails; use `migrate:fresh --seed` only when wiping local data is acceptable.
