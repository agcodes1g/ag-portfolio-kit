# Portfolio Template

A self-hosted portfolio application with a built-in administration panel for managing page sections, projects, blog posts, contact submissions, and resume access without modifying application code.

![Home page in dark mode populated with sample content](docs/screenshots/home-dark.png)

| Light Mode | Admin: Home Page Content |
| --- | --- |
| ![Home page in light mode](docs/screenshots/home-light.png) | ![Admin screen listing home page sections with edit and visibility controls](docs/screenshots/admin-content.png) |

## Stack

- **Backend:** PHP 8.3, Laravel 13
- **Database:** MySQL 8
- **Frontend:** Blade templates with plain CSS and JavaScript
- **Runtime:** Docker (Apache)

## Features

- Toggleable, editable, and restylable home page sections with customizable colors, textures, image or video backgrounds, and typography
- Application showcase and blog with topics and scheduled publishing
- Unlisted sub-portfolio pages tailored for specific audiences or job applications
- Resume distribution with email gate, browser viewing, file download, or expiring links, plus version history and an audit log
- Configurable contact actions, message inbox, email notifications, daily rate limits, and sender blocklists
- Public, Dev, and Private site modes alongside an anti-scraping toggle
- Support for up to three administrators, two-factor authentication, and security headers
- Built-in searchable documentation manual inside the admin panel

## Quick Start with Docker

Download `docker-compose.yml` and `.env.example` into your working directory, then initialize your environment file:

```bash
cp .env.example .env
docker compose up -d
docker compose logs -f app

```

Open `http://localhost:8180` for the site or `http://localhost:8180/admin/login` for the admin panel. On first startup, the database schema, application key, initial administrator account, and sample content are provisioned automatically, and first-run logs display initial sign-in details when no password is preset. The container image (`ghcr.io/agcodes1g/ag-portfolio-kit`) targets `linux/amd64` and runs via emulation on other architectures.

* **Update image:** `docker compose pull && docker compose up -d`
* **Stop containers:** `docker compose down`
* **Stop and remove volumes:** `docker compose down -v`

This Compose configuration is intended for local development and evaluation.

## Local Development from Source
| Local APP | http://localhost:8180 |
| phpMyAdmin   | http://localhost:8181 |

```bash
cp app/.env-MASTER app/.env
docker compose up -d --build
docker exec -it portfolio-kit-app php artisan key:generate
docker exec -it portfolio-kit-app php artisan migrate
docker exec -it portfolio-kit-app php artisan db:seed
docker exec -it portfolio-kit-app php artisan storage:link
docker exec -it portfolio-kit-app php artisan db:seed --class=StarterContentSeeder

```

Site: `http://localhost:8180` · Admin: `http://localhost:8180/admin/login`

For full installation instructions, bare-metal setups, and code modification workflows, see [docs/INSTALL.md](https://www.google.com/search?q=docs/INSTALL.md) and [docs/DEVELOPING.md](https://www.google.com/search?q=docs/DEVELOPING.md).

## Customization

| Target | Location |
| --- | --- |
| Copy, sections, menus, and icons | Admin -> Home Page Content |
| Application name | `APP_NAME` in `.env` (or `app/.env` for source builds) |
| Favicons and app icons | `app/public/favicon.ico`, `apple-touch-icon.png`, `favicons/` |
| Color tokens | `app/public/css/brand.css` |
| Seeded sample data | `app/database/seeders/StarterContentSeeder.php` |
| Ports and container names | `docker-compose.yml` and `.env` |

## Production Checklist

* Configure `APP_ENV=production`, `APP_DEBUG=false`, and an `https://` `APP_URL`.
* Assign a strong `INITIAL_ADMIN_PASSWORD` before first boot, remove sensitive credentials from `.env` once provisioned, and enable two-factor authentication.
* Replace default local database credentials (`root` / `root`) with strong secrets in production environments.
* Run `composer audit` regularly and keep PHP, Composer, and system packages updated.

This software is provided as-is without warranty. Test and review your configuration before exposing it publicly.

## Deployment

Deployment steps vary by hosting provider. Review [docs/INSTALL.md](https://www.google.com/search?q=docs/INSTALL.md) for general guidance and [docs/examples/cpanel.yml.example](https://www.google.com/search?q=docs/examples/cpanel.yml.example) for a cPanel Git deployment example.

## Contributing and Security

See [CONTRIBUTING.md](CONTRIBUTING.md) for contribution guidelines. Report security vulnerabilities privately following [SECURITY.md](SECURITY.md).


Created by Altiman Gordon

```
