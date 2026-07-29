<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

$path   = request_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$dir    = (array) config('directory', []);
$perPage = max(1, Settings::int('per_page'));

// Add-ons may claim a request before any built-in route runs (they exit if so).
Hooks::doAction('routes', $path, $method);

// JSON API. Returns immediately unless the path is under /api, so the HTML
// site is unaffected whether or not the API is switched on.
require_once C00D_ROOT . '/app/api-routes.php';

// ============================================================ PUBLIC ========

if ($path === '/' && $method === 'GET') {
    $sections = Repo::homeSections(max(1, Settings::int('per_category')));
    $ids = [];
    foreach ($sections as $sec) {
        foreach ($sec['listings'] as $l) { $ids[] = (int) $l['id']; }
    }
    view('home', [
        'sections'    => $sections,
        'counts'      => Repo::counts(),
        'fields'      => Repo::fields(),
        'fieldValues' => Repo::fieldValuesForMany($ids),
    ]);
    exit;
}

// /c/{slug} — one category, paginated
if (preg_match('#^/c/([a-z0-9-]+)$#', $path, $m) && $method === 'GET') {
    $category = Repo::categoryBySlug($m[1]);
    if (!$category) {
        http_response_code(404);
        view('errors/404');
        exit;
    }
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $allFields = Repo::fields();
    $filters = [];
    foreach ($allFields as $f) {
        $key = 'f' . (int) $f['id'];
        if (!empty($f['filterable']) && isset($_GET[$key]) && $_GET[$key] !== '') {
            $filters[(int) $f['id']] = (string) $_GET[$key];
        }
    }
    $sort = isset($_GET['sort']) && isset(Repo::SORTS[$_GET['sort']]) ? (string) $_GET['sort'] : 'top';
    $category = Hooks::applyFilters('category_data', $category);
    $total = Repo::countFiltered((int) $category['id'], $filters);
    $listings = Repo::listingsFiltered((int) $category['id'], $filters, $perPage, ($page - 1) * $perPage, $sort);
    $listings = Hooks::applyFilters('category_listings', $listings, $category, $sort);
    view('category', [
        'category'    => $category,
        'listings'    => $listings,
        'fields'      => $allFields,
        'filters'     => $filters,
        'sort'        => $sort,
        'fieldValues' => Repo::fieldValuesForMany(array_column($listings, 'id')),
        'page'        => $page,
        'pages'       => (int) ceil($total / $perPage),
        'total'       => $total,
    ]);
    exit;
}

// /l/{slug} — listing detail
if (preg_match('#^/l/([a-z0-9-]+)$#', $path, $m) && $method === 'GET') {
    $listing = Repo::listingBySlug($m[1]);
    if (!$listing) {
        http_response_code(404);
        view('errors/404');
        exit;
    }
    $listingCategory = $listing['category_id'] ? Repo::category((int) $listing['category_id']) : null;
    view('listing', [
        'fields'      => Repo::fields(),
        'fieldValues' => [(int) $listing['id'] => Repo::fieldValues((int) $listing['id'])],
        'listing'  => Hooks::applyFilters('listing_data', $listing),
        'category' => $listingCategory ? Hooks::applyFilters('category_data', $listingCategory) : null,
        'related'  => Hooks::applyFilters('category_listings',
                        Repo::related((int) $listing['id'], $listing['category_id'] ? (int) $listing['category_id'] : null, 8)),
    ]);
    exit;
}

// /visit/{id} — counted outbound redirect
if (preg_match('#^/visit/(\d+)$#', $path, $m) && $method === 'GET') {
    $listing = Repo::listing((int) $m[1]);
    if (!$listing || $listing['status'] !== 'published' || !valid_url((string) $listing['url'])) {
        http_response_code(404);
        view('errors/404');
        exit;
    }
    Repo::registerClick((int) $listing['id']);
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('Location: ' . $listing['url'], true, 302);
    exit;
}

