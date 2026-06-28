# Tracer — Gum Arabic Export Traceability System

A full rebuild of a legacy inventory & traceability application for a **gum‑arabic exporter** — following raw product from village‑market vendors in Sudan's gum belt all the way to sealed shipping containers bound for European and Asian buyers, with an unbroken, auditable trace at every stage.

Built with **Laravel 11 + Filament 3**, shipped with **FrankenPHP + Docker** (automatic HTTPS).

---

## Screenshots

| Dashboard | Traceability certificate |
| --- | --- |
| ![Dashboard](docs/dashboard.png) | ![Traceability certificate](docs/trace-certificate.png) |

| Export container builder | Forward trace — "where did it go?" |
| --- | --- |
| ![Export container builder](docs/export-builder.png) | ![Forward trace](docs/forward-trace.png) |

> Screens use fictional demo data — generate it with [`DemoSeeder`](database/seeders/DemoSeeder.php) (`php artisan db:seed --class=DemoSeeder`).

---

## The domain

Gum arabic — *Hashab* (Acacia senegal) and *Talha* (Acacia seyal) — is bought raw from vendors, cleaned/kibbled into graded lots, then packed into numbered, sealed containers for export. Food‑grade buyers require certified traceability: any shipped container must trace back to its vendor, region of origin, and harvest date.

## Why a rebuild

The original system (CodeIgniter 3, ~7 years old) worked but carried real flaws: plaintext passwords, no authorization on write endpoints, SQL injection, no foreign keys, and — most damaging — stock tracked by mutating a single column with no transactions, which let inventory drift **negative**. This rebuild preserves the workflow while fixing the foundations.

## Highlights

- **Bidirectional traceability**
  - *Backward* — a printable certificate per export order: `container → processed lot → raw batch → vendor → origin → truck → harvest date`.
  - *Forward* — "where did it go?": from any raw batch to every customer that received it, **including material that reached them indirectly through processing** — the view you need for a recall.
- **A stock ledger that cannot go negative.** Every quantity change flows through a single `StockService`: wrapped in a DB transaction, recorded as an immutable `stock_movements` row, and guarded so it refuses to over‑allocate. The cached balance always equals the signed sum of the ledger (enforced by tests).
- **Real roles.** Admin vs Operator — operators do data entry but can't manage users or delete records. Passwords are hashed; migrated accounts are forced to reset on first login.
- **Faithful data migration.** An idempotent `tracer:import` command rebuilds the entire ledger from legacy history, repairs orphaned references, and emits a reconciliation report flagging records whose legacy balances never added up.
- **Modern data model.** Foreign keys, soft deletes, and a polymorphic `export_line → (batch | processed lot)` relationship that replaces the legacy `type`/`id` hack.

## Tech stack

| | |
|---|---|
| Backend | Laravel 11 (PHP 8.2) |
| Admin UI | Filament 3 |
| Database | MariaDB |
| Runtime / deploy | FrankenPHP (PHP + Caddy, auto‑HTTPS), Docker Compose |
| Tests | PHPUnit — stock engine, export flow, access control & forced reset |

## Architecture notes

- `app/Services/StockService.php` — the single authority for stock changes (intake, processing, export allocation, reversal, adjustment).
- `stock_movements` — immutable ledger; `current_quantity` on batches/processes is a cache derived from it.
- `app/Http/Controllers/TraceController.php` & `ForwardTraceController.php` — the two trace directions.
- `app/Console/Commands/ImportLegacyData.php` — legacy migration + reconciliation.
- `app/Filament/Resources/*` — Products, Vendors, Customers, Batches, Processes, Exports (with a container‑line builder).

## Running locally

```bash
composer install
cp .env.example .env && php artisan key:generate
# configure DB_* in .env (MySQL/MariaDB)
php artisan migrate
php artisan tinker --execute="\App\Models\User::create(['name'=>'Admin','username'=>'admin','email'=>'admin@example.com','password'=>'password','role'=>\App\Enums\Role::Admin,'is_active'=>true]);"
php artisan serve
```

Then open `/admin`. Sample/seed data is **not** included — the production dataset is private.

## Tests

```bash
php artisan test
```

## Deployment

A production Docker stack (FrankenPHP + MariaDB, automatic HTTPS) is included — see [`DEPLOY.md`](DEPLOY.md).

---

*A real‑world rebuild project: legacy CodeIgniter → modern Laravel/Filament, with a correctness‑first inventory ledger and end‑to‑end traceability.*
