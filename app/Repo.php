<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * All queries live here. Every statement is portable between SQLite and MySQL:
 * no driver-specific date functions, no FULLTEXT/FTS5, LIKE input escaped.
 */
final class Repo
{
    // ------------------------------------------------------------ categories --

    /** @return list<array<string,mixed>> categories with their published counts */
    public static function categories(bool $onlyNonEmpty = false): array
    {
        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM listings l
                         WHERE l.category_id = c.id AND l.status = 'published') AS listing_count
                FROM categories c
                ORDER BY c.sort_order, c.name";
        $rows = Database::pdo()->query($sql)->fetchAll();
        if ($onlyNonEmpty) {
            $rows = array_values(array_filter($rows, fn(array $c): bool => (int) $c['listing_count'] > 0));
        }
        return $rows;
    }

    public static function category(int $id): ?array
    {
        $q = Database::pdo()->prepare('SELECT * FROM categories WHERE id = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public static function categoryBySlug(string $slug): ?array
    {
        $q = Database::pdo()->prepare('SELECT * FROM categories WHERE slug = ?');
        $q->execute([$slug]);
        return $q->fetch() ?: null;
    }

    public static function addCategory(string $name, string $slug, ?string $description, ?string $icon, int $sort): int
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO categories (name, slug, description, icon, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$name, $slug, $description, $icon, $sort, Database::now()]);
        return (int) $pdo->lastInsertId();
    }

    public static function updateCategory(int $id, string $name, string $slug, ?string $description, ?string $icon, int $sort): void
    {
        Database::pdo()->prepare('UPDATE categories SET name = ?, slug = ?, description = ?, icon = ?, sort_order = ? WHERE id = ?')
            ->execute([$name, $slug, $description, $icon, $sort, $id]);
    }

    public static function deleteCategory(int $id): void
    {
        // listings.category_id is ON DELETE SET NULL — listings survive, uncategorized
        Database::pdo()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    }

    // -------------------------------------------------------------- listings --

    /**
     * Homepage: every non-empty category with its top N published listings.
     * @return list<array{category:array<string,mixed>, listings:list<array<string,mixed>>}>
     */
    public static function homeSections(int $perCategory): array
    {
        $sections = [];
        foreach (self::categories(true) as $cat) {
            $sections[] = [
                'category' => $cat,
                'listings' => self::listingsInCategory((int) $cat['id'], $perCategory, 0),
            ];
        }
        return $sections;
    }

    /** @return list<array<string,mixed>> */
    public static function listingsInCategory(int $categoryId, int $limit, int $offset): array
    {
        $q = Database::pdo()->prepare(
            "SELECT * FROM listings
              WHERE status = 'published' AND category_id = ?
              ORDER BY featured DESC, rating_score DESC, rating_count DESC, name ASC
              LIMIT ? OFFSET ?"
        );
        $q->bindValue(1, $categoryId, PDO::PARAM_INT);
        $q->bindValue(2, $limit, PDO::PARAM_INT);
        $q->bindValue(3, $offset, PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    public static function countInCategory(int $categoryId): int
    {
        $q = Database::pdo()->prepare("SELECT COUNT(*) FROM listings WHERE status = 'published' AND category_id = ?");
        $q->execute([$categoryId]);
        return (int) $q->fetchColumn();
    }

    /** @return list<array<string,mixed>> */
    public static function search(string $term, int $limit, int $offset, string $sort = 'top'): array
    {
        $like = '%' . Database::likeEscape($term) . '%';
        $order = self::orderBy($sort);
        $q = Database::pdo()->prepare(
            "SELECT l.*, c.name AS category_name, c.slug AS category_slug
             FROM listings l LEFT JOIN categories c ON c.id = l.category_id
              WHERE l.status = 'published'
                AND (l.name LIKE ? ESCAPE '!' OR l.description LIKE ? ESCAPE '!' OR l.url LIKE ? ESCAPE '!')
              ORDER BY $order LIMIT ? OFFSET ?"
        );
        $q->bindValue(1, $like);
        $q->bindValue(2, $like);
        $q->bindValue(3, $like);
        $q->bindValue(4, $limit, PDO::PARAM_INT);
        $q->bindValue(5, $offset, PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    public static function countSearch(string $term): int
    {
        $like = '%' . Database::likeEscape($term) . '%';
        $q = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM listings
              WHERE status = 'published'
                AND (name LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!' OR url LIKE ? ESCAPE '!')"
        );
        $q->execute([$like, $like, $like]);
        return (int) $q->fetchColumn();
    }

    public static function listing(int $id): ?array
    {
        $q = Database::pdo()->prepare('SELECT * FROM listings WHERE id = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public static function listingBySlug(string $slug): ?array
    {
        $q = Database::pdo()->prepare("SELECT * FROM listings WHERE slug = ? AND status = 'published'");
        $q->execute([$slug]);
        return $q->fetch() ?: null;
    }

    /** @return list<array<string,mixed>> other published listings in the same category */
    public static function related(int $listingId, ?int $categoryId, int $limit): array
    {
        if (!$categoryId) {
            return [];
        }
        $q = Database::pdo()->prepare(
            "SELECT * FROM listings
              WHERE status = 'published' AND category_id = ? AND id <> ?
              ORDER BY rating_score DESC, name ASC LIMIT ?"
        );
        $q->bindValue(1, $categoryId, PDO::PARAM_INT);
        $q->bindValue(2, $listingId, PDO::PARAM_INT);
        $q->bindValue(3, $limit, PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    /** @param array<string,mixed> $d */
    public static function addListing(array $d): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO listings
              (category_id, name, slug, url, description, rating_score, rating_count,
               favicon, featured, status, submitter_email, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            !empty($d['category_id']) ? (int) $d['category_id'] : null,
            $d['name'], $d['slug'], $d['url'], $d['description'] ?? null,
            $d['rating_score'] ?? null, (int) ($d['rating_count'] ?? 0), $d['favicon'] ?? null,
            (int) ($d['featured'] ?? 0), $d['status'] ?? 'pending', $d['submitter_email'] ?? null,
            Database::now(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    /** @param array<string,mixed> $d */
    public static function updateListing(int $id, array $d): void
    {
        Database::pdo()->prepare(
            'UPDATE listings SET category_id = ?, name = ?, slug = ?, url = ?, description = ?,
                    rating_score = ?, rating_count = ?, featured = ?, status = ?, updated_at = ?
              WHERE id = ?'
        )->execute([
            !empty($d['category_id']) ? (int) $d['category_id'] : null,
            $d['name'], $d['slug'], $d['url'], $d['description'] ?? null,
            $d['rating_score'] ?? null, (int) ($d['rating_count'] ?? 0),
            (int) ($d['featured'] ?? 0), $d['status'], Database::now(), $id,
        ]);
    }

    public static function setFavicon(int $id, ?string $path): void
    {
        Database::pdo()->prepare('UPDATE listings SET favicon = ? WHERE id = ?')->execute([$path, $id]);
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::pdo()->prepare('UPDATE listings SET status = ?, updated_at = ? WHERE id = ?')
            ->execute([$status, Database::now(), $id]);
    }

    public static function deleteListing(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM listings WHERE id = ?')->execute([$id]);
    }

    /** Atomic click increment — one statement, correct under concurrency on both drivers. */
    public static function registerClick(int $id): void
    {
        Database::pdo()->prepare("UPDATE listings SET clicks = clicks + 1 WHERE id = ? AND status = 'published'")
            ->execute([$id]);
    }

    /** @return list<array<string,mixed>> */
    public static function adminListings(string $status = '', string $q = '', int $limit = 200): array
    {
        $sql = 'SELECT l.*, c.name AS category_name FROM listings l
                LEFT JOIN categories c ON c.id = l.category_id WHERE 1=1';
        $args = [];
        if ($status !== '') {
            $sql .= ' AND l.status = ?';
            $args[] = $status;
        }
        if ($q !== '') {
            $sql .= " AND (l.name LIKE ? ESCAPE '!' OR l.url LIKE ? ESCAPE '!')";
            $like = '%' . Database::likeEscape($q) . '%';
            $args[] = $like;
            $args[] = $like;
        }
        $sql .= ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    /** @return array<string,int> */
    public static function counts(): array
    {
        $pdo = Database::pdo();
        return [
            'published'  => (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'published'")->fetchColumn(),
            'pending'    => (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'pending'")->fetchColumn(),
            'rejected'   => (int) $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'rejected'")->fetchColumn(),
            'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'clicks'     => (int) $pdo->query('SELECT COALESCE(SUM(clicks), 0) FROM listings')->fetchColumn(),
        ];
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $q = Database::pdo()->prepare('SELECT 1 FROM listings WHERE slug = ? AND id <> ?');
        $q->execute([$slug, $ignoreId]);
        return (bool) $q->fetchColumn();
    }

    public static function categorySlugExists(string $slug, int $ignoreId = 0): bool
    {
        $q = Database::pdo()->prepare('SELECT 1 FROM categories WHERE slug = ? AND id <> ?');
        $q->execute([$slug, $ignoreId]);
        return (bool) $q->fetchColumn();
    }




    // --------------------------------------------------------------- pages --

    /** @return list<array<string,mixed>> */
    public static function pages(bool $footerOnly = false): array
    {
        $sql = 'SELECT * FROM pages' . ($footerOnly ? ' WHERE show_in_footer = 1' : '') . ' ORDER BY sort_order, id';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function page(int $id): ?array
    {
        $q = Database::pdo()->prepare('SELECT * FROM pages WHERE id = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public static function pageBySlug(string $slug): ?array
    {
        $q = Database::pdo()->prepare('SELECT * FROM pages WHERE slug = ?');
        $q->execute([$slug]);
        return $q->fetch() ?: null;
    }

    public static function pageSlugExists(string $slug, int $ignoreId = 0): bool
    {
        $q = Database::pdo()->prepare('SELECT 1 FROM pages WHERE slug = ? AND id <> ?');
        $q->execute([$slug, $ignoreId]);
        return (bool) $q->fetchColumn();
    }

    /** @param array<string,mixed> $d */
    public static function savePage(int $id, array $d): int
    {
        $pdo = Database::pdo();
        if ($id) {
            $pdo->prepare('UPDATE pages SET slug = ?, title = ?, body = ?, show_in_footer = ?, sort_order = ?, updated_at = ? WHERE id = ?')
                ->execute([$d['slug'], $d['title'], $d['body'], (int) $d['show_in_footer'], (int) $d['sort_order'], Database::now(), $id]);
            return $id;
        }
        $pdo->prepare('INSERT INTO pages (slug, title, body, show_in_footer, sort_order, updated_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$d['slug'], $d['title'], $d['body'], (int) $d['show_in_footer'], (int) $d['sort_order'], Database::now()]);
        return (int) $pdo->lastInsertId();
    }

    public static function deletePage(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
    }

    // -------------------------------------------------------------- sorting --

    /** Sort modes offered to visitors: key => [label, ORDER BY]. */
    public const SORTS = [
        'top'     => ['Top rated',   'l.featured DESC, l.rating_score DESC, l.rating_count DESC, l.name ASC'],
        'popular' => ['Most visited','l.featured DESC, l.clicks DESC, l.name ASC'],
        'newest'  => ['Newest',      'l.featured DESC, l.created_at DESC, l.id DESC'],
        'name'    => ['A–Z',         'l.featured DESC, l.name ASC'],
    ];

    /** Resolve a request value to a safe ORDER BY clause. */
    public static function orderBy(string $sort): string
    {
        return self::SORTS[$sort][1] ?? self::SORTS['top'][1];
    }

    // ----------------------------------------------------------- fields ------

    /** @return list<array<string,mixed>> field definitions in display order */
    public static function fields(): array
    {
        return Database::pdo()->query('SELECT * FROM fields ORDER BY sort_order, id')->fetchAll();
    }

    public static function field(int $id): ?array
    {
        $q = Database::pdo()->prepare('SELECT * FROM fields WHERE id = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public static function fieldKeyExists(string $key, int $ignoreId = 0): bool
    {
        $q = Database::pdo()->prepare('SELECT 1 FROM fields WHERE fkey = ? AND id <> ?');
        $q->execute([$key, $ignoreId]);
        return (bool) $q->fetchColumn();
    }

    /** @param array<string,mixed> $d */
    public static function addField(array $d): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO fields (fkey, label, type, options, help, required,
                                 show_in_list, show_on_detail, filterable, public_submit,
                                 sort_order, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $d['fkey'], $d['label'], $d['type'], $d['options'] ?: null, $d['help'] ?: null,
            (int) $d['required'], (int) $d['show_in_list'], (int) $d['show_on_detail'],
            (int) $d['filterable'], (int) ($d['public_submit'] ?? 0),
            (int) $d['sort_order'], Database::now(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    /** @param array<string,mixed> $d */
    public static function updateField(int $id, array $d): void
    {
        Database::pdo()->prepare(
            'UPDATE fields SET fkey = ?, label = ?, type = ?, options = ?, help = ?, required = ?,
                    show_in_list = ?, show_on_detail = ?, filterable = ?, public_submit = ?,
                    sort_order = ?
              WHERE id = ?'
        )->execute([
            $d['fkey'], $d['label'], $d['type'], $d['options'] ?: null, $d['help'] ?: null,
            (int) $d['required'], (int) $d['show_in_list'], (int) $d['show_on_detail'],
            (int) $d['filterable'], (int) ($d['public_submit'] ?? 0),
            (int) $d['sort_order'], $id,
        ]);
    }

    public static function deleteField(int $id): void
    {
        // values go with it via ON DELETE CASCADE
        Database::pdo()->prepare('DELETE FROM fields WHERE id = ?')->execute([$id]);
    }

    /** @return array<int, list<string>> field_id => values, for one listing */
    public static function fieldValues(int $listingId): array
    {
        $q = Database::pdo()->prepare('SELECT field_id, value FROM listing_field_values WHERE listing_id = ? ORDER BY id');
        $q->execute([$listingId]);
        $out = [];
        foreach ($q->fetchAll() as $row) {
            $out[(int) $row['field_id']][] = (string) $row['value'];
        }
        return $out;
    }

    /**
     * Values for many listings in one query — keeps listing pages free of the
     * N+1 that would otherwise appear once fields are in use.
     *
     * @param list<int> $listingIds
     * @return array<int, array<int, list<string>>> listing_id => field_id => values
     */
    public static function fieldValuesForMany(array $listingIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $listingIds)));
        if (!$ids) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $q = Database::pdo()->prepare(
            "SELECT listing_id, field_id, value FROM listing_field_values WHERE listing_id IN ($ph) ORDER BY id"
        );
        $q->execute($ids);
        $out = [];
        foreach ($q->fetchAll() as $row) {
            $out[(int) $row['listing_id']][(int) $row['field_id']][] = (string) $row['value'];
        }
        return $out;
    }

    /** Replace all values of one field for one listing. @param list<string> $values */
    public static function setFieldValues(int $listingId, int $fieldId, array $values): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM listing_field_values WHERE listing_id = ? AND field_id = ?')
            ->execute([$listingId, $fieldId]);
        if (!$values) {
            return;
        }
        $ins = $pdo->prepare('INSERT INTO listing_field_values (listing_id, field_id, value) VALUES (?, ?, ?)');
        foreach ($values as $v) {
            $ins->execute([$listingId, $fieldId, $v]);
        }
    }

    /** @return list<array{value:string,count:int}> distinct terms in use for a field */
    public static function fieldTerms(int $fieldId): array
    {
        $q = Database::pdo()->prepare(
            "SELECT v.value AS value, COUNT(*) AS cnt
               FROM listing_field_values v
               JOIN listings l ON l.id = v.listing_id AND l.status = 'published'
              WHERE v.field_id = ? AND v.value IS NOT NULL AND v.value <> ''
              GROUP BY v.value ORDER BY cnt DESC, v.value"
        );
        $q->execute([$fieldId]);
        return array_map(
            static fn(array $r): array => ['value' => (string) $r['value'], 'count' => (int) $r['cnt']],
            $q->fetchAll()
        );
    }

    /**
     * Published listings, optionally narrowed by category and field terms.
     *
     * @param array<int,string> $filters field_id => value
     * @return list<array<string,mixed>>
     */
    public static function listingsFiltered(?int $categoryId, array $filters, int $limit, int $offset, string $sort = 'top'): array
    {
        [$sql, $args] = self::filterSql($categoryId, $filters);
        $order = self::orderBy($sort);          // whitelisted, never raw input
        $stmt = Database::pdo()->prepare(
            // The category is joined so callers — the HTML pages and the API
            // alike — get the slug without a second lookup per row.
            "SELECT l.*, c.name AS category_name, c.slug AS category_slug
             FROM listings l LEFT JOIN categories c ON c.id = l.category_id
             $sql ORDER BY $order LIMIT ? OFFSET ?"
        );
        $i = 1;
        foreach ($args as $a) {
            $stmt->bindValue($i++, $a);
        }
        $stmt->bindValue($i++, $limit, PDO::PARAM_INT);
        $stmt->bindValue($i, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @param array<int,string> $filters */
    public static function countFiltered(?int $categoryId, array $filters): int
    {
        [$sql, $args] = self::filterSql($categoryId, $filters);
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM listings l $sql");
        $stmt->execute($args);
        return (int) $stmt->fetchColumn();
    }

    /**
     * WHERE clause shared by listingsFiltered/countFiltered. Each active filter
     * becomes an EXISTS subquery, which both drivers plan well against
     * idx_lfv_field_value.
     *
     * @param array<int,string> $filters
     * @return array{0:string,1:list<mixed>}
     */
    private static function filterSql(?int $categoryId, array $filters): array
    {
        $sql = " WHERE l.status = 'published'";
        $args = [];
        if ($categoryId !== null) {
            $sql .= ' AND l.category_id = ?';
            $args[] = $categoryId;
        }
        foreach ($filters as $fieldId => $value) {
            $sql .= ' AND EXISTS (SELECT 1 FROM listing_field_values v
                                   WHERE v.listing_id = l.id AND v.field_id = ? AND v.value = ?)';
            $args[] = (int) $fieldId;
            $args[] = (string) $value;
        }
        return [$sql, $args];
    }

    // ------------------------------------------------------- submit throttle --

    public static function tooManySubmissions(string $ipHash, int $maxPerHour): bool
    {
        // Window computed in PHP so the comparison behaves identically on both drivers.
        $since = gmdate('Y-m-d H:i:s', time() - 3600);
        $q = Database::pdo()->prepare('SELECT COUNT(*) FROM submit_log WHERE ip_hash = ? AND created_at >= ?');
        $q->execute([$ipHash, $since]);
        return (int) $q->fetchColumn() >= $maxPerHour;
    }

    public static function logSubmission(string $ipHash): void
    {
        Database::pdo()->prepare('INSERT INTO submit_log (ip_hash, created_at) VALUES (?, ?)')
            ->execute([$ipHash, Database::now()]);
        Database::pdo()->prepare('DELETE FROM submit_log WHERE created_at < ?')
            ->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
    }
}
