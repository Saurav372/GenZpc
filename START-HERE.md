# Continue GenZpc on another computer

## 1. Get the project

Use Git and PowerShell. Sign in to GitHub with an account that has access to this repository. Choose **one** of these paths.

**New computer, first checkout** — open PowerShell in the parent folder where you want GenZpc to live.

```powershell
git clone https://github.com/Saurav372/GenZpc.git
Set-Location GenZpc
```

**Already cloned** — open PowerShell inside the repository, in the folder containing `artisan` and `composer.json`.

```powershell
git status --short --branch
git remote get-url origin
```

If you see local edits, preserve them before switching branches or pulling. Check that origin points to `Saurav372/GenZpc`. In a clean checkout, run

```powershell
git switch main
git pull --ff-only origin main
```

If Git reports diverged histories, inspect the branch history before merging. Avoid a hard reset. Open this repository folder in Codex. The older full-workspace backup has a parent directory with the repository inside `foundation`. A fresh Git clone puts the Laravel project directly in the clone root.

### Continue the PC Studio review

The current C3 viewer changes are on `feature/pc-builder-3d-studio`. After preserving local edits, use a clean checkout and run the following commands from the repository root with Node 22 or newer.

```powershell
git fetch origin
git switch feature/pc-builder-3d-studio
git pull --ff-only origin feature/pc-builder-3d-studio
npm run test:studio
```

See the [current checklist and implementation log](GenZPC-3D-Builder-Plan.md). The bridge and four simulated scene tests passed. Real WebGL, mobile performance and Laravel regression testing remain open.

## 2. Preview immediately

From the repository root, open either HTML file directly in a browser with WebGL enabled.

```powershell
Start-Process .\GenZpc-builder.html
Start-Process .\GenZpc-preview.html
```

The preview uses sample products and the checked-in files under `public`. Keep those together. It works without PHP or a database. The admin image [GenZpc-admin-preview.png](GenZpc-admin-preview.png) shows the Filament product table. Account access, staff actions, server-side sharing and PDF downloads require Laravel.

## 3. Set up the Laravel application

Use PHP 8.4 CLI and Composer 2. Enable the extensions required by Composer, including intl, zip and exif. Enable GD with WebP and PDO SQLite for local testing. MariaDB work also requires PDO MySQL. Check which PHP configuration the terminal loads.

```powershell
php -v
php --ini
php -m
composer check-platform-reqs --lock
```

For a **fresh local development database only**, run the following from the repository root. The example configuration uses SQLite. Keep `APP_ENV=local` and `C1_RELEASE_ENABLED=false`.

```powershell
if ((Test-Path .env) -or (Test-Path database/database.sqlite)) {
    throw "Existing settings or database found. Follow the existing installation instructions below."
}
Copy-Item .env.example .env
composer install
if ($LASTEXITCODE -ne 0) { throw "Resolve the Composer error before continuing." }
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=CatalogueDemoSeeder
```

The last command adds sample products to an empty local SQLite catalog. Skip it if you do not want example data.

**Existing installation or restored backup** — preserve the paired `.env` and database, especially the original `APP_KEY`. Git excludes these files, SSH keys, recovery passwords, browser-only saves and installed dependencies. Copy private data separately from the encrypted backup if you need the old local state. Never commit it. Back up an existing database before applying pending migrations. Verify the connection points to your local copy first.

```powershell
composer install
php artisan view:clear
php artisan migrate:status
php artisan migrate
```

Use `composer install` to respect the lock file. Do not regenerate an existing app key or run `migrate:fresh` on data you want to keep. If working on the Vite assets, install Node.js and npm and run `npm install` followed by `npm run build`. The HTML previews do not need this step.

## 4. Check the setup

```powershell
php artisan --version
php vendor/bin/phpunit --no-progress
php vendor/bin/pint --dirty --test --format agent
```

Use the isolated in-memory SQLite defaults in `phpunit.xml`. The two MariaDB concurrency tests are expected to skip on SQLite. The last isolated MariaDB run passed all 102 tests in both worker and shared-cron modes. MariaDB tests require a dedicated disposable database and the safeguards in `tests/TestDatabaseGuard.php`. Never use production data for these tests.

The Laravel routes enforce HTTPS, configured hostnames and release checks. Staff access also requires Cloudflare Access and MFA. A plain localhost URL may return a rejection. Use the HTML previews for offline design review. Keep the release gate closed and live integrations deferred. Serve only Laravel's `public` directory when configuring a server.

## 5. Resume C3

- **Storefront** — full-width design, five-column desktop catalog and responsive smaller layouts. The active template is `resources/views/catalogue.blade.php`. The HTML preview contains a sample data snapshot.
- **Admin** — use standard Filament styling. Dashboard and product, category, stock, review, inquiry and quotation controls live under `app/Filament`.
- **PC Builder** — start with an empty cabinet and CPU selection. Select, replace and remove parts, rotate the case, try X-ray and check pricing. The active viewer is in [public/home/studio](public/home/studio/README.md), the shopping interface in `public/home/build.js`, and server validation in `app/Http/Controllers/BuildController.php`.
- **Acceptance checks** — check that mismatched sockets block progression, two builds sharing a SKU stay distinct, an import retry creates one build, and expired quotes cannot be approved. Check quantity changes, wishlist merge and saved-build reopening.
- **Open items** — 3D parts are approximations. Power capacity, connectors and physical clearances still need verification beyond the current socket, memory and case format checks. Review the OpenSpout advisory with `composer audit` before release. Spreadsheet imports remain disabled.
- **Next phases** — after reviewing C3, continue with C4 checkout, payments and fulfilment, then C5 service and recovery, then C6 reporting and publishing. Keep real provider connections and deployment separate from local work. The full decision logs and earlier release snapshots are in the private workspace backup.

Review the [compatibility gaps](tests/Studio/compatibility.md) against a live category export before adding rules. Reuse the existing variant specifications. The viewer is illustrative and cannot authorize a build.

Suggested starting message for Codex

> Read START-HERE.md and inspect the current Git status. Resume the local GenZpc C3 review. Check the shopping and PC Builder flows before C4. Keep the full-width storefront and standard Filament admin styling. Leave staging, production and live integrations unchanged.
