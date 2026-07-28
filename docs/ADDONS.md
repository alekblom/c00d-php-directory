# Add-ons

c00d Directory can be extended by dropping a folder into `addons/`. No build
step, no Composer, no core edits — which means a paid add-on such as
**c00d PHP Directory Pro** installs *on top of* an existing Lite site instead
of replacing it. Your data, settings and customisations stay exactly as they are.

## Installing an add-on

```
unzip c00d-directory-pro.zip -d addons/
# -> addons/pro/addon.php
```

That's it. Folders beginning with `_` are ignored, so renaming
`addons/pro` to `addons/_pro` disables it without deleting anything.

## Writing one

Create `addons/{slug}/addon.php`:

```php
<?php
if (!defined('C00D_ROOT')) { exit; }

Hooks::register('my-addon', 'My Add-on', '1.0.0', __DIR__);

Hooks::addAction('routes', function (string $path, string $method): void {
    if ($path === '/hello') { echo 'Hello'; exit; }
});
```

Add-ons load after the database and settings are ready, and before routing.

## Extension points

### Actions — `Hooks::addAction($name, $callback, $priority = 10)`

| Action | Arguments | Fires |
|---|---|---|
| `booted` | — | after config, DB and settings are ready |
| `routes` | `$path, $method` | before built-in routes; `exit` to claim the request |
| `listing_saved` | `$id, $data` | after an admin creates or edits a listing |
| `listing_status_changed` | `$id, $status` | after approve / reject / publish |
| `listing_detail_before_actions` | `$listing` | on the detail page, above the visit button |
| `head` | — | inside `<head>` |
| `footer` | — | inside the footer |

### Filters — `Hooks::addFilter($name, $callback, $priority = 10)`

| Filter | Value | Purpose |
|---|---|---|
| `home_sections` | `array` of category sections | reorder, inject or limit homepage boxes |
| `category_listings` | `array` of listings, plus `$category, $sort` | reorder or filter a list of listings |
| `listing_data` | one listing `array` | alter a single listing before it renders |
| `category_data` | one category `array` | alter a single category before it renders |
| `listing_row_badges` | `string` HTML, plus `$listing` | add badges inside a listing row |
| `admin_nav_items` | `array<href, label\|array>` | add admin pages to the nav |
| `api_listing` | listing `array`, plus `$row, $detail` | alter a listing in API output |
| `api_category` | category `array`, plus `$row` | alter a category in API output |

Filters must return the value they were given (modified or not).

### Admin nav icons (host 1.1.0+)

An `admin_nav_items` value may be a plain label, or an array with an icon:

```php
$items['/admin/reviews'] = ['label' => 'Reviews', 'icon' => 'reviews'];
```

`icon` is either a key from the built-in set — `dashboard`, `listings`,
`categories`, `fields`, `import`, `pages`, `settings`, `new`, `view`, `reviews`,
`languages`, `ppc`, `addon` — or raw `<svg>` markup of your own. Use a
`viewBox="0 0 24 24"`, `class="nav-icon"` and `fill="currentColor"` so it
inherits the link colour and follows the theme.

Plain string labels still work and get a generic plug icon, so this is not a
breaking change. If your add-on supports hosts older than 1.1.0, gate it:

```php
$items['/admin/thing'] = version_compare(Hooks::version(), '1.1.0', '>=')
    ? ['label' => 'Thing', 'icon' => 'addon']
    : 'Thing';
```

### Form controls

Checkboxes, radios, selects, file and colour inputs are restyled by type in
`app.css`, not by class. Plain HTML in your add-on templates picks the styling
up automatically — `<input type="checkbox">` needs no wrapper or class to match
the rest of the admin.

## Compatibility

`Hooks::version()` returns the host version from `VERSION`, so an add-on can
refuse to load against an incompatible release:

```php
if (version_compare(Hooks::version(), '1.1.0', '<')) {
    return;   // stay silent rather than fatal
}
```

Hook names are treated as a public API and will not change within a major
version. New hooks may be added at any time.

## Licensing

This app is MIT, which places no licence requirement on your add-on — it may be
MIT, commercial, or anything else. An add-on is a separate work that calls a
published API; it is not a derivative of the host.

## Example

`addons/_example/addon.php` is a working example using every extension point
above. Rename the folder to `example` to switch it on.

### SVG icons

Category icons are inline SVG, rendered unescaped so they draw rather than
showing as markup. Everything passes through `Svg::sanitize()` twice — once on
save and again at render — against a small allowlist. `<script>`,
`<foreignObject>`, `<use>`, `<image>`, `<a>`, `<style>`, every `on*` handler and
anything carrying a URL scheme are dropped.

Sanitising at render as well as on save is deliberate: rows written before the
filter existed, or by anything that reaches the database directly, are still
safe to display.

If your add-on stores SVG, run it through the same function.