if ($path === '/search' && $method === 'GET') {
    $q     = trim((string) ($_GET['q'] ?? ''));
    $page  = max(1, (int) ($_GET['page'] ?? 1));
    $total = $q === '' ? 0 : Repo::countSearch($q);
    $sort = isset($_GET['sort']) && isset(Repo::SORTS[$_GET['sort']]) ? (string) $_GET['sort'] : 'top';
    $results = $q === '' ? [] : Repo::search($q, $perPage, ($page - 1) * $perPage, $sort);
    view('search', [
        'q'        => $q,
        'sort'     => $sort,
        'fields'      => Repo::fields(),
        'fieldValues' => Repo::fieldValuesForMany(array_column($results, 'id')),
        'listings' => $results,
        'page'     => $page,
        'pages'    => (int) ceil($total / $perPage),
        'total'    => $total,
    ]);
    exit;
}

// Public submission
if ($path === '/submit') {
    if (!Settings::bool('allow_submissions')) {
        http_response_code(404);
        view('errors/404');
        exit;
    }
    if ($method === 'POST') {
        // Deliberately no CSRF check: this form is meant to be embeddable and is
        // protected by honeypot + fill-time + per-IP rate limiting instead.
        $hp    = trim((string) ($_POST['website'] ?? ''));       // honeypot
        $ts    = (int) ($_POST['_ts'] ?? 0);
        $name  = trim((string) ($_POST['name'] ?? ''));
        $urlIn = trim((string) ($_POST['url'] ?? ''));
        $desc  = trim((string) ($_POST['description'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $catId = (int) ($_POST['category_id'] ?? 0);
        $minSeconds = (int) ($dir['min_submit_seconds'] ?? 3);

        if ($hp !== '') {                                        // bot: pretend success
            flash_set('success', 'Thanks — your listing was submitted for review.');
            redirect(url('/submit'));
        }
        if ($ts > 0 && (time() - $ts) < $minSeconds) {
            flash_set('error', 'That was a bit quick — please try again.');
            redirect(url('/submit'));
        }
        if (Repo::tooManySubmissions(ip_hash(), (int) ($dir['max_submit_per_hour'] ?? 5))) {
            flash_set('error', 'Too many submissions from your connection. Please try later.');
            redirect(url('/submit'));
        }

        // Only fields the admin marked "ask on the submission form" are accepted;
        // anything else posted is ignored rather than trusted.
        $publicFields = array_values(array_filter(Repo::fields(), static fn(array $f): bool => !empty($f['public_submit'])));
        $fieldInput = [];
        $errors = [];
        foreach ($publicFields as $pf) {
            [$vals, $err] = Fields::normalise($pf, $_POST['field_' . (int) $pf['id']] ?? null);
            if ($err !== null) {
                $errors[] = $err;
            } else {
                $fieldInput[(int) $pf['id']] = $vals;
            }
        }
        if ($name === '') {
            $errors[] = 'A name is required.';
        }
        if (!valid_url($urlIn)) {
            $errors[] = 'Enter a full URL starting with http:// or https://';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'That email address does not look valid.';
        }
        if (mb_strlen($desc) > (int) ($dir['max_description'] ?? 2000)) {
            $errors[] = 'That description is too long.';
        }
        if ($errors) {
            flash_set('error', $errors[0]);
            redirect(url('/submit'));
        }

        $slug = unique_slug(slugify($name), fn(string $s): bool => Repo::slugExists($s));
        $newId = Repo::addListing([
            'category_id'     => $catId ?: null,
            'name'            => $name,
            'slug'            => $slug,
            'url'             => $urlIn,
            'description'     => $desc !== '' ? $desc : null,
            'status'          => 'pending',
            'submitter_email' => $email !== '' ? $email : null,
        ]);
        foreach ($fieldInput as $fid => $vals) {
            Repo::setFieldValues($newId, (int) $fid, $vals);
        }
        Hooks::doAction('listing_submitted', $newId);
        Repo::logSubmission(ip_hash());
        flash_set('success', 'Thanks — your listing was submitted for review.');
        redirect(url('/submit'));
    }

    view('submit', [
        'categories' => Repo::categories(),
        'fields'     => array_values(array_filter(Repo::fields(), static fn(array $f): bool => !empty($f['public_submit']))),
    ]);
    exit;
}

// /{slug} — editable static pages (privacy, terms, …). Checked after every
// built-in route so a page can never shadow /search, /submit, /admin etc.
if ($method === 'GET' && preg_match('#^/([a-z0-9-]+)$#', $path, $m)) {
    $page = Repo::pageBySlug($m[1]);
    if ($page) {
        view('page', ['page' => $page]);
        exit;
    }
}

// ============================================================ AUTH ==========

if ($path === '/login') {
    if ($method === 'POST') {
        verify_csrf();
        if (Auth::attempt((string) ($_POST['password'] ?? ''))) {
            redirect(url('/admin'));
        }
        flash_set('error', 'Wrong password.');
        redirect(url('/login'));
    }
    view('login', ['generated' => config('password', '') === '']);
    exit;
}

if ($path === '/logout') {
    Auth::logout();
    redirect(url('/'));
}

// ============================================================ ADMIN =========

if (!str_starts_with($path, '/admin')) {
    return;                                  // fall through to the 404 in index.php
}

Auth::requireLogin();

/*
 * Read-only demo: refuse every admin write before any route can act.
 *
 * Placed here rather than in each handler so a route added later is covered by
 * default — the failure mode of the alternative is a new screen that silently
 * saves on the public demo.
 */
if (is_demo() && $method === 'POST') {
    flash_set('error', t('This is a read-only demo — changes are not saved.'));
    redirect(url($path));
}

if ($path === '/admin' && $method === 'GET') {
    view('admin/dashboard', [
        'counts'  => Repo::counts(),
        'pending' => Repo::adminListings('pending', '', 20),
    ]);
    exit;
}

if ($path === '/admin/listings' && $method === 'GET') {
    view('admin/listings', [
        'status'   => (string) ($_GET['status'] ?? ''),
        'q'        => trim((string) ($_GET['q'] ?? '')),
        'listings' => Repo::adminListings((string) ($_GET['status'] ?? ''), trim((string) ($_GET['q'] ?? ''))),
    ]);
    exit;
}

if ($path === '/admin/listing' && $method === 'GET') {
    $id = (int) ($_GET['id'] ?? 0);
    view('admin/listing-form', [
        'listing'     => $id ? Repo::listing($id) : null,
        'categories'  => Repo::categories(),
        'fields'      => Repo::fields(),
        'fieldValues' => $id ? Repo::fieldValues($id) : [],
    ]);
    exit;
}

if ($path === '/admin/listing/save' && $method === 'POST') {
    verify_csrf();
    $id    = (int) ($_POST['id'] ?? 0);
    $name  = trim((string) ($_POST['name'] ?? ''));
    $urlIn = trim((string) ($_POST['url'] ?? ''));

    if ($name === '' || !valid_url($urlIn)) {
        flash_set('error', 'A name and a valid http(s) URL are required.');
        redirect(url('/admin/listing' . ($id ? '?id=' . $id : '')));
    }

    $rating = trim((string) ($_POST['rating_score'] ?? ''));
    if ($rating !== '' && (!is_numeric($rating) || (float) $rating < 0 || (float) $rating > 5)) {
        flash_set('error', 'Rating must be a number between 0 and 5.');
        redirect(url('/admin/listing' . ($id ? '?id=' . $id : '')));
    }

    $data = [
        'category_id'  => (int) ($_POST['category_id'] ?? 0),
        'name'         => $name,
        'url'          => $urlIn,
        'description'  => trim((string) ($_POST['description'] ?? '')) ?: null,
        'rating_score' => $rating !== '' ? number_format((float) $rating, 1, '.', '') : null,
        'rating_count' => (int) ($_POST['rating_count'] ?? 0),
        'featured'     => isset($_POST['featured']) ? 1 : 0,
        'status'       => in_array($_POST['status'] ?? '', ['pending', 'published', 'rejected'], true)
                            ? (string) $_POST['status'] : 'pending',
    ];

    if ($id) {
        $existing = Repo::listing($id);
        if (!$existing) {
            http_response_code(404);
            view('errors/404');
            exit;
        }
        $wanted = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
        $data['slug'] = unique_slug($wanted, fn(string $s): bool => Repo::slugExists($s, $id));
        Repo::updateListing($id, $data);
        if ($existing['url'] !== $urlIn) {
            Favicon::delete($id, C00D_PUBLIC);
            Repo::setFavicon($id, null);
        }
    } else {
        $data['slug'] = unique_slug(slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name),
            fn(string $s): bool => Repo::slugExists($s));
        $id = Repo::addListing($data);
    }

    $fav = (array) config('favicons', []);
    if (!empty($fav['enabled'])) {
        $current = Repo::listing($id);
        if ($current && empty($current['favicon'])) {
            $stored = Favicon::fetchFor($id, $urlIn, C00D_PUBLIC, (int) ($fav['timeout'] ?? 8));
            if ($stored !== null) {
                Repo::setFavicon($id, $stored);
            }
        }
    }

    // custom field values
    foreach (Repo::fields() as $f) {
        $raw = $_POST['field_' . (int) $f['id']] ?? null;
        [$vals, $err] = Fields::normalise($f, $raw);
        if ($err !== null) {
            flash_set('error', $err);
            redirect(url('/admin/listing?id=' . $id));
        }
        Repo::setFieldValues($id, (int) $f['id'], $vals);
    }

    Hooks::doAction('listing_saved', $id, $data);
    flash_set('success', 'Listing saved.');
    redirect(url('/admin/listings'));
}

if ($path === '/admin/listing/status' && $method === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    if ($id && in_array($status, ['pending', 'published', 'rejected'], true)) {
        Repo::setStatus($id, $status);
        Hooks::doAction('listing_status_changed', $id, $status);
        flash_set('success', 'Status updated.');
    }
    redirect(url($_POST['return'] ?? '/admin'));
}

if ($path === '/admin/listing/delete' && $method === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id) {
        Favicon::delete($id, C00D_PUBLIC);
        Repo::deleteListing($id);
        flash_set('success', 'Listing deleted.');
    }
    redirect(url('/admin/listings'));
}

if ($path === '/admin/listing/refetch-icon' && $method === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $listing = $id ? Repo::listing($id) : null;
    if ($listing) {
        Favicon::delete($id, C00D_PUBLIC);
        $stored = Favicon::fetchFor($id, (string) $listing['url'], C00D_PUBLIC, (int) (config('favicons')['timeout'] ?? 8));
        Repo::setFavicon($id, $stored);
        flash_set($stored ? 'success' : 'error', $stored ? 'Icon updated.' : 'Could not fetch an icon for that site.');
    }
    redirect(url('/admin/listings'));
}

if ($path === '/admin/import/template' && $method === 'GET') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="listings-template.csv"');
    echo Importer::templateCsv();
    exit;
}

