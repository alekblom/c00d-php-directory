<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Bulk CSV import for seeding a directory.
 *
 * Required column: url. Optional: name, description, category, rating_score,
 * rating_count, featured, status — plus one column per custom field, named
 * after the field key (multi-value fields separated by "|").
 *
 * Rows are matched on URL, so re-importing an updated file edits the existing
 * listings instead of duplicating them. Every row is validated independently:
 * a bad row is reported with its line number and skipped, and the rest import.
 */
final class Importer
{
    public const CORE_COLUMNS = [
        'url', 'name', 'description', 'category', 'rating_score',
        'rating_count', 'featured', 'status',
    ];

    /**
     * @return array{imported:int, updated:int, skipped:int, errors:list<string>, ids:list<int>}
     */
    public static function run(string $csv, bool $dryRun = false, string $defaultStatus = 'published'): array
    {
        $result = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => [], 'ids' => []];

        $rows = self::parse($csv);
        if (!$rows) {
            $result['errors'][] = 'The file appears to be empty.';
            return $result;
        }

        $header = array_map(
            static fn(string $h): string => strtolower(trim(str_replace("\xEF\xBB\xBF", '', $h))),
            array_shift($rows)
        );
        if (!in_array('url', $header, true)) {
            $result['errors'][] = 'Missing a "url" column — that is the only required one.';
            return $result;
        }

        // field key => definition, for the custom-field columns
        $fieldsByKey = [];
        foreach (Repo::fields() as $f) {
            $fieldsByKey[strtolower((string) $f['fkey'])] = $f;
        }
        $categories = [];
        foreach (Repo::categories() as $c) {
            $categories[mb_strtolower(trim((string) $c['name']))] = (int) $c['id'];
        }

        $line = 1;                                   // header was line 1
        foreach ($rows as $row) {
            $line++;
            if (count(array_filter($row, static fn($v): bool => trim((string) $v) !== '')) === 0) {
                continue;                            // blank line
            }

            $data = [];
            foreach ($header as $i => $col) {
                $data[$col] = trim((string) ($row[$i] ?? ''));
            }

            $url = $data['url'] ?? '';
            if (!valid_url($url)) {
                $result['errors'][] = "Line $line: \"$url\" is not a full http(s) URL.";
                $result['skipped']++;
                continue;
            }

            $name = $data['name'] ?? '';
            if ($name === '') {
                $name = host_of($url);               // sensible fallback
            }

            $status = strtolower($data['status'] ?? '');
            if (!in_array($status, ['published', 'pending', 'rejected'], true)) {
                $status = $defaultStatus;
            }

            $rating = $data['rating_score'] ?? '';
            if ($rating !== '' && (!is_numeric($rating) || (float) $rating < 0 || (float) $rating > 5)) {
                $result['errors'][] = "Line $line: rating \"$rating\" must be a number from 0 to 5.";
                $result['skipped']++;
                continue;
            }

            // category by name — created on the fly so a fresh install can seed
            // categories and listings from a single file
            $categoryId = null;
            $catName = trim($data['category'] ?? '');
            if ($catName !== '') {
                $key = mb_strtolower($catName);
                if (!isset($categories[$key])) {
                    if (!$dryRun) {
                        $categories[$key] = Repo::addCategory(
                            $catName,
                            unique_slug(slugify($catName), fn(string $s): bool => Repo::categorySlugExists($s)),
                            null, null, 0
                        );
                    } else {
                        $categories[$key] = 0;
                    }
                }
                $categoryId = $categories[$key] ?: null;
            }

            // validate custom-field columns before writing anything
            $fieldValues = [];
            $rowFieldError = null;
            foreach ($fieldsByKey as $key => $def) {
                if (!array_key_exists($key, $data)) {
                    continue;
                }
                $raw = $data[$key];
                if ($def['type'] === 'multiselect') {
                    $raw = $raw === '' ? [] : array_map('trim', explode('|', $raw));
                }
                [$vals, $err] = Fields::normalise($def, $raw);
                if ($err !== null) {
                    $rowFieldError = "Line $line: $err";
                    break;
                }
                $fieldValues[(int) $def['id']] = $vals;
            }
            if ($rowFieldError !== null) {
                $result['errors'][] = $rowFieldError;
                $result['skipped']++;
                continue;
            }

            $existing = self::findByUrl($url);
            $payload = [
                'category_id'  => $categoryId,
                'name'         => $name,
                'url'          => $url,
                'description'  => ($data['description'] ?? '') !== '' ? $data['description'] : null,
                'rating_score' => $rating !== '' ? number_format((float) $rating, 1, '.', '') : null,
                'rating_count' => (int) ($data['rating_count'] ?? 0),
                'featured'     => in_array(strtolower($data['featured'] ?? ''), ['1', 'yes', 'true'], true) ? 1 : 0,
                'status'       => $status,
            ];

            if ($dryRun) {
                $existing ? $result['updated']++ : $result['imported']++;
                continue;
            }

            if ($existing) {
                $payload['slug'] = (string) $existing['slug'];
                Repo::updateListing((int) $existing['id'], $payload);
                $id = (int) $existing['id'];
                $result['updated']++;
            } else {
                $payload['slug'] = unique_slug(slugify($name), fn(string $s): bool => Repo::slugExists($s));
                $id = Repo::addListing($payload);
                $result['imported']++;
            }

            foreach ($fieldValues as $fid => $vals) {
                Repo::setFieldValues($id, (int) $fid, $vals);
            }
            $result['ids'][] = $id;
        }

        return $result;
    }

    /** @return array<string,mixed>|null */
    private static function findByUrl(string $url): ?array
    {
        $q = Database::pdo()->prepare('SELECT id, slug FROM listings WHERE url = ?');
        $q->execute([$url]);
        return $q->fetch() ?: null;
    }

    /**
     * Parse CSV text into rows, accepting comma or semicolon delimiters
     * (spreadsheets in many locales export semicolons).
     *
     * @return list<list<string>>
     */
    public static function parse(string $csv): array
    {
        $csv = str_replace(["\r\n", "\r"], "\n", trim($csv));
        if ($csv === '') {
            return [];
        }
        $firstLine = strtok($csv, "\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return [];
        }
        fwrite($handle, $csv);
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = array_map(static fn($v): string => (string) $v, $row);
        }
        fclose($handle);
        return $rows;
    }

    /** A ready-to-fill template reflecting the fields this install actually has. */
    public static function templateCsv(): string
    {
        $cols = self::CORE_COLUMNS;
        foreach (Repo::fields() as $f) {
            $cols[] = (string) $f['fkey'];
        }
        $example = [
            'https://example.com', 'Example Tool', 'What this site is for.',
            'Developer Tools', '4.5', '120', 'no', 'published',
        ];
        foreach (Repo::fields() as $f) {
            $opts = Fields::options($f);
            $example[] = match ((string) $f['type']) {
                'multiselect' => implode('|', array_slice($opts, 0, 2)),
                'select'      => $opts[0] ?? '',
                'bool'        => '1',
                'number'      => '2020',
                'url'         => 'https://example.com/docs',
                'email'       => 'hello@example.com',
                'date'        => '2024-01-31',
                default       => '',
            };
        }
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $cols, ',', '"', '\\');
        fputcsv($out, $example, ',', '"', '\\');
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);
        return $csv;
    }
}
