<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

final class Auth
{
    /** Resolve the configured password, generating one on first run if empty. */
    public static function password(): string
    {
        $configured = (string) config('password', '');
        if ($configured !== '') {
            return $configured;
        }
        $file = C00D_ROOT . '/data/.generated_password';
        if (!is_file($file)) {
            $generated = bin2hex(random_bytes(16));
            file_put_contents($file, $generated);
            chmod($file, 0600);
        }
        return trim((string) file_get_contents($file));
    }

    public static function check(): bool
    {
        return !empty($_SESSION['c00d_directory_authed']);
    }

    public static function attempt(string $password): bool
    {
        if (hash_equals(self::password(), $password)) {
            session_regenerate_id(true);
            $_SESSION['c00d_directory_authed'] = true;
            return true;
        }
        return false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect(url('/login'));
        }
    }
}
