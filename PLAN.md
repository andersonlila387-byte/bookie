# Bookie: rebuild plan

Source: your project report (`jaytech updated.docx`): text, 29 screenshots and diagrams, and the code in the appendices.

No Bookie source code or database turned up in the places checked (XAMPP `htdocs`, MySQL data folder, Downloads). This is therefore a rebuild from the report. It will match the screenshots and behaviour closely, but it will not be your original code line for line.

## 1. Stack

| Part | Choice |
|---|---|
| Server | XAMPP: PHP 8.2, MariaDB 10.4, Apache |
| Database access | PDO with prepared statements, `Database::getInstance()->getConnection()` as in your appendix |
| Front end | HTML, Tailwind CSS (compiled to a local file), plain JavaScript with AJAX, Chart.js |
| Email | PHPMailer over SMTP |
| URL | `http://localhost/bookie/` |

All assets are stored locally, so the demo works without internet. Only the external services (section 7) need it.

The build downloads Tailwind (npm), PHPMailer, Chart.js and three fonts (Cormorant Garamond, Outfit, Inter).

## 2. Folder structure

```
bookie/
  index.php  login.php  signup.php  forgot.php  reset.php  verify.php  invite.php  logout.php
  onboarding/          owner setup wizard
  owner/               owner pages
  staff/               staff pages
  admin/               platform super admin
  booking/             public storefronts, widget, widget_embed.php
  api/                 JSON endpoints (slots, hold, book, pay)
  webhook/bachs.php
  integrations/        Google and Zoom connect + callback
  includes/            auth, csrf, tenant, money, public_urls, subscription,
                       scheduling, mailer, bachs, calendar, logger
  themes/              local, studio, tech, wellness
  cron/                reminders, expired slot holds, retries
  database/            schema.sql, seed.php
  assets/              css, js, fonts, images
  embed.js  db.php  config.example.php  .htaccess  README.md
```

The report says MVC. Pages act as controllers, business logic lives in `includes/`, and HTML sits in shared view partials, which keeps the style of your appendix code.

## 3. Database

| Group | Tables |
|---|---|
| Tenancy and accounts | `tenants`, `users`, `super_admins`, `auth_tokens` (verify, reset, invite), `login_attempts` |
| Catalogue | `storefronts`, `service_categories`, `services`, `provider_services`, `forms`, `form_fields` |
| Scheduling | `availability`, `time_off`, `slot_holds`, `appointments`, `appointment_services`, `form_responses` |
| Billing | `subscription_plans`, `subscriptions`, `payments`, `webhook_events` |
| Operations | `integration_accounts`, `notifications`, `email_outbox`, `system_logs` |

Every tenant-owned table carries `tenant_id`. All times are stored in UTC and shown in the business's time zone.

## 4. Login and security

- **Roles:** owner and staff sign in at `login.php`; the super admin signs in separately at `admin/login.php`.
- **First run:** the "Platform Initialization" screen creates the only super admin, then locks itself.
- **Owner signup:** email verification, then the setup wizard.
- **Staff:** email invitation link, staff member sets their own password.
- **Password reset:** single-use, expiring link.
- **Protection:** `password_hash`, session ID renewed on login, HttpOnly cookies, idle timeout, CSRF token on every form, login rate limit, escaped output, checked file uploads.
- **Isolation:** every query is scoped by the signed-in `tenant_id`; role checks on every page.
- **Secrets:** tenant API keys encrypted in the database; secrets kept out of the web root listing.
- **Admin "Login as":** allowed, logged, with a visible "return to admin" banner.

## 5. Interfaces

### Public
- Landing page: trades ticker, hero, trades grid, setup flow, themes gallery, meeting methods, pricing with country and currency switch, call to action, footer.
- Storefront directory: `booking/tenant/{slug}/`
- Storefront in one of four themes: Local, Studio, Tech, Wellness.
- Service deep link: `booking/tenant/{slug}/book/{service}/`
- Booking steps: service(s) → method and provider → date and time → details and intake form → payment → confirmation.
- Client manage link: view, reschedule or cancel without an account.

