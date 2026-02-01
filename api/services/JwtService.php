<?php

namespace Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

/**
 * JWT Claim Name Glossary:
 * - uid: User ID (intid)
 * - did: Device ID (deviceid)
 * - tv:  Token Version (per-device)
 * - gtv: Global Token Version (per-user)
 * - res: Resources user can access
 * - typ: Token type (login, refresh, etc.)
 * - iat: Issued at (timestamp)
 * - exp: Expires at (timestamp)
 */
class JwtService
{
    private $secretKey;
    private $algorithm;

    public function __construct()
    {
        $this->secretKey = $_ENV['JWT_SECRET'] ?? 'your-super-secret-key-change-this-in-production';
        $this->algorithm = 'HS256';

        // Security: Ensure secret is long enough
        if (strlen($this->secretKey) < 32) {
            throw new Exception('JWT secret key must be at least 32 characters long');
        }
    }

    // /**
    //  * Generate a standard login JWT token
    //  * @param int $userId
    //  * @param array $extraData
    //  * @param int $expirationSeconds
    //  * @return string
    //  */
    // public function generateLoginToken($userId, $extraData = [], $expirationSeconds = 3600)
    // {
    //     $payload = [
    //         'user_id' => $userId,
    //         'type' => 'login',
    //         'iat' => time(),
    //         'exp' => time() + $expirationSeconds
    //     ];

    //     foreach ($extraData as $key => $value) {
    //         $payload[$key] = $value;
    //     }

    //     return JWT::encode($payload, $this->secretKey, $this->algorithm);
    // }

    // /**
    //  * Generate refresh token (long-lived)
    //  * @param int $userId
    //  * @param int $expirationSeconds
    //  * @return string
    //  */
    // public function generateRefreshToken($userId, $expirationSeconds = 2592000)
    // {
    //     $payload = [
    //         'user_id' => $userId,
    //         'type' => 'refresh',
    //         'iat' => time(),
    //         'exp' => time() + $expirationSeconds
    //     ];

    //     return JWT::encode($payload, $this->secretKey, $this->algorithm);
    // }

