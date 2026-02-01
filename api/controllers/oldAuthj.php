<?php

namespace App\Controllers;

use Phalcon\Di\Di;

class AuthController extends AaController
{
    public function signupold()
    {
        // Just show it's working for now
        $data = [
            'message' => 'Signup endpoint is working',
            'received_data' => $this->request->getJsonRawBody(true)
        ];
        
        return $this->responseService->success($data, 'Signup action called');
    }

    public function refresh()
    {
        $auth = $this->jwtService->refreshFromRequest();

        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        return $this->responseService->success([
            'accessToken' => $auth['token'],
            'accessTokenExpiryInSecs' => (int)$_ENV['ACCESS_TOKEN_EXPIRY_SECS']
        ], 'Access token refreshed');
    }

    public function forgotPassword()
    {
        $data = $this->request->getJsonRawBody(true);
        $email = trim($data['email'] ?? '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responseService->error('Valid email is required', 400);
        }

        // Find user
        $user = \Models\Users::findFirst([
            'conditions' => 'email = :email:',
            'bind' => ['email' => $email]
        ]);

        // Always return success even if user not found (security)
        if (!$user) {
            return $this->responseService->success([], 'If your email is registered, a reset link has been sent');
        }

        // Generate OTP
        $otp = $this->randno((int)$_ENV['OTP_DIGIT_COUNT']); // e.g. 6 digits
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        // Generate short-lived JWT (10 mins) with OTP hash
        $resetToken = $this->jwtService->generatePasswordResetToken($email, $otpHash, 10);

        // Send OTP via email
        $subject = 'Password Reset Code';
        $body = "<p>Your reset code: <strong>{$otp}</strong></p>
                <p>Valid for 10 minutes.</p>";

        $emailSent = $this->emailService->sendHtmlEmail($email, $subject, $body);

        if (!$emailSent) {
            error_log("Failed to send password reset email to {$email}");
            // Still return success (don't expose failure)
        }

        return $this->responseService->success([], 'If your email is registered, a reset link has been sent');
    }

    public function verifyResetCode()
    {
        $authHeader = $this->request->getHeader('Authorization');
        if (!preg_match('/Bearer\s+(.+)$/', $authHeader, $matches)) {
            return $this->responseService->error('Reset token required', 401);
        }

        $token = $matches[1];
        $data = $this->request->getJsonRawBody(true);
        $code = $data['code'] ?? null;

        if (!$code) {
            return $this->responseService->error('OTP code is required', 400);
        }

        // Verify token and code
        $result = $this->jwtService->verifyPasswordResetToken($token, $code);
        if (!$result['valid']) {
            return $this->responseService->error($result['message'], 401);
        }

        // Return a new, short-lived **reset-confirmed token**
        $confirmToken = $this->jwtService->generateResetConfirmedToken($result['email']);

        return $this->responseService->success([
            'confirmToken' => $confirmToken
        ], 'Code verified. You may now reset your password.');
    }

    public function resetPassword()
    {
        $authHeader = $this->request->getHeader('Authorization');
        if (!preg_match('/Bearer\s+(.+)$/', $authHeader, $matches)) {
            return $this->responseService->error('Authentication required', 401);
        }

        $token = $matches[1];
        $data = $this->request->getJsonRawBody(true);

        $newPassword = $data['newPassword'] ?? null;
        $confirmPassword = $data['confirmPassword'] ?? null;

        if (!$newPassword || !$confirmPassword) {
            return $this->responseService->error('Both passwords are required', 400);
        }

        if ($newPassword !== $confirmPassword) {
            return $this->responseService->error('Passwords do not match', 400);
        }

        [$valid, $msg] = $this->validatePassword($newPassword);
        if (!$valid) {
            return $this->responseService->error($msg, 400);
        }

        // Verify confirm token
        $decoded = $this->jwtService->verifyResetConfirmedToken($token);
        if (!$decoded) {
            return $this->responseService->error('Invalid or expired session', 401);
        }

        $email = $decoded->email ?? null;
        if (!$email) {
            return $this->responseService->error('Invalid token', 400);
        }

        $user = \Models\Users::findFirst([
            'conditions' => 'email = :email:',
            'bind' => ['email' => $email]
        ]);

        if (!$user) {
            return $this->responseService->error('User not found', 404);
        }

        // Update password
        $user->password = password_hash($newPassword, PASSWORD_DEFAULT);
        $user->globaltokenversion = (int)$user->globaltokenversion + 1; // invalidate all sessions
        $user->lastupdate = date('Y-m-d H:i:s');

        if (!$user->save()) {
            error_log('Password reset failed: ' . implode(', ', $user->getMessages()));
            return $this->responseService->error('Password reset failed', 500);
        }

        // Optional: log out all devices
        // $this->jwtService->invalidateAllDevices($user->ai);

        return $this->responseService->success([], 'Password reset successful. Please log in.');
    }

