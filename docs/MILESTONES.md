# Milestones

Status key: ✅ done · 🔶 in progress · ⬜ not started · ⛔ blocked

Last updated: 2026-10-15 (milestone 7 engineering complete)

## Summary

| # | Milestone | Status | Notes |
|---|---|---|---|
| 1 | Foundation and ledger core | ✅ | Completed 2026-10-14 |
| 2 | Investor onboarding, subscriptions, payments | ✅ | Completed 2026-10-14 |
| 3 | Certificates, performance, monthly profit distribution | ✅ | 30/70 split after 20% retention; calculated 27th, paid by month end |
| 4 | Treasury and funds visibility | ✅ | Funds, per-policy view, ledger drill-down, capital payouts, reconciliation, cash guard |
| 5 | Trading cycles, procurement, inventory, sales | ✅ | Allocation, purchases, stock/QA, expenses, sales, close; feeds monthly distribution |
| 6 | Risk controls, HR, reports, audit | ✅ | Limits (seeded off), Takaful, payroll, reports + CSV, audit viewer, staff accounts, work queue |
| 7 | Hardening and launch | 🔶 | Engineering complete; waiting on legal sign-off, owner decisions, UAT and a real-host deployment |

## 1. Foundation and ledger core ✅

- [x] Laravel 13 project, Fortify, spatie permission and activity log
- [x] Double-entry ledger (accounts, journal entries and lines), immutable, integer kobo
- [x] `LedgerService`: balanced posting in a transaction, balances overall and per policy
- [x] `InvestorFundsService`: 5% risk reserve on receipt; cycle settlement with 20% retention
- [x] Seeded ledger accounts and 8 roles with permissions
- [x] Rules configurable in `config/afisab.php`
- [x] Tests for ledger and roles

## 2. Investor onboarding, subscriptions, payments ✅

- [x] Registration, email verification, password reset, 2FA sign-in challenge
- [x] KYC submission (NIN encrypted, private ID upload) and compliance review
- [x] Investment plans (3 / 6 / 12 months, ₦500,000 minimum), admin editable
- [x] Subscription with KYC and minimum checks; duration snapshot on the policy
- [x] Paystack payment: initialize, callback verify, signed webhook, amount check
- [x] Bank-transfer payment: receipt upload, Accounts confirm/reject
- [x] Confirmation activates policy, sets dates, issues certificate number, books ledger
- [x] Investor portal and staff back-office screens
- [x] `afisab:make-staff` command
- [x] Feature tests (23 total passing)
- [ ] UI for investors to enable/disable 2FA (Fortify endpoints exist; no screen yet)
- [ ] Mail driver configured for verification and reset emails (environment task)
- [ ] Run test suite against MySQL (database-agnostic claim not yet verified beyond SQLite)

## 3. Certificates, performance and monthly profit distribution ✅

- [x] Certificate PDF with QR code (landscape A4, issued on payment confirmation)
- [x] Public verification page `/verify/{token}` and `/verify` form; unguessable token, masked holder name, rate limited
- [x] Investor dashboard: principal, profit share credited, current value, term progress, days to maturity
- [x] Per-policy performance history: `performance_entries`, cycle results shared pro rata (largest-remainder, sums exactly)
- [x] Policy statement PDF
- [x] Notifications: payment confirmed (with certificate details), maturity approaching (once, 14 days before)
- [x] Daily `afisab:process-maturities` job: reminders and `active → matured`
- [x] **Profit split decided (2026-10-14):** 20% retained, then 30% investors / 70% company (`ProfitSplit`, config in `config/afisab.php`)
- [x] **Monthly distribution run** (`DistributionService`): calculated as of the **27th** (end of day), approved by a Director (maker-checker), paid by month end (29th/30th/31st)
  - [x] Sweeps all unassigned results up to the cut-off; anything later rolls into next month; results netted per policy per month
  - [x] Scheduled 27th 23:30 (`afisab:run-distribution`) plus daily 09:00 catch-up and deadline reminders (`afisab:distribution-reminders`)
  - [x] Recalculate while unapproved; approved runs are locked
  - [x] Approval books the liability (Dr Trading Income / Cr Investor Profit Payable); payment moves cash (Dr Payable / Cr Main Operations)
  - [x] Bank CSV export (formula-injection safe), mark lines or whole run paid with a bank reference
  - [x] Staff notifications (ready, urgent approval, payment due) and investor "profit paid" email; OVERDUE flag after month end
  - [x] Staff screens (`/admin/distributions`) and investor view of monthly shares, next calculation date and payment deadline
- [x] 22 new tests (62 total passing)
- [ ] Screen for staff to record a cycle result (arrives with milestone 5 trade cycles; until then `PerformanceService::recordCycleResult()` is the entry point, so no run has real data yet)
- [ ] Statement CSV export
- [ ] Visual check of the PDFs on the production host (fonts, QR) during deployment dry run
- [ ] Confirm which account pays investors (Q10)
- ⛔ Loss treatment: Q9

