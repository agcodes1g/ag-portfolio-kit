# AG Portfolio Template

**Your own portfolio website, with an admin area to run it.** Edit every section, show your projects, write posts and hand out your resume without touching code. You host it, so the content and visitor data stay yours.

"AG" are the original author's initials: rename it to whatever you like.

![Home page in dark mode, filled with sample content](docs/screenshots/home-dark.png)

| Light mode | Admin: home page content |
|---|---|
| ![Home page in light mode](docs/screenshots/home-light.png) | ![Admin screen listing the home page sections with edit and hide buttons](docs/screenshots/admin-content.png) |

**[Try it in a few minutes](#try-it-with-the-ready-made-image)** with Docker and one file.

## Built with

PHP 8.3 · Laravel 13 · MySQL 8 · Blade with plain CSS and JavaScript (no Node build step) · Docker (Apache)

## What it does

- Home page made of sections you can switch on and off, edit, and restyle (colour, texture, photo or video backgrounds, fonts)
- App showcase and a blog with topics and scheduled posts
- Unlisted sub-portfolio pages, for example one for each job application
- Resume button: visitors enter an e-mail, then download, read in the browser or get an expiring link, with versions and an audit log
- Contact buttons with icons, a message inbox, email notifications, a daily limit and a blocked-sender list
- Public, Dev and Private site modes, plus an anti-scraping switch
- Up to three admins, two-step sign-in, security headers
- A searchable manual inside the admin

## Try it with the ready-made image

Needs only Docker. Download [docker-compose.ghcr.yml](docker-compose.ghcr.yml) into an empty folder, then:

```bash
docker compose -f docker-compose.ghcr.yml up -d
docker compose -f docker-compose.ghcr.yml logs app      # first start shows your admin sign-in
```

Open http://localhost:8180 (admin: http://localhost:8180/admin/login). The database, application key, tables, admin account
and sample content are set up for you. The image is `ghcr.io/agcodes1g/ag-portfolio-kit`
(built for Intel/AMD processors; other computers run it through emulation).

Newer version: add `pull` then `up -d`. Remove everything, including your data: `down -v`. For your own computer only.

## Quick start from the source (to change the code)

```bash
cp app/.env-MASTER app/.env      # then set INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD
docker compose up -d --build
docker exec -it portfolio-kit-app php artisan key:generate
docker exec -it portfolio-kit-app php artisan migrate
docker exec -it portfolio-kit-app php artisan db:seed
docker exec -it portfolio-kit-app php artisan storage:link
docker exec -it portfolio-kit-app php artisan db:seed --class=StarterContentSeeder   # optional sample content
```

Site: http://localhost:8180 · Admin: http://localhost:8180/admin/login

Full steps, running without Docker and hosting notes: [docs/INSTALL.md](docs/INSTALL.md). Changing the code: [docs/DEVELOPING.md](docs/DEVELOPING.md).

## Make it yours

| Change | Where |
|---|---|
| Name, text, buttons, menu, icons | Admin -> Home Page Content |
| Application name | `APP_NAME` in `app/.env` |
| Browser icons | `app/public/favicon.ico`, `apple-touch-icon.png`, `favicons/` |
| Colours | `app/public/css/brand.css` |
| Sample content | `app/database/seeders/StarterContentSeeder.php` |
| Container names and ports | `docker-compose.yml` |

## Before you put it online

- Set `APP_ENV=production`, `APP_DEBUG=false` and a real `https://` address.
- Choose your own strong admin password, remove it from `.env` afterwards, and turn on two-step sign-in.
- The `root` / `root` database password in `docker-compose.yml` is for your own computer only.
- Run `composer audit` and keep dependencies up to date.

This is provided as it is. Review it for your own needs before relying on it.

## Deploying

Every host is different. [docs/INSTALL.md](docs/INSTALL.md) gives the general steps; [docs/examples/cpanel.yml.example](docs/examples/cpanel.yml.example) is an example for cPanel git deployment.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Report security problems privately, as described in [SECURITY.md](SECURITY.md).

## Licence

[MIT](LICENSE): free to use and change; keep the licence notice.

<sub>Created by Altiman Gordon</sub>
