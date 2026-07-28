<?php
// SPDX-License-Identifier: MIT
// Driver-aware schema: the same tables on SQLite and MySQL.

declare(strict_types=1);

return function (string $driver): array {
    $mysql = $driver === 'mysql';

    $pk   = $mysql ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk   = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $str  = $mysql ? 'VARCHAR(191)' : 'TEXT';
    $txt  = 'TEXT';
    $ts   = $mysql ? 'DATETIME' : 'TEXT';
    $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    return [
        "CREATE TABLE categories (
            id $pk,
            name $str NOT NULL,
            slug $str NOT NULL UNIQUE,
            description $txt NULL,
            icon $txt NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at $ts NOT NULL
        )$engine",

        "CREATE TABLE listings (
            id $pk,
            category_id $fk NULL,
            name $str NOT NULL,
            slug $str NOT NULL UNIQUE,
            url $txt NOT NULL,
            description $txt NULL,
            rating_score DECIMAL(3,1) NULL,
            rating_count INTEGER NOT NULL DEFAULT 0,
            favicon $str NULL,
            featured INTEGER NOT NULL DEFAULT 0,
            status $str NOT NULL DEFAULT 'pending',
            clicks INTEGER NOT NULL DEFAULT 0,
            submitter_email $str NULL,
            created_at $ts NOT NULL,
            updated_at $ts NULL,
            CONSTRAINT fk_listing_category FOREIGN KEY (category_id)
                REFERENCES categories(id) ON DELETE SET NULL
        )$engine",

        'CREATE INDEX idx_listings_status ON listings (status)',
        'CREATE INDEX idx_listings_category ON listings (category_id)',
        'CREATE INDEX idx_listings_featured ON listings (featured)',

        "CREATE TABLE settings (
            skey $str NOT NULL PRIMARY KEY,
            svalue $txt NULL
        )$engine",

        // Per-IP submission throttling (portable: timestamps compared as strings).
        "CREATE TABLE submit_log (
            id $pk,
            ip_hash $str NOT NULL,
            created_at $ts NOT NULL
        )$engine",
        'CREATE INDEX idx_submit_log_ip ON submit_log (ip_hash)',
    ];
};
