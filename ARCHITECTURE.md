# Bookie: structure review and target structure

Reviewed 14 December 2026 against the usual practice for multi-tenant SaaS products. This is a reading of the code and database, not a security penetration test.

## 1. Verdict

**The core design is standard. The way it is packaged and run is not yet at a commercial standard.** Nothing needs rewriting from scratch.

## 2. What already follows the standard (keep it)

| Area | What Bookie does |
|---|---|
| Tenancy model | One shared database, every business row tagged with `tenant_id`. This is the normal choice at this stage. |
| Money | Exact decimal columns, one currency stored per record. |
| Times | Stored in UTC, shown in the business's time zone. |
| Double booking | Row lock on the provider inside a transaction. |
| Passwords and links | Hashed passwords, single-use hashed email tokens, sessions ended on password change. |
| Forms | CSRF checks, prepared SQL statements, rate limits, a honeypot on public booking. |
| Secrets | Payment keys and account numbers encrypted (AES-256-GCM). |
| Uploads | Images are re-encoded and cannot run as code. |

## 3. What to correct

### Fix before taking real money or real customers

| # | Problem | Why it matters | Correction |
|---|---|---|---|
| 1 | Deleting a business also deletes its payments and payouts (database cascade). | Financial records must survive for disputes and accounting. | Mark businesses as deleted (`deleted_at`) and keep money records. |
| 2 | Balances are worked out from payments minus payouts. There is no refund record. | A refunded booking can still be withdrawn. | Add a `ledger_entries` table: one line for each payment, fee, refund and payout. Balance is the sum. |
| 3 | Bookie holds money for businesses and pays it out by hand. | In Nigeria, holding and paying out other people's money can need a licence (CBN rules). | Ask a lawyer and Bachs. The safer route is for the licensed provider to split or settle to each business. |
| 4 | No Terms or Privacy pages. | Required by payment providers and the Nigeria Data Protection Act 2023. | Publish both and record acceptance at sign-up. |
| 5 | A business name can produce a reserved address such as `admin`, `api` or `www`. Slugs can be 80 characters, but a subdomain allows 63. | Becomes a real conflict once subdomains exist. | Reserved list, 63 character limit, no leading or trailing hyphen. |
| 6 | Admin sign-in has a password only. | One leaked password exposes every business. | Add a second step (authenticator code). |
| 7 | No backups and no error alerts. | A failed disk loses every business. | Daily off-server database and uploads backup, tested by restoring. Error alerts by email. |

### Fix before growing

| # | Problem | Correction |
|---|---|---|
| 8 | The whole project folder is the web folder. Only `.htaccess` rules keep code and settings private. | Move public files into `public/` and point the server there. |
| 9 | No version control. | Use Git, keep `config.php` and `uploads/` out of it. |
| 10 | Database changes are hand-written checks in `database/setup.php`. | Numbered migration files with a table recording which ran. |
| 11 | No tests kept in the project. | A `tests/` folder covering booking, payments, payouts and tenant separation. |
| 12 | Tenant separation relies on each query remembering `tenant_id`. | One helper for tenant queries, plus a test where business A tries to open business B's records. |
| 13 | One email can belong to only one business (`users.email` is unique, role sits on the user). | `users` (the person) plus `memberships` (person, business, role). |
| 14 | Clients exist only as text on each appointment. | A `clients` table per business for history, notes and repeat bookings. |
| 15 | No Content-Security-Policy or HSTS headers. | Add both, and let only booking widgets be framed by other sites. |
| 16 | Email is sent while the visitor waits. | Queue it in `email_outbox` and let a worker send. |
| 17 | Exchange rates are fixed in `includes/money.php`. | Store rates in the database and update them. |
| 18 | PHPMailer is copied in by hand. | Manage it with Composer. |

## 4. Subdomain structure

`bookie.com` below stands for the domain you buy.

| Address | Who uses it | What is there |
|---|---|---|
| `bookie.com`, `www.bookie.com` | Everyone | Marketing site, pricing, terms, privacy |
| `app.bookie.com` | Owners and staff | Sign up, sign in, onboarding, dashboards |
| `admin.bookie.com` | You | Platform admin, with a second sign-in step |
| `{business}.bookie.com` | That business's clients | Booking pages |
| `book.theirdomain.com` | Their clients (later, paid plan) | The same pages on their own domain |

Inside one business's subdomain:

```
jaytech.bookie.com/                     store, or a list when there are several
jaytech.bookie.com/s/{store}            one store
jaytech.bookie.com/book/{service}       direct link to a service
jaytech.bookie.com/manage               client changes or cancels a booking
jaytech.bookie.com/api/...              booking requests (same address, so no cross-site setup)
```

Each business gets one subdomain. Its stores are paths under it, not further subdomains.

Webhooks and Google/Zoom callbacks stay on `app.bookie.com`, so they are registered once.

### Rules

- The owner picks the subdomain in onboarding step 1, with a live "available" check. Today the address is made from the name typed at sign-up and does not change if the name is edited.
- Allowed: `a-z`, `0-9`, hyphen; 3 to 63 characters.
- Reserved: `www app admin api mail smtp ftp static assets cdn status help support billing pay docs blog dev test staging ns1 ns2 webmail autodiscover bookie`.
- If a business changes its subdomain, keep the old one and redirect it. Never give it to another business.
- A suspended or unknown subdomain shows the same "not available" page.
- Sign-in cookies stay on the exact host. Never set them for `.bookie.com`, or a booking page could receive them.
- The server reads the host name only after matching it against the root domain or a verified custom domain.

### Database additions

```sql
CREATE TABLE tenant_domains (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  host VARCHAR(253) NOT NULL UNIQUE,      -- jaytech.bookie.com or book.theirdomain.com
  type ENUM('subdomain','custom') NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  verify_token CHAR(32) NULL,             -- custom domains: proof of ownership
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);
```

### Code changes

| File | Change |
|---|---|
| `config.php` | Add `root_domain` and `app_url`. |
| `includes/public_urls.php` | Booking links built from the business's host; sign-in and email links from the app host. |
| `includes/public.php` | Find the business from the host name instead of `?tenant=`. |
| `.htaccess` | Remove the fixed `/bookie/` base and add the subdomain routes. |
| `includes/bootstrap.php` | Reserved names and length in slugs; trust the proxy's visitor IP if one is used, so rate limits still work. |
| `embed.js`, widget | Use the business's address. Old `/booking/tenant/...` links redirect. |

### Hosting needed

- A DNS wildcard record `*.bookie.com` pointing to the server.
- A wildcard SSL certificate. Ordinary shared hosting often cannot issue or renew one, so confirm this before buying. A VPS, or Cloudflare in front, are the usual answers.
- For custom domains, a server that can issue certificates automatically (for example Caddy).
- A cron job every 5 minutes for `cron/run.php`.
- For local testing, `jaytech.localhost` opens on your own computer in Chrome and Edge after an Apache virtual host is added.

## 5. Order of work

| Phase | Work | Items |
|---|---|---|
| 1 | Git, backups, `public/` folder, migrations | 7, 8, 9, 10 |
| 2 | Subdomains and tenant resolution | 5, section 4 |
| 3 | Money safety: ledger, refunds, keeping records | 1, 2, 3 |
| 4 | Launch requirements: legal pages, admin second step, headers | 4, 6, 15 |
| 5 | Growth: memberships, clients, tests, queue, custom domains | 11 to 14, 16 to 18 |

Item 3 needs an answer from outside the code, so start that enquiry now.
