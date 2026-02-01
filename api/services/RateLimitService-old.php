<?php

namespace Services;

use Phalcon\Di\Injectable;
use Exception;

/**
 * Rate Limiting Service
 * 
 * Implements multiple rate limiting strategies:
 * 1. Token Bucket - For burst allowance with sustained rate
 * 2. Fixed Window - Simple time-based limits
 * 3. Sliding Window - More accurate distributed rate limiting
 */
class RateLimitService extends Injectable
{
    private $db;
    private $cache; // Redis/Memcached if available, fallback to DB
    
    // Rate limit configurations
    private $limits = [
        // Password reset: 3 attempts per hour per email
        'password_reset' => [
            'max_attempts' => 3,
            'window_seconds' => 3600, // 1 hour
            'block_duration' => 7200  // 2 hours if exceeded
        ],
        
        // Login attempts: 5 attempts per 15 minutes per IP
        'login_attempts' => [
            'max_attempts' => 5,
            'window_seconds' => 900,  // 15 minutes
            'block_duration' => 1800  // 30 minutes if exceeded
        ],
        
        // OTP generation: 5 per hour per email
        'otp_generation' => [
            'max_attempts' => 5,
            'window_seconds' => 3600,
            'block_duration' => 3600
        ],
        
        // Signup attempts: 3 per hour per IP
        'signup_attempts' => [
            'max_attempts' => 3,
            'window_seconds' => 3600,
            'block_duration' => 7200
        ],
        
        // API calls: 100 per minute per user
        'api_calls' => [
            'max_attempts' => 100,
            'window_seconds' => 60,
            'block_duration' => 300
        ]
    ];

    public function __construct()
    {
        $this->db = $this->getDI()->getShared('db');
        
        // Try to get Redis/cache service if available
        try {
            $this->cache = $this->getDI()->getShared('cache');
        } catch (Exception $e) {
            $this->cache = null; // Fallback to database
        }
        
        $this->createRateLimitTable();
    }

    /**
     * Check if action is rate limited
     * @param string $action - The action being rate limited
     * @param string $identifier - Email, IP, or user ID
     * @param string $ip - Client IP address (optional additional layer)
     * @return array ['allowed' => bool, 'remaining' => int, 'reset_time' => int, 'message' => string]
     */
    public function checkLimit($action, $identifier, $ip = null)
    {
        if (!isset($this->limits[$action])) {
            throw new Exception("Unknown rate limit action: {$action}");
        }

        $config = $this->limits[$action];
        $key = $this->buildKey($action, $identifier);
        
        // Check if currently blocked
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

        // Use sliding window algorithm for more accurate rate limiting
        $result = $this->slidingWindowCheck($key, $config);
        
        // If limit exceeded, set block
        if (!$result['allowed'] && $result['attempts'] >= $config['max_attempts']) {
            $this->setBlock($blockKey, $config['block_duration']);
            $result['message'] = "Rate limit exceeded. Blocked for " . ($config['block_duration']/60) . " minutes.";
        }

        // Additional IP-based checking for critical actions
        if ($ip && in_array($action, ['login_attempts', 'signup_attempts', 'password_reset'])) {
            $ipResult = $this->checkIPLimit($action, $ip);
            if (!$ipResult['allowed']) {
                return $ipResult;
            }
        }

        return $result;
    }

    /**
     * Record an action attempt
     * @param string $action
     * @param string $identifier
     * @param string $ip
     * @return bool
     */
    public function recordAttempt($action, $identifier, $ip = null)
    {
        $key = $this->buildKey($action, $identifier);
        $this->slidingWindowRecord($key);
        
        // Also record IP attempt for critical actions
        if ($ip && in_array($action, ['login_attempts', 'signup_attempts', 'password_reset'])) {
            $ipKey = $this->buildKey($action . '_ip', $ip);
            $this->slidingWindowRecord($ipKey);
        }
        
        return true;
    }

    /**
     * Reset rate limit for identifier (admin function)
     * @param string $action
     * @param string $identifier
     * @return bool
     */
    public function resetLimit($action, $identifier)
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

