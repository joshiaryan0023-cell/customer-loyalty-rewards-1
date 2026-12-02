# AI Log

> This log records the real prompts and corrections from building this project with Claude.
> **Before you submit, add your own prompts and mistakes in your own words** – you must be able to explain every entry at a live demo.

## 1. Understanding the client
**Prompt:** "Here is the assignment. The client is a factory owner. What does 'proof of purchase', 'fraud' and 'monitor' mean for a boxed product, and what are the options?"
**Result:** Compared printed serials, QR codes, scratch cards and receipts. Receipts need retailer integration; visible serials can be read in the shop.
**Decision:** a secret single-use code hidden inside the box (assumptions #1-#2).

## 2. Code design
**Prompt:** "Design the code format so it is hard to guess, easy to type, and not recoverable from the database."
**Result:** 12 random characters from an unambiguous alphabet + 2 HMAC checksum characters; store only `HMAC(secret, code)`; show plaintext once as a CSV.
**Check I did:** calculated guess odds (30^12 ≈ 5×10^17 vs about 10^6 live codes) and wrote tests that the table never contains the plaintext and a one-character typo fails the checksum.

## 3. Exactly-once redemption
**Prompt:** "Two people submit the same code at the same moment. How do I make sure only one gets points?"
**Result:** transaction + `SELECT … FOR UPDATE` + `UPDATE … WHERE status='active'` and check the affected row count.
**Verification:** `tests/run.php` starts 10 separate PHP processes redeeming one code; exactly one succeeds and points are awarded once. Same for claiming a reward with stock 3 by 8 customers.

## 4. ❌ AI mistake #1 – `.env` overrode the test database
**What the AI wrote:** the `env()` helper (shared with the sibling project) read the `.env` file *before* real environment variables. The test bootstrap set `DB_NAME=…_test` with `putenv`, which was therefore ignored whenever a `.env` existed.
**How I noticed:** while writing this project's tests I asked "what happens on a student's machine that already has a `.env`?" – the destructive tests would have run against the real database.
**Fix:** real environment variables now win; both test runners also refuse to run unless `DB_NAME` ends in `_test`. I verified by running the tests with a `.env` that names the real database and checking the real data was untouched.

## 5. ❌ AI mistake #2 – test hashed the wrong form of the code
**What happened:** first full run: 49 passed, 2 failed ("voided code cannot be redeemed", "refused valid code was NOT consumed").
**How I noticed:** both failures involved looking up a code row by hash in the test. The generator returns codes *formatted with dashes*, but the hash is computed from the *normalised* code, so the lookup found nothing and the "void" silently did nothing. (A later number, 47 unused codes, still matched by coincidence, so I traced it rather than trusting it.)
**Fix:** the tests now call `Codes::normalize()` before `Codes::hash()`. The application code was correct.

## 6. ❌ AI mistake #3 – a semicolon inside an SQL comment broke the test runner
**What happened:** the runner splits `schema.sql` on `;`. A comment I wrote ("…; customers.points_balance must…") was cut in the middle and MariaDB reported a syntax error.
**Fix:** reworded the comment *and* made the runner strip `--` comment lines before splitting (also applied to the sibling project).

## 7. Admin monitoring
**Prompt:** "What should the factory owner be able to see to trust this system?"
**Result:** KPIs, per-batch progress, points liability, claims queue, fraud monitor, CSV exports, code lookup for customer complaints.
**My decision:** keep to those pages; skip email notifications and 2FA and list them as limitations.

## 8. End-to-end check with curl
Ran the PHP built-in server and walked through: admin login, batch CSV download, customer sign-up, redeem, reuse (error), claim without enough points (error), missing CSRF token (403), customer opening `/admin/` (redirect to login), admin stats, lookup and export. All as expected (see `docs/TEST_PLAN.md`).