if ($path === '/admin/import') {
    $result = null;
    $wasDryRun = false;
    $pasted = '';
    if ($method === 'POST') {
        verify_csrf();
        $csv = '';
        if (!empty($_FILES['csvfile']['tmp_name']) && is_uploaded_file($_FILES['csvfile']['tmp_name'])) {
            if ((int) $_FILES['csvfile']['size'] > 5 * 1024 * 1024) {
                flash_set('error', 'That file is larger than 5 MB — split it up.');
                redirect(url('/admin/import'));
            }
            $csv = (string) file_get_contents($_FILES['csvfile']['tmp_name']);
        } else {
            $csv = (string) ($_POST['csvtext'] ?? '');
            $pasted = $csv;
        }

        if (trim($csv) === '') {
            flash_set('error', 'Choose a file or paste some CSV first.');
            redirect(url('/admin/import'));
        }

        $wasDryRun = isset($_POST['dry_run']);
        $status = ($_POST['default_status'] ?? 'published') === 'pending' ? 'pending' : 'published';
        set_time_limit(0);
        $result = Importer::run($csv, $wasDryRun, $status);

        if (!$wasDryRun && !empty($_POST['fetch_icons']) && !empty(config('favicons')['enabled'])) {
            foreach ($result['ids'] as $lid) {
                $l = Repo::listing((int) $lid);
                if ($l && empty($l['favicon'])) {
                    $stored = Favicon::fetchFor((int) $lid, (string) $l['url'], C00D_PUBLIC, (int) (config('favicons')['timeout'] ?? 8));
                    if ($stored !== null) {
                        Repo::setFavicon((int) $lid, $stored);
                    }
                }
            }
        }
    }
    view('admin/import', ['result' => $result, 'wasDryRun' => $wasDryRun, 'pasted' => $pasted]);
    exit;
}