    public function logink()
    {
        // Files
        $portrait = $_FILES['portrait'] ?? null;
        $idFront  = $_FILES['idFront']  ?? null;
        $idBack   = $_FILES['idBack']   ?? null;
$files = compact('portrait', 'idFront', 'idBack');
        $uploader = new \Services\ImageUploaderService();
            $imageUrls = $uploader->uploadUserImages($files);
            var_dump($imageUrls);exit;
        // $devices = new \Models\UserDevices;

        // $devices->userid = 35;
        // $devices->status = 2;
        // $devices->deviceid = 'f425f4';
        // $devices->pushtoken = '23r23f';
        // $devices->tokenversion = 2;
        // $devices->lastlogin = date('Y-m-d H:i:s');
        // $devices->createdat = date('Y-m-d H:i:s');
        // $devices->updatedat = date('Y-m-d H:i:s');
        // $devices->save();

        // $user = new \Models\Users();

        // $user->ai = null; // let auto-increment handle it or set manually
        // $user->intid = 100123;
        // $user->name = 'Alice Johnson';
        // $user->email = 'alice@example.com';
        // $user->password = 'hashed_password_here'; // or plain text if needed
        // $user->phone = '555-1234';
        // $user->referralcode = 'ALICE123';
        // $user->globaltokenversion = 1;
        // $user->verified = 1;
        // $user->tierid = 2;
        // $user->status = 1;
        // $user->activekey = 1;
        // $user->createdat = date('Y-m-d H:i:s');
        // $user->lastupdate = date('Y-m-d H:i:s');
        // $user->lastlogin = date('Y-m-d H:i:s');
        // $user->detailsjson = json_encode(['lang' => 'en', 'onboarded' => true]);
        // $user->deviceId = 'f425f4xyz';
        // $user->countrycode = 'US';

        // $user->save();
//return $this->responseService->success('Email done!', $this->randno($_ENV['OTP_DIGIT_COUNT']));

    }

    public function checkAvailability()
    {
        $data = $this->request->getJsonRawBody(true);

        $email = $data['email'] ?? null;
        $mobileNumber = $data['mobileNumber'] ?? null;

        // Validate input
        [$emailValid, $emailMsg] = parent::validateEmail($email);
        if (!$emailValid) {
            return $this->responseService->error($emailMsg, 400);
        }

        [$mobileValid, $mobileMsg] = parent::validateMobileMiddleEast($mobileNumber);
        if (!$mobileValid) {
            return $this->responseService->error($mobileMsg, 400);
        }

        try {
            // Check availability
            $emailExists = \Models\Users::findFirst(['email = :email:', 'bind' => ['email' => $email]]);
            $phoneExists = \Models\Users::findFirst(['phone = :phone:', 'bind' => ['phone' => $mobileNumber]]);

            $emailAvailable = !$emailExists;
            $phoneNoAvailable = !$phoneExists;

            // Generate OTP
            $otpDigitCount = (int)($_ENV['OTP_DIGIT_COUNT'] ?? 4);
            $otp = $this->randno($otpDigitCount);
            $otpHash = password_hash($otp, PASSWORD_DEFAULT);

            // Generate JWT token
            $jwtToken = $this->jwtService->generateAvailabilityToken($email, $mobileNumber, $otpHash, 4);

            // // Prepare and send OTP email
            // $subject = 'Your Verification Code';
            // $body = "<p>Your verification code is: <strong>{$otp}</strong></p>
            //         <p>Valid for 4 minutes.</p>";

            // $emailSent = $this->emailService->sendHtmlEmail($email, $subject, $body);

            // if (!$emailSent) {
            //     return $this->responseService->error('Failed to send OTP email', 500);
            // }

            // Only on success: return response
            $payload = [
                'emailAvailable'   => $emailAvailable,
                'phoneNoAvailable' => $phoneNoAvailable,
                'useThisCode'      => $otp,
                'jwtToken'         => $jwtToken, // Note: typo? should be 'jwtToken'?
            ];

            return $this->responseService->success($payload, 'Availability check successful. OTP sent.');

        } catch (\Exception $e) {
            // Log error (optional)
            // $this->logger->error($e->getMessage());

            return $this->responseService->error('An unexpected error occurred', 500);
        }
    }

