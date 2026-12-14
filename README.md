# WashTrack — Laundry Queue and Claim Stub Management System

WashTrack is a practical, full-featured Laundry Queue and Claim Stub Management System built with **Laravel 13**, **Blade**, **Bootstrap 5**, **Vanilla JavaScript**, and **MySQL**. It manages laundry orders from customer drop-off and claim stub issuance through Washing, Drying, and Folding queues, payment collection upon pickup, and final release.

---

## Key Features

### 1. Order Registration & Snapshots
- Register new laundry orders with customer details (`customer_name`, `customer_contact`, `customer_address`), active laundry category, weight (kg), priority (`Normal` or `Express`), and optional estimated pickup date.
- Server-side price calculation (`weight_kg × price_per_kg + express_premium_amount`).
- Automatic, transaction-safe unique claim stub reference generation (`LND-YYYY-NNNNN`).
- Category name, per-kg rate, and Express premium are snapshotted onto each order so future price or category edits never alter historical orders.

### 2. Configurable Express Queue Price Premium
- Administrators can configure the **Express Queue Price Premium** in **Categories & Express Pricing** (`/categories`):
  - **Percentage (%)** of the base subtotal (default: `+25%`)
  - **Fixed Flat Fee** per Express order
  - **Per Kilogram Rate** added per kg
- Normal priority orders incur no Express surcharge.

### 3. Unified Queue Management
- Single **Queue Management** page (`/queue`) displaying **Washing**, **Drying**, and **Folding** simultaneously in a responsive 3-column layout (stacking cleanly on mobile).
- Each stage is split into **Normal Queue** and **Express Queue** sections ordered FIFO.
- Manual stage progression (`Start Processing` → `Finish Stage`) strictly enforces sequential processing (`Washing → Drying → Folding → Ready for Pickup`).
- Updates in-place via Vanilla JavaScript (`fetch`) with optional 15-second auto-refresh and standard form fallback.
- Completed stage records are preserved for full processing history.

### 4. Claim Stubs, Stickers & Lost Claim Stub Handling
- Printable **Claim Stub** (`/orders/{order}/claim-stub`) with shop info, claim stub reference, itemized base subtotal and Express premium (if applicable), `UNPAID` / `PAID` status, and claiming instructions using `window.print()`.
- Compact printable **Laundry Identification Sticker** (`/orders/{order}/sticker`) with claim stub reference, customer name, category, weight, and priority.
- **Standard Reprint** and **Lost Claim Stub Reprint** workflows:
  - Lost claim stub reprints require searching/verifying the customer's identity and contact details, preserve the original claim stub number, mark the stub **`REPRINT — LOST ORIGINAL`**, and log the action in order history.

### 5. Ready for Pickup, Payment & Laundry Release
- Dedicated **Ready for Pickup** page (`/ready-for-pickup`) with search and a **Lost Claim Stub Lookup** tool.
- Dedicated **Payment & Release** page (`/orders/{order}/payment-release`):
  - Supports **Cash** and **GCash**.
  - Enforces full payment only when the order is `Ready for Pickup` (blocks partial payments, early payments, duplicate payments, unpaid releases, and duplicate releases).

### 6. Role-Based Access & Controlled Cancellation
- **Administrator**: Full access, including **Categories & Express Pricing** (`/categories`), **User Management** (`/users`), and cancelling orders even while actively processing (`Washing`, `Drying`, `Folding`).
- **Staff**: Daily operations (order creation, queue management, pickup/payment/release, printing, reports, history). Staff can cancel `Pending` orders waiting in Washing, but cannot cancel orders once processing has started (`403 Forbidden`), and cannot access admin-only modules.
- Orders in `Ready for Pickup`, `Completed`, or `Cancelled` status cannot be cancelled.
- Inactive user accounts cannot log in and are automatically signed out if deactivated mid-session. The system prevents deactivating or demoting the last active Administrator.