if ($path === '/admin/pages' && $method === 'GET') {
    $id = (int) ($_GET['edit'] ?? 0);
    view('admin/pages', [
        'pages'   => Repo::pages(),
        'editing' => $id ? Repo::page($id) : null,
    ]);
    exit;
}

if ($path === '/admin/pages/save' && $method === 'POST') {
    verify_csrf();
    $id    = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    if ($title === '') {
        flash_set('error', 'A title is required.');
        redirect(url('/admin/pages' . ($id ? '?edit=' . $id : '')));
    }
    // Slugs must not collide with the app's own routes.
    $reserved = ['c', 'l', 'search', 'submit', 'visit', 'admin', 'login', 'logout', 'assets', 'favicons'];
    $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $title);
    if (in_array($slug, $reserved, true)) {
        flash_set('error', 'That address is reserved by the site — pick another.');
        redirect(url('/admin/pages' . ($id ? '?edit=' . $id : '')));
    }
    $slug = unique_slug($slug, fn(string $x): bool => Repo::pageSlugExists($x, $id));
    Repo::savePage($id, [
        'slug'           => $slug,
        'title'          => $title,
        'body'           => (string) ($_POST['body'] ?? ''),
        'show_in_footer' => isset($_POST['show_in_footer']) ? 1 : 0,
        'sort_order'     => (int) ($_POST['sort_order'] ?? 0),
    ]);
    flash_set('success', 'Page saved.');
    redirect(url('/admin/pages'));
}

