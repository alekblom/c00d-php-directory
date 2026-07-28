<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * PDO wrapper supporting BOTH SQLite (default, zero-config) and MySQL.
 *
 * Portability rules followed throughout this app:
 *   - PDO only, never mysqli.
 *   - Dates are computed in PHP and bound as parameters — never DATE_SUB()
 *     or datetime('now', ...), which differ between drivers.
 *   - Migrations are PHP files returning driver-aware SQL (see schema/).
 *   - Search uses LIKE, not FTS5/FULLTEXT.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';
    /** @var array<string,mixed> */
    private static array $cfg = [];

    /** @param array<string,mixed> $config the 'db' block from config.php */
    public static function init(array $config): void
    {
        self::$cfg = $config;
        self::$driver = ($config['driver'] ?? 'sqlite') === 'mysql' ? 'mysql' : 'sqlite';

        if (self::$driver === 'sqlite') {
            $dir = dirname((string) ($config['path'] ?? ''));
            if ($dir !== '' && !is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (self::$driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                self::$cfg['host'] ?? 'localhost',
                (int) (self::$cfg['port'] ?? 3306),
                self::$cfg['name'] ?? ''
            );
            self::$pdo = new PDO($dsn, (string) (self::$cfg['user'] ?? ''), (string) (self::$cfg['pass'] ?? ''), $opts);
        } else {
            self::$pdo = new PDO('sqlite:' . self::$cfg['path'], null, null, $opts);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA journal_mode = WAL');   // readers never block on the click counter
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
        }

        return self::$pdo;
    }

    /**
     * Run migrations once each. Each schema/migrations/*.php returns a
     * callable(string $driver): string[] so DDL can differ per driver.
     */
    public static function migrate(string $migrationsDir): void
    {
        $pdo = self::pdo();
        $pdo->exec(
            self::$driver === 'mysql'
                ? 'CREATE TABLE IF NOT EXISTS schema_migrations (name VARCHAR(191) PRIMARY KEY, applied_at DATETIME NOT NULL)'
                : 'CREATE TABLE IF NOT EXISTS schema_migrations (name TEXT PRIMARY KEY, applied_at TEXT NOT NULL)'
        );

        $files = glob(rtrim($migrationsDir, '/') . '/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = basename($file);
            $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE name = ?');
            $check->execute([$name]);
            if ($check->fetchColumn()) {
                continue;
            }

            /** @var callable(string):string[] $build */
            $build = require $file;
            $statements = $build(self::$driver);

            // MySQL implicitly commits DDL, so a transaction cannot roll a failed
            // migration back there; SQLite can, so use one when it actually helps.
            $useTx = self::$driver === 'sqlite';
            if ($useTx) {
                $pdo->beginTransaction();
            }
            try {
                foreach ($statements as $sql) {
                    if (trim($sql) !== '') {
                        $pdo->exec($sql);
                    }
                }
                $pdo->prepare('INSERT INTO schema_migrations (name, applied_at) VALUES (?, ?)')
                    ->execute([$name, self::now()]);
                if ($useTx) {
                    $pdo->commit();
                }
            } catch (Throwable $e) {
                if ($useTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new RuntimeException("Migration $name failed: " . $e->getMessage(), 0, $e);
            }
        }
    }

    /** Portable "insert, ignore duplicates". */
    public static function insertIgnore(string $table, array $data): void
    {
        $cols = implode(', ', array_keys($data));
        $ph   = implode(', ', array_fill(0, count($data), '?'));
        $verb = self::$driver === 'mysql' ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO';
        self::pdo()->prepare("$verb $table ($cols) VALUES ($ph)")->execute(array_values($data));
    }

    /**
     * Escape LIKE wildcards so user input can't become a wildcard search.
     *
     * Uses '!' rather than a backslash: MySQL processes backslash escapes
     * inside string literals but SQLite does not, so ESCAPE '\\' means two
     * different things per driver (and SQLite rejects it outright). '!' needs
     * no escaping in either dialect. Pair with LIKE_ESCAPE below.
     */
    public const LIKE_ESCAPE = "ESCAPE '!'";

    public static function likeEscape(string $term): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
    }

    /** UTC timestamp in the one format both drivers store and compare correctly. */
    public static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
