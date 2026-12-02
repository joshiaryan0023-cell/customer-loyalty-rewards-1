# Architecture

## Stack and reasons
| Layer | Choice | Reason |
|---|---|---|
| UI | Server-rendered HTML + CSS | Works on any phone, no JavaScript needed, nothing to build. |
| Back end | PHP 8 + PDO | Ubiquitous hosting (XAMPP/shared); prepared statements; simple to explain. |
| Database | MySQL / MariaDB InnoDB | Row locks and transactions are what make "one code, one redemption" and "no overselling" true under concurrency. |
| Crypto | `hash_hmac` (SHA-256), `random_int`, `password_hash` | Built into PHP; no dependencies. |

## Components
```mermaid
flowchart LR
  subgraph Owner
    A[admin/*.php]
  end
  subgraph Customer
    C[dashboard.php]
  end
  A -- generate batch --> G[Codes::generateBatch]
  G -- plaintext once --> CSV[(CSV to printer)]
  G -- HMAC hashes --> DB[(MySQL)]
  C -- enter code --> R[Codes::redeem]
  R --> DB
  C -- claim --> W[Rewards::claim]
  W --> DB
  A --> M[Stats, fraud, claims, customers]
  M --> DB
```

## Data model
```mermaid
erDiagram
  products ||--o{ batches : "printed for"
  batches  ||--o{ codes : contains
  customers ||--o{ codes : redeems
  customers ||--o{ point_ledger : "earns / spends"
  customers ||--o{ claims : makes
  rewards ||--o{ claims : "claimed as"
  customers ||--o{ redeem_attempts : "tries"
  products { int id PK  varchar sku UK  varchar name  int points  bool active }
  batches { int id PK  int product_id FK  varchar label  int quantity  enum status  date expires_at }
  codes { bigint id PK  int batch_id FK  char64 code_hash UK  enum status  int redeemed_by FK  datetime redeemed_at  varchar redeemed_ip  int points }
  customers { int id PK  varchar email UK  varchar password_hash  int points_balance  enum status }
  point_ledger { bigint id PK  int customer_id FK  int delta  enum reason  bigint ref_id  varchar note }
  rewards { int id PK  varchar name  int points_cost  int stock  bool active }
  claims { int id PK  int customer_id FK  int reward_id FK  int points_spent  enum status }
  redeem_attempts { bigint id PK  int customer_id  varchar ip  char10 code_ref  enum result }
  login_attempts { bigint id PK  enum scope  varchar ident  varchar ip  bool success }
  admins { int id PK  varchar username UK  varchar password_hash }
```

## How a customer proves purchase, and how reuse is prevented
```mermaid
flowchart TD
  S([Customer enters code]) --> B{Account active?}
  B -- no --> X1[blocked, logged]
  B -- yes --> T{Failed attempts in last 15 min<br/>under limit? customer and IP}
  T -- no --> X2[rate_limited, logged, code NOT consumed]
  T -- yes --> F{Format and HMAC checksum valid?}
  F -- no --> X3[invalid_format, logged, no DB lookup]
  F -- yes --> L[BEGIN; SELECT code row by HMAC hash FOR UPDATE]
  L --> E{Found, active, batch active, not expired?}
  E -- no --> X4[not_found / already_used / void / expired, logged]
  E -- yes --> U[UPDATE codes SET redeemed WHERE status = active]
  U --> OK{1 row changed?}
  OK -- no --> X4
  OK -- yes --> P[add points + ledger row; COMMIT]
  P --> Y([Success, logged])
```
```mermaid
stateDiagram-v2
  [*] --> active: batch generated
  active --> redeemed: first valid redemption
  active --> void: owner voids code or batch
  redeemed --> redeemed: later attempts rejected
  state "Claim" as claim {
    [*] --> pending: points spent
    pending --> fulfilled: owner ships
    pending --> cancelled: owner cancels (refund)
  }
```

## Fraud model
| Threat | Control |
|---|---|
| Guessing codes | 59-bit random codes, checksum, per-customer and per-IP throttle on failures, valid codes untouched while locked |
| Using one code twice / two people racing | DB row lock plus conditional UPDATE; unique `code_hash` |
| Stolen database / insider | Only HMAC hashes stored (secret in `.env`); plaintext exists only in the printer CSV |
| Stolen pallet / misprint | Codes grouped in batches; void a whole batch |
| Shared or photographed code | First redeemer wins; owner sees repeated attempts on used codes and who redeemed; block account |
| Account farming | Fraud monitor flags IPs with many failures or many accounts; owner blocks |
| Double-spend of points / overselling rewards | Customer and reward rows locked in one transaction; ledger equals balance (tested) |
| Admin abuse | Manual adjustments require a reason and write a ledger line |
| Web attacks | Prepared statements, escaped output, CSRF tokens, session regeneration, login throttle, CSV formula neutralising |

## Owner visibility
Overview KPIs (including points liability), per-batch progress, per-product and top-customer tables, code lookup, claims queue, customers, fraud monitor, CSV exports of redemptions / customers / claims.

## Known limits
No email verification or password reset, no 2FA for admins, no automatic erasure tool, one admin role, photographed codes can't be prevented by software alone (only detected and limited).