    public function login()
    {
        $data = $this->request->getJsonRawBody(true);

        $email = trim($data['email']) ?? null;
        $password = trim($data['password']) ?? null;
        $deviceId = trim($data['deviceId']) ?? null;

        // 1. Validate inputs
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responseService->error('Valid email is required', 400);
        }

        if (!$password) {
            return $this->responseService->error('Password is required', 400);
        }

        if (!$deviceId) {
            return $this->responseService->error('Device ID is required', 400);
        }

        // 2. Find user
        $user = \Models\Users::findFirst([
            'conditions' => 'email = :email:',
            'bind' => ['email' => $email]
        ]);

        if (!$user) {
            return $this->responseService->error('Invalid credentials', 401);
        }

        // 3. Check if user can use the app
        [$canUse, $message] = $this->userCanUse($user, 'login');
        if (!$canUse) {
            return $this->responseService->error($message, 401);
        }

        // 4. Verify password
        if (!password_verify($password, $user->password)) {
            return $this->responseService->error('Invalid credentials', 401);
        }

        // 5. Find or create device
        $device = \Models\UserDevices::findFirst([
            'conditions' => 'userid = :uid: AND deviceid = :did:',
            'bind' => ['uid' => $user->ai, 'did' => $deviceId]
        ]);

        $isNewDevice = false;

        if (!$device) {
            // First time using this device
            $device = new \Models\UserDevices();
            $device->userid = $user->ai;
            $device->deviceid = $deviceId;
            $device->pushtoken = '-';
            $device->tokenversion = 1;
            $device->status = \Models\UserDevices::STATUS_ACTIVE;
            $isNewDevice = true;
        }
        else
        {
            // 7. Increment token version (invalidates old tokens from this device)
            $device->tokenversion = (int)$device->tokenversion + 1;
        }

        // 6. Check if device is active
        if ($device->status != \Models\UserDevices::STATUS_ACTIVE) {
            return $this->responseService->error('Device access denied', 401);
        }

        // 8. Update last login
        $now = date('Y-m-d H:i:s');
        $device->lastlogin = $now;
        $device->updatedat = $now;

        if (!$device->save()) {
            error_log('Device update failed: ' . implode(', ', $device->getMessages()));
            return $this->responseService->error('Login failed: device update error', 500);
        }

        // 9. Update user last login
        $user->lastlogin = $now;
        $user->lastupdate = $now;
        $user->save(); // fire-and-forget, no need to fail login if this fails

        // 10. Prepare resources (you can customize per user)
        $resources = ['profile', 'settings'];

        // 11. Generate tokens
        try {
            $accessToken = $this->jwtService->generateLoginToken($user->intid, [
                'deviceId' => $device->deviceid,
                'tokenVersion' => $device->tokenversion,
                'globalTokenVersion' => $user->globaltokenversion,
                'resources' => $resources
            ], (int)$_ENV['ACCESS_TOKEN_EXPIRY_SECS']);

            $refreshToken = $this->jwtService->generateRefreshToken($user->intid, $device->deviceid, [
                'tokenVersion' => $device->tokenversion,
                'globalTokenVersion' => $user->globaltokenversion,
                'resources' => $resources
            ], (int)$_ENV['REFRESH_TOKEN_EXPIRY_SECS']);

        } catch (Exception $e) {
            error_log('Token generation failed: ' . $e->getMessage());
            return $this->responseService->error('Login failed: token generation error', 500);
        }

