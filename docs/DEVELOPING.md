# Developing

## How the parts connect

```mermaid
flowchart LR
  CFG["config/home_sections.php<br/>sections, order, fields"] --> ED["Admin: section editor"]
  ED --> DB[("MySQL<br/>content + app_settings")]
  DB --> SRC["HomeSource / PageSource"]
  SRC --> VIEWS["views/components/home_page"]
  CFG --> VIEWS
  MAN["config/manual.php +<br/>resources/manual/*.md"] --> HELP["Admin: Manual"]
  CFG --> HELP
```

Structure is code, content is data.

## Where things are (inside `app/`)

| Path | Holds |
|---|---|
| `routes/web.php` | all routes; the catch-all 404 route must stay last |
| `config/home_sections.php` | sections and their fields |
| `config/portfolio.php` | admin seed, admin limit, fonts, background textures |
| `config/manual.php`, `resources/manual/` | the admin manual |
| `app/Support/` | site mode, anti-scraping, appearance, messages, sign-in helpers |
| `app/Http/Middleware/` | admin gate, security headers, lockdown, scraper blocking, HTTPS links |
| `app/Http/Controllers/Admin/` | one controller per admin screen |
| `resources/views/` | `admin/`, `public/`, `components/home_page/`, `layouts/` |
| `public/css`, `public/js` | plain files, no build step |
| `tests/Feature/` | behaviour tests |

## Add a home page section

1. Add an entry to `config/home_sections.php` (the keys are explained at the top of that file).
2. Create the view in `resources/views/components/home_page/`. Read content only through `$src`, and make it look right with no content.
3. Run `php artisan db:seed --class=PlaceOptionSeeder`.

The editor, the on/off switch and the manual's field reference pick it up by themselves. To add only a field, do steps 1 and 3 and use it in the view.

Add `'icons' => true` to a repeater or button list to give each row an icon picker (`App\Support\Icons`; draw it with `<x-row-icon>`). Uploaded icons are redrawn by `IconImage`; never accept SVG uploads.

Collapsible admin blocks use `public/js/fold.js` (`data-fold`, `data-pin-default`).

## Add or change a manual topic

1. Write `resources/manual/<key>.md`.
2. Register it in `config/manual.php` with a title and group. `help_for` makes admin screens link to it.

Link between topics with `[text](#key)`. `ManualTest` fails on a missing file, an unknown route or a broken link.

## Add an admin screen

Route inside the `admin` middleware group, controller under `Admin/`, view extending `layouts.admin`, an entry in the `$navGroups` array of that layout, and a manual topic.

## Rules the code follows

- `env()` is used only in `config/*.php`. Every new key goes in `.env-MASTER` and `.env.example` (`EnvMasterTest` checks the template).
- Text from the admin is escaped on output; Markdown has raw HTML stripped; links must pass `Support\Url::safe()`.
- Destructive actions require typing `DELETE`, checked again on the server.
- Switch checks happen on the server too, not only by hiding links.
- No external fonts or scripts apart from Cloudflare Turnstile when its keys are set.

Run `php artisan test` before committing.
