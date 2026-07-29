<?php
// SPDX-License-Identifier: MIT
// Editable static pages (privacy, terms, about…), seeded with placeholders.

declare(strict_types=1);

return function (string $driver): array {
    $mysql = $driver === 'mysql';

    $pk  = $mysql ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $str = $mysql ? 'VARCHAR(191)' : 'TEXT';
    $ts  = $mysql ? 'DATETIME' : 'TEXT';
    $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    // Placeholders below are replaced at render time from Settings:
    // {company_name}, {company_address}, {contact_email}, {site_name}, {site_url}
    $privacy = <<<'HTML'
<p><em>This is a starting point, not legal advice. Read it through and adjust it
to what your directory actually does before you publish.</em></p>

<h2>Who we are</h2>
<p>This directory is operated by {company_name}, {company_address}. If you have
any question about this policy, write to <a href="mailto:{contact_email}">{contact_email}</a>.</p>

<h2>What we collect</h2>
<p>When you submit a listing we store the details you enter, and your email
address if you provide one, so we can contact you about that listing. We keep a
salted, one-way hash of your IP address for a short period to rate-limit
submissions. We do not store raw IP addresses.</p>

<h2>Cookies</h2>
<p>We set a session cookie only when an administrator signs in. If you choose a
light or dark theme, that preference is stored in your browser and never sent
to us.</p>

<h2>Outbound links</h2>
<p>Visiting a listed site goes through a counter on {site_name} so we know how
many people followed the link. We record the total count only, not who clicked.
Once you arrive at the other site, their privacy policy applies.</p>

<h2>Sharing</h2>
<p>We do not sell your data or share it with advertisers. We share it only when
the law requires it, or with the suppliers who host this site.</p>

<h2>Your rights</h2>
<p>You may ask for a copy of the data we hold about you, ask us to correct it,
or ask us to delete it. Write to <a href="mailto:{contact_email}">{contact_email}</a>
and we will respond within a month.</p>

<h2>Changes</h2>
<p>If this policy changes we will update this page and the date below.</p>
HTML;

    $terms = <<<'HTML'
<p><em>This is a starting point, not legal advice. Read it through and adjust it
to what your directory actually does before you publish.</em></p>

<h2>Agreement</h2>
<p>By using {site_name} you agree to these terms. The site is operated by
{company_name}, {company_address}.</p>

<h2>What the directory is</h2>
<p>{site_name} lists third-party websites. We do not own, run or endorse them.
Listings are provided for information only; check anything important yourself
before relying on it.</p>

<h2>Submitting a listing</h2>
<p>You may submit a site for review. By submitting you confirm you have the
right to share the details you provide. We may edit, reject or remove any
submission for any reason, and we do not guarantee that a submission will be
published or stay published.</p>

<h2>Acceptable use</h2>
<p>Do not use this site to submit unlawful, misleading or infringing content, to
send automated bulk submissions, or to attempt to disrupt the service.</p>

<h2>Availability</h2>
<p>We aim to keep the site available but do not promise uninterrupted service,
and we may change or discontinue any part of it.</p>

<h2>Liability</h2>
<p>To the extent permitted by law, {company_name} is not liable for any loss
arising from your use of this site or of any site listed on it.</p>

<h2>Contact</h2>
<p>Questions about these terms: <a href="mailto:{contact_email}">{contact_email}</a>.</p>
HTML;

    $now = gmdate('Y-m-d H:i:s');
    $esc = static fn(string $v): string => "'" . str_replace("'", "''", $v) . "'";

    return [
        "CREATE TABLE pages (
            id $pk,
            slug $str NOT NULL UNIQUE,
            title $str NOT NULL,
            body TEXT NULL,
            show_in_footer INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            updated_at $ts NULL
        )$engine",

        'INSERT INTO pages (slug, title, body, show_in_footer, sort_order, updated_at) VALUES '
            . '(' . $esc('privacy') . ', ' . $esc('Privacy') . ', ' . $esc($privacy) . ", 1, 1, " . $esc($now) . ')',
        'INSERT INTO pages (slug, title, body, show_in_footer, sort_order, updated_at) VALUES '
            . '(' . $esc('terms') . ', ' . $esc('Terms') . ', ' . $esc($terms) . ", 1, 2, " . $esc($now) . ')',
    ];
};