        // 12. Return success
        return $this->responseService->success([
            'user' => [
                'id' => $user->intid,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'tierId' => $user->tierid
            ],
            'tokens' => [
                'accessToken' => $accessToken,
                'refreshToken' => $refreshToken,
                'accessTokenExpiryInSecs' => (int)$_ENV['ACCESS_TOKEN_EXPIRY_SECS'],
                'refreshTokenExpiryInSecs' => (int)$_ENV['REFRESH_TOKEN_EXPIRY_SECS']
            ],
            'device' => [
                'id' => $device->deviceid,
                'is_new' => $isNewDevice,
                'tokenVersion' => $device->tokenversion
            ]
        ], 'Login successful');
    }

    public function signup()
    {
        // Get JSON + files
        // $data = $this->request->getJsonRawBody(true);

        // $name         = $data['name'] ?? null;
        // $email        = $data['email'] ?? null;
        // $password     = $data['password'] ?? null;
        // $countryCode  = $data['countryCode'] ?? null;
        // $mobileNumber = $data['mobileNumber'] ?? null;
        // $deviceId     = $data['deviceId'] ?? null;
        // $otpCode      = $data['otpCode'] ?? null;

        // Detect if multipart (form data)
        if (!isset($_POST['name']) && $this->request->hasFiles()) {
            return $this->responseService->error('No form data received', 400);
        }

        // Get form fields from $_POST
        $name         = $_POST['name']        ?? null;
        $email        = $_POST['email']       ?? null;
        $password     = $_POST['password']    ?? null;
        $countryCode  = $_POST['countryCode'] ?? null;
        $mobileNumber = parent::cleanMobileForSystem($_POST['mobileNumber']) ?? null;
        $deviceId     = $_POST['deviceId']    ?? null;
        $otpCode      = $_POST['otpCode']     ?? null;

        // Files
        $portrait = $_FILES['portrait'] ?? null;
        $idFront  = $_FILES['idFront']  ?? null;
        $idBack   = $_FILES['idBack']   ?? null;
//var_dump(!$this->isEmailAvailable($email)); var_dump(!$this->isPhoneAvailable($mobileNumber));exit;
        if (!$this->isEmailAvailable($email)) {
            return $this->responseService->error('Email is no longer available', 409);
        }

        if (!$this->isPhoneAvailable($mobileNumber)) {
            return $this->responseService->error('Phone number is no longer available', 409);
        }

        foreach (['portrait', 'idFront', 'idBack'] as $field) {
            $file = ${$field};
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                return $this->responseService->error(ucfirst($field) . ' image upload failed', 400);
            }

            $size = $file['size'];
            if ($size === 0 || $size > 20 * 1024 * 1024) { // 5MB max
                return $this->responseService->error(ucfirst($field) . ' must be between 1KB and 20MB', 400);
            }

            $mime = mime_content_type($file['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])) {
                return $this->responseService->error(ucfirst($field) . ' must be a valid image (JPG, PNG, WEBP)', 400);
            }
        }

        // Validate all inputs
        [$nameValid, $nameMsg] = parent::validateName($name);
        if (!$nameValid) return $this->responseService->error($nameMsg, 400);

        [$emailValid, $emailMsg] = parent::validateEmail($email);
        if (!$emailValid) return $this->responseService->error($emailMsg, 400);

        [$passValid, $passMsg] = parent::validatePassword($password);
        if (!$passValid) return $this->responseService->error($passMsg, 400);

        [$countryValid, $countryMsg] = parent::validateCountryCode($countryCode);
        if (!$countryValid) return $this->responseService->error($countryMsg, 400);

        [$mobileValid, $mobileMsg] = parent::validateMobileMiddleEast($mobileNumber);
        if (!$mobileValid) return $this->responseService->error($mobileMsg, 400);

        if (!$deviceId) {
            return $this->responseService->error('Device ID is required', 400);
        }

        if (!$otpCode) {
            return $this->responseService->error('OTP code is required', 400);
        }

        // Validate image files
        $files = compact('portrait', 'idFront', 'idBack');
        foreach ($files as $type => $file) {
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                return $this->responseService->error(ucfirst($type) . ' image is required', 400);
            }
        }

        // Extract JWT from Authorization header
        // $authHeader = $this->request->getHeader('Authorization');
        // if (!preg_match('/Bearer\s+(.+)$/', $authHeader, $matches)) {
        //     return $this->responseService->error('Authorization token missing', 401);
        // }

        // $jwtToken = $matches[1];

        // // Verify OTP and get proof
        // $proof = $this->jwtService->verifyAvailabilityAndCode($jwtToken, $otpCode);
        // if (!$proof) {
        //     return $this->responseService->error('Invalid or expired OTP', 401);
        // }

        // // Confirm email and phone match
        // if ($proof['email'] !== $email || $proof['mobileNumber'] !== $mobileNumber) {
        //     return $this->responseService->error('Email or phone does not match availability check', 400);
        // }

        // All validations passed so we proceed

        try {
            // Upload images
            $uploader = new \Services\ImageUploaderService();
            $imageUrls = $uploader->uploadUserImages($files);

            // Build detailsjson
            $details = [
                'signup_upload_images' => [
                    'portrait' => $imageUrls['portrait'],
                    'idFront'  => $imageUrls['idFront'],
                    'idBack'   => $imageUrls['idBack']
                ]
            ];

            $detailsJson = $this->je($details); // Use parent's JSON encoder

            // Create user
            $user = new \Models\Users();
            $user->intid             = $this->generateIntId();
            $user->name              = $name;
            $user->email             = $email;
            $user->password          = password_hash($password, PASSWORD_DEFAULT);
            $user->phone             = $this->cleanMobileForSystem($mobileNumber);
            $user->countrycode       = $this->cleanMobileForSystem($countryCode);// ltrim($countryCode, '+'); store as 971
            $user->referralcode      = $this->generateReferralCode();
            $user->globaltokenversion = '1';
            $user->verified          = \Models\Users::VERIFIED_NO;
            $user->tierid            = '1';
            $user->status            = \Models\Users::STATUS_REGISTERED;
            $user->activekey         = $user->active_key();
            $user->createdat         = date('Y-m-d H:i:s');
            $user->lastupdate        = $user->createdat;
            $user->lastlogin         = $user->createdat;
            $user->detailsjson       = $detailsJson;
            //$user->deviceId          = $deviceId;

            if (!$user->save()) {
                $messages = $user->getMessages();
                error_log('New user creation failed: ' . implode(', ', $messages));
                return $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
                return $this->responseService->error('Registration failed. Please try again.', 500);
            }

            // if (!$user->save()) {
            //     $messages = $user->getMessages();
            //     return $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
            // }

            // Save device
            $userDevice = new \Models\UserDevices();
            $userDevice->userid       = $user->ai;
            $userDevice->status       = \Models\UserDevices::STATUS_ACTIVE;
            $userDevice->deviceid     = $deviceId;
            $userDevice->pushtoken    = '-';
            $userDevice->tokenversion = '1';
            $userDevice->lastlogin    = $user->createdat;
            $userDevice->createdat    = $user->createdat;
            $userDevice->updatedat    = $user->createdat;

            if (!$userDevice->save()) {
                error_log('Device save failed: ' . implode(', ', $userDevice->getMessages()));
                $messages = $userDevice->getMessages();
                return $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
            }

            // Generate tokens
            $accessToken  = $this->jwtService->generateLoginToken($user->intid, [], $_ENV['ACCESS_TOKEN_EXPIRY_SECS']);
            $refreshToken = $this->jwtService->generateRefreshToken($user->intid, $_ENV['REFRESH_TOKEN_EXPIRY_SECS']);

            return $this->responseService->success([
                'user' => [
                    'id' => $user->intid,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => 'Registered'
                ],
                'tokens' => [
                    'accessToken' => $accessToken,
                    'refreshToken' => $refreshToken,
                    'accessTokenExpiryInSecs' => $_ENV['ACCESS_TOKEN_EXPIRY_SECS'],
                    'refreshTokenExpiryInSecs' => $_ENV['REFRESH_TOKEN_EXPIRY_SECS'],
                ]
            ], 'Signup successful');

        } catch (Exception $e) {
            error_log('Signup failed: ' . $e->getMessage());
            return $this->responseService->error('Registration failed', 500);
        }
    }