### 7. Dashboard, Reports & Audit History
- **Dashboard** (`/dashboard`): Orders received today, active counts per stage (Waiting vs Processing), Ready for Pickup, Completed, Cancelled, and **Revenue Collected Today** (computed strictly from `Paid` orders by `payment_date`).
- **Reports** (`/reports`): Date range, category, priority, status, and payment filters, daily and category breakdowns, cancellation records, print-friendly layout, and **CSV export**.
- **Order History** (`/order-history`): Filterable audit log of all order transitions, reprints, payments, releases, and cancellations with responsible user attribution.

---

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 13 (`laravel/framework` ^13.17)
- **Frontend**: Laravel Blade, Bootstrap 5.3.3 & Bootstrap Icons 1.11.3 (bundled locally in `public/vendor/`), Vanilla JavaScript
- **Database**: MySQL (SQLite `:memory:` for automated tests)
- **Printing**: Browser `window.print()` with `@media print` CSS

---

## Setup & Installation

### Prerequisites
- **PHP** 8.3 or higher (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `xml`, `ctype`, `json`)
- **Composer**
- **MySQL** (e.g., via XAMPP, Laragon, or standalone MySQL Server)

### 1. Clone & Install Dependencies
```powershell
git clone <repository-url> washtrack
cd washtrack
composer install
```

### 2. Environment Configuration
Copy `.env.example` to `.env` if `.env` does not exist, then generate the application key:
```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Configure your MySQL connection in `.env`:
```env
APP_NAME="WashTrack"
APP_TIMEZONE=Asia/Manila

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=washtrack
DB_USERNAME=root
DB_PASSWORD=
```

Optional shop and default Express pricing settings in `.env`:
```env
WASH_SHOP_NAME="WashTrack Laundry Shop"
WASH_SHOP_ADDRESS="123 Rizal Avenue, Brgy. San Isidro"
WASH_SHOP_CONTACT="0917-555-0199"
WASH_CURRENCY_SYMBOL="₱"
WASH_CLAIM_STUB_PREFIX="LND"
WASH_EXPRESS_PREMIUM_TYPE=percentage
WASH_EXPRESS_PREMIUM_VALUE=25.00
```

### 3. Create Database, Migrate & Seed
1. Start your MySQL server (e.g., in XAMPP Control Panel).
2. Create an empty database named `washtrack`:
   ```sql
   CREATE DATABASE washtrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Run migrations and seeders:
   ```powershell
   php artisan migrate --seed
   ```

### 4. Start the Application
```powershell
php artisan serve
```
Visit [http://localhost:8000](http://localhost:8000) in your browser.

---

## Default Seeded Accounts & Data

| Role | Username | Password |
| :--- | :--- | :--- |
| Administrator | `admin` | `password` |
| Staff | `staff` | `password` |

> **Note**: Change the default passwords after signing in via **Profile & Password** (`/profile`) or **User Management** (`/users`).

The seeder also populates sample laundry categories (`Regular Laundry`, `Delicate Clothes`, `Bedsheets and Linens`, `Comforters and Blankets`) and default Express pricing (`+25%` of base subtotal).

---

## Running Tests

Automated feature tests use an in-memory SQLite database configured in `phpunit.xml` and do not require MySQL to be running:

```powershell
php artisan test
```

Code style formatting with Laravel Pint:

```powershell
php vendor/bin/pint --test
```

---

## Project Structure Highlights

- `app/Enums/` — `UserRole`, `OrderPriority`, `OrderStatus`, `PaymentStatus`, `PaymentMethod`, `QueueStage`, `QueueStatus`, `ExpressPremiumType`
- `app/Models/` — `User`, `Category`, `Order`, `Queue`, `OrderStatusHistory`, `Setting`
- `app/Services/` — `OrderService`, `QueueService`, `ClaimStubGenerator`, `PricingSettingService`
- `app/Http/Controllers/` — `AuthController`, `DashboardController`, `OrderController`, `QueueController`, `PickupPaymentController`, `CategoryController`, `UserController`, `ReportController`, `OrderHistoryController`, `ProfileController`
- `app/Http/Middleware/` — `EnsureUserIsActive`, `EnsureUserHasRole`
- `resources/views/` — Bootstrap 5 Blade views and dedicated print templates
- `tests/Feature/` — Feature tests covering authentication, role authorization, order pricing/snapshots, unified queue workflow, cancellations, payment/release guards, claim stub reprinting, and reporting