## 4. Treasury and funds visibility ✅ (core), with items waiting on owner answers

- [x] Funds screen `/admin/funds`: Main Ops, Risk Fund, Profit and Domiciliary balances, capital held, obligations due in 30 days, **available after obligations** (turns red on a shortfall)
- [x] Funds **per investment policy**: capital held, how much sits in Main Ops and in the Risk Fund, profit payable, principal due within 30 days, with totals
- [x] Principal falling due by month (maturity schedule)
- [x] Ledger drill-down per account `/admin/ledger/{code}` with date and policy filters and pagination
- [x] Capital payout at maturity: Accounts prepares, a Director approves (different person), Accounts pays; posts Dr Investor Funds Held / Cr Main Operations, closes the policy as `paid_out`, emails the investor
- [x] **Cash guard:** no profit or capital payment can be marked paid if Main Operations cannot cover it
- [x] Bank reconciliation: record a statement balance against the ledger balance at the end of that date; differences are highlighted; records are permanent
- [x] `ledger.view` auditors can see everything but change nothing; new `reconciliation.manage` permission for Accounts
- [x] 22 new tests (84 total passing)
- [x] Reversal (correcting) entries: see milestone 7 addendum
- [ ] Reconciliation by uploading a bank statement file (today the balance is typed in)
- [ ] Account 4 defined (DECISIONS.md Q2)
- [ ] Domiciliary account postings and FX
- ⛔ Early exit / rollover (Q6) and what covers the 5% risk reserve at maturity (Q12)

## 5. Trading cycles, procurement, inventory, sales ✅ (core)

