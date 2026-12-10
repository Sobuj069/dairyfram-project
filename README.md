# Dairy Farm & Livestock Management System (Laravel + Filament)

An A-to-Z Dairy & Livestock Farm Management System built with **Laravel 13**, **Filament 5**, and **MySQL**, covering **Cows, Goats, Chickens, and Ducks** from purchase/birth through feeding, health, breeding, milk/egg production, sales, payroll, and per-animal / per-batch Profit & Loss accounting.

## Key Features

- **Dual Livestock Tracking:**
  - **Individual (`tag_no`):** Cows & Goats with photo, breed, shed, lineage, weights, transfers, and per-animal P&L card.
  - **Batch / Flock:** Broiler, Layer, Sonali & Duck batches with daily mortality, feed, avg weight, FCR, mortality %, and per-batch P&L.
- **Animal & Feed Procurement:** Multi-line purchase invoices that auto-create animals/batches, distribute transport costs, update weighted-average inventory cost (`avg_cost`), and log cash/payable ledger entries.
- **Feed Mixing & Daily Feeding:** Ration formulas (`FeedFormula`), feed mixing logs, and daily feeding to a Shed (automatically split across living animals/batches), specific Animal, or Batch.
- **Health & Biosecurity:** Vaccine templates, scheduled vaccinations with due reminders, treatments with medicine stock deduction and milk/meat withdrawal-period warnings, and mortality logs.
- **Breeding & Production:** Heat logs, AI/Natural breeding, pregnancy checks with auto expected calving dates, newborn birth registration (auto-creates calf/kid), daily Milk & Egg logs, plus a **Quick Bulk Milk Entry** grid.
- **Sales, Dues & PDF Invoices:** Animal, Poultry, Milk, Egg, and Manure sales with partial/due payment tracking, customer/supplier ledgers, and downloadable **PDF Invoices**.
- **HR, Expenses & Cashbook:** Employees, attendance, monthly salary payments (allocated to assigned shed), overhead allocation, and a unified Cash/Bank/bKash ledger.
- **Dashboard & Reports:** Live KPIs, Income vs Expense chart, 14-day Milk chart, Alerts (low stock, due vaccines, upcoming births, withdrawal periods), Animal P&L, Batch P&L, and Financial Summary (CSV & PDF).
- **Roles:** `admin`, `manager`, `accountant`, `worker`.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure MySQL in .env (DB_DATABASE=dairyfarm)
php artisan migrate --seed
# Optional: seed realistic sample farm data
php artisan db:seed --class=DemoDataSeeder
php artisan serve
```

Visit `/admin`:
- **Email:** `admin@dairyfarm.test`
- **Password:** `password`

## Tests

```bash
php artisan test
```
