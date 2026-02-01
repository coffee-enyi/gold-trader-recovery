<?php

namespace Services;

use Phalcon\Cache;
use AaService;

class RateLimitService extends AaService
{
    private $limits = [
        'password_reset' => ['max_attempts' => 3, 'window_seconds' => 3600, 'block_duration' => 7200],
        'login_attempts' => ['max_attempts' => 5, 'window_seconds' => 900, 'block_duration' => 1800],
        'otp_generation' => ['max_attempts' => 5, 'window_seconds' => 3600, 'block_duration' => 3600],
        'signup_attempts' => ['max_attempts' => 3, 'window_seconds' => 3600, 'block_duration' => 7200],
        'api_calls' => ['max_attempts' => 100, 'window_seconds' => 60, 'block_duration' => 300]
    ];

    public function onConstruct()
    {
        // Cache will be injected via DI when needed
    }

    public function checkLimit(string $action, string $identifier, ?string $ip = null): array
    {
        if (!isset($this->limits[$action])) {
            throw new \Exception("Unknown rate limit action: {$action}");
        }

        $config = $this->limits[$action];
        $key = $this->buildKey($action, $identifier);
        $blockKey = $key . ':blocked';

        if ($this->isBlocked($blockKey)) {
            $resetTime = $this->getBlockResetTime($blockKey);
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_time' => $resetTime,
                'message' => "Action blocked. Try again after " . date('H:i:s', $resetTime)
            ];
        }

        $result = $this->slidingWindowCheck($key, $config);

        if (!$result['allowed'] && $result['attempts'] >= $config['max_attempts']) {
            $this->setBlock($blockKey, $config['block_duration']);
            $result['message'] = "Rate limit exceeded. Blocked for " . ($config['block_duration'] / 60) . " minutes.";
        }

        if ($ip && in_array($action, ['login_attempts', 'signup_attempts', 'password_reset'])) {
            $ipResult = $this->checkIPLimit($action, $ip);
            if (!$ipResult['allowed']) {
                return $ipResult;
            }
        }

        return $result;
    }

    public function recordAttempt(string $action, string $identifier, ?string $ip = null): bool
    {
        $key = $this->buildKey($action, $identifier);
        $this->slidingWindowRecord($key);

        if ($ip && in_array($action, ['login_attempts', 'signup_attempts', 'password_reset'])) {
            $ipKey = $this->buildKey($action . '_ip', $ip);
            $this->slidingWindowRecord($ipKey);
        }

        return true;
    }

    public function resetLimit(string $action, string $identifier): bool
    {
        $key = $this->buildKey($action, $identifier);
        $blockKey = $key . ':blocked';

        if ($this->cache) {
            $this->cache->delete($key);
            $this->cache->delete($blockKey);
        } else {
            $this->db->execute("DELETE FROM rate_limits WHERE rate_key = ? OR rate_key = ?", [$key, $blockKey]);
        }

        return true;
    }

    private function slidingWindowCheck(string $key, array $config): array
    {
        $now = time();
        $windowStart = $now - $config['window_seconds'];
        $attempts = $this->getCurrentAttempts($key, $windowSeconds: $config['window_seconds']);
        $allowed = $attempts < $config['max_attempts'];
        $remaining = max(0, $config['max_attempts'] - $attempts);
        $resetTime = $now + $config['window_seconds'];

        return [
            'allowed' => $allowed,
            'attempts' => $attempts,
            'remaining' => $remaining,
            'reset_time' => $resetTime,
            'message' => $allowed ? 'Request allowed' : 'Rate limit exceeded'
        ];
    }

    private function slidingWindowRecord(string $key): void
    {
        $now = time();
        if ($this->cache) {
            $this->cache->zadd($key, $now, $now);
            $this->cache->expire($key, 3600);
        } else {
            $this->db->execute("INSERT INTO rate_limits (rate_key, attempt_time, created_at) VALUES (?, ?, ?)", [$key, $now, date('Y-m-d H:i:s')]);
        }
    }

    private function getCurrentAttempts(string $key, int $windowSeconds): int
    {
        $windowStart = time() - $windowSeconds;
        if ($this->cache) {
            return $this->cache->zcount($key, $windowStart, '+inf');
        } else {
            $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM rate_limits WHERE rate_key = ? AND attempt_time >= ?", [$key, $windowStart]);
            return (int)$result['count'];
        }
    }

    private function checkIPLimit(string $action, string $ip): array
    {
        $ipConfig = $this->limits[$action];
        $ipConfig['max_attempts'] *= 2;
        $ipKey = $this->buildKey($action . '_ip', $ip);
        return $this->slidingWindowCheck($ipKey, $ipConfig);
    }

    private function isBlocked(string $blockKey): bool
    {
        if ($this->cache) {
            return $this->cache->exists($blockKey);
        } else {
            $result = $this->db->fetchOne("SELECT expires_at FROM rate_limits WHERE rate_key = ? AND expires_at > NOW()", [$blockKey]);
            return !empty($result);
        }
    }

    private function setBlock(string $blockKey, int $duration): void
    {
        $expiresAt = time() + $duration;
        if ($this->cache) {
            $this->cache->setex($blockKey, $duration, $expiresAt);
        } else {
            $this->db->execute(
                "INSERT INTO rate_limits (rate_key, expires_at, created_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at)",
                [$blockKey, date('Y-m-d H:i:s', $expiresAt), date('Y-m-d H:i:s')]
            );
        }
    }

    private function getBlockResetTime(string $blockKey): int
    {
        if ($this->cache) {
            return (int)$this->cache->get($blockKey);
        } else {
            $result = $this->db->fetchOne("SELECT UNIX_TIMESTAMP(expires_at) as reset_time FROM rate_limits WHERE rate_key = ?", [$blockKey]);
            return (int)$result['reset_time'];
        }
    }

    private function buildKey(string $action, string $identifier): string
    {
        return "ratelimit:{$action}:" . hash('sha256', $identifier);
    }
}