- [x] Commodity catalogue seeded from the product portfolio (20 commodities)
- [x] Suppliers (farmers, aggregators) and buyers, with bank/contact details; managed by Procurement and Sales respectively
- [x] **Trading cycle** `/admin/trading/cycles`: open, allocate investor capital (a policy's capital cannot be double-allocated across open cycles), close or cancel
- [x] **Purchases:** propose, approve (different person; Director above ₦5,000,000; cannot exceed the cycle budget), pay (Accounts, not the proposer, cash guard), receive into stock with quality check
- [x] **Stock** `/admin/trading/inventory`: lots with warehouse, grade, moisture %, QA pass/fail; failed stock cannot be sold; cost tracked per lot
- [x] **Cycle expenses:** transport, storage, labour, packaging; proposed by one person, paid by another
- [x] **Sales:** draft, confirm (reserves stock, fixes cost of goods; last sale takes the rounding remainder so cost is exact), buyer payment received by Accounts into the Investors Profit Account; cancel returns stock
- [x] **Closing a cycle:** blocked until everything is settled; returns proceeds less the 20% retention to Main Operations, records the result per policy for the monthly 30/70 distribution
- [x] Capital payout blocked while a policy's capital is deployed in an open cycle
- [x] Full ledger stays balanced; end-to-end tests from allocation to monthly distribution
- [x] 29 new tests (113 total passing)
- [ ] Sales invoices / delivery notes as PDFs
- [ ] Export sales: documentation, foreign-currency receipts into the Domiciliary account (with FX)
- [ ] Partial cycle close / selling from several lots in one sale
- [ ] Quantities in tonnes/bags (everything is whole kilograms today)
- [ ] Notifications to approvers when a purchase or expense is waiting
- ⛔ Risk limits (per supplier, per commodity, per cycle) belong to milestone 6

## 6. Risk controls, HR, reports, audit ✅

- [x] **Risk limits** `/admin/risk` (Directors set, accounts/auditors view): supplier exposure, commodity exposure, cycle size, share of investor capital at work, Director purchase threshold. Enforced at purchase approval and capital allocation. **Seeded inactive with suggested values; nothing is enforced until a Director switches them on**
- [x] Risk dashboard: capital at work, Risk Fund cover of investor capital, cash available after 30-day obligations, largest supplier/commodity/cycle exposures
- [x] **Takaful policies:** record cover, pay premiums from the Risk Fund (Dr Takaful Expense / Cr Risk Fund), expiry warnings
- [x] **HR:** employee records (salary, bank, tax ID); monthly **payroll** with allowances, commissions and manual deductions; HR prepares, a Director approves (different person), Accounts pays (not the preparer); bank CSV; ledger postings (gross expense, net cash, deductions payable); cash guard
- [x] **Reports** `/admin/reports` with CSV download: investors and policies, trading cycles, profit and loss (after investor share), trial balance at a date (proves debits = credits), monthly distributions
- [x] **Audit trail viewer** `/admin/audit` with filters; read-only
- [x] **Staff accounts** `/admin/users`: create with emailed set-password link, change role, disable/enable (signs the person out immediately; blocks login); cannot change or disable yourself; last super-admin protected
- [x] **"Waiting for you" work queue** on the back-office dashboard, per permission
- [x] 32 new tests (145 total passing)
- [ ] PDF export of reports (CSV only today)
- [x] Statutory payroll maths (PAYE, pension, NHF): see milestone 7 addendum of 2026-10-17 (Q16)
- [ ] Enforce two-factor authentication for staff (milestone 7)
- [ ] Email alerts to approvers (the dashboard queue is the only prompt today)
- [x] Reversal (correcting) ledger entries: see milestone 7 addendum

## 7. Hardening and launch 🔶 (engineering done; business and hosting sign-offs outstanding)

Engineering work, completed 2026-10-15:

- [x] **Security review** with a written control list and risk register ([SECURITY.md](SECURITY.md)). One real finding fixed: the framework exposed a public `/storage/...` route for the private disk that holds KYC documents and receipts (now off, tested)
- [x] **Route audit tests:** the exact set of public routes is fixed in a test; every `/admin` route must carry a permission or role; anonymous, investor and wrong-role access is tested on every page
- [x] **Staff two-factor authentication enforced** (default on in production): self-service set-up page with QR code, recovery codes, can't be switched off by staff
- [x] **Browser protections:** Content-Security-Policy (scripts only from this site; inline handlers removed and guarded by a test), HSTS, clickjacking, MIME-sniffing, referrer and permissions headers
- [x] **Rate limits** on sign-in pages, signed-in users and the webhook; brute-force lock-out tested
- [x] **Sign-in audit:** sign-ins, sign-outs and failures logged (never the password)
- [x] **Branded error pages** that leak nothing
- [x] **Double-submit protection tested on every money action** (payment confirm, supplier payment, expense, buyer payment, profit approval/payment, capital payout, payroll, Takaful premium) plus a ledger duplicate-reference test
- [x] **Real concurrency test on MySQL** (`scripts/concurrency-check.php`): 8 parallel processes per action; exactly one payment each; balances exact; ledger balanced
- [x] **Database portability verified on MySQL 9.7 (InnoDB)**: all 176 tests pass on SQLite and MySQL
- [x] **Efficiency:** per-policy funds view does not query once per policy (tested)
- [x] **Backups and restore drill** (`deploy/backup.sh`, `deploy/restore-drill.sh`) run for real. The drill found and fixed two defects (GTID dumps that would not restore; a check that could pass vacuously). It now fails closed ([BACKUPS.md](BACKUPS.md))
- [x] **Launch pre-flight** `php artisan afisab:preflight` (23 checks) and **scheduler heartbeat** with a back-office warning if the cron stops
- [x] **Deployment kit** (`deploy/`): host checker, release builder, production `.env` template, cron lines, front controller for the cPanel layout
- [x] **Release dry run** on the built artifact (zip unpacked like a host would; production-only dependencies; fresh MySQL database; cPanel-style split layout; production config; served and tested from outside: **29/29 checks pass**). It found four defects no test could, all fixed: (1) in the split layout Laravel looked for the compiled CSS/JS manifest in the wrong folder, so **every page would have failed on the live host** (`APP_PUBLIC_PATH` + corrected front controller); (2) the Windows-built zip used backslash paths that unpack wrongly on Linux (`zip-portable.ps1`); (3) blank bank-transfer details passed pre-flight; (4) an unquoted bank name with a space breaks the `.env`. See DEPLOYMENT.md
- [x] `deploy/smoke-test.ps1`: outside-in check to run on staging and after every deploy
- [x] Dependency audits clean (`composer audit`, `npm audit`)
- [x] Launch checklist ([LAUNCH.md](LAUNCH.md)) and user acceptance test script ([UAT.md](UAT.md))
- [x] 31 new tests (176 total passing)

Addendum, 2026-10-15: **ledger reversals** (`/admin/reversals`, `/admin/ledger/entry/{id}`)

- [x] Click any entry reference in an account's ledger to open it; Accounts (`reversals.request`) can request a reversal with a reason
- [x] A Director (`reversals.approve`, a different person) approves; the system posts a mirror entry `REV-<reference>` with every line flipped and the same policy subjects. Rejecting changes nothing
- [x] The original is never touched; an entry can be reversed once; a reversal cannot be reversed
- [x] A reversal that would leave Main Operations, Risk Fund, Profit or Domiciliary below zero is refused and rolled back
- [x] Requests and decisions are in the audit trail; pending requests show in the Director's "Waiting for you" queue
- [x] Corrects the **ledger only**: it does not undo the payment, payout or other record behind the entry (the screen says so)
- [x] 10 new tests

Addendum, 2026-10-16: **payment bank accounts** (`/admin/bank-accounts`)

- [x] Super-admin (`bank.manage`) adds and edits the accounts investors pay into; several can be active; each can carry a note
- [x] Current password required on every save; 10-digit number validated; changes audited with old and new values
- [x] Accounts are switched off, never deleted; the last active one cannot be switched off
- [x] Investors see the active accounts on the payment page; the `AFISAB_BANK_*` settings are the fallback until the first account is saved; pre-flight checks the live accounts
- [x] 6 new tests

Addendum, 2026-10-16: **Paystack management** (`/admin/paystack`, super-admin only)

- [x] Secret and public keys saved in the database, encrypted; shown masked (`sk_live_••••abcd`); `.env` values are the fallback until saved
- [x] Password required to save; format and test/live pairing validated; changes audited with masked values (never the keys)
- [x] On/off switch: off blocks new online payments (and hides the button) but callback, webhook and re-check keep settling payments already started
- [x] Test connection (records pass/fail and time); status cards show ON/OFF, LIVE/TEST (warns on test keys in production)
- [x] Shows the webhook and callback URLs to paste into the Paystack dashboard
- [x] Recent online payments, with "Re-check with Paystack" for pending ones (recovers a missed webhook)
- [x] Pre-flight reads the saved key; 9 new tests

Addendum, 2026-10-17: **statutory payroll: PAYE, pension, NHF** (Q16 built)

- [x] Rates live in **versioned rule sets** (`/admin/statutory`): draft, then activate with the super-admin's password, then locked for good. A change in law is a new set with a later effective date; each payroll run records the set it used
- [x] Seeded with one **unverified draft** (Nigeria Tax Act 2025 bands, 8%/10% pension, 2.5% NHF). Nothing is calculated until the super-admin, with the accountant, checks and activates it. **No active set = payroll behaves exactly as before** (HR enters deductions by hand)
- [x] **PAYE by the year-to-date method**: tax to date on the bands scaled to the months elapsed, less PAYE already withheld, so variable commission corrects itself within the year. Rent relief with a cap; employee pension and NHF are deductible
- [x] Pension on basic + housing + transport; NHF on basic; employer pension is an extra expense. Per-employee: administrator, RSA PIN, NHF number, pension/NHF/PAYE exemptions, annual rent, PAYE state
- [x] **Each staff member has their own pension administrator**; payroll will not prepare for someone who owes pension but has none (or is marked exempt)
- [x] Paying posts PAYE, Pension and NHF to their own payable accounts and creates **remittances**: PAYE per state, pension per administrator (employee + employer), NHF to FMBN, with due dates from the rule set
- [x] `/admin/hr/remittances`: schedule CSV per remittance, Accounts records the bank reference (not the payroll's preparer, cash guard, posts Dr payable / Cr Main Operations); overdue flag; item in the Accounts work queue
- [x] An earlier month of the year left as a draft blocks the next one (its figures are needed for the year-to-date)
- [x] 23 new tests, with the key PAYE figures worked by hand
- [ ] **Opening balances** for staff who were paid earlier in the tax year outside this system (go-live mid-year): year-to-date starts at the first payroll here
- [ ] Payslips (PDF); NSITF / ITF / NHIS employer levies; per-line manual override of a computed amount
- [ ] Accountant to verify every seeded figure before activation

Addendum, 2026-10-17: **cycle capital from free capital, and Director approval of every cycle**

- [x] Proposing a cycle can take capital straight from the free pool: **all free capital**, or **a target amount shared pro rata** (exact to the kobo), or none (allocate by hand). All or nothing: any failed rule creates no cycle
- [x] Policies **maturing within N days (default 30, `AFISAB_CYCLE_MATURITY_BUFFER_DAYS`, editable on the form) are left out**, with an "include them anyway" tick. Only active policies are eligible
- [x] **Every cycle is approved by a Director** (`cycles.approve`, super-admin) who did not propose it. A new cycle is `pending`: capital is reserved (counts toward free capital, payout blocking and the deployment limit) but no purchase, expense or sale can be recorded. Approve opens it; reject releases the capital; the proposer can withdraw it
- [x] After approval, only a Director can add or increase capital in the cycle (otherwise approval could be bypassed); anyone with `cycles.manage` can still reduce it
- [x] **Cash warning** (never a block) on the cycles list and cycle page when budgets still to be spent exceed Main Operations cash
- [x] Directors are emailed when a cycle is proposed; pending cycles appear in their "Waiting for you" queue
- [x] 18 new tests; existing trading tests now approve their cycles

Addendum, 2026-10-17: **profit payment frequency** (monthly, quarterly, one-off payment)

- [x] The investor chooses it on the plans page when subscribing; it is stored on the policy (`profit_frequency`) and **fixed for its life** (to change it, cancel an unpaid subscription and subscribe again). Existing policies are monthly
- [x] The monthly run (27th calculation) now only includes policies **due that month**: monthly every month; quarterly every third month counted from the policy's start month (start +3, +6, +9 ...); one-off only in the final run. A policy that is not due keeps its results recorded and unassigned, and they are **netted together** in the run where it falls due
- [x] The **final run** (every frequency) is any run whose month ends on or after the maturity date, and it keeps sweeping, so results recorded late are never stranded
- [x] Back office: the run shows each line's frequency and the period it covers, and how many policies were not due; the bank CSV and investors report have the frequency; the payments screen shows it; approval, payment and the ledger are unchanged (only due lines are booked)
- [x] Investor: the plans page explains each option; the dashboard and policy page show the frequency, the next payment date and "profit for 21 Oct - 21 Jan"
- [x] 11 new tests
- [ ] Decide Q18 (netting across the period, and quarterly anchoring) before launch

Addendum, 2026-10-17: **investor directory** (`/admin/investors`)

- [x] Read-only list of every investor for staff with `investors.view` (accounts, sales, compliance, auditors): KYC status, policies, active principal, profit paid and payable. Search by name, email, phone or policy reference; filter by KYC, holdings and profit frequency; sort; paged; CSV download of the filtered list
- [x] Investor page: contact and personal details, the bank account they are paid into, KYC status and who reviewed it, every policy (frequency, term, profit, current value), every payment in, every profit payment (with the period it covers), capital returned, and recent audit activity (auditors only)
- [x] Privacy: the NIN is masked (last four digits) except for KYC reviewers, who alone also get the ID document link; certificate and statement PDFs only for staff who may issue them. Opening a record (once per 30 minutes per person) and exporting the list are written to the audit trail
- [x] 11 new tests

Addendum, 2026-10-17: **notifications reviewed and hardened** (the 7 existing emails plus verify-email and password-reset)

- [x] One base class (`AfisabNotification`): every email is queued, sent only **after the database commit**, retried 4 times with growing delays, and a final failure is logged. A test fails if a new notification does not follow the pattern
- [x] Recipients: disabled staff are skipped; a Director is not asked to approve what they prepared or calculated themselves (capital payouts, profit runs, cycles)
- [x] Content: the welcome email states the chosen profit frequency and first payment date; the profit-paid email says what period a quarterly or one-off payment covers; the maturity email explains final settlement for deferred profit
- [x] **One AFISAB mail template** (green and gold, company name, risk disclaimer, "do not reply") for all of them, including Laravel's verify-email and password-reset; no "Laravel" left in any email. Company name from `AFISAB_COMPANY_NAME`
- [x] **Delivery health:** the dashboard warns Accounts and Directors when emails sit unsent (queue cron not running) or have failed after their retries; pre-flight checks the queue is not synchronous and that no email has failed
- [x] `php artisan afisab:test-mail you@example.com` sends a branded test email immediately and reports the mailer, host and any error
- [x] 14 new tests render and really send each email
- [ ] Not built: new notification types (see the list in the reply that accompanied this change), per-user notification preferences, SMS

Addendum, 2026-10-18: **public marketing website** (see [WEBSITE.md](WEBSITE.md))

- [x] Corporate public site with its own layout: Home, What we trade (the live commodity list), For buyers, For suppliers, How we work, About, Contact, Privacy, Terms, Risk notice. Sitemap, robots, page titles, descriptions, share previews and company structured data
- [x] **Only confirmed facts are used** (name, industry, customers, suppliers, markets, slogan, email, phone) plus controls the system really enforces; a test fails if an unconfirmed claim appears
- [x] Forms for quote requests (buyers), supplier interest and general questions: consent tick box, a hidden honeypot, a minimum fill time, a rate limit, strict validation. Each enquiry is stored and emailed to the **one shared mailbox** (`AFISAB_ENQUIRY_EMAIL`, default info@afisab.com). The sender is not emailed back, so the form cannot be used to email strangers
- [x] Back-office **Website enquiries** inbox (Sales and Directors): search, filter, status, internal note; a supplier enquiry becomes a supplier record in one click (Procurement/Directors); new enquiries appear in the work queue
- [x] **The investment programme is not promoted publicly.** `/for-investors` is off until `AFISAB_PUBLIC_INVESTOR_PAGE=true` (after legal sign-off, Q5); until then the site shows only a plain "Investor portal" sign-in link
- [x] 16 new tests; the public-route audit now lists the new public pages
- [x] Official logo in the navbar and footer of both layouts, the browser tab and the certificate and statement PDFs (3 tests)
- [ ] Real photography; registered address, RC number, year founded and certifications once confirmed; logo in emails
- [ ] Have counsel review the privacy notice, terms and risk notice before launch

Addendum, 2026-10-18: **investment agreement (policy document) for every investment** (see [POLICY.md](POLICY.md))

- [x] A Mudharabah Investment Agreement PDF (cover, parties and certificate number, 18 clauses, schedule, execution page) built from the company's template, with the amount in words, the investor's details and nominee, and the chosen profit frequency. The investor reads the same wording on screen before agreeing
- [x] **Terms are frozen when the investor subscribes** (profit shares, term, frequency, notice period, arbitration seat) and the monthly distribution now calculates with those frozen terms, so the contract and the payments cannot drift apart if company rules change later
- [x] **Electronic acceptance**: the investor must tick agreement on the subscription form; the time and IP address are recorded and printed on the issued agreement
- [x] Issued automatically after payment is confirmed (off the web request, retried if it fails) and emailed to the investor with the PDF attached. The exact file is stored with its SHA-256 fingerprint; reprints return that file unchanged; a correction is a new version that supersedes the old one (which is kept)
- [x] Policy numbers `MIC/MM-YYYY/CODE/0000001`, gap-free (the code is `AFISAB_POLICY_CODE`; built-in default NG, the sample used OYO)
- [x] **MD signature**: the super-admin uploads and replaces it (password, validation, resized, private storage, audited); every document records who signed it, and replacing the signature never alters issued documents. Dashboard warns until one is set
- [x] **Reprint and resend**: investors download or email themselves a copy (3 a day, to their registered address only); staff download any version (`investors.view`), resend (`policies.send`: accounts, compliance) and re-issue with a reason (`policies.issue`: compliance). Every action is audited
- [x] Profit frequency now also offers half-yearly and yearly (with monthly, quarterly and one-off payment)
- [x] Investor profile gains occupation and nominee (editable at any time, even after KYC)
- [x] 27 new tests
- [ ] **Open decisions the template raised** (DECISIONS.md Q19 to Q27): losses clause, early withdrawal, term, takaful-style schedule items, policy-number code, electronic signing and witnesses, Shariah wording, cover artwork
- [ ] Counsel to review the agreement wording before it is issued to real investors

Addendum, 2026-10-19: **early withdrawal on one month's notice** (agreement clause 9.2; DECISIONS.md Q6 and Q20)

- [x] The investor gives notice from their policy page (reason optional, confirmation tick). The notice period is the one **frozen on their policy** (default 1 month), so it always matches their agreement. Refused if the policy is not active, already has a notice, or matures before the notice would end
- [x] During the notice the policy stays active and keeps earning, but its capital is **not put into new trading cycles** (cycle allocation and "allocate free capital" both skip it)
- [x] Built as an **early maturity**: when the notice has run **and** none of the policy's capital is in a pending or open trading cycle ("ongoing transactions settled"), the policy matures early (status Matured, maturity date = that day). A daily job does this at 06:30; Accounts can do it now with a button. Anything still holding it back is listed in words
- [x] From there it is the ordinary maturity path: the final profit run settles any profit held back for the policy's payment frequency, then the capital payout is prepared (Accounts), approved (a Director) and paid (Accounts) with the cash check, which is the "availability of funds" in the clause. Paying closes the request
- [x] The investor can cancel the notice until the policy matures; staff can cancel with a reason. Emails: the investor on receipt and on maturing, Accounts and Directors on a new notice
- [x] **Early withdrawals** page for staff (notices running with what each waits for, history); dashboard queue "Early withdrawals ready to mature"; the investor page for staff flags a running notice
- [x] 12 new tests
- [ ] Not built: a penalty or fee for early exit (the template has none), partial withdrawals (the whole policy matures), notice by staff on the investor's behalf (the investor can phone and staff cancel/record outside the system)

### Addendum: investment receipts (2026-10-19)

- [x] One **Investment Receipt** per confirmed payment (A5 PDF, logo, address/contacts, sentence and table as in the company's samples, authorised signatory and company stamp), numbered `AFISAB/INV/{year}/0001`: gap-free, four digits, restarts at 0001 each year
- [x] Issued automatically with the agreement when a payment is confirmed; the investor gets **one email with both PDFs**. Download and "email me a copy" (3 a day) for the investor; download, resend, re-issue (new version, same number) and void for staff with reasons; stored file + SHA-256, never edited
- [x] Staff enter the **date the money was received** when confirming a payment (default today, not in the future, not before the investor subscribed). The investment still **starts on the day of confirmation**
- [x] Super-admin only (on the signatory page, password required, audited): office address, second phone, investment email, website, and the **company stamp** (private, resized, old ones kept). No address is printed until one is entered
- [x] Investor profile gets an optional **title** (Mr., Alh., Dr. ...) used on the receipt and the agreement
- [x] **Profit-payment options follow the plan length**: a frequency is offered only if at least one payment falls before maturity (its interval is shorter than the plan) and it must divide the plan evenly, so payments land exactly on maturity. 3 months: Monthly, One-Off; 6: + Quarterly; 9: Monthly, Quarterly, One-Off (no Half-yearly); 12: + Half-yearly; 24: all five. Enforced on the server as well as the form; existing policies are unchanged (terms were frozen)
- [x] **Plan card order** is managed on the Plans page with Move up / Move down (permission `plans.manage`): swaps with the neighbour, renumbers 1..n, audited. New plans go to the end; investors see active plans in that order. Existing plans were renumbered by a migration
- [x] **Certificate redesign** (A4 landscape) in the same style as the receipt: logo lock-up, "INVESTMENT CERTIFICATE" banner, name in large italics, two fact tables (now also policy number, receipt number and the date the funds were received), signature, stamp, QR code to verify, gold footer. It signs and stamps with what the investor's own agreement and receipt were issued with, so a download after a signatory change still shows the original
- [x] **Bank-transfer payments are created only on submission**: the investor page has one form (attach the receipt, submit); clicking no longer creates a "pending" payment record. Uploading again before confirmation replaces the receipt (the old file is deleted). Staff's Payments page lists only transfers that have a receipt, and the investor's payment history hides empty legacy "pending" transfers (a legacy one is reused on the next upload). Paystack still creates its record when checkout starts, because the gateway needs the reference
- [x] **NIN replaces BVN** (2026-10-26): KYC asks for the National Identification Number (11 digits, encrypted, masked for everyone except KYC reviewers). The stored BVNs were deleted (column dropped). A keyed one-way hash stops one NIN being registered on two accounts (vague error message so it cannot be used to look people up). NIN is required for every investor: new KYC submissions need it, and investors verified earlier see a prompt and **cannot start a new investment until they add it** (their existing policies are unaffected). Once on record only support can change it. Not built: checking the NIN against the national database (needs a paid verification service)
- [x] **Profile pictures**: investors upload, replace or remove a picture on their profile (optional, never required for KYC). Stored on the private disk as a 400x400 JPEG (re-encoded: fixes rotation, drops hidden data such as location), served only through signed-in routes (the owner, staff with `investors.view`, KYC reviewers), never cached. Shown in the navbar, the profile, the investor page and the KYC review page. Changes are audited
- [x] **Paystack failure diagnostics**: when Paystack refuses to start a payment the investor still sees the generic message, but the real reason (HTTP status, Paystack's message and code, a plain-English "what to check") is written to the log and shown to the super-admin on the Paystack page. A network failure is now a clean message instead of a server error. No keys or personal data are recorded
- [x] **Site review fixes (2026-11-02)**, all 15 findings:
  - Wording and screens: the investor dashboard says "the 27th of each month"; enquiry name and company on separate lines; sign-in page titled "Investor & staff sign in"; "money received on" is required when confirming (and gives a clear message); confirming an already-confirmed payment says so instead of showing a blank page; the proposer of a cycle sees "another Director must approve" instead of an Approve button; the "emails aren't sending" warning links to the Job queue for the Super Admin and says "tell the Super Admin" to everyone else; plain-English validation messages (`lang/en/validation.php`)
  - Figures: only active or matured policies show a current value (unpaid, cancelled and paid-out show a dash); a cancelled cycle shows its capital as released; the Domiciliary account is labelled "(naira value)" because the ledger is naira-only (foreign-currency balances and exchange gains remain unbuilt, DECISIONS Q15)
  - Unpaid requests lapse after 7 days (`AFISAB_EXPIRE_UNPAID_DAYS`), daily at 03:15 (`afisab:expire-unpaid`); never when a receipt is awaiting Accounts or a card payment started in the last day; their open attempts become "Expired"; a payment that still arrives (gateway-verified, or confirmed by Accounts) revives the request; one the investor cancelled never revives; starting a new card payment tidies attempts older than an hour
  - Forms: buyer and supplier forms both require a commodity (with "Other, or several"); the sign-up and reset pages tick off the password rules as the person types; people who write in with an email get a short fixed acknowledgement (nothing they typed appears in it, one per address per hour)
- [x] **Enquiries about several commodities**: the buyer and supplier forms take up to 5 commodities, each with its own quantity ("Other" asks for the name); the first is required, blank and repeated rows are dropped; staff see all of them on the list ("Maize, Sorghum +1") and the enquiry page, search finds any, the email subject and body name each one, and a supplier record's note lists them all. Stored in `enquiry_items`; the old single commodity/quantity columns stay as the first-item summary and existing enquiries were carried over by the migration. Without JavaScript three rows show; with it an "Add another commodity" button reveals the rest
- [x] **Two-factor switched per staff member** (2026-11-09): the super-admin turns the requirement on or off for any staff member on the Users page (own account excluded; password required; audited); it is **on by default** when creating a staff account (a tick box on the form, and `afisab:make-staff`). A required person is held at the security page until set up and cannot turn it off; a person it is not required of may still use it voluntarily. The migration gave each existing person the value that applied to them before (on in production). Pre-flight now reports staff not required and required-but-not-set-up
- [x] **Maximum investment per plan** (2026-11-10): each plan has an optional maximum for one subscription, set by the super-admin next to the minimum on the Plans page (empty = no maximum, so existing plans are unchanged; it cannot be below the minimum). Enforced on the investor form and in the server; the plans page shows it; lowering it never touches existing investments. Not built: a cap on one investor's total across plans, or Director approval above a threshold
- [x] **Monitoring URL and require-two-factor-for-all** (2026-11-10): `/health?token=...` (`AFISAB_HEALTH_TOKEN`; off without it) answers 200 or 503 naming the failing part (database, scheduler cron, queue stalled/failed/paused, mail on `log` in production) for an uptime monitor; `afisab:health` runs the same checks; the pre-flight check warns when it is not set up. The Users page has a **"Require for all staff"** button (password required, audited) when anyone is not yet required. Identity verification against a third-party service waits for AFISAB to provide one
- [x] **Healthchecks.io-style ping** (2026-11-10): with `AFISAB_HEALTHCHECK_PING_URL` set, the scheduler runs the health checks every 5 minutes and pings the URL when healthy or its `/fail` address (with the failing parts named) when not; if the pings stop the service alerts. `afisab:health-ping` sends one by hand; pre-flight warns when not set
- [x] **Public site rebuilt to the web designer's design** (2026-11-14): their styles, scripts, fonts and photographs in `public/site/`, their HTML as Blade (`site-layout`, home, catalogue, 20 commodity pages from `config/site_commodities.php`, buyer, supplier, contact and legal pages). Our logo, our server-side enquiry forms (several commodities each, bot protection) and our sign-in link are kept; the forms now also collect the designer's extra fields (country, buyer type, quantity with unit, destination and date, grade, packaging, quality requirements; supplier readiness and available-from), shown to staff and in the email. Unconfirmed claims in their copy were softened. `/about`, `/how-we-work` and `/what-we-trade` redirect. The designer's investor preview page and their draft-by-email form scripts are not used. The designer confirmed all photographs are AI-generated (captioned "Illustrative"). Open: the second phone and address appear once the super-admin enters them
- [x] **Receipt design** follows the company's artwork: 148 x 222 mm, logo lock-up with address/phones/emails/website (from the super-admin page, nothing hard-coded), gold-and-green title banner, icon table (now including the payment reference), "For: AFISAB NIG. LTD" with signature, round stamp and "Company Stamp" line, gold swoosh footer with the slogan. The artwork images are built from `resources/receipt-assets/` by `build.sh`
- [x] Terminology everywhere: profit frequency labels are **Yearly** and **One-Off Payment** (stored values unchanged)
- [ ] Not built: cross-referencing the receipt number on the certificate and agreement schedule; one receipt per payment only (no part-payments)

### Addendum: job queue management (2026-10-19)

- [x] `/admin/queue` (super-admin only, `queue.manage`): health banner (working, idle, paused, no worker running), counts (waiting, running, scheduled, failed), waiting/running list, failed list with the reason
- [x] Controls: **pause / resume** (pause needs the password), **restart workers** (after a deployment), **run now** (processes waiting jobs inside the request for up to 20 seconds, for when cron is not running), **retry** one or all failed jobs, **delete** one or all failed jobs (password). Every action is audited; job payloads are never shown
- [x] Works with the database queue only; on any other connection the page explains why. Because the host has no always-on process, the worker itself is still the cron entry in `deploy/crontab.txt`
- [ ] Not built: starting a permanent worker process (not possible on shared hosting), and per-job cancel of a waiting job

Outstanding, not engineering:

- [ ] **Legal/regulatory sign-off** on investor wording, structure and KYC (DECISIONS.md Q5)
- [ ] **Owner decisions** that change behaviour: Q2, Q3/Q12, Q6, Q9, Q10, Q13, Q14, Q16
- [ ] **Run the UAT script** with real staff on staging and sign it off ([UAT.md](UAT.md))
- [ ] **Deploy to the real cPanel host** and run `check-host.php`, `afisab:preflight`, a live small-amount payment and the restore drill there (no cPanel host was available to test)
- [ ] **Independent penetration test** (recommended)
- [ ] Switch on the risk limits (Directors)
- [ ] Verify PDF rendering and live Paystack/SMTP on the host

## Change log

| Date | Change |
|---|---|
| 2026-10-19 | Investment receipts, company stamp/address (super-admin), received-on date, investor title, Yearly / One-Off Payment wording |
| 2026-10-14 | Milestones 1 and 2 completed; documentation added |
| 2026-10-14 | Milestone 3 completed: certificates, verification, performance tracking, statements, notifications, maturity job. Profit split left configurable |
| 2026-10-15 | Milestone 7 engineering completed: security review and fixes, enforced staff 2FA, CSP and headers, route audit tests, concurrency proof on MySQL, MySQL test run, backup and restore drill, preflight, heartbeat, deployment kit, launch and UAT documents |
| 2026-10-14 | Milestone 6 completed: risk limits, Takaful, payroll, reports, audit viewer, staff account management, work queue |
| 2026-10-14 | Milestone 5 completed: trading cycles, purchases with maker-checker and budget cap, stock with QA, expenses, sales, cycle close feeding the monthly distribution |
| 2026-10-14 | Milestone 4 completed: funds and per-policy views, ledger drill-down, capital payouts with maker-checker, reconciliation, cash guard |
| 2026-10-14 | Owner decided profit split (30/70 of profit after 20% retention) and monthly cadence (calculate 27th, pay by month end). Per-cycle crediting replaced by the monthly distribution run |

### Addendum: mail test page (2026-12-20)

- [x] `/admin/mail-test` (super-admin only, new permission `mail.manage`): shows the mail settings (mailer, from, SMTP host/port, encryption, username; the password is only reported as set or not), warns about the log mailer, placeholder from-address and a missing SMTP password, and sends a test email either **now** (shows the mail server's exact error) or **through the queue** (also proves the worker runs). Throttled and audited. Run `php artisan db:seed --class=RolesAndPermissionsSeeder` on an existing server to create the permission.