    /**
     * Generate refresh token (long-lived)
     * @param int $userId
     * @param string $deviceId
     * @param array $options [tv => 1, gtv => 1, res => []]
     * @param int $expirationSeconds
     * @return string
     */
    public function generateRefreshToken($userId, $deviceId, $options = [], $expirationSeconds = 2592000)
    {
        $tokenVersion = (int)($options['tv'] ?? $options['tokenVersion'] ?? 1);
        $globalTokenVersion = (int)($options['gtv'] ?? $options['globalTokenVersion'] ?? 1);
        $resources = $options['res'] ?? $options['resources'] ?? [];

        if (!is_array($resources)) $resources = [];

        $payload = [
            'uid' => $userId,
            'typ' => 'refresh',
            'did' => $deviceId,
            'tv'  => $tokenVersion,
            'gtv' => $globalTokenVersion,
            'res' => $resources,
            'iat' => time(),
            'exp' => time() + $expirationSeconds
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }
    
    public function generateLoginToken(
        $userId,
        array $options = [],
        int $expirationSeconds = 3600
    ) {
        $deviceId = $options['did'] ?? null;
        if (!$deviceId) {
            throw new Exception('Device ID is required to generate login token');
        }

        $tokenVersion = (int)($options['tv'] ?? $options['tokenVersion'] ?? 1);
        $globalTokenVersion = (int)($options['gtv'] ?? $options['globalTokenVersion'] ?? 1);
        $resources = $options['resources'] ?? [];

        if (!is_array($resources)) $resources = [];

        $payload = [
            'uid' => $userId,
            'typ' => 'login',
            'did' => $deviceId,
            'tv'  => $tokenVersion,
            'gtv' => $globalTokenVersion,
            'res' => $resources,
            'iat' => time(),
            'exp' => time() + $expirationSeconds
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    /**
     * Generate JWT for availability check (email & phone)
     * Contains hashed OTP, expires in 60 mins
     * @param string $email
     * @param string $mobileNumber
     * @param string $otpHash - hashed verification code
     * @param int $expirationMinutes
     * @return string
     */
    public function generateAvailabilityToken($email, $mobileNumber, $otpHash, $expirationMinutes = 60)
    {
        $payload = [
            'typ' => 'availability_proof',
            'email' => $email,
            'mobileNumber' => $mobileNumber,
            'otp_hash' => $otpHash,
            'iat' => time(),
            'exp' => time() + ($expirationMinutes * 60)
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    /**
     * Verify availability token and submitted OTP code
     * @param string $token - JWT from client
     * @param string $submittedCode - plain 6-digit code
     * @return array|false - returns ['email' => ..., 'mobileNumber' => ...] on success
     */
    public function verifyAvailabilityAndCode($token, $submittedCode)
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, $this->algorithm));

            if (!isset($decoded->typ) || $decoded->typ !== 'availability_proof') {
                throw new Exception('Invalid token type');
            }

            if (!isset($decoded->otp_hash)) {
                return false;
            }

            // Verify the code
            if (!password_verify($submittedCode, $decoded->otp_hash)) {
                return false;
            }

            return [
                'email' => $decoded->email,
                'mobileNumber' => $decoded->mobileNumber
            ];

        } catch (Exception $e) {
            error_log('JWT verification failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * General token verification (low-level)
     * @param string $token
     * @return object|false
     */
    public function verify($token)
    {
        try {
            return JWT::decode($token, new Key($this->secretKey, $this->algorithm));
        } catch (Exception $e) {
            error_log('JWT decode error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if token is expired (without throwing)
     * @param string $token
     * @return bool
     */
    public function isExpired($token)
    {
        $decoded = $this->verify($token);
        return $decoded === false;
    }

    /**
     * Get unverified payload (use carefully!)
     * @param string $token
     * @return array
     * @throws Exception if invalid format
     */
    public function getPayloadUnsafe($token)
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Invalid JWT format');
        }

        $payload = json_decode(base64_decode($parts[1]), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid payload JSON');
        }

        return $payload;
    }

    /**
     * Generate random numeric code
     * @param int $length
     * @return string
     */
    public function generateVerificationCode($length = 6)
    {
        return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    /**
     * Get current logged-in user from Authorization header
     * @param string|null $token
     * @return object|null
     */
    public function getCurrentUser($token = null)
    {
        try {
            if (!$token) {
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
                if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                    $token = $matches[1];
                }
            }

            if (!$token) return null;

            $decoded = $this->verify($token);
            if ($decoded && isset($decoded->typ) && $decoded->typ === 'login') {
                return $decoded;
            }

            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function refreshFromRequest()
    {
        try {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

            if (empty($authHeader)) {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Authorization header missing',
                    'code' => 401
                ];
            }

            if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Invalid Authorization format',
                    'code' => 401
                ];
            }

            $refreshToken = $matches[1];
            return $this->refreshAccessToken($refreshToken);
        } catch (Exception $e) {
            error_log('RefreshFromRequest error: ' . $e->getMessage());
            return [
                'success' => false,
                'token' => null,
                'message' => 'Token refresh failed',
                'code' => 500
            ];
        }
    }

    /**
     * Generate a new access token from a valid refresh token
     * No DB calls — fast and stateless
     * @param string $refreshToken
     * @return array ['success' => bool, 'token' => string|null, 'message' => string, 'code' => int]
     */
    public function refreshAccessToken($refreshToken)
    {
        try {
            $decoded = $this->verify($refreshToken);
            if (!$decoded) {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Invalid refresh token',
                    'code' => 401
                ];
            }

            if (!isset($decoded->typ) || $decoded->typ !== 'refresh') {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Invalid token type. Expected refresh token.',
                    'code' => 401
                ];
            }

            if (isset($decoded->exp) && $decoded->exp < time()) {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Refresh token has expired. Please log in again.',
                    'code' => 401
                ];
            }

            $userId = $decoded->uid ?? null;
            if (!$userId) {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Invalid token payload',
                    'code' => 401
                ];
            }

            $deviceId = $decoded->did ?? null;
            if (!$deviceId) {
                return [
                    'success' => false,
                    'token' => null,
                    'message' => 'Device ID missing from refresh token',
                    'code' => 401
                ];
            }

            // Extract versions and permissions from the refresh token
            $tokenTv = $decoded->tv ?? 1;
            $tokenGtv = $decoded->gtv ?? 1;
            $resources = $decoded->res ?? [];

            // Generate new access token
            $newAccessToken = $this->generateLoginToken($userId, [
                'did' => $deviceId,
                'tv'  => $tokenTv,
                'gtv' => $tokenGtv,
                'res' => $resources
            ], (int)$_ENV['ACCESS_TOKEN_EXPIRY_SECS']);

            return [
                'success' => true,
                'token' => $newAccessToken,
                'message' => 'Access token refreshed successfully',
                'code' => 200
            ];

        } catch (Exception $e) {
            error_log('Token refresh error: ' . $e->getMessage());
            return [
                'success' => false,
                'token' => null,
                'message' => 'Token refresh failed',
                'code' => 500
            ];
        }
    }

