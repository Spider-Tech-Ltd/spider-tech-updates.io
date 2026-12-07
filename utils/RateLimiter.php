<?php

/**
 * Lightweight sliding-window rate limiter using atomic file storage under storage/ratelimit.
 * Falls back cleanly to session-scoped throttling if filesystem is unavailable.
 */
class RateLimiter
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $base = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $this->storageDir = $storageDir ?? ($base . '/storage/ratelimit');
    }

    /**
     * Record an attempt and check whether the caller is still within limits.
     *
     * @param string $bucket Logical action bucket (e.g., 'student_login')
     * @param string $identifier Caller key (e.g., IP or IP+email)
     * @param int $maxAttempts Maximum attempts permitted within $windowSeconds
     * @param int $windowSeconds Sliding window length in seconds
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public function attempt(string $bucket, string $identifier, int $maxAttempts = 10, int $windowSeconds = 900): array
    {
        $now = time();
        $key = hash('sha256', $bucket . '|' . $identifier);
        $timestamps = $this->readBucket($key);

        // Prune timestamps outside the sliding window
        $cutoff = $now - $windowSeconds;
        $timestamps = array_values(array_filter($timestamps, static fn($ts) => is_int($ts) && $ts > $cutoff));

        if (count($timestamps) >= $maxAttempts) {
            $oldest = $timestamps[0] ?? $now;
            $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
            return [
                'allowed'     => false,
                'remaining'   => 0,
                'retry_after' => $retryAfter,
            ];
        }

        $timestamps[] = $now;
        $this->writeBucket($key, $timestamps);

        return [
            'allowed'     => true,
            'remaining'   => max(0, $maxAttempts - count($timestamps)),
            'retry_after' => 0,
        ];
    }

    /**
     * Clear a rate-limit bucket (e.g., after a successful login).
     */
    public function clear(string $bucket, string $identifier): void
    {
        $key = hash('sha256', $bucket . '|' . $identifier);
        $file = $this->storageDir . '/' . $key . '.json';
        if (is_file($file)) {
            @unlink($file);
        }
        if (isset($_SESSION['_rl'][$key])) {
            unset($_SESSION['_rl'][$key]);
        }
    }

    /**
     * @return array<int, int>
     */
    private function readBucket(string $key): array
    {
        $file = $this->storageDir . '/' . $key . '.json';
        if (is_file($file) && is_readable($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return array_map('intval', $decoded);
                }
            }
        }
        if (isset($_SESSION['_rl'][$key]) && is_array($_SESSION['_rl'][$key])) {
            return array_map('intval', $_SESSION['_rl'][$key]);
        }
        return [];
    }

    /**
     * @param array<int, int> $timestamps
     */
    private function writeBucket(string $key, array $timestamps): void
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
        if (is_dir($this->storageDir) && is_writable($this->storageDir)) {
            $file = $this->storageDir . '/' . $key . '.json';
            @file_put_contents($file, json_encode($timestamps), LOCK_EX);
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_rl'][$key] = $timestamps;
        }
    }
}
