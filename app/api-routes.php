<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * JSON API routes, mounted at /api/v1.
 *
 * Included from routes.php before any HTML route, and returns immediately for
 * anything that is not an API request — so the site behaves identically when
 * the API is switched off.
 *
 * @var string $path
 * @var string $method
 * @var array<string,mixed> $dir
 */

$apiPrefix = '/api/' . Api::VERSION;

if ($path !== '/api' && $path !== $apiPrefix && !str_starts_with($path, $apiPrefix . '/')) {
    return;
}

if (!Settings::bool('api_enabled')) {
    Api::error('api_disabled', 'The API is not enabled on this site.', 404);
}

// Preflight — answer before anything else, with no body.
if ($method === 'OPTIONS') {
    http_response_code(204);
    Api::cors();
    exit;
}

// An unversioned /api points at the current version rather than 404ing.
if ($path === '/api') {
    Api::send(['data' => ['versions' => [Api::VERSION => Api::url($apiPrefix)]]]);
}

$route = substr($path, strlen($apiPrefix));
$route = $route === '' ? '/' : $route;

if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    Api::error('method_not_allowed', 'That method is not supported.', 405);
}

$isRead = $method === 'GET' || $method === 'HEAD';

// ------------------------------------------------------------- discovery ---

if ($route === '/' && $isRead) {
    Api::send(['data' => [
        'name'      => (string) Settings::get('site_name'),
        'version'   => Api::VERSION,
        'endpoints' => [
            'categories' => Api::url($apiPrefix . '/categories'),
            'listings'   => Api::url($apiPrefix . '/listings'),
            'search'     => Api::url($apiPrefix . '/search{?q}'),
            'fields'     => Api::url($apiPrefix . '/fields'),
            'pages'      => Api::url($apiPrefix . '/pages'),
        ],
        'sorts'     => array_keys(Repo::SORTS),
        'submissions_open' => Settings::bool('allow_submissions'),
    ]]);
}

// ------------------------------------------------------------ categories ---

if ($route === '/categories' && $isRead) {
    $rows = array_map([Api::class, 'category'], Repo::categories());
    Api::send(['data' => $rows, 'meta' => ['total' => count($rows)]]);
}

if (preg_match('#^/categories/([a-z0-9-]+)$#', $route, $m) && $isRead) {
    $category = Repo::categoryBySlug($m[1]);
    if (!$category) {
        Api::error('not_found', 'No such category.', 404);
    }

    $page    = Api::page();
    $perPage = Api::perPage();
    $sort    = Api::sort();
    $total   = Repo::countInCategory((int) $category['id']);
    $rows    = Repo::listingsFiltered((int) $category['id'], [], $perPage, ($page - 1) * $perPage, $sort);

    Api::send([
        'data' => Api::category($category) + [
            'listings' => array_map(static fn(array $r): array => Api::listing($r), $rows),
        ],
        'meta' => Api::meta($total, $page, $perPage) + ['sort' => $sort],
    ]);
}

// -------------------------------------------------------------- listings ---

if ($route === '/listings' && $isRead) {
    $page     = Api::page();
    $perPage  = Api::perPage();
    $sort     = Api::sort();
    $categoryId = null;

    $catSlug = trim((string) ($_GET['category'] ?? ''));
    if ($catSlug !== '') {
        $category = Repo::categoryBySlug($catSlug);
        if (!$category) {
            Api::error('not_found', 'No such category.', 404);
        }
        $categoryId = (int) $category['id'];
    }

    // Filter by any field the admin marked filterable, using the same keys the
    // HTML pages use, so a headless client can mirror the site's filters.
    $filters = [];
    foreach (Repo::fields() as $field) {
        if (empty($field['filterable'])) {
            continue;
        }
        $key = (string) $field['key'];
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $filters[(int) $field['id']] = (string) $_GET[$key];
        }
    }

    $total = Repo::countFiltered($categoryId, $filters);
    $rows  = Repo::listingsFiltered($categoryId, $filters, $perPage, ($page - 1) * $perPage, $sort);

    Api::send([
        'data' => array_map(static fn(array $r): array => Api::listing($r), $rows),
        'meta' => Api::meta($total, $page, $perPage) + ['sort' => $sort, 'filters' => (object) $filters],
    ]);
}

if (preg_match('#^/listings/([a-z0-9-]+)$#', $route, $m) && $isRead) {
    $listing = Repo::listingBySlug($m[1]);
    if (!$listing || ($listing['status'] ?? '') !== 'published') {
        Api::error('not_found', 'No such listing.', 404);
    }

    $listing = Hooks::applyFilters('listing_data', $listing);

    Api::send(['data' => Api::listing(
        $listing,
        Api::fieldValues((int) $listing['id'], Repo::fields()),
        true
    )]);
}

// Counted outbound click, for front ends that cannot follow /visit/{id}
// themselves (a native app, or a fetch that must not follow redirects).
if (preg_match('#^/listings/([a-z0-9-]+)/visit$#', $route, $m) && $method === 'POST') {
    $listing = Repo::listingBySlug($m[1]);
    if (!$listing || ($listing['status'] ?? '') !== 'published' || !valid_url((string) $listing['url'])) {
        Api::error('not_found', 'No such listing.', 404);
    }

    Repo::registerClick((int) $listing['id']);
    Hooks::doAction('listing_visited', (int) $listing['id']);

    Api::send(['data' => ['url' => (string) $listing['url']]]);
}

// ---------------------------------------------------------------- search ---

