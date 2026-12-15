# Nutmeg Radio Club

The platform for Connecticut's radio community: tools for local clubs, shared
expertise and statewide resources. The **Greater Bridgeport Amateur Radio
Club (GBARC)** is the first club on it.
Laravel 13 · MySQL/MariaDB · Tailwind CSS · Alpine.js · Laravel Fortify.

## How it's organised

- **Clubs** each have their own nets, member roster and team, at `/clubs/<slug>`.
  Clubs stay independent; the platform connects them.
- **People** have one account and a role in each club they belong to:
  *Club admin*, *Net Control* or *Viewer*.
- **Platform admins** can open every club, add clubs, and manage everyone's access.

## Club tools (modules)

| Tool | What it does |
| --- | --- |
| **Net Attendance** | Log nets (date, time, sponsor, net control, frequency, mode, repeater) and check-ins. Type a callsign, press **Tab** or **Enter**: the station is logged and its operator's name appears at once. Edit entries in place; PDF report and CSV export. |
| **Members** | The club roster. Add members on the fly from a check-in; activity is credited by callsign. |

Add a tool with an entry under `club_modules` in `config/platform.php` and a
route file in `routes/modules/<key>.php`. Its routes are mounted under
`/clubs/{club}` with login, 2FA, active-account and club-membership checks.

## Running a net

1. **Start a net**: details are pre-filled from your last net.
2. In **Next check-in**, type a callsign. The name shows as you type.
3. Press **Tab** (or **Enter**) to log it; the box clears for the next station.
4. The **To acknowledge** list holds everyone you haven't read back yet. Read
   them back ("KC1ABC Jane, W1XYZ Robert…"), then press **All acknowledged**
   (or **Ctrl/⌘ + Enter**). Click a single row to acknowledge just that one.
5. Click a name to correct it (e.g. "goes by Bob"). The app remembers it for
   every future net.
6. **Close net** when done. **CSV** exports the log.

## Callsign lookups

Looked up in this order, then cached in the `callsigns` table (90 days by
default), so regulars resolve instantly with no network call:

1. **QRZ.com XML** (needs a QRZ XML Logbook Data subscription): set
   `QRZ_USERNAME` / `QRZ_PASSWORD` in `.env`.
2. **callook.info**: free, US (FCC) licences only, no key.

Portable/mobile suffixes are handled (`W1ABC/M`, `VE3/W1ABC`).

## Security

- No public sign-up: an admin creates accounts (Users page).
- Roles: **Administrator**, **Net Control**, **Viewer**.
- Two-factor sign-in (authenticator app + recovery codes); required for admins
  by default (`REQUIRE_2FA_ROLES`).
- Sign-in rate limits (5/min per email+IP, 20/min per IP), strong password
  rules (breached-password check in production), encrypted sessions,
  security headers, deactivation that ends active sessions.
- **Security log** of sign-ins, failures, lockouts, 2FA and account/net changes.

## Local setup (Laravel Herd)

```bash
cd ~/Sites/nutmeg-radio-club
cp .env.example .env          # then edit DB_* and QRZ_* values
php artisan key:generate
mysql -u root -e "CREATE DATABASE gbarc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate
php artisan storage:link        # pictures in posts and events
php artisan nutmeg:create-admin  # platform admin; you type your own password
herd link nutmeg-radio-club && herd secure nutmeg-radio-club   # HTTPS, needed for the secure session cookie
open https://nutmeg-radio-club.test
```

Front-end assets are pre-built in `public/build`. To change styles, run
`npm install && npm run dev`.

## Tests

```bash
php artisan test
```

## Production checklist (later)

`APP_ENV=production`, `APP_DEBUG=false`, real HTTPS, a real mail driver for
password resets, `php artisan config:cache route:cache view:cache`, database
backups, and a non-root MySQL user with a strong password.