if ($path === '/admin/pages/delete' && $method === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id) {
        Repo::deletePage($id);
        flash_set('success', 'Page deleted.');
    }
    redirect(url('/admin/pages'));
}

if ($path === '/admin/fields' && $method === 'GET') {
    $fields = Repo::fields();
    $usage = [];
    foreach ($fields as $f) {
        $usage[(int) $f['id']] = count(Repo::fieldTerms((int) $f['id'])) > 0
            ? array_sum(array_column(Repo::fieldTerms((int) $f['id']), 'count'))
            : 0;
    }
    view('admin/fields', ['fields' => $fields, 'usage' => $usage]);
    exit;
}

if ($path === '/admin/fields/save' && $method === 'POST') {
    verify_csrf();
    $id    = (int) ($_POST['id'] ?? 0);
    $label = trim((string) ($_POST['label'] ?? ''));
    $type  = (string) ($_POST['type'] ?? 'text');

    if ($label === '' || !isset(Fields::TYPES[$type])) {
        flash_set('error', 'A label and a valid type are required.');
        redirect(url('/admin/fields'));
    }
    $key = slugify(trim((string) ($_POST['fkey'] ?? '')) ?: $label);
    $key = unique_slug($key, fn(string $s): bool => Repo::fieldKeyExists($s, $id));

    $options = trim((string) ($_POST['options'] ?? ''));
    if (Fields::isTermType($type) && $options === '') {
        flash_set('error', 'Choice fields need at least one option, one per line.');
        redirect(url('/admin/fields' . ($id ? '?edit=' . $id : '')));
    }

    $data = [
        'fkey'           => $key,
        'label'          => $label,
        'type'           => $type,
        'options'        => Fields::isTermType($type) ? $options : '',
        'help'           => trim((string) ($_POST['help'] ?? '')),
        'required'       => isset($_POST['required']) ? 1 : 0,
        'show_in_list'   => isset($_POST['show_in_list']) ? 1 : 0,
        'show_on_detail' => isset($_POST['show_on_detail']) ? 1 : 0,
        'filterable'     => isset($_POST['filterable']) && Fields::isTermType($type) ? 1 : 0,
        'public_submit'  => isset($_POST['public_submit']) ? 1 : 0,
        'sort_order'     => (int) ($_POST['sort_order'] ?? 0),
    ];
    if ($id) {
        Repo::updateField($id, $data);
    } else {
        Repo::addField($data);
    }
    flash_set('success', 'Field saved.');
    redirect(url('/admin/fields'));
}

