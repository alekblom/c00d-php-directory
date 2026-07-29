<?php
// SPDX-License-Identifier: MIT
// Seed an About page. 004 created the table and promised "privacy, terms,
// about…" but only seeded the first two, so every install shipped without one.

declare(strict_types=1);

return function (string $driver): array {
    // Placeholders are replaced at render time from Settings:
    // {company_name}, {company_address}, {contact_email}, {site_name}, {site_url}
    $about = <<<'HTML'
<p>{site_name} is a curated directory. Every entry is here because someone
thought it was worth finding, not because it paid to be.</p>

<h2>How listings get here</h2>
<p>Some are added by us. The rest arrive through the submission form and are
reviewed by hand before they appear — which is slower than accepting everything,
and the reason the list stays worth reading.</p>

<h2>How it is ranked</h2>
<p>Ratings are ours, and they are opinions rather than measurements. Sorting by
popularity uses how often people follow a link from here. We count the total
only, never who clicked.</p>

<h2>Suggesting a change</h2>
<p>If something is listed wrongly, out of date, or should not be here at all,
tell us at <a href="mailto:{contact_email}">{contact_email}</a> and we will fix
it. That includes asking to be removed.</p>

<h2>Who runs it</h2>
<p>{site_name} is operated by {company_name}, {company_address}.</p>
HTML;

    $now = gmdate('Y-m-d H:i:s');
    $esc = static fn(string $v): string => "'" . str_replace("'", "''", $v) . "'";

    // sort_order 0 puts About ahead of privacy (1) and terms (2), which is the
    // order these normally read in a footer.
    return [
        'INSERT INTO pages (slug, title, body, show_in_footer, sort_order, updated_at) VALUES '
            . '(' . $esc('about') . ', ' . $esc('About') . ', ' . $esc($about) . ', 1, 0, ' . $esc($now) . ')',
    ];
};
