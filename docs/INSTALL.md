# Install and set up

A Laravel portfolio site with a private admin: configurable home page sections, app showcase, blog, unlisted sub-portfolio pages and a contact inbox. Using it day to day is covered by the built-in manual (**Admin -> Manual**). Changing the code is covered by [DEVELOPING.md](DEVELOPING.md).

## What you need

| Option | Requirements |
|---|---|
| A. Docker (recommended) | Docker Desktop or Docker Engine with Compose |
| B. Your own PHP | PHP 8.3+, Composer 2, MySQL 8; extensions mbstring, intl, pdo_mysql, pdo_sqlite (tests), gd, zip, bcmath, exif |

No Node build step is needed: the styles and scripts are plain files in `app/public`.

The Laravel application is in `app/`. Everything outside it is local tooling and documentation.

## A. Run with Docker

1. Create your settings file from the template:

   ```bash
   cp app/.env-MASTER app/.env
   ```

2. Edit `app/.env`: set `APP_URL=http://localhost:8108`, `INITIAL_ADMIN_EMAIL` and `INITIAL_ADMIN_PASSWORD` (14+ characters). Leave `DB_HOST=db`.

3. Build and start:

   ```bash
   docker compose up -d --build
   docker compose logs -f app     # first start installs PHP packages; wait for Apache to start
   ```

4. Prepare the application:

   ```bash
   docker exec -it agportfolio-app-2026 php artisan key:generate
   docker exec -it agportfolio-app-2026 php artisan migrate
   docker exec -it agportfolio-app-2026 php artisan db:seed
   docker exec -it agportfolio-app-2026 php artisan storage:link
   ```

5. Optional example content:

   ```bash
   docker exec -it agportfolio-app-2026 php artisan db:seed --class=StarterContentSeeder
   ```

| Address | What |
|---|---|
| http://localhost:8108 | the site |
| http://localhost:8108/admin/login | the admin |
| http://localhost:8109 | phpMyAdmin (server `db`, user `root`, password `root`) |

The `root` / `root` database password is for local use only. If ports 8108 or 8109, or a container name, are already taken, change them in `docker-compose.yml` (and use your container name in the commands above).

Stop with `docker compose down`. Adding `-v` also **deletes the database**.

## B. Run without Docker

```bash
cd app
composer install
cp .env-MASTER .env          # then set APP_URL=http://localhost:8000, your DB_* values and INITIAL_ADMIN_*
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

## After the first sign-in

1. Change your password and turn on two-step sign-in (**My profile**).
2. Delete the `INITIAL_ADMIN_PASSWORD` (and `INITIAL_ADMIN2_PASSWORD`) values from `.env`.
3. Follow **Manual -> First-time setup checklist**.

## Settings you may want

| Keys | For |
|---|---|
| `MAIL_*` | message notifications and password reset (default `log` writes mail to the log only) |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Cloudflare Turnstile on sign-in and contact forms (blank = off) |
| `CONTACT_NOTIFY_EMAIL` | an extra address for new messages |

Every key is listed with a comment in `app/.env-MASTER`.

## Putting it on a server

Hosting differs from one developer to the next, so adapt these to yours:

1. PHP 8.3+ and a MySQL database. Point the web root at **`app/public`**, never at the project folder.
2. Upload the contents of `app/` (without `.env`, `vendor/`, `node_modules/`, local `storage/` files).
3. Create `.env` on the server from `.env-MASTER`: `APP_ENV=production`, `APP_DEBUG=false`, your `https://` `APP_URL`, `SESSION_SECURE_COOKIE=true`, `DB_ENGINE=InnoDB`, real database and mail values.
4. In the app folder:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate      # first install only; never regenerate it later
   php artisan migrate --force
   php artisan db:seed           # first install only
   php artisan storage:link
   php artisan config:cache
   php artisan view:cache
   ```

5. Make `storage/` and `bootstrap/cache/` writable by the web server.
6. On updates: copy the new files, then run `composer install`, `php artisan migrate --force`, `config:cache` and `view:cache`. Back up the database first.

No queue worker or scheduled task is required.

## Run the tests

```bash
docker exec -it agportfolio-app-2026 php artisan test      # or: cd app && php artisan test
```

Tests use an in-memory SQLite database and do not touch your data.

## Problems

| Symptom | Fix |
|---|---|
| `MissingAppKeyException` or "Unsupported cipher" | `APP_KEY` must be set by `php artisan key:generate`, with nothing else on that line |
| "Access denied for user" | check `DB_*`; on shared hosting, database and user names often carry an account prefix |
| "Specified key was too long" | set `DB_ENGINE=InnoDB` |
| No admin account after migrating | set `INITIAL_ADMIN_*`, then run `php artisan db:seed` |
| Settings changes ignored | `php artisan config:clear`, then `config:cache` on a server |
| Uploaded pictures do not show | run `php artisan storage:link` |
| `curl` or a script gets 403 | anti-scraping blocks tool user agents (Admin -> Settings) |
