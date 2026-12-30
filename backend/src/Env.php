<?php

namespace App;

/**
 * Loader environment terpusat.
 * Prioritas: environment variable sistem (getenv/$_ENV/$_SERVER) lalu file backend/.env.
 * Bila tidak diset, default mengarah ke mode aman (production, debug mati).
 */
class Env
{
    private const LOCAL_ENVS = ['local', 'development', 'dev', 'testing'];

    private static ?array $fileValues = null;

    public static function load(?string $path = null): void
    {
        if (self::$fileValues !== null && $path === null) {
            return;
        }

        $file = $path ?? dirname(__DIR__) . '/.env';
        $values = [];

        if (is_file($file)) {
            $parsed = @parse_ini_file($file);

            if (is_array($parsed)) {
                foreach ($parsed as $key => $value) {
                    if (is_bool($value)) {
                        $value = $value ? '1' : '';
                    }

                    $values[(string) $key] = (string) $value;
                }
            }
        }

        self::$fileValues = $values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::load();

        $value = getenv($key);

        if ($value === false && isset($_ENV[$key]) && is_string($_ENV[$key])) {
            $value = $_ENV[$key];
        }

        if ($value === false && isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
            $value = $_SERVER[$key];
        }

        if ($value !== false && $value !== '') {
            return (string) $value;
        }

        if (isset(self::$fileValues[$key]) && self::$fileValues[$key] !== '') {
            return self::$fileValues[$key];
        }

        return $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function appEnv(): string
    {
        $env = strtolower(trim((string) self::get('APP_ENV', 'production')));

        return $env !== '' ? $env : 'production';
    }

    public static function isLocal(): bool
    {
        return in_array(self::appEnv(), self::LOCAL_ENVS, true);
    }

    public static function isProduction(): bool
    {
        return !self::isLocal();
    }

    /**
     * Debug hanya aktif di luar production dan bila APP_DEBUG=true.
     */
    public static function isDebug(): bool
    {
        if (self::isProduction()) {
            return false;
        }

        return self::bool('APP_DEBUG', false);
    }

    /**
     * Daftar origin frontend yang diizinkan dari CORS_ORIGIN (pisahkan dengan koma).
     *
     * @return string[]
     */
    public static function corsOrigins(): array
    {
        $raw = (string) self::get('CORS_ORIGIN', '');

        if (trim($raw) === '') {
            return [];
        }

        $origins = [];

        foreach (explode(',', $raw) as $origin) {
            $origin = rtrim(strtolower(trim($origin)), '/');

            if ($origin !== '' && filter_var($origin, FILTER_VALIDATE_URL) !== false) {
                $origins[] = $origin;
            }
        }

        return array_values(array_unique($origins));
    }
}
