# c00d Directory

A self-hosted web directory in plain PHP: category boxes of ranked listings,
public submissions with moderation, counted outbound clicks, and clean SEO URLs.

Runs on **SQLite with zero setup**, or on **MySQL** by changing one config
block — the schema is identical on both, so you can start on SQLite and move
to MySQL later without touching the app.

## Features

- **Ranked listing layout** — a box per category, each listing a row with
  favicon, name, rating and a hover description
- **Categories** with optional inline-SVG icons, descriptions and sort order
- **Public submissions** → moderation queue, protected by a honeypot, a
  minimum fill time and a per-IP hourly limit (no CAPTCHA)
- **Counted outbound clicks** via `/visit/{id}` (302, `nofollow ugc`, no referrer)
- **Automatic favicon fetching** — read from the page's `<link rel=icon>` with
  conventional fallbacks, size-capped and content-checked
- **Search** across name, description and URL, with LIKE metacharacters escaped
- **SEO**: clean `/c/{slug}` and `/l/{slug}` URLs, per-page title/description,
  canonical, Open Graph and `WebSite` + `AggregateRating` JSON-LD
- Single-password admin, CSRF on every POST, no dependencies, no build step

## Requirements

PHP 8.1+ with `pdo_sqlite` (or `pdo_mysql`), plus `curl` for favicon fetching.

## Quick start

```bash
cp config/config.example.php config/config.php
# set a password, or leave it blank to have one generated
cd public && php -S localhost:8080
```

Open `http://localhost:8080/login`, add a few categories, then listings.
The homepage builds itself from the categories that contain published listings.

Point your document root at `public/`. For Apache the included `.htaccess`
front controller is enough; for nginx use:

```nginx
location / { try_files $uri $uri/ /index.php?$query_string; }
```

## SQLite or MySQL?

SQLite is the default and needs no setup at all — right for most directories,
since the workload is overwhelmingly reads. Switch to MySQL when you have a
large catalogue or heavy click traffic:

```php
'db' => [
    'driver' => 'mysql',
    'host' => 'localhost', 'port' => 3306,
    'name' => 'directory', 'user' => '…', 'pass' => '…',
],
```

Both drivers are exercised by the same tests. The app avoids anything
dialect-specific: dates are computed in PHP, `LIKE` uses `ESCAPE '!'` (a
backslash means different things in each engine), and there is no
FTS5/FULLTEXT dependency.

## Configuration

See `config/config.example.php` — site name and tagline, listings per category
box, pagination, submission limits, favicon fetching and ratings display are
all documented inline.

## Customising the look

The whole theme is CSS variables at the top of `public/assets/css/app.css`
(`--bg`, `--panel`, `--accent`, …). Change the accent colour and you have
rebranded it.

## Routes

| Route | What it is |
|---|---|
| `/` | Homepage — one box per category |
| `/c/{slug}` | A category, paginated |
| `/l/{slug}` | Listing detail |
| `/search?q=` | Search results (noindex) |
| `/submit` | Public submission form |
| `/visit/{id}` | Counted outbound redirect |
| `/login`, `/admin` | Admin: dashboard, listings, categories |

## License

MIT — see [LICENSE](LICENSE). Built by
[c00d](https://c00d.com/templates/c00d-directory).

## Drawing category icons

Category icons can be generated from a description — type "web hosting", press
**Draw icon**, get an SVG. Off until you pick a generator in
**Admin → Settings → Icon generator**:

- **Alexiuz credits** — needs an Alexiuz service key. Provider keys stay on
  Alexiuz; none reach this installation.
- **Your own API key** — Anthropic or OpenAI, stored in this site's settings.

Generated markup is sanitised before it is shown or stored, so a model that
returns something it should not have gets it stripped like any other input.
The field stays editable by hand, and the feature is entirely optional.

## Demo content and licensing

The MIT licence covers **the software**. It does not grant any rights to
content — text, images, logos or listings — that you or anyone else puts into
an installation.

The seed data in this package is generic placeholder material, deliberately so.
The content on the hosted demo at [c00d.com](https://c00d.com) is not
distributed here and is not licensed for reuse.

If you publish a fork or a screenshot, use your own content. Third-party names,
logos and favicons belong to their owners and are not ours to pass on.