if ($path === '/admin/fields/delete' && $method === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id) {
        Repo::deleteField($id);
        flash_set('success', 'Field deleted.');
    }
    redirect(url('/admin/fields'));
}

if ($path === '/admin/settings' && $method === 'GET') {
    view('admin/settings', ['values' => Settings::all()]);
    exit;
}

if ($path === '/admin/settings/save' && $method === 'POST') {
    verify_csrf();
    foreach (Settings::DEFS as $key => $def) {
        $value = match ($def['type']) {
            'bool'  => isset($_POST[$key]) ? '1' : '0',
            'int'   => (string) max(1, (int) ($_POST[$key] ?? 0)),
            'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) ($_POST[$key] ?? '')) ? (string) $_POST[$key] : '#ffe454',
            'choice' => array_key_exists((string) ($_POST[$key] ?? ''), $def['options'] ?? [])
                            ? (string) $_POST[$key] : (string) array_key_first($def['options'] ?? ['' => '']),
            default => trim((string) ($_POST[$key] ?? '')),
        };
        Settings::set($key, $value);
    }
    flash_set('success', 'Settings saved.');
    redirect(url('/admin/settings'));
}

/*
 * Generate a category icon from a description.
 *
 * Returns JSON so the button can fill the field in place. Whatever the model
 * produces is sanitised before it is sent back, so the browser never receives
 * markup this app would refuse to store.
 */
if ($path === '/admin/categories/generate-icon' && $method === 'POST') {
    verify_csrf();
    header('Content-Type: application/json; charset=utf-8');

    [$svg, $err] = IconAi::generate((string) ($_POST['subject'] ?? ''));

    if ($svg === null) {
        http_response_code(422);
        echo json_encode(['error' => $err]);
        exit;
    }

    echo json_encode(['svg' => $svg]);
    exit;
}

if ($path === '/admin/categories' && $method === 'GET') {
    view('admin/categories', ['categories' => Repo::categories()]);
    exit;
}

if ($path === '/admin/categories/save' && $method === 'POST') {
    verify_csrf();
    $id   = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash_set('error', 'A category name is required.');
        redirect(url('/admin/categories'));
    }
    $icon = Svg::sanitize((string) ($_POST['icon'] ?? ''));   // allowlist filter; anything unsafe becomes ''
    if ($icon !== '' && !preg_match('#^\s*<svg[\s>]#i', $icon)) {
        flash_set('error', 'The icon must be an inline <svg> element.');
        redirect(url('/admin/categories'));
    }
    $desc = trim((string) ($_POST['description'] ?? '')) ?: null;
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $slug = unique_slug(slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name),
        fn(string $s): bool => Repo::categorySlugExists($s, $id));

    if ($id) {
        Repo::updateCategory($id, $name, $slug, $desc, $icon ?: null, $sort);
    } else {
        Repo::addCategory($name, $slug, $desc, $icon ?: null, $sort);
    }
    flash_set('success', 'Category saved.');
    redirect(url('/admin/categories'));
}

if ($path === '/admin/categories/delete' && $method === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id) {
        Repo::deleteCategory($id);
        flash_set('success', 'Category deleted — its listings are now uncategorized.');
    }
    redirect(url('/admin/categories'));
}
