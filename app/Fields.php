<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Custom fields / taxonomies.
 *
 * 'select' and 'multiselect' act as taxonomies — a shared set of terms that
 * groups listings and can be filtered on. The rest are per-listing values.
 */
final class Fields
{
    public const TYPES = [
        'text'        => 'Text',
        'textarea'    => 'Long text',
        'number'      => 'Number',
        'url'         => 'URL',
        'email'       => 'Email',
        'date'        => 'Date',
        'bool'        => 'Yes / no',
        'select'      => 'Choice (taxonomy)',
        'multiselect' => 'Multiple choice (taxonomy)',
    ];

    /** Types whose values come from a fixed option list. */
    public const TERM_TYPES = ['select', 'multiselect'];

    public static function isTermType(string $type): bool
    {
        return in_array($type, self::TERM_TYPES, true);
    }

    /** @return list<string> the option list for a select/multiselect field */
    public static function options(array $field): array
    {
        $raw = (string) ($field['options'] ?? '');
        if (trim($raw) === '') {
            return [];
        }
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                $out[] = $line;
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Validate + normalise a submitted value for a field.
     *
     * @return array{0:list<string>,1:?string} [values, error]
     */
    public static function normalise(array $field, mixed $raw): array
    {
        $type = (string) $field['type'];
        $label = (string) $field['label'];

        if ($type === 'multiselect') {
            $chosen = is_array($raw) ? array_map('strval', $raw) : [];
            $allowed = self::options($field);
            $chosen = array_values(array_intersect($chosen, $allowed));
            if (!empty($field['required']) && !$chosen) {
                return [[], "$label is required."];
            }
            return [$chosen, null];
        }

        $value = is_array($raw) ? '' : trim((string) $raw);

        if ($type === 'bool') {
            return [[$value !== '' ? '1' : '0'], null];
        }

        if ($value === '') {
            if (!empty($field['required'])) {
                return [[], "$label is required."];
            }
            return [[], null];
        }

        $error = match ($type) {
            'number' => is_numeric($value) ? null : "$label must be a number.",
            'url'    => valid_url($value) ? null : "$label must be a full http(s) URL.",
            'email'  => filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? null : "$label must be a valid email address.",
            'date'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? null : "$label must be a date (YYYY-MM-DD).",
            'select' => in_array($value, self::options($field), true) ? null : "$label has an invalid choice.",
            default  => mb_strlen($value) > 2000 ? "$label is too long." : null,
        };

        return $error === null ? [[$value], null] : [[], $error];
    }

    /** Human-readable rendering of stored values (already escaped). */
    public static function display(array $field, array $values): string
    {
        $type = (string) $field['type'];
        if (!$values) {
            return '';
        }

        if ($type === 'bool') {
            return ($values[0] ?? '0') === '1' ? 'Yes' : 'No';
        }
        if ($type === 'url') {
            $u = (string) $values[0];
            return '<a href="' . e($u) . '" target="_blank" rel="nofollow noopener">' . e(host_of($u)) . '</a>';
        }
        if ($type === 'email') {
            return '<a href="mailto:' . e((string) $values[0]) . '">' . e((string) $values[0]) . '</a>';
        }
        if ($type === 'date') {
            $ts = strtotime((string) $values[0]);
            return $ts ? e(date('j M Y', $ts)) : e((string) $values[0]);
        }
        if (self::isTermType($type)) {
            $out = [];
            foreach ($values as $v) {
                $out[] = '<span class="term">' . e((string) $v) . '</span>';
            }
            return implode(' ', $out);
        }
        if ($type === 'textarea') {
            return nl2br(e((string) $values[0]));
        }
        return e((string) $values[0]);
    }

    /** Short form used inside listing rows. */
    public static function chip(array $field, array $values): string
    {
        if (!$values) {
            return '';
        }
        $type = (string) $field['type'];
        if ($type === 'bool') {
            return $values[0] === '1' ? e((string) $field['label']) : '';
        }
        $text = self::isTermType($type) ? implode(', ', $values) : (string) $values[0];
        $text = trim($text);
        return $text === '' ? '' : e(mb_substr($text, 0, 24));
    }
}