    public function generatePasswordResetToken($email, $otpHash, $expirationMinutes = 10)
    {
        $payload = [
            'typ' => 'password_reset',
            'email' => $email,
            'otp_hash' => $otpHash,
            'iat' => time(),
            'exp' => time() + ($expirationMinutes * 60)
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    public function verifyPasswordResetToken($token, $submittedCode)
    {
        try {
            $decoded = $this->verify($token);
            if (!$decoded || $decoded->typ !== 'password_reset') {
                return ['valid' => false, 'message' => 'Invalid token'];
            }

            if (!password_verify($submittedCode, $decoded->otp_hash)) {
                return ['valid' => false, 'message' => 'Invalid or expired code'];
            }

            return ['valid' => true, 'email' => $decoded->email];
        } catch (Exception $e) {
            return ['valid' => false, 'message' => 'Token verification failed'];
        }
    }

    public function generateResetConfirmedToken($email)
    {
        $payload = [
            'typ' => 'reset_confirmed',
            'email' => $email,
            'iat' => time(),
            'exp' => time() + 300 // 5 minutes
        ];

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    public function verifyResetConfirmedToken($token)
    {
        try {
            $decoded = $this->verify($token);
            if ($decoded && $decoded->typ === 'reset_confirmed') {
                return $decoded;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Invalidate current device by incrementing its token version
     * @param int $userId
     * @param string $deviceId
     * @return bool
     */
    public function invalidateDeviceToken($userId, $deviceId)
    {
        try {
            $device = \Models\UserDevices::findFirst([
                'conditions' => 'userid = :uid: AND deviceid = :did:',
                'bind' => ['uid' => $userId, 'did' => $deviceId]
            ]);

            if (!$device) {
                return false;
            }

            // Increment token version → invalidates all existing tokens from this device
            $device->tokenversion = (int)$device->tokenversion + 1;
            $device->updatedat = date('Y-m-d H:i:s');
            $device->status = \Models\UserDevices::STATUS_SIGNEDOUT;

            return $device->save();
        } catch (Exception $e) {
            error_log('Logout failed: ' . $e->getMessage());
            return false;
        }
    }

    public function invalidateAllDevices($userId)
    {
        try {
            $devices = \Models\UserDevices::find([
                'conditions' => 'userid = :uid:',
                'bind' => ['uid' => $userId]
            ]);

            foreach ($devices as $device) {
                $device->tokenversion = (int)$device->tokenversion + 1;
                $device->status = \Models\UserDevices::STATUS_SIGNEDOUT;
                $device->updatedat = date('Y-m-d H:i:s');
                $device->save();
            }

            // Also increment global token version
            $user = \Models\Users::findFirst([
                'conditions' => 'intid = :uid:',
                'bind' => ['uid' => $userId]
            ]);

            if ($user) {
                $user->globaltokenversion = (int)$user->globaltokenversion + 1;
                $user->lastupdate = date('Y-m-d H:i:s');
                $user->save();
            }

            return true;
        } catch (Exception $e) {
            error_log('Global logout failed: ' . $e->getMessage());
            return false;
        }
    }

    public function generateQuoteToken(array $payload): string
    {
        $required = ['pid', 'prid', 'ppu', 'cur', 'qty', 'sid', 'usr'];
        foreach ($required as $field) {
            if (!isset($payload[$field])) {
                throw new Exception("Missing required field: {$field}");
            }
        }

        $payload['typ'] = 'quote';
        $payload['iat'] = time();
        $payload['exp'] = time() + ($payload['ttl'] ?? 300); // default 5 mins

        return JWT::encode($payload, $_ENV['QUOTE_SECRET'], $this->algorithm);
    }

    /**
     * Verify and decode a quote token
     * 
     * @param string $token The JWT token from client
     * @return array {
     *   success: bool,
     *   data: array|null (decoded payload),
     *   message: string,
     *   code: int (HTTP status)
     * }
     */
    public function verifyQuoteToken(string $token): array
    {
        try {
            // 1. Decode using QUOTE_SECRET (not JWT_SECRET)
            $decoded = JWT::decode($token, new Key($_ENV['QUOTE_SECRET'], $this->algorithm));

            // 2. Convert to array for easier handling
            $payload = (array)$decoded;

            // 3. Validate required claims
            $requiredClaims = ['typ', 'pid', 'prid', 'ppu', 'cur', 'qty', 'sid', 'usr', 'iat', 'exp'];
            foreach ($requiredClaims as $claim) {
                if (!isset($payload[$claim])) {
                    return [
                        'success' => false,
                        'data' => null,
                        'message' => "Invalid quote token: missing '{$claim}'",
                        'code' => 400
                    ];
                }
            }

            // 4. Check token type
            if ($payload['typ'] !== 'quote') {
                return [
                    'success' => false,
                    'data' => null,
                    'message' => 'Invalid token type. Expected "quote".',
                    'code' => 400
                ];
            }

            // 5. Check expiration
            $now = time();
            if ($payload['exp'] < $now) {
                return [
                    'success' => false,
                    'data' => null,
                    'message' => 'Quote has expired',
                    'code' => 400
                ];
            }

            // 6. Optional: Log verification (for audit)
            // error_log("Quote token verified: QID=" . ($payload['qid'] ?? 'N/A') . " | PID={$payload['pid']} | PRID={$payload['prid']}");

            return [
                'success' => true,
                'data' => $payload,
                'message' => 'Quote token is valid',
                'code' => 200
            ];

        } catch (\Firebase\JWT\ExpiredException $e) {
            error_log('Quote token expired: ' . $token);
            return [
                'success' => false,
                'data' => null,
                'message' => 'Quote has expired',
                'code' => 400
            ];
        } catch (\Firebase\JWT\SignatureInvalidException $e) {
            error_log('Quote token signature invalid: ' . $token);
            return [
                'success' => false,
                'data' => null,
                'message' => 'Invalid or tampered quote token',
                'code' => 400
            ];
        } catch (\UnexpectedValueException $e) {
            error_log('Quote token malformed JSON: ' . $token);
            return [
                'success' => false,
                'data' => null,
                'message' => 'Malformed quote token',
                'code' => 400
            ];
        } catch (\Exception $e) {
            error_log('Quote token verification failed: ' . $e->getMessage());
            return [
                'success' => false,
                'data' => null,
                'message' => 'Quote token verification failed',
                'code' => 500
            ];
        }
    }

    /**
     * BOUNCER - Light authentication, just token validation
     * Call this for basic token checks
     * @param string|null $authHeader - Optional, will get from HTTP_AUTHORIZATION if null
     * @return array - ['success' => bool, 'payload' => object|null, 'message' => string, 'code' => int]
     */
    public function bouncer($authHeader = null)
    {
        try {
            // Get Authorization header
            if (!$authHeader) {
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            }
            
            if (empty($authHeader)) {
                return [
                    'success' => false,
                    'payload' => null,
                    'message' => 'Authorization header missing',
                    'code' => 401
                ];
            }

            // Extract Bearer token
            if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                return [
                    'success' => false,
                    'payload' => null,
                    'message' => 'Invalid Authorization format',
                    'code' => 401
                ];
            }

            $token = $matches[1];

            // Decode JWT
            $decoded = $this->verify($token);
            if (!$decoded) {
                return [
                    'success' => false,
                    'payload' => null,
                    'message' => 'Invalid token',
                    'code' => 401
                ];
            }

            // Check if token is expired
            if (isset($decoded->exp) && $decoded->exp < time()) {
                return [
                    'success' => false,
                    'payload' => $decoded,
                    'message' => 'Token expired, please refresh',
                    'code' => 401
                ];
            }

            // Light auth passed!
            return [
                'success' => true,
                'payload' => $decoded,
                'message' => 'Token valid',
                'code' => 200
            ];

        } catch (Exception $e) {
            error_log('Bouncer auth error: ' . $e->getMessage());
            return [
                'success' => false,
                'payload' => null,
                'message' => 'Authentication failed',
                'code' => 500
            ];
        }
    }

    /**
     * LIFEGUARD - Heavy authentication with full user & device validation
     * Call this for sensitive operations
     * @param string|null $authHeader - Optional, will get from HTTP_AUTHORIZATION if null
     * @return array - ['success' => bool, 'user' => User|null, 'device' => UserDevice|null, 'message' => string, 'code' => int]
     */
    public function lifeguard($authHeader = null)
    {
        try {
            // Get Authorization header
            if (!$authHeader) {
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            }
            
            if (empty($authHeader)) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Authorization header missing',
                    'code' => 401
                ];
            }

            // Extract Bearer token
            if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Invalid Authorization format',
                    'code' => 401
                ];
            }

            $token = $matches[1];

            // Decode JWT
            $decoded = $this->verify($token);
            if (!$decoded) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Invalid or expired token',
                    'code' => 401
                ];
            }

            // Check if token is expired
            if (isset($decoded->exp) && $decoded->exp < time()) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Token expired, please refresh',
                    'code' => 401
                ];
            }

            // Get user ID
            $userId = $decoded->uid ?? null;
            if (!$userId) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Invalid token payload',
                    'code' => 401
                ];
            }

            // Find user record
            $user = \Models\Users::findFirst([
                'conditions' => 'intid = :uid:',
                'bind' => ['uid' => $userId]
            ]);

            if (!$user) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Token owner cannot be determined',
                    'code' => 401
                ];
            }

            // Check global token version
            $tokenGtv = $decoded->gtv ?? null;
            if ($tokenGtv != $user->globaltokenversion) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Token version mismatch, please login again',
                    'code' => 401
                ];
            }

            // Check user status and active key
            if ($user->status != \Models\Users::STATUS_VIRGIN) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Account not active',
                    'code' => 403
                ];
            }

            if ($user->activekey != 1) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Account suspended',
                    'code' => 403
                ];
            }

            // Get device ID from token and validate device
            $deviceId = $decoded->did ?? null;
            if (!$deviceId) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Device ID missing from token',
                    'code' => 401
                ];
            }

            $device = \Models\UserDevices::findFirst([
                'conditions' => 'userid = :uid: AND deviceid = :did:',
                'bind' => ['uid' => $user->ai, 'did' => $deviceId]
            ]);

            if (!$device) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Device not found',
                    'code' => 401
                ];
            }

            // Check token version matches device
            $tokenTv = $decoded->tv ?? null;
            if ($tokenTv != $device->tokenversion) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => $device,
                    'message' => 'Device token version mismatch',
                    'code' => 401
                ];
            }

            // Check device status
            if ($device->status != \Models\UserDevices::STATUS_ACTIVE) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => $device,
                    'message' => 'Device not active',
                    'code' => 403
                ];
            }

            // All checks passed!
            return [
                'success' => true,
                'user' => $user,
                'device' => $device,
                'message' => 'Authentication successful',
                'code' => 200
            ];

        } catch (Exception $e) {
            error_log('Lifeguard auth error: ' . $e->getMessage());
            return [
                'success' => false,
                'user' => null,
                'device' => null,
                'message' => 'Authentication failed',
                'code' => 500
            ];
        }
    }

    /**
     * THIS IS STILL EXPERIMENTAL NOT IN USE UNTIL HEAVILY NEEDED (IN FUTURE): USER BOUNCER AND LIFEGURAD
     * 
     * SESSION GUARD - For logout and session management
     * Allows suspended/deleted users to log out
     * Only checks: token validity, device, and token version
     * Does NOT check user status, activekey, verified, etc.
     *
     * @param string|null $authHeader
     * @return array ['success' => bool, 'user' => User|null, 'device' => UserDevice|null, 'message' => string, 'code' => int]
     */
    public function sessionGuard($authHeader = null)
    {
        try {
            // Get Authorization header
            if (!$authHeader) {
                $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            }
            
            if (empty($authHeader)) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Authorization header missing',
                    'code' => 401
                ];
            }

            // Extract Bearer token
            if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Invalid Authorization format',
                    'code' => 401
                ];
            }

            $token = $matches[1];

            // Decode JWT
            $decoded = $this->verify($token);
            if (!$decoded) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Invalid or expired token',
                    'code' => 401
                ];
            }

            // Check if token is expired
            if (isset($decoded->exp) && $decoded->exp < time()) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Token expired',
                    'code' => 401
                ];
            }

            // Get user ID
            $userId = $decoded->uid ?? null;
            if (!$userId) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'Invalid token payload',
                    'code' => 401
                ];
            }

            // Find user record (even if suspended/deleted)
            $user = \Models\Users::findFirst([
                'conditions' => 'intid = :uid:',
                'bind' => ['uid' => $userId]
            ]);

            if (!$user) {
                return [
                    'success' => false,
                    'user' => null,
                    'device' => null,
                    'message' => 'User not found',
                    'code' => 401
                ];
            }

            // Get device ID from token
            $deviceId = $decoded->did ?? null;
            if (!$deviceId) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Device ID missing from token',
                    'code' => 401
                ];
            }

            // Find device
            $device = \Models\UserDevices::findFirst([
                'conditions' => 'userid = :uid: AND deviceid = :did:',
                'bind' => ['uid' => $user->ai, 'did' => $deviceId]
            ]);

            if (!$device) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => null,
                    'message' => 'Device not found',
                    'code' => 401
                ];
            }

            // Check token version matches device
            $tokenTv = $decoded->tv ?? null;
            if ($tokenTv != $device->tokenversion) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => $device,
                    'message' => 'Device token version mismatch',
                    'code' => 401
                ];
            }

            // Check device status
            if ($device->status != \Models\UserDevices::STATUS_ACTIVE) {
                return [
                    'success' => false,
                    'user' => $user,
                    'device' => $device,
                    'message' => 'Device not active',
                    'code' => 403
                ];
            }

            // All session checks passed!
            // Even if user is suspended, deleted, etc.
            return [
                'success' => true,
                'user' => $user,
                'device' => $device,
                'message' => 'Session valid',
                'code' => 200
            ];

        } catch (Exception $e) {
            error_log('SessionGuard auth error: ' . $e->getMessage());
            return [
                'success' => false,
                'user' => null,
                'device' => null,
                'message' => 'Authentication failed',
                'code' => 500
            ];
        }
    }
}