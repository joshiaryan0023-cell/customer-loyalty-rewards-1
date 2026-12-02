# Customer Loyalty Rewards System

A reward programme for a factory that sells products in boxes. Every box contains a **unique secret code** (printed inside the box, under a scratch panel or sealed flap). Customers sign up, enter the code and earn **points**, then exchange points for **rewards**. The owner prints codes in batches, watches redemptions, manages rewards and fights fraud from an admin area.

## Customer side
`register.php` · `login.php` · `dashboard.php` (points balance, enter a code, history, rewards catalogue, claim, my claims).

## Owner side (`/admin/`)
| Page | What the owner does |
|---|---|
| Overview | Codes generated / redeemed / active / voided, redemption rate, points issued and **outstanding (liability)**, 14-day chart, per-product and top-customer tables, CSV exports |
| Code batches | Generate a batch for a product (CSV download for the printer), see redemption progress, **void a whole batch** (recall) |
| Code lookup | Paste a code from a complaint → status, batch, who redeemed it and when; void a single code |
| Products & rewards | Set points per product; create/edit rewards, cost, stock, active |
| Claims | Fulfil or cancel (points refunded, stock returned) |
| Customers | Search, block/unblock, manual points adjustment with reason |
| Fraud monitor | Failed attempts, suspicious accounts/IPs, codes retried after use |

## Tech stack
PHP 8.1+ (PDO) · MySQL 5.7+/MariaDB 10.3+ · HTML/CSS (no JavaScript required) · no frameworks, no build step. See `ARCHITECTURE.md`.

## Setup (≈5 minutes)
1. Requirements: PHP 8.1+ with `pdo_mysql` and `mbstring`; MySQL/MariaDB (XAMPP/WAMP/Laragon include all).
2. Create the schema: import `database/schema.sql` (phpMyAdmin) or `mysql -u root -p < database/schema.sql`.
3. Copy `.env.example` → `.env` and fill in:
   * `DB_USER`, `DB_PASS`
   * `CODE_SECRET` – generate with `php -r "echo bin2hex(random_bytes(32));"` and **back it up** (printed codes depend on it)
   * `ADMIN_USER`, `ADMIN_PASSWORD` (10+ characters)
4. Create the owner account and sample data: `php database/seed.php`
5. Run:
   * XAMPP/WAMP: open `http://localhost/<folder>/`
   * Built-in server: `php -S localhost:8000` → `http://localhost:8000/` (customers) and `http://localhost:8000/admin/` (owner)

### Typical demo flow
1. Log in at `/admin/` → **Code batches** → pick a product, quantity 20 → a CSV downloads (this is what the printer gets).
2. Open `/` in another browser → sign up → paste a code from the CSV → points appear.
3. Try the same code again, a typo, and a second account → see the messages and the **Fraud monitor**.
4. Claim a reward when you have enough points → owner marks it fulfilled in **Claims**.

### Tests
```bash
php tests/run.php     # creates and drops loyalty_rewards_test; refuses to run on any other database
```
Results and the manual test plan: `docs/TEST_PLAN.md`.

## Deployed link
_Not deployed (add yours here). Use HTTPS in production._

## Documents
`ASSUMPTIONS.md` · `ARCHITECTURE.md` · `AI_LOG.md` · `docs/TEST_PLAN.md` · `.env.example`
