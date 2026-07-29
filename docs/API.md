# JSON API

A read-mostly JSON API at `/api/v1`, so the directory can run **headless** — a
JavaScript front end, a mobile app, or a static-site generator that fetches at
build time.

It is a thin layer over the same queries the HTML pages use, so the two can
never disagree about what is published.

## Switching it on

Off by default. Enable it in **Admin → Settings → Enable the JSON API**, or in
`config/config.php`:

```php
'directory' => [
    'api_enabled'      => true,
    'api_cors_origins' => '*',   // comma-separated origins, or * for any
],
```

With it off, every `/api/*` path returns 404 and the site behaves exactly as if
the API did not exist.

## Conventions

- Collections return `{"data": [...], "meta": {...}}`; single items return
  `{"data": {...}}`; failures return `{"error": {"code": "...", "message": "..."}}`.
- Every 200 carries an `ETag`. Send it back as `If-None-Match` to get a `304` —
  worth doing in a build pipeline that re-fetches on every build.
- `GET`, `HEAD` and `OPTIONS` are supported everywhere; `POST` only where noted.
- Reads need no key. This is public data — the HTML pages serve it to anyone
  already, so a key here would be theatre while `/c/{slug}` stays open.

## Endpoints

### `GET /api/v1`

What this directory offers: name, version, endpoint URLs, available sort keys,
and whether submissions are open.

### `GET /api/v1/categories`

Every published category with its listing count.

### `GET /api/v1/categories/{slug}`

One category plus its first page of listings.

| Parameter | Default | Notes |
|---|---|---|
| `page` | 1 | |
| `per_page` | site setting | capped at 100 |
| `sort` | `top` | `top`, `popular`, `newest`, `name` |

### `GET /api/v1/listings`

All published listings.

| Parameter | Notes |
|---|---|
| `category` | category slug |
| `sort` | `top`, `popular`, `newest`, `name` |
| `page`, `per_page` | `per_page` capped at 100 |
| *field key* | any field the admin marked filterable, e.g. `?pricing=free` |

### `GET /api/v1/listings/{slug}`

One listing, including its custom field values. Unpublished listings 404.

### `GET /api/v1/search?q=`

Same search the site uses. An empty `q` returns an empty set rather than
everything.

### `GET /api/v1/fields`

The admin's field definitions — key, label, type, whether filterable or
submittable, and the available options. Lets a client build filter controls and
a submission form without hard-coding this site's setup.

### `GET /api/v1/pages`

The editable pages — about, privacy, terms, and anything else the admin added.
Slug, title, whether it belongs in the footer, and its sort order. The body is
left out here because a client building a footer does not need it.

### `GET /api/v1/pages/{slug}`

One page, including its `body` as HTML.

`{company_name}`-style placeholders are already substituted from the site's
settings, so the HTML is ready to render. A static build has no access to those
settings and could not do the substitution itself.

The body is HTML written in this site's admin. Treat it as trusted to exactly
the degree you trust the directory you are pointing at.

### `POST /api/v1/listings`

Submit a listing. Accepts JSON or form encoding.

```json
{
  "name": "Example",
  "url": "https://example.com",
  "description": "Optional.",
  "category": "design",
  "email": "you@example.com",
  "fields": { "pricing": "free" }
}
```

Returns `201` with the new slug. **Submissions always arrive unpublished** and
wait for review — there is no way to publish through the API.

Guarded by the same per-IP hourly cap as the HTML form (`max_submit_per_hour`),
which returns `429` when exceeded. The honeypot and fill-time checks are not
applied here: both are browser-form devices and meaningless to an API client, so
the rate limit plus moderation is the guard.

Validation failures return `422` with a `fields` object naming each problem.

Only fields the admin marked submittable are accepted; anything else in the body
is ignored rather than trusted.

### `POST /api/v1/listings/{slug}/visit`

Counts a visit and returns the target URL, for clients that cannot follow the
`/visit/{id}` redirect themselves — a native app, or a fetch that must not
follow redirects.

```json
{ "data": { "url": "https://example.com" } }
```

## Errors

| Status | Code | Meaning |
|---|---|---|
| 404 | `api_disabled` | the API is switched off |
| 404 | `not_found` | no such listing, category or endpoint |
| 403 | `submissions_closed` | this directory is not accepting submissions |
| 405 | `method_not_allowed` | |
| 422 | `validation_failed` | see the `fields` object |
| 429 | `rate_limited` | per-IP submission cap reached |

## CORS

A headless front end is on another origin by definition, so CORS headers are
sent on every response. `api_cors_origins` defaults to `*` because the data is
public anyway; set a comma-separated list to narrow it, and responses will then
vary by origin.

## Using it from a static site

Fetch at build time and commit nothing:

```js
const res = await fetch('https://example.com/api/v1/listings?per_page=100')
const { data, meta } = await res.json()
```

Note that a directory is inherently dynamic — submissions, click counting and
search need a live backend. A static build gives you the browse and detail pages
cheaply; point the submit form and search at the API for the rest.

## Extending it

Two filters shape output without forking:

| Filter | Value | Purpose |
|---|---|---|
| `api_listing` | listing array, plus `$row, $detail` | add or alter fields on a listing |
| `api_category` | category array, plus `$row` | add or alter fields on a category |

Add-ons can also claim their own `/api/...` routes through the `routes` action,
which runs first.
