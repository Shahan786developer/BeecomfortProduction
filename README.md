# Hashmi Brothers — Production Manager

A simple Laravel + Blade production, packing, damage and payables app built for factory-floor use. It tracks Cutting, Ruff, Complete and Packing work, damaged finished products, piece rates, employee payables, cash payments with printable vouchers and work reports, and live inventory.

## Modules

- **Dashboard** — Cutting, Ruff, Complete, Packing, Damage, in-inventory stock, remaining WIP, employee payable, finished stock, recent production and recent payments.
- **Cutting Production** — employee-wise entry with article/color rows, sizes 32–50, automatic rates and totals. Cutting start quantities for Ruff.
- **Ruff Production** — same article/color rows with separate Ruff rates. Quantities cannot exceed Cutting quantities once Cutting data exists, and cannot drop below already-completed pieces.
- **Complete Production** — same article/color rows with separate Complete rates. Quantities cannot exceed Ruff remaining. Every saved entry adds finished pieces to inventory.
- **Packing Production** — appears after Complete. Packs finished pieces using separate Packing rates; quantities cannot exceed `Complete − Damaged − already Packed`.
- **Damage Products** — records damaged finished pieces per article/color and size; damaged quantity is removed from packable stock. Damage entries do not create employee ledger credits.
- **Inventory** — finished goods from Complete Production minus packed and damaged pieces, with pieces in stock, stock value, size breakdown, stock-in history, waiting-to-pack rows and work in process.
- **Rate Master** — one rate row per article + process (Cutting, Ruff, Complete, Packing), with standard (32–42) and plus-size (44–50) rates.
- **Employees** — CNIC, mobile, age, designation, active status, and payable balance.
- **Articles / Colors** — master records used by production, damage and rates.
- **Cash Payments** — numbered vouchers (`PV-00001`) that debit the employee ledger. A global **Cash Payment** shortcut in the top bar jumps straight to the payment form.
- **Employee Ledger** — production credits and payment debits in one running statement.
- **Weekly Report** — all processes combined, last 7 days by default, with date range, employee ("All members") filter and a printable view.
- **Post-Packing Cross-Check Report** — `Complete − Damaged − Packed = Balance` per article/color and size, with a printable version.
- **Per-entry prints** — every Cutting, Ruff, Complete and Packing index row has a Print button that prints that voucher with serial numbers, item, dozens, quantity, rates and total amount. Each payment row has a Print button for the voucher + work report.

## Business rules

- Sizes **32–42** use the standard rate and are **entered in dozens** on production and damage forms (`1 dz = 12 pcs`). For example, entering `2` saves `24 pcs`; `0.8333` saves `10 pcs`. Stored quantities and all reports use pieces; the edit form converts pieces back to dozens.
- Sizes **44–50** use the plus-size rate and stay **in pieces** (whole numbers only).
- Packing rates start as a copy of Complete rates and can then be adjusted independently in Rate Master.
- Production forms fetch current rates automatically; a missing rate blocks the entry. When editing an entry, existing item rates are preserved unless the article changes.
- `Inventory` / packable stock is derived: `Complete − Damaged − Packed`, calculated per article/color/size.
- Packing cannot exceed `Complete − Damaged − other Packed`; Damage cannot exceed `Complete − Packed − other Damaged`. While editing, the entry's own saved quantity counts toward availability.
- Complete entries cannot be reduced below (or deleted while) Packing/Damage entries depend on them. Ruff entries cannot drop below completed quantities or be deleted while Complete depends on them.
- Production (Cutting, Ruff, Complete, Packing) creates an employee ledger credit; Damage does not. Cash payments create a ledger debit. Editing or deleting entries keeps the ledger in sync.
- Index pages and reports default to the **last 7 days** (`today − 6` through `today`). Use **All Time** or an explicit `from` / `to` date range to see other records. Payment voucher work reports default to the 7 days ending on the payment date, with the same overrides.
- Voucher numbers are sequential per series: `CUT-00001`, `RUF-00001`, `CMP-00001`, `PKG-00001`, `DMG-00001`, `PV-00001`.

## Key routes

| Page | Route |
| --- | --- |
| Production indexes | `/cutting`, `/ruff`, `/complete`, `/packing` |
| Per-entry print | `/cutting/{entry}/print`, `/ruff/{entry}/print`, `/complete/{entry}/print`, `/packing/{entry}/print` |
| Damage Products | `/damage` (resource: index, create, store, edit, update, destroy) |
| Inventory | `/inventory` |
| Weekly Report (+ print) | `/reports/weekly`, `/reports/weekly/print` |
| Cross-Check Report (+ print) | `/reports/cross-check`, `/reports/cross-check/print` |
| Cash Payments | `/payments` (plus `/payments/{payment}` voucher + work report and `/payments/{payment}/print`) |
| Rate Master | `/rates` |

## Tech stack

- Laravel 12, PHP 8.2+
- Blade, Bootstrap 5, Bootstrap Icons, TomSelect, JetBrains Mono for numbers
- SQLite
- Currency: PKR · Timezone: `Asia/Karachi`

## Setup

```bash
composer install
copy .env.example .env
php artisan key:generate

# Create the SQLite file if it does not exist
type nul > database\database.sqlite

php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000`.

The seeders create the Cutting/Ruff/Complete/Packing processes, colors, articles, employees, and rate rows. They do not create production entries or payments.

## Tests

```bash
php artisan test
```

The feature suite covers dozens conversion (e.g. `2 dz = 24 pcs`), rates and totals, Packing and Damage limits, edit/delete guards, ledger sync, voucher numbering, per-entry and voucher prints, weekly report defaults/filters/print, the cross-check report and print, payment work reports (7-day default, All Time and date overrides), default 7-day filtering on all production/damage/payment indexes, and page smoke checks for every new route and navigation shortcut.

## Notes

- There is no login screen. Run the app on a trusted local network or put it behind your own authentication/reverse proxy before exposing it publicly.
- The app uses the existing `database/database.sqlite` file. Back it up before running `migrate:fresh`.