//     public function checkAvailability()
//     {
//         // Get JSON data
//         $data = $this->request->getJsonRawBody(true);

//         $email = $data['email'] ?? null;
//         $mobileNumber = $data['mobileNumber'] ?? null;
//         //$this->jwtService
//         // Validate email
//         [$emailValid, $emailMsg] = parent::validateEmail($email);
//         if (!$emailValid) {
//             return $this->responseService->error($emailMsg, 400);
//         }

//         // Validate mobile
//         [$mobileValid, $mobileMsg] = parent::validateMobileMiddleEast($mobileNumber);
//         if (!$mobileValid) {
//             return $this->responseService->error($mobileMsg, 400);
//         }

//         // Check if email exists
//         $emailExists = \Models\Users::findFirst(['email = :email:', 'bind' => ['email' => $email]]);
//         $emailAvailable = !$emailExists;

//         // Check if phone number exists
//         $phoneExists = \Models\Users::findFirst(['phone = :phone:', 'bind' => ['phone' => $mobileNumber]]);
//         $phoneNoAvailable = !$phoneExists;
// $otpHash = password_hash($this->randno($_ENV['OTP_DIGIT_COUNT']), PASSWORD_DEFAULT);
//         // Generate mock JWT token (or use real one later)
//         $jwtToken = $this->jwtService->generateAvailabilityToken($email, $mobileNumber, $otpHash, 4);

