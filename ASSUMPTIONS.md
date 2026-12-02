# Assumptions

| # | Gap | Decision | Why |
|---|---|---|---|
| 1 | How a customer "proves" a purchase | Each box contains a unique, random, single-use secret code hidden until the box is opened (scratch panel or sealed under the flap). Possessing the code = proof of purchase. | Cheap to print, nothing to scan at the till, and the secret cannot be read from the shelf. |
| 2 | Printed identifier | 12 random characters + 2 checksum characters, shown `XXXX-XXXX-XXXX-XX`, alphabet without 0 O 1 I L U. | 30^12 ≈ 5.3 × 10^17 possible codes (about 59 bits); the checksum only catches typos. Easy to type, hard to misread. |
| 3 | Code storage | Only `HMAC-SHA256(secret, code)` is stored. Plaintext leaves the server once, as the CSV for the printer. | A database leak or a curious admin cannot produce valid codes. |
| 4 | Reprinting | The CSV cannot be downloaded again. To reprint, void the batch and generate a new one. | Follows from #3; limits the number of copies of the secrets. |
| 5 | Production workflow | One batch per product per production run (label example: "Line 2, 2026-12-02 shift A"), max 5000 codes per generation. | A stolen pallet or a printing error can be recalled by voiding exactly that batch. |
| 6 | Customer accounts | Email + password (min. 8, hashed). No email verification, no password reset by email. | Keeps scope small; points need an owner. Verification/reset noted as future work. |
| 7 | Points | Each product (SKU) has a fixed points value, snapshot at redemption (`codes.points`). Changing a product later does not alter past awards. Points never expire. | Predictable accounting. |
| 8 | Rewards | Owner defines rewards with a point cost and stock. Customers claim them; the owner fulfils manually (pickup/shipping happens outside the system). Cancelling a pending claim refunds points and restocks. | The factory owner, not software, ships goods. |
| 9 | Expiry | Optional expiry date per batch (e.g. promotion period). Default: no expiry. | Supports campaigns without forcing them. |
| 10 | Reuse prevention | A code can be redeemed exactly once, enforced in the database (row lock + `UPDATE … WHERE status='active'`). | Correct even when two requests arrive in the same millisecond. |
| 11 | Guessing / brute force | Checksum rejects typos and blind guesses without a DB lookup; only failed attempts count; 5 failures per customer or 20 per IP in 15 min → temporary lock (even valid codes are refused while locked, and are not consumed). | With 1,000,000 live codes the chance that one random guess hits is about 1 in 10^12. The throttle makes sustained guessing impractical. |
| 12 | Shared/photographed codes | Cannot be fully prevented in software. Mitigations: first redemption wins; repeated attempts on an already-used code are surfaced in the Fraud monitor; owner can look up who redeemed a code and block the account or void the batch. | Honest limit of any code-in-box scheme. |
| 13 | Messages to users | Valid-but-used code by *another* customer shows a generic message (does not reveal who used it). The same customer is told they already redeemed it. | Privacy and anti-enumeration, while keeping honest users informed. |
| 14 | Admin accounts | Created from the command line (`database/seed.php`) from `.env`; one role (owner). Login throttled (5 failures / 15 min). No 2FA. | Small business, one or two operators. 2FA noted as future work. |
| 15 | Auditability | Every points change is a ledger row; `points_balance` must equal the ledger sum (tested). Every redemption attempt is logged with result, IP and an HMAC prefix (never the typed code). | Dispute resolution and fraud analysis. |
| 16 | Block vs lock | Temporary lock is automatic; permanent block is a manual owner decision (blocked users cannot redeem or claim, can still log in). | Humans decide on punishment. |
| 17 | Retailers / returns | A refunded box is not tracked; the owner can adjust points manually with a reason. | Out of scope. |
| 18 | Scale | One factory, tens of thousands of codes per month, one MySQL server. Redemptions are indexed on `code_hash`. | Matches the brief. |
| 19 | Time and currency | Server/DB timezone for all dates; no money is handled. | Simplicity. |
| 20 | Privacy | Only name and email are stored. No automatic deletion tool (owner can delete via SQL); noted as future work. | Time-boxed scope. |
| 21 | Security basics | Prepared statements everywhere, output escaping, CSRF token on every POST, session ID regenerated on login, passwords bcrypt-hashed, CSV exports neutralise spreadsheet formulas. HTTPS is expected in production. | Standard hygiene. |
| 22 | Language / devices | English; responsive layout; no JavaScript needed. | Works on any phone. |
| 23 | Stack | PHP + MySQL + HTML/CSS. | Matches "HTML, CSS and SQL" brief and runs on XAMPP/shared hosting. |