    /**
     * Get rate limit status for monitoring
     * @param string $action
     * @param string $identifier
     * @return array
     */
    public function getStatus($action, $identifier)
    {
        $key = $this->buildKey($action, $identifier);
        $config = $this->limits[$action];
        
        $attempts = $this->getCurrentAttempts($key, $config['window_seconds']);
        $isBlocked = $this->isBlocked($key . ':blocked');
        
        return [
            'action' => $action,
            'identifier' => $identifier,
            'attempts' => $attempts,
            'max_attempts' => $config['max_attempts'],
            'window_seconds' => $config['window_seconds'],
            'is_blocked' => $isBlocked,
            'remaining' => max(0, $config['max_attempts'] - $attempts),
            'reset_time' => time() + $config['window_seconds']
        ];
    }

    /**
     * Sliding window rate limiting implementation
     */
    private function slidingWindowCheck($key, $config)
    {
        $now = time();
        $windowStart = $now - $config['window_seconds'];
        
        // Get current attempts in window
        $attempts = $this->getCurrentAttempts($key, $config['window_seconds']);
        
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

    private function slidingWindowRecord($key)
    {
        $now = time();
        
        if ($this->cache) {
            // Use Redis sorted sets for sliding window
            // Add current timestamp as score and value
            $this->cache->zadd($key, $now, $now);
            $this->cache->expire($key, 3600); // Expire after 1 hour
        } else {
            // Database fallback
            $this->db->execute(
                "INSERT INTO rate_limits (rate_key, attempt_time, created_at) VALUES (?, ?, ?)",
                [$key, $now, date('Y-m-d H:i:s')]
            );
        }
    }

    private function getCurrentAttempts($key, $windowSeconds)
    {
        $windowStart = time() - $windowSeconds;
        
        if ($this->cache) {
            // Count items in sorted set within time window
            return $this->cache->zcount($key, $windowStart, '+inf');
        } else {
            // Database fallback
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM rate_limits WHERE rate_key = ? AND attempt_time >= ?",
                [$key, $windowStart]
            );
            return (int)$result['count'];
        }
    }

    private function checkIPLimit($action, $ip)
    {
        $ipConfig = $this->limits[$action];
        $ipConfig['max_attempts'] = $ipConfig['max_attempts'] * 2; // More lenient for IP
        
        $ipKey = $this->buildKey($action . '_ip', $ip);
        return $this->slidingWindowCheck($ipKey, $ipConfig);
    }

    private function isBlocked($blockKey)
    {
        if ($this->cache) {
            return $this->cache->exists($blockKey);
        } else {
            $result = $this->db->fetchOne(
                "SELECT expires_at FROM rate_limits WHERE rate_key = ? AND expires_at > NOW()",
                [$blockKey]
            );
            return !empty($result);
        }
    }

    private function setBlock($blockKey, $duration)
    {
        $expiresAt = time() + $duration;
        
        if ($this->cache) {
            $this->cache->setex($blockKey, $duration, $expiresAt);
        } else {
            $this->db->execute(
                "INSERT INTO rate_limits (rate_key, expires_at, created_at) VALUES (?, ?, ?) 
                 ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at)",
                [$blockKey, date('Y-m-d H:i:s', $expiresAt), date('Y-m-d H:i:s')]
            );
        }
    }

    private function getBlockResetTime($blockKey)
    {
        if ($this->cache) {
            return (int)$this->cache->get($blockKey);
        } else {
            $result = $this->db->fetchOne(
                "SELECT UNIX_TIMESTAMP(expires_at) as reset_time FROM rate_limits WHERE rate_key = ?",
                [$blockKey]
            );
            return (int)$result['reset_time'];
        }
    }

    private function buildKey($action, $identifier)
    {
        return "ratelimit:{$action}:" . hash('sha256', $identifier);
    }

    private function createRateLimitTable()
    {
        // Only create if using database fallback
        if ($this->cache) return;
        
        $sql = "
            CREATE TABLE IF NOT EXISTS rate_limits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                rate_key VARCHAR(255) NOT NULL,
                attempt_time INT NULL,
                expires_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                INDEX idx_rate_key (rate_key),
                INDEX idx_attempt_time (attempt_time),
                INDEX idx_expires_at (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";
        
        try {
            $this->db->execute($sql);
        } catch (Exception $e) {
            error_log('Failed to create rate_limits table: ' . $e->getMessage());
        }
    }

    /**
     * Clean up old rate limit records (call periodically)
     */
    public function cleanup()
    {
        if (!$this->cache) {
            // Clean records older than 24 hours
            $this->db->execute(
                "DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );
        }
    }
}