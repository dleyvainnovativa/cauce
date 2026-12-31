# Cauce — Hostinger deployment runbook

Shared-hosting deployment (spec §3). No root, Docker, Redis, Supervisor or permanent workers: the whole system runs off one `schedule:run` cron and the database queue.

> **Validate the cron first (Phase 0 spike).** Everything time-based (reminders, escalations, queue draining) assumes a **1-minute** cron and a PHP execution limit of **≥ ~50 s**. On hPanel → Advanced → Cron Jobs, confirm the minimum interval your plan allows. If it's 5/15 min, widen `cauce:scan-deadlines` in `routes/console.php` to match.

## 1. Prepare the server

1. hPanel → **Databases → MySQL** → create a database + user; note name/user/password.
2. hPanel → **SSL** → enable a free SSL certificate for the domain.
3. Decide the app path, e.g. `/home/uXXXX": `~/cauce` (keep it **outside** `public_html`).

## 2. Build front-end assets (locally or CI — no Node on the server)

```bash
npm ci
npm run build          # outputs public/build/ — commit it or upload it
```
Node must not run at runtime (spec §3). Build locally or in CI and ship `public/build/`.

## 3. Get the code onto the server

```bash
# via SSH
cd ~ && git clone <repo> cauce && cd cauce
composer install --no-dev --optimize-autoloader   # if Composer is available over SSH
```
No SSH Composer? Run `composer install --no-dev --optimize-autoloader` locally and upload the whole folder (including `vendor/` and `public/build/`) via SFTP.

## 4. Point the domain at `public/`

Cauce must expose **only** `public/` (spec §3). Two options:

- **Preferred:** hPanel → domain → set the **Document Root** to `~/cauce/public`.
- **Fallback** (if the docroot is fixed to `public_html`): put the app in `~/cauce`, then make `public_html` the public dir — e.g. symlink `ln -s ~/cauce/public ~/public_html`, or move `public/*` into `public_html` and set `index.php`'s two `require` paths to `~/cauce`.

## 5. Environment

```bash
cp .env.example .env
php artisan key:generate
php artisan cauce:vapid        # paste the keys into .env (Web Push)
```
Set in `.env`:
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio.mx
DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...
QUEUE_CONNECTION=database  SESSION_DRIVER=database  CACHE_STORE=database
MAIL_* (SMTP)   VAPID_* (from cauce:vapid)
```

## 6. Migrate, seed, cache

```bash
php artisan migrate --force
php artisan db:seed --force          # FIRST deploy only (roles, departments, demo data)
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Make `storage/` and `bootstrap/cache/` writable (755/775). Private uploads live in `storage/app/private` and are served only through the authorized download route — never publicly.

## 7. The cron (drives everything)

hPanel → **Cron Jobs**, every minute:
```
* * * * * cd ~/cauce && php artisan schedule:run >> /dev/null 2>&1
```
That one entry runs `cauce:scan-deadlines`, `cauce:process-escalations`, and the bounded `queue:work --stop-when-empty --max-time=50` burst (see `routes/console.php`).

## 8. HTTPS

SSL is enabled in step 1; the app forces `https://` URLs in production (`AppServiceProvider`). Add an HTTP→HTTPS redirect in `public/.htaccess` if hPanel doesn't already. If requests arrive through a proxy and still look like HTTP, confirm Laravel's trusted proxies (configured in `bootstrap/app.php`).

## 9. Backups

- **Database:** a daily `mysqldump` cron, plus Hostinger's own backups.
  ```
  0 3 * * * mysqldump -u USER -pPASS DBNAME | gzip > ~/backups/cauce-$(date +\%F).sql.gz
  ```
- **Uploads:** back up `storage/app/private` (the attachments).

## 10. Redeploy (updates)

```bash
cd ~/cauce && git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
# upload a fresh public/build/ if assets changed
```

## 11. Go-live checklist

- [ ] `APP_DEBUG=false`, `APP_ENV=production`
- [ ] Document root = `public/`; app files not web-reachable
- [ ] HTTPS works + redirects; SSL valid
- [ ] `migrate --force` ran; seed ran once
- [ ] Cron firing (check `cauce:scan-deadlines` output / a test notification)
- [ ] SMTP sends; VAPID keys set and push subscribes
- [ ] Default passwords changed (seeded accounts use `password`)
- [ ] `storage/` + `bootstrap/cache/` writable; `storage/app/private` NOT public
- [ ] DB + uploads backups scheduled

## 12. VPS migration path (future)

The modular monolith moves to a VPS without a rewrite (spec §10):
- Swap `QUEUE_CONNECTION`/`CACHE_STORE` to `redis`; add a **permanent** `queue:work` under Supervisor (drop the cron queue burst).
- Keep `schedule:run` under cron (or systemd timer).
- Point Nginx/Apache docroot at `public/`.
- Optional real-time via Laravel Reverb instead of the monitor's AJAX polling.
Nothing in the domain layer changes — only infrastructure config.
