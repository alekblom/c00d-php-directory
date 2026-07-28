<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

define('C00D_ROOT', dirname(__DIR__));
define('C00D_PUBLIC', C00D_ROOT . '/public');

$configFile = C00D_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    echo 'Missing config/config.php — copy config.example.php and try again.';
    exit;
}

/** @var array<string, mixed> $config */
$config = require $configFile;

date_default_timezone_set((string) ($config['timezone'] ?? 'UTC'));

error_reporting(E_ALL);
ini_set('display_errors', empty($config['debug']) ? '0' : '1');

require_once C00D_ROOT . '/app/helpers.php';
require_once C00D_ROOT . '/app/Database.php';
require_once C00D_ROOT . '/app/Auth.php';
require_once C00D_ROOT . '/app/Favicon.php';
require_once C00D_ROOT . '/app/Repo.php';
require_once C00D_ROOT . '/app/Fields.php';
require_once C00D_ROOT . '/app/Importer.php';
require_once C00D_ROOT . '/app/Settings.php';
require_once C00D_ROOT . '/app/Hooks.php';
require_once C00D_ROOT . '/app/Api.php';
require_once C00D_ROOT . '/app/Svg.php';
require_once C00D_ROOT . '/app/IconAi.php';

session_start();

// Back-compat: older configs used a flat 'db_path' string.
$dbConfig = $config['db'] ?? [
    'driver' => 'sqlite',
    'path'   => $config['db_path'] ?? (C00D_ROOT . '/data/directory.sqlite'),
];

Database::init($dbConfig);
Database::migrate(C00D_ROOT . '/schema/migrations');

// Add-ons load last so they can rely on the database and settings being ready.
Hooks::loadAddons(C00D_ROOT . '/addons');
Hooks::doAction('booted');