//         $payload = [
//             'emailAvailable'   => $emailAvailable,
//             'phoneNoAvailable' => $phoneNoAvailable,
//             'jwToken'         => $jwtToken
//         ];

//         return $this->responseService->success($payload, 'Availability check successful');
//     }



    public function logina()
    {
        // Get JSON data
        $data = $this->request->getJsonRawBody(true);

        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if (!$email || !$password) {
            return $this->responseService->error('Email and password required', 400);
        }

        $payload = [
            'user_email' => $email,
            'token'      => 'mock_jwt_token_12345',
            'message'    => 'Login endpoint is working'
        ];

        return $this->responseService->success($payload, 'Login successful (mock)');
    }
    
    public function forgotPasswordk()
    {
        $email = $this->request->getPost('email');
        
        if (!$email) {
            return $this->responseService->error('Email is required', 400);
        }
        
        $data = [
            'email' => $email,
            'message' => 'Forgot password endpoint is working'
        ];
        
        return $this->responseService->success($data, 'Password reset email sent (mock)');
    }

    /**
     * Check if user can proceed (not suspended, terminated, etc.)
     * @param \Models\Users $user
     * @param string $context - for logging
     * @return array [bool success, string message]
     */
    private function userCanUse($user, $context = 'login')
    {
        if (!$user) {
            return [false, 'User not found'];
        }

        $status = $user->status;

        if ($status == \Models\Users::STATUS_SUSPENDEDED) {
            return [false, 'Account is suspended'];
        }

        if ($status == \Models\Users::STATUS_TERMINATED) {
            return [false, 'Account has been terminated'];
        }

        if ($status == \Models\Users::STATUS_DELETED) {
            return [false, 'Account has been deleted'];
        }

        if ($user->activekey != 1) {
            return [false, 'Account is inactive'];
        }

        if ($user->verified != \Models\Users::VERIFIED_YES) {
            return [false, 'Email not verified'];
        }

        return [true, 'User can proceed'];
    }

    /**
     * Check if email is available (not taken by active user)
     * @param string $email
     * @return bool
     */
    private function isEmailAvailable($email)
    {
        $email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        if (!$email) return false;

        $user = \Models\Users::findFirst([
            'conditions' => 'email = :email:',
            'bind' => ['email' => $email]
        ]);

        return !empty($user) === false;
    }

    /**
     * Check if phone number is available
     * @param string $mobileNumber
     * @return bool
     */
    private function isPhoneAvailable($mobileNumber)
    {
        $mobileNumber = trim($mobileNumber);

        $user = \Models\Users::findFirst([
            'conditions' => 'phone = :phone:',
            'bind' => ['phone' => $mobileNumber]
        ]);

        return !empty($user) === false;
    }

    private function generateIntId()
    {
        do {
            // Generate a random integer in the specified billion-range
            $id = rand(1000000000, 1999999999);

            // Check if it's already taken in the Users table
            $exists = \Models\Users::findFirst([
                'conditions' => 'intid = :iid:',
                'bind'       => ['iid' => $id],
            ]);
            // some Phalcon versions return false/null/empty — !empty covers them
        } while (!empty($exists));

        return $id;
    }

    private function generateReferralCode($length = 6)
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $l = strlen($chars) - 1;

        do {
            // Generate a random code
            $id = '';
            for ($i = 0; $i < $length; $i++) {
                $id .= $chars[random_int(0, $l)];
            }

            // Check if it already exists in Users table
            $exists = \Models\Users::findFirst([
                'conditions' => 'referralcode = :code:',
                'bind'       => ['code' => $id],
            ]);
        } while (!empty($exists));

        return $id;
    }

}