### Owner
| Page | Contents |
|---|---|
| Setup wizard | region and currency, industry menu, team and hours, theme, go live |
| Dashboard | setup checklist, today and week figures, revenue, agenda, top services, unpaid, coming up, trend chart, activity |
| Appointments | filters, search, statuses, new booking, edit, cancel, CSV export |
| Providers & Staff | invite, roles, edit, deactivate, assign services |
| Services | storefronts, categories, service cards, deep links, create, edit, delete |
| Websites | theme and storefront content, logo, images |
| Booking page | direct link, website embed, widget embed |
| Intake forms | form builder |
| Billing | current plan, upgrade, payment history, limits |
| Activity | workspace history |
| Settings | business profile, country, currency, time zone, Bachs keys, calendar and meeting connections, password, delete workspace |
| Notifications | bell menu |

### Staff
Dashboard, Appointments (tabs, search, list and grid, export), Availability (weekly hours), Time Off, My Profile (with photo), Account Settings (password, email and SMS preferences).

### Super admin
Login and initialization, Platform Overview, Tenant Directory (suspend and reactivate), User Directory (reset password, login as), Subscription Plans, System Logs (CSV export), Security Settings.

## 6. Scheduling engine

1. Build slots every 15 minutes inside the provider's weekly hours.
2. Remove slots that collide with time off, appointments, active holds or connected calendar busy times.
3. Apply service duration plus buffer. Overlap rule: `new_start < existing_end AND new_end > existing_start`.
4. Selecting a time places a 10-minute hold.
5. Confirming re-checks inside a database transaction with a lock on the provider row, so two people cannot take the same slot.

## 7. External processes

| Service | Used for | What you supply | Without it |
|---|---|---|---|
| Bachs (bachs.io) | client payments, plan subscriptions, verification, signed webhook | sandbox secret key and webhook secret | booking works as "pay later" |
| SMTP email | verification, invites, resets, confirmations, reminders, cancellations | SMTP login (e.g. a Gmail app password) | emails are written to a local log you can read in the app |
| Google Calendar and Meet | staff calendar sync, busy times, Meet links | Google Cloud OAuth client | no sync; meeting link typed by hand |
| Zoom | meeting links | Zoom OAuth app | meeting link typed by hand |
| SMS (Africa's Talking) | optional reminders | API key | SMS toggle stays off |
| Windows Task Scheduler | runs the cron scripts | nothing | run them by hand |

Bachs webhooks cannot reach `localhost`. Payments are still verified when the client returns; testing the webhook itself needs a public tunnel.

You enter the keys yourself in `config.php` or the settings pages. Please do not paste them into the chat.

## 8. Plan defaults

Taken from your pricing screenshot, editable by the super admin.

| Plan | Price per month | Staff limit | Features |
|---|---|---|---|
| Bookie Pro | ₦23,250 | 10 | unlimited bookings, calendar sync |
| Growth | ₦60,450 | 25 | plus custom-domain ready |
| Business | ₦137,950 | unlimited | plus priority support |

## 9. Build order (one continuous pass after your approval)

1. Schema, seed data, core includes, layouts
2. Login, signup, verification, reset, invites, role and tenant guards
3. Owner wizard and owner pages
4. Staff pages
5. Scheduling engine, storefronts, booking flow, widget and embed
6. Super admin
7. Bachs, email, calendar, Zoom, SMS, cron
8. Landing page and the four themes
9. Testing: double-booking with simultaneous requests, cross-tenant access, role access, every page in the browser at desktop and phone size
10. Setup guide in `README.md`, demo accounts and sample data (the "jaytech" barber shop from your screenshots)

External services will be tested for real only where you have supplied keys; the rest will be reported as untested.

Photos in your storefront themes cannot be recovered at usable quality, so placeholders will be used until you upload your own.

## 10. Fix in your report before submission or defence

1. **Figure 3.3** appears to come from another system: it mentions DNI, RENIEC and EsSalud (Peruvian services) and doctors. An examiner may treat this as copied. It should be redrawn for Bookie.
2. **Plan names:** section 4.2.2 says Starter, Professional, Enterprise; the screenshot shows Bookie Pro, Growth, Business.
3. **Scope:** section 1.6 puts payment gateways and email/SMS outside the project, but your screenshots and definitions include Paystack and Google Calendar.
4. **Payment wording:** section 5.5 and the abstract list payment integration as future work, which conflicts with point 3.
