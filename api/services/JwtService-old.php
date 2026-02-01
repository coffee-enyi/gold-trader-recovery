<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JwtService
{
    private $secretKey;
    private $algorithm;
    
    public function __construct()
    {
        $this->secretKey = $_ENV['JWT_SECRET'] ?? 'your-super-secret-key-change-this';
        $this->algorithm = 'HS256';
    }
    
    /**
     * Generate a standard login JWT token
     * @param int $userId - User ID
     * @param array $extraData - Additional data to include
     * @param int $expirationMinutes - Token expiry in minutes (default 60)
     * @return string JWT token
     */
    public function generateLoginToken($userId, $extraData = [], $expirationMinutes = 60)
    {
        $payload = [
            'user_id' => $userId,
            'type' => 'login',
            'iat' => time(),
            'exp' => time() + ($expirationMinutes * 60)
        ];
        
        // Add any extra data
        foreach ($extraData as $key => $value) {
            $payload[$key] = $value;
        }
        
        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }
    
    /**
     * Generate signup verification JWT with pending user data
     * @param array $userData - User signup data
     * @param string $verificationCode - 6-digit verification code
     * @param int $expirationMinutes - Token expiry (default 15 minutes)
     * @return string JWT token
     */
    public function generateSignupToken($userData, $verificationCode, $expirationMinutes = 15)
    {
        $payload = [
            'type' => 'signup_verification',
            'pending_user' => [
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password_hash' => password_hash($userData['password'], PASSWORD_DEFAULT),
                'country_code' => $userData['countryCode'],
                'mobile_number' => $userData['mobileNumber'],
                'device_id' => $userData['deviceId']
            ],
            'verification_code' => $verificationCode,
            'iat' => time(),
            'exp' => time() + ($expirationMinutes * 60)
        ];
        
        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }
    
    /**
     * Generate password reset JWT
     * @param int $userId - User ID requesting reset
     * @param int $expirationMinutes - Token expiry (default 30 minutes)
     * @return string JWT token
     */
    public function generatePasswordResetToken($userId, $expirationMinutes = 30)
    {
        $payload = [
            'user_id' => $userId,
            'type' => 'password_reset',
            'iat' => time(),
            'exp' => time() + ($expirationMinutes * 60)
        ];
        
        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }
    
    /**
     * Generate refresh token (longer expiry)
     * @param int $userId - User ID
     * @param int $expirationDays - Token expiry in days (default 30)
     * @return string JWT token
     */
    public function generateRefreshToken($userId, $expirationDays = 30)
    {
        $payload = [
            'user_id' => $userId,
            'type' => 'refresh',
            'iat' => time(),
            'exp' => time() + ($expirationDays * 24 * 60 * 60)
        ];
        
        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }
    
    /**
     * Generate custom JWT with flexible payload
     * @param array $customPayload - Custom data to encode
     * @param int $expirationMinutes - Token expiry
     * @return string JWT token
     */
    public function generateCustomToken($customPayload, $expirationMinutes = 60)
    {
        $payload = array_merge($customPayload, [
            'iat' => time(),
            'exp' => time() + ($expirationMinutes * 60)
        ]);
        
        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }
    
    /**
     * Verify and decode JWT token
     * @param string $token - JWT token to verify
     * @return object Decoded payload
     * @throws Exception if token is invalid
     */
    public function verify($token)
    {
        try {
            return JWT::decode($token, new Key($this->secretKey, $this->algorithm));
        } catch (Exception $e) {
            throw new Exception('Invalid or expired token: ' . $e->getMessage());
        }
    }
    
    /**
     * Verify signup token and extract pending user data
     * @param string $token - Signup JWT token
     * @param string $submittedCode - Code submitted by user
     * @return array Pending user data if verification successful
     * @throws Exception if verification fails
     */
    public function verifySignupToken($token, $submittedCode)
    {
        $decoded = $this->verify($token);
        
        // Check token type
        if ($decoded->type !== 'signup_verification') {
            throw new Exception('Invalid token type for signup verification');
        }
        
        // Verify the code matches
        if ($decoded->verification_code !== $submittedCode) {
            throw new Exception('Invalid verification code');
        }
        
        // Return the pending user data
        return (array) $decoded->pending_user;
    }
    
    /**
     * Check if token is expired (without throwing exception)
     * @param string $token - JWT token
     * @return bool True if expired, false if valid
     */
    public function isExpired($token)
    {
        try {
            $this->verify($token);
            return false;
        } catch (Exception $e) {
            return strpos($e->getMessage(), 'expired') !== false;
        }
    }
    
    /**
     * Get token payload without verification (use carefully!)
     * @param string $token - JWT token
     * @return array Decoded payload (unverified)
     */
    public function getPayloadUnsafe($token)
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }
        
        return json_decode(base64_decode($parts[1]), true);
    }
    
    /**
     * Generate random verification code
     * @param int $length - Code length (default 6)
     * @return string Random numeric code
     */
    public function generateVerificationCode($length = 6)
    {
        return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }
    
    /**
     * Get current user from JWT token (for protected routes)
     * @param string|null $token - JWT token (if null, gets from Authorization header)
     * @return object|null User data or null if invalid
     */
    public function getCurrentUser($token = null)
    {
        try {
            if (!$token) {
                // Try to get from request headers
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
                $token = str_replace('Bearer ', '', $authHeader);
            }
            
            if (!$token) return null;
            
            $decoded = $this->verify($token);
            
            // Only return user data for login tokens
            if ($decoded->type === 'login') {
                return $decoded;
            }
            
            return null;
        } catch (Exception $e) {
            return null;
        }
    }
}