////////////////////////////
////////////////////////////
/////////////////////////////
////////////////////////////
// 
// /*

/*
public function signup()
    {
        // Detect if multipart (form data)
        if (!isset($_POST['name']) && $this->request->hasFiles()) {
            return $this->responseService->error('No form data received', 400);
        }

        // Get form fields from $_POST
        $name         = $_POST['name']        ?? null;
        $email        = $_POST['email']       ?? null;
        $password     = $_POST['password']    ?? null;
        $countryCode  = $_POST['countryCode'] ?? null;
        $mobileNumber = parent::cleanMobileForSystem($_POST['mobileNumber']) ?? null;
        $deviceId     = $_POST['deviceId']    ?? null;
        $otpCode      = $_POST['otpCode']     ?? null;

        // Files
        $portrait = $_FILES['portrait'] ?? null;
        $idFront  = $_FILES['idFront']  ?? null;
        $idBack   = $_FILES['idBack']   ?? null;
//var_dump(!$this->isEmailAvailable($email)); var_dump(!$this->isPhoneAvailable($mobileNumber));exit;
        if (!$this->isEmailAvailable($email)) {
            return $this->responseService->error('Email is no longer available', 409);
        }

        if (!$this->isPhoneAvailable($mobileNumber)) {
            return $this->responseService->error('Phone number is no longer available', 409);
        }

        foreach (['portrait', 'idFront', 'idBack'] as $field) {
            //$file = ${$field};
            $file = $_FILES[$field] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {//var_dump($_FILES[$field]);exit;
                return $this->responseService->error(ucfirst($field) . ' image upload failed', 400);
            }

            $maxImageSize = $_ENV['MAX_IMAGE_UPLOAD_MB'] ?? 1;
            $size = $file['size'];
            if ($size === 0 || $size > $maxImageSize * 1024 * 1024) { // 5MB max
                return $this->responseService->error(ucfirst($field) . ' must be between 1KB and ' . $maxImageSize . 'MB max', 400);
            }

            $mime = mime_content_type($file['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])) {
                return $this->responseService->error(ucfirst($field) . ' must be a valid image (JPG, PNG, WEBP)', 400);
            }
        }

        // Validate all inputs
        [$nameValid, $nameMsg] = parent::validateName($name);
        if (!$nameValid) return $this->responseService->error($nameMsg, 400);

        [$emailValid, $emailMsg] = parent::validateEmail($email);
        if (!$emailValid) return $this->responseService->error($emailMsg, 400);

        [$passValid, $passMsg] = parent::validatePassword($password);
        if (!$passValid) return $this->responseService->error($passMsg, 400);

        [$countryValid, $countryMsg] = parent::validateCountryCode($countryCode);
        if (!$countryValid) return $this->responseService->error($countryMsg, 400);

        [$mobileValid, $mobileMsg] = parent::validateMobileMiddleEast($mobileNumber);
        if (!$mobileValid) return $this->responseService->error($mobileMsg, 400);

        if (!$deviceId) {
            return $this->responseService->error('Device ID is required', 400);
        }

        if (!$otpCode) {
            return $this->responseService->error('OTP code is required', 400);
        }

        // Validate image files
        $files = compact('portrait', 'idFront', 'idBack');
        foreach ($files as $type => $file) {
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                return $this->responseService->error(ucfirst($type) . ' image is required', 400);
            }
        }

        // Extract JWT from Authorization header
        // $authHeader = $this->request->getHeader('Authorization');
        // if (!preg_match('/Bearer\s+(.+)$/', $authHeader, $matches)) {
        //     return $this->responseService->error('Authorization token missing', 401);
        // }

        // $jwtToken = $matches[1];

        // // Verify OTP and get proof
        // $proof = $this->jwtService->verifyAvailabilityAndCode($jwtToken, $otpCode);
        // if (!$proof) {
        //     return $this->responseService->error('Invalid or expired OTP', 401);
        // }

        // // Confirm email and phone match
        // if ($proof['email'] !== $email || $proof['mobileNumber'] !== $mobileNumber) {
        //     return $this->responseService->error('Email or phone does not match availability check', 400);
        // }

        // All validations passed so we proceed

        try {
            // Upload images
            $uploader = new \Services\ImageUploaderService();
            $imageUrls = $uploader->uploadUserImages($files);

            // Build detailsjson
            $details = [
                'signup_upload_images' => [
                    'portrait' => $imageUrls['portrait'],
                    'idFront'  => $imageUrls['idFront'],
                    'idBack'   => $imageUrls['idBack']
                ]
            ];

            $detailsJson = $this->je($details); // Use parent's JSON encoder

            // Create user
            $user = new \Models\Users();
            $user->intid             = $this->generateIntId();
            $user->firstname         = $name;
            $user->email             = $email;
            $user->password          = password_hash($password, PASSWORD_DEFAULT);
            $user->phone             = $this->cleanMobileForSystem($mobileNumber);
            $user->countrycode       = $this->cleanMobileForSystem($countryCode);// ltrim($countryCode, '+'); store as 971
            $user->referralcode      = $this->generateReferralCode();
            $user->globaltokenversion = '1';
            $user->verified          = \Models\Users::VERIFIED_NO;
            $user->tierid            = '1';
            $user->status            = \Models\Users::STATUS_REGISTERED;
            $user->activekey         = $user->active_key();
            $user->createdat         = date('Y-m-d H:i:s');
            $user->lastupdate        = $user->createdat;
            $user->lastlogin         = $user->createdat;
            $user->detailsjson       = $detailsJson;
            //$user->deviceId          = $deviceId;

            if (!$user->save()) {
                $messages = $user->getMessages();
                error_log('New user creation failed: ' . implode(', ', $messages));
                return$email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        if (!$email) return false; $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
                return $this->responseService->error('Registration failed. Please try again.', 500);
            }

            // if (!$user->save()) {
            //     $messages = $user->getMessages();
            //     return $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
            // }

            // Save device
            $userDevice = new \Models\UserDevices();
            $userDevice->userid       = $user->ai;
            $userDevice->status       = \Models\UserDevices::STATUS_ACTIVE;
            $userDevice->deviceid     = $deviceId;
            $userDevice->pushtoken    = '-';
            $userDevice->tokenversion = '1';
            $userDevice->lastlogin    = $user->createdat;
            $userDevice->createdat    = $user->createdat;
            $userDevice->updatedat    = $user->createdat;

            if (!$userDevice->save()) {
                error_log('Device save failed: ' . implode(', ', $userDevice->getMessages()));
                $messages = $userDevice->getMessages();
                return $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
            }

            // Generate tokens
            $accessToken  = $this->jwtService->generateLoginToken($user->intid, [
                                'did' => $deviceId,
                                'tv'  => 1,
                                'gtv' => 1,
                                'res' => ['profile']
                            ], $_ENV['ACCESS_TOKEN_EXPIRY_SECS']);
            $refreshToken = $this->jwtService->generateRefreshToken($user->intid, $deviceId, [
                                'did' => $deviceId,
                                'tv'  => 1,
                                'gtv' => 1,
                                'res' => ['profile']
                            ], $_ENV['REFRESH_TOKEN_EXPIRY_SECS']);

            return $this->responseService->success([
                'user' => [
                    'id' => $user->intid,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => 'Registered',
                    'image_urls' => $imageUrls
                ],
                'tokens' => [
                    'accessToken' => $accessToken,
                    'refreshToken' => $refreshToken,
                    'accessTokenExpiryInSecs' => $_ENV['ACCESS_TOKEN_EXPIRY_SECS'],
                    'refreshTokenExpiryInSecs' => $_ENV['REFRESH_TOKEN_EXPIRY_SECS'],
                ]
            ], 'Signup successful');

        } catch (Exception $e) {
            error_log('Signup failed: ' . $e->getMessage());
            return $this->responseService->error('Registration failed', 500);
        }
    }

    */