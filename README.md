# Hashmi Brothers — Production Manager

A simple Laravel + Blade production and payables app built for factory-floor use. It tracks Ruff and Complete work, piece rates, employee payables, cash payments, and live work-in-progress.

## Modules

- **Dashboard** — Ruff produced, completed, in-inventory, remaining, employee payable, finished stock, WIP, recent production, recent payments.
- **Ruff Production** — employee-wise entry with article/color rows, sizes 32–50, automatic rates and totals.
- **Complete Production** — same article/color rows with separate Complete rates. Quantities cannot exceed the Ruff quantity still available. Every saved entry adds its finished pieces to Inventory.
- **Inventory** — automatic finished-goods stock from Complete Production, with pieces in stock, stock value, size breakdown, stock-in history, and Ruff quantities still waiting to be completed.
- **Rate Master** — one rate row per article + process, with standard (32–42) and plus-size (44–50) rates.
- **Employees** — CNIC, mobile, age, designation, active status, and payable balance.
- **Articles / Colors** — master records used by production and rates.
- **Cash Payments** — numbered vouchers (`PV-00001`) that debit the employee ledger.
- **Employee Ledger** — production credits and payment debits in one running statement.

## Business rules

- Sizes **32–42** use the standard rate; sizes **44–50** use the plus-size rate.
- Production forms fetch current rates automatically; a missing rate blocks the entry.
- Complete entries are validated against Ruff remaining for each article/color/size.
- Complete Production is the only source of Inventory stock. Saving, editing, or deleting a Complete entry updates inventory automatically.
- A Ruff entry cannot be edited below the quantity already completed, and cannot be deleted while completed pieces depend on it.
- Production creates a ledger credit; a cash payment creates a ledger debit. Editing or deleting either keeps the ledger in sync.
- Existing item rates are preserved when editing an entry unless the article is changed.
- Voucher numbers are sequential per process: `RUF-00001`, `CMP-00001`, `PV-00001`.

## Tech stack

- Laravel 12, PHP 8.2+
- Blade, Bootstrap 5, Bootstrap Icons, TomSelect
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

The seeders create the Ruff/Complete processes, colors, articles, employees, and rate rows. They do not create production entries or payments.

## Tests

```bash
php artisan test
```

The feature suite covers rate calculations, Complete quantity limits, ledger sync, voucher numbering, edit/delete guards, duplicate rows, and rate preservation.

## Notes

- There is no login screen. Run the app on a trusted local network or put it behind your own authentication/reverse proxy before exposing it publicly.
- The app uses the existing `database/database.sqlite` file. Back it up before running `migrate:fresh`.
