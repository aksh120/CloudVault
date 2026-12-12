<?php
declare(strict_types=1);

namespace CloudVault;

final class RateLimiter
{
    public static function key(string $action, string $identifier): string
    {
        return 'rate-limits/' . hash('sha256', $action . '|' . $identifier);
    }

    public static function check(string $action, string $identifier, int $maxAttempts, int $windowSeconds): array
    {
        $storeKey = self::key($action, $identifier);
        $now = time();

        $data = JsonStore::read($storeKey, ['attempts' => []]);
        $attempts = array_values(array_filter(
            (array) ($data['attempts'] ?? []),
            static fn ($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
        ));

        $count = count($attempts);
        $allowed = $count < $maxAttempts;
        $retryAfter = 0;
        if (!$allowed && !empty($attempts)) {
            $oldest = min($attempts);
            $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
        }

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $maxAttempts - $count),
            'retry_after' => $retryAfter,
        ];
    }

    public static function hit(string $action, string $identifier, int $maxAttempts, int $windowSeconds): array
    {
        $storeKey = self::key($action, $identifier);
        $now = time();

        $result = ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];

        JsonStore::update($storeKey, static function (array $data) use ($now, $maxAttempts, $windowSeconds, &$result): array {
            $attempts = array_values(array_filter(
                (array) ($data['attempts'] ?? []),
                static fn ($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
            ));

            if (count($attempts) >= $maxAttempts) {
                $oldest = min($attempts);
                $result = [
                    'allowed' => false,
                    'remaining' => 0,
                    'retry_after' => max(1, ($oldest + $windowSeconds) - $now),
                ];
                return ['attempts' => $attempts];
            }

            $attempts[] = $now;
            $result = [
                'allowed' => true,
                'remaining' => max(0, $maxAttempts - count($attempts)),
                'retry_after' => 0,
            ];
            return ['attempts' => $attempts];
        }, ['attempts' => []]);

        return $result;
    }

    public static function reset(string $action, string $identifier): void
    {
        JsonStore::delete(self::key($action, $identifier));
    }
}
