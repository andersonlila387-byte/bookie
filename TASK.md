# Bookie: task list

Started 14 December 2026. A box is ticked only after the work has been run and checked.
Numbers in brackets refer to the problems listed in `ARCHITECTURE.md`.

## Phase 1: Foundations
- [x] Full backup of files and database before changes
- [x] Database migrations with a record of which ran (10)
- [x] Daily backup script for database and uploads (7)
  - run by hand once; still to be scheduled (command in README)
- [x] Error alerts to the admin (7)
  - emails go out once SMTP is set up; until then they are recorded in System Logs
- [x] Git repository set up with settings and uploads left out (9)
  - nothing committed yet
- [x] Composer file for PHPMailer (18)

## Phase 2: A subdomain for every business
- [x] `business.yourdomain` opens that business's website
- [x] Reserved names and 63 character limit (5)
- [x] Owner chooses the address during setup and can change it later; old address redirects
- [x] Sign-in and dashboards stay on the main address only
- [x] Old `/booking/tenant/...` links redirect

## Phase 3: Installable templates and website editor
- [x] Four templates that install a ready website (home, about, services, contact, book)
- [x] Choosing a template in setup installs it and opens the editor
- [x] Editor: add, rename, reorder and delete pages
- [x] Editor: add, edit, reorder and remove page sections, with photos
- [x] Editor: live preview, save draft, publish
- [x] Editor: colour, logo, social links, search description, change template
- [x] Booking form built into every template

## Phase 4: Money safety
- [x] Deleting a business keeps its payment and payout records (1)
- [x] Ledger for payments, refunds and payouts (2)
- [x] Recording a refund takes it off the business's balance (2)

## Phase 5: Launch requirements
- [x] Terms and Privacy pages, accepted at sign-up (4)
- [x] Two-step sign-in for the admin (6)
- [x] Security headers (15)

## Phase 6: Features other booking platforms have
- [x] Client list with history and notes (14)
- [x] Reviews after a visit, shown on the website
- [x] Discount codes
- [x] Add to calendar file for clients
- [x] Share buttons and WhatsApp button
- [x] Search engine tags and sitemap for each business website

## Phase 7: Growth
- [x] Automated tests kept in the project, including separation between businesses (11, 12)
- [x] Booking emails can be queued instead of sent while the client waits (16)
- [x] Exchange rates editable by the admin (17)
- [x] One person can belong to several businesses (13)
  - one sign-in, a role in each business, with a switcher in the menu
- [ ] Public files moved into their own web folder (8)
  - not built: moves the web root, so do it when the hosting is chosen; private folders are blocked by .htaccess meanwhile
- [ ] A business can use its own domain name
  - not built: needs the real domain and hosting first
- [ ] Deposits (part payment) when booking
  - not built: decide the refund rules first

## Needs you (cannot be done from the code)
- [ ] Buy the domain and hosting that supports wildcard subdomains and SSL
- [ ] Ask a lawyer and Bachs about holding and paying out clients' money (3)
- [ ] Have a lawyer check the Terms and Privacy wording
- [ ] Enter email (SMTP) settings and live Bachs keys in the admin
- [ ] Point the daily backup to a second machine or cloud storage
