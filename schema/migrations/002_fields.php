<?php
// SPDX-License-Identifier: MIT
// Custom fields / taxonomies for listings — admin-defined, per install.

declare(strict_types=1);

return function (string $driver): array {
    $mysql = $driver === 'mysql';

    $pk  = $mysql ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk  = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $str = $mysql ? 'VARCHAR(191)' : 'TEXT';
    $txt = 'TEXT';
    $ts  = $mysql ? 'DATETIME' : 'TEXT';
    $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    return [
        // A field definition. 'select'/'multiselect' behave as taxonomies:
        // shared terms that group listings and can be filtered on.
        "CREATE TABLE fields (
            id $pk,
            fkey $str NOT NULL UNIQUE,
            label $str NOT NULL,
            type $str NOT NULL DEFAULT 'text',
            options $txt NULL,
            help $str NULL,
            required INTEGER NOT NULL DEFAULT 0,
            show_in_list INTEGER NOT NULL DEFAULT 0,
            show_on_detail INTEGER NOT NULL DEFAULT 1,
            filterable INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at $ts NOT NULL
        )$engine",

        // One row per value. multiselect stores several rows for one field,
        // which keeps filtering a plain indexed lookup on both drivers.
        "CREATE TABLE listing_field_values (
            id $pk,
            listing_id $fk NOT NULL,
            field_id $fk NOT NULL,
            value $txt NULL,
            CONSTRAINT fk_lfv_listing FOREIGN KEY (listing_id)
                REFERENCES listings(id) ON DELETE CASCADE,
            CONSTRAINT fk_lfv_field FOREIGN KEY (field_id)
                REFERENCES fields(id) ON DELETE CASCADE
        )$engine",

        'CREATE INDEX idx_lfv_listing ON listing_field_values (listing_id)',
        $mysql
            ? 'CREATE INDEX idx_lfv_field_value ON listing_field_values (field_id, value(100))'
            : 'CREATE INDEX idx_lfv_field_value ON listing_field_values (field_id, value)',
    ];
};
