# Bookie

Appointment scheduling for small businesses (PHP, MariaDB, Apache, Tailwind).
Each business gets its own booking pages, services, staff and clients, kept separate from every other business.

## Start it

1. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. In a terminal:

```powershell
cd C:\xampp\htdocs\bookie
C:\xampp\php\php.exe database\setup.php --demo
```

3. Open <http://localhost/bookie/>.

`setup.php` creates the database, the tables, `config.php` and the three plans. It can take a couple of minutes.
`--demo` adds a sample barber shop called **jaytech**. `--fresh` **deletes the whole `bookie` database** first:

```powershell
C:\xampp\php\php.exe database\setup.php --demo --fresh
```

## Sign in

| Who | Where | Account |
|---|---|---|
| Business owner | `/bookie/login.php` | `DEMO_OWNER_EMAIL` |
| Staff member | `/bookie/login.php` | `DEMO_STAFF_EMAIL` |
| Platform admin | `/bookie/<admin_path>/login.php` (`admin_path` is in `config.php`; keep it private) | you create it on first visit |

The demo emails and password are the `DEMO_` constants at the top of `database/setup.php`.
The first platform admin can only be created from this computer (localhost).

## Each business has its own address

The demo shop's website is <http://jaytech.localhost/bookie/>. `root_domain` in `config.php` sets the part after the name:

| `root_domain` | A business's website |
|---|---|
| `'localhost'` | `http://jaytech.localhost/bookie/` (works in a browser with no extra setup) |
| `'yourdomain.com'` | `https://jaytech.yourdomain.com/` |
| `''` (empty) | `…/bookie/booking/tenant/jaytech/` |

Sign-in and dashboards stay on the main address. Owners change their address under Booking page, and the old one redirects.

One person can work in several businesses with one sign-in: invite their email from each business, and they switch from the menu.

The website is made from an installable template (Local, Studio, Tech or Wellness) chosen during setup, then changed in
**Website editor**: pages, sections, photos, colour and logo, with a preview and a Publish button.

## Tests

Apache and MySQL must be running. The tests make temporary businesses and remove them afterwards.

```powershell
C:\xampp\php\php.exe tests\run.php
```

## Backups

`cron/backup.php` saves the database, `config.php` and uploads, and keeps 14 days (in `C:\xampp\backups\bookie-daily`,
or the `backup_dir` in `config.php`). Schedule it daily, and copy the folder to another machine or cloud storage:

```powershell
schtasks /Create /SC DAILY /ST 02:00 /TN "Bookie backup" /TR "C:\xampp\php\php.exe C:\xampp\htdocs\bookie\cron\backup.php"
```

## External services

Everything runs without keys. Until you add them, emails are only recorded
(Admin > System Logs > Outbox), and online payment, calendar sync, meeting links and SMS are off.
Put keys in `config.php` or on the settings pages. Never put them in a file you share.

| Service | Where to set it | Used for |
|---|---|---|
| SMTP | Admin > Email (SMTP), or `config.php` > `smtp` | verification, password reset, invites, booking emails |
| Bachs (platform) | `config.php` > `bachs` | businesses paying for a plan |
| Bachs (each business) | Owner > Settings | clients paying for appointments |
| Google Calendar / Meet | `config.php` > `google` | calendar sync, Meet links |
| Zoom | `config.php` > `zoom` | Zoom links |
| Africa's Talking | `config.php` > `sms` | SMS reminders |

- **OAuth redirect URI** to register with Google and Zoom: `{base_url}/integrations/callback.php`
- **Bachs webhook for plan subscriptions:** `{base_url}/webhook/bachs.php` (put its signing secret in `config.php`)
- **Bachs webhook for one business:** copy it from Owner > Settings. Subscribe it to `collection.succeeded`.

Test with `sk_sandbox_` keys first; switching to `sk_live_` keys goes live (Bachs verifies your account before issuing them).
Bachs collects USD, NGN, GHS, KES, MWK, RWF, TZS, UGX, XAF, XOF and ZMW. A business in another currency takes bookings without
online payment, and its plan is charged in USD. Plan prices are set in naira (Admin > Plans & Pricing) and
converted for other currencies with the exchange rates on the same page. Bachs cannot reach `localhost`, so webhooks only work once the site is public.
After updating the code, run `php database/migrate.php` to bring the database up to date.

## Reminders and clean-up

`cron/run.php` releases unpaid holds, marks finished appointments, sends reminders and retries failed messages.
Set `mail_queue` to `true` in `config.php` to have booking emails sent by this job instead of while the client waits.
Schedule it every 5 minutes (PowerShell):

```powershell
schtasks /Create /SC MINUTE /MO 5 /TN "Bookie cron" /TR "C:\xampp\php\php.exe C:\xampp\htdocs\bookie\cron\run.php"
```

## Changing the design

The stylesheet is already built. After adding new Tailwind classes, rebuild it:

```powershell
npm run css
```

## Putting it online

- Set `env` to `production` and `base_url` to the `https://` address in `config.php`.
- Use a database user with its own password instead of `root`.
- Keep `app_key` safe and unchanged: stored Bachs keys and tokens are encrypted with it.
- Set `root_domain` to your domain, and have the host send `*.yourdomain.com` to this folder with a wildcard SSL certificate.
- `.htaccess` must be honoured (Apache with `AllowOverride All`), otherwise private folders are readable.

## Folders

| Folder | Contents |
|---|---|
| `owner/`, `staff/`, `admin/`, `onboarding/` | signed-in screens |
| `booking/`, `api/` | business websites and the booking form |
| `tests/` | automated checks |
| `includes/` | login, scheduling, payments, email |
| `database/` | schema and installer |
| `integrations/`, `webhook/`, `cron/` | outside services and scheduled jobs |