if ($route === '/search' && $isRead) {
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q === '') {
        Api::send(['data' => [], 'meta' => Api::meta(0, 1, Api::perPage()) + ['query' => '']]);
    }

    $page    = Api::page();
    $perPage = Api::perPage();
    $sort    = Api::sort();
    $total   = Repo::countSearch($q);
    $rows    = Repo::search($q, $perPage, ($page - 1) * $perPage, $sort);

    Api::send([
        'data' => array_map(static fn(array $r): array => Api::listing($r), $rows),
        'meta' => Api::meta($total, $page, $perPage) + ['query' => $q, 'sort' => $sort],
    ]);
}

// ---------------------------------------------------------------- fields ---

// Public field definitions, so a client can build filter controls and a
// submission form without hard-coding this site's setup.
if ($route === '/fields' && $isRead) {
    $out = [];
    foreach (Repo::fields() as $field) {
        $out[] = [
            'key'        => (string) $field['key'],
            'label'      => (string) $field['label'],
            'type'       => (string) $field['type'],
            'required'   => (bool) ($field['required'] ?? false),
            'filterable' => (bool) ($field['filterable'] ?? false),
            'submittable'=> (bool) ($field['public_submit'] ?? false),
            'options'    => array_values(Repo::fieldTerms((int) $field['id'])),
        ];
    }
    Api::send(['data' => $out, 'meta' => ['total' => count($out)]]);
}

// ----------------------------------------------------------------- pages ---

// The editable pages — privacy, terms, about. A static or headless front end
// needs these to build its own footer; without them it can only link back to
// the PHP site, which defeats the point of running headless.

if ($route === '/pages' && $isRead) {
    $rows = array_map(static fn(array $p): array => [
        'slug'      => (string) $p['slug'],
        'title'     => (string) $p['title'],
        'in_footer' => (bool) ($p['show_in_footer'] ?? false),
        'order'     => (int) ($p['sort_order'] ?? 0),
    ], Repo::pages());

    Api::send(['data' => $rows, 'meta' => ['total' => count($rows)]]);
}

if (preg_match('#^/pages/([a-z0-9-]+)$#', $route, $m) && $isRead) {
    $page = Repo::pageBySlug($m[1]);
    if (!$page) {
        Api::error('not_found', 'No such page.', 404);
    }

    Api::send(['data' => [
        'slug'       => (string) $page['slug'],
        'title'      => (string) $page['title'],
        // Substituted here, exactly as the HTML pages do it. Returning the raw
        // {company_name} placeholders would push that job onto every client,
        // and a static build has no access to Settings to do it with.
        'body'       => page_placeholders((string) ($page['body'] ?? '')),
        'in_footer'  => (bool) ($page['show_in_footer'] ?? false),
        'order'      => (int) ($page['sort_order'] ?? 0),
        'updated_at' => $page['updated_at'] ?? null,
    ]]);
}

// ----------------------------------------------------------- submissions ---

if ($route === '/listings' && $method === 'POST') {
    if (!Settings::bool('allow_submissions')) {
        Api::error('submissions_closed', 'This directory is not accepting submissions.', 403);
    }

    // Same per-IP cap as the HTML form. There is no honeypot or fill-time check
    // here — both are browser-form devices and meaningless to an API client —
    // so the rate limit is the only guard, and submissions still arrive
    // unpublished for review.
    if (Repo::tooManySubmissions(ip_hash(), (int) ($dir['max_submit_per_hour'] ?? 5))) {
        Api::error('rate_limited', 'Too many submissions from your connection. Please try later.', 429);
    }

    $body  = Api::body();
    $name  = trim((string) ($body['name'] ?? ''));
    $urlIn = trim((string) ($body['url'] ?? ''));
    $desc  = trim((string) ($body['description'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));

    $errors = [];

    if ($name === '') {
        $errors['name'] = 'A name is required.';
    }
    if (!valid_url($urlIn)) {
        $errors['url'] = 'Enter a full URL starting with http:// or https://';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That email address does not look valid.';
    }
    if (mb_strlen($desc) > (int) ($dir['max_description'] ?? 2000)) {
        $errors['description'] = 'That description is too long.';
    }

    $categoryId = null;
    $catSlug = trim((string) ($body['category'] ?? ''));
    if ($catSlug !== '') {
        $category = Repo::categoryBySlug($catSlug);
        if (!$category) {
            $errors['category'] = 'No such category.';
        } else {
            $categoryId = (int) $category['id'];
        }
    }

    // Only fields the admin opened to submitters are accepted; anything else
    // in the body is ignored rather than trusted.
    $fieldInput = [];
    foreach (Repo::fields() as $field) {
        if (empty($field['public_submit'])) {
            continue;
        }
        $key = (string) $field['key'];
        [$vals, $err] = Fields::normalise($field, $body['fields'][$key] ?? null);
        if ($err !== null) {
            $errors['fields.' . $key] = $err;
        } else {
            $fieldInput[(int) $field['id']] = $vals;
        }
    }

    if ($errors) {
        Api::error('validation_failed', 'Some fields need attention.', 422, ['fields' => $errors]);
    }

    $slug  = unique_slug(slugify($name), static fn(string $s): bool => Repo::slugExists($s));
    $newId = Repo::addListing([
        'category_id'     => $categoryId,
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

    Api::send([
        'data' => [
            'id'      => $newId,
            'slug'    => $slug,
            'status'  => 'pending',
            'message' => 'Thanks — your listing was submitted for review.',
        ],
    ], 201);
}

// Inside /api but matching nothing above.
Api::error('not_found', 'No such endpoint.', 404);
