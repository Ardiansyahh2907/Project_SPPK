<?php

namespace App\Services;

/**
 * Rate limiter sederhana berbasis file untuk percobaan login yang gagal.
 * Setiap key (mis. IP|email) disimpan di file terpisah dalam backend/storage/rate-limit.
 */
class LoginRateLimiter
{
    private int $maxAttempts;
    private int $decaySeconds;
    private string $storageDir;

    public function __construct(
        int $maxAttempts = 5,
        int $decaySeconds = 900,
        ?string $storageDir = null
    ) {
        $this->maxAttempts = max(1, $maxAttempts);
        $this->decaySeconds = max(1, $decaySeconds);
        $this->storageDir = $storageDir ?? dirname(__DIR__, 2) . '/storage/rate-limit';
    }

    /**
     * Sisa waktu tunggu (detik) bila key diblokir, atau null bila masih diizinkan.
     */
    public function tooManyAttempts(string $key): ?int
    {
        $attempts = $this->recentAttempts($this->read($key));

        if (count($attempts) < $this->maxAttempts) {
            return null;
        }

        $oldest = min($attempts);
        $remaining = $this->decaySeconds - (time() - $oldest);

        return max(1, $remaining);
    }

    public function hit(string $key): void
    {
        if (!$this->ensureStorageDir()) {
            error_log('[RATE LIMIT] Folder penyimpanan tidak dapat dibuat: ' . $this->storageDir);
            return;
        }

        $path = $this->path($key);
        $handle = @fopen($path, 'c+');

        if ($handle === false) {
            error_log('[RATE LIMIT] File penyimpanan tidak dapat dibuka.');
            return;
        }

        try {
            if (!@flock($handle, LOCK_EX)) {
                return;
            }

            $raw = stream_get_contents($handle);
            $decoded = json_decode((string) $raw, true);
            $attempts = $this->recentAttempts(is_array($decoded) ? $decoded : []);
            $attempts[] = time();
            $attempts = array_slice($attempts, -$this->maxAttempts);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($attempts));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    public function clear(string $key): void
    {
        $path = $this->path($key);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @param array<int, mixed> $attempts
     * @return int[]
     */
    private function recentAttempts(array $attempts): array
    {
        $now = time();

        return array_values(array_filter(
            $attempts,
            fn ($timestamp) => is_int($timestamp) && ($now - $timestamp) < $this->decaySeconds
        ));
    }

    /**
     * @return array<int, mixed>
     */
    private function read(string $key): array
    {
        $path = $this->path($key);

        if (!is_file($path)) {
            return [];
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return [];
        }

        try {
            if (!@flock($handle, LOCK_SH)) {
                return [];
            }

            $raw = stream_get_contents($handle);
            flock($handle, LOCK_UN);
            $decoded = json_decode((string) $raw, true);

            return is_array($decoded) ? $decoded : [];
        } finally {
            fclose($handle);
        }
    }

    private function path(string $key): string
    {
        return $this->storageDir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }

    private function ensureStorageDir(): bool
    {
        if (is_dir($this->storageDir)) {
            return true;
        }

        return @mkdir($this->storageDir, 0775, true) || is_dir($this->storageDir);
    }
}
