<?php

namespace Controllers;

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

    public function creator()
    {
        
        //var_dump($this->walletService->takeAmount('1206876655', '14.45', 'For 9ja', 'jam', '321', 'NGN'));exit;
        exit('I made it nwankwe!');
        //var_dump($this->walletService->giva());exit; fromDB(int $dbValue, string $currency, bool $withSymbol = false)
        // var_dump($this->walletService->giveAmount(int $userid, float $amount, string $reason, string $reftype, string $refid, string $currency = 'AED'));exit;
        //var_dump(\Models\HoldingCharges::createTestCharges(12345, 67890));exit;

        // var_dump(\Models\HoldingCharges::createTestCharges(
        //     $holdingId = 100001,      // holdingid (public ID)
        //     $userId = 200001,         // userid
        //     $productId = 300001,      // productid  
        //     $vaultId = 400001,        // vaultid
        //     $holdingFk = 1            // holdingfk (internal PK)
        // ));

       // var_dump($testChargeIds = \Models\HoldingCharges::createQuickTestCharges());exit;

       //var_dump(\Models\HoldingCharges::advanceNextTimeById(14, 48));exit;

       //var_dump(\Models\HoldingCharges::backdateNextTimeById(15, '2024-01-01 00:00:00'));exit;

       //var_dump(\Models\HoldingCharges::createMockStorageCharge(1003, 2003, 3003, 4003, 1));exit;

       //var_dump(\Models\HoldingCharges::listStorageCharges());exit;

       //var_dump($mockCharge = \Models\HoldingCharges::createMockTaxCharge(1005, 2005, 3005, 4005, 1));exit;


       $goldProduct = \Models\Products::ensureDefaultGold();

        if ($goldProduct) {
            echo "Default Gold product is ready! Product ID: " . $goldProduct->productid;
        } else {
            echo "Failed to create default Gold product";
        }

        exit;

       $purchaseData = [
            'buy' => ['currency' => 'AED'],
            'purchase' => ['quantity' => 17.39] // 10.5 grams
        ];


       //var_dump($mockCharge = \Models\HoldingCharges::createMockDeliveryCharge(1006, 2006, 3006, 4006, 1));exit;

       //var_dump($mockCharge = \Models\HoldingCharges::createDeliveryChargeFlat($purchaseData, 1013, 2013, 3013, 4013, 1));exit;

       //var_dump($mockCharge = \Models\HoldingCharges::createMockTaxCharge(1014, 2014, 3014, 4014, 1));exit;

       //var_dump($mockCharge = \Models\HoldingCharges::createMockStorageCharge(1003, 2003, 3003, 4003, 1));exit;

       var_dump($mockCharge = \Models\HoldingChargeso::createMockStorageCharge(1007, 2007, 3007, 4007, 1));exit;

       $cargeRow = \Models\HoldingCharges::findFirst(46);
       //var_dump($cargeRow->ai);exit; $taxCharge->applyTaxCharge(150.00, "VAT on gold purchase");

       //$cargeRow->processStorageCharge();
       //$cargeRow->calculateAndAccrueCharge();
       //$cargeRow->applyTaxCharge(500.00, "VAT on gold purchase");
       $cargeRow->calculateAndAccrueCharge();

       //$cargeRow->applyTaxChargeAuto(500.00, "VAT on gold purchase");

       //var_dump($cargeRow->detailsjson);exit;
       //var_dump(\Models\DBMoneyFormat::fromDBFormatted($cargeRow->accruedamount, 'JPY'));exit;

        //var_dump(\Models\CountryCodes::codeToName('USA'));exit;
        //var_dump(\Models\DBMoneyFormat::fromDBFormatted(238900, 'AED'));exit;

        //var_dump($this->walletService->giveAmount( 1907267242, 8.37, 'for the good of mankind', 1, 888888, 'RUB'));exit;
        // var_dump($this->walletService->takeAmount( 1907267242, 20.22, 'reverse for the good of mankind', 1, 888888, 'CHF'));exit;
        // var_dump(toIso8601Utc('2025-08-27 05:49:48')); echo ' <<<<>>> <<>>>>' ;
        // var_dump(toApiDateTime('2025-08-27 05:49:48'));exit;1907267242
        //echo var_dump($this->userService->getProfile(1907267242));exit;
        // echo var_dump($this->userService->updateProfile(1907267242, $this->request->getJsonRawBody(true)));exit;
        //var_dump($this->request->getJsonRawBody(true));exit;1377594417
        //echo var_dump($this->addressService->addAddress(41, $this->request->getJsonRawBody(true))); exit;
        //echo var_dump($this->addressService->setDefaultAddress(41, 'xeecb')); exit;
        //echo var_dump($this->addressService->getDefaultAddress(41)); exit;
        //echo var_dump($this->addressService->updateAddress(41, 'xeecb', $this->request->getJsonRawBody(true))); exit;
        //echo var_dump($this->addressService->deleteAddress(41, 'rmfwc')); exit;
        //echo var_dump($this->addressService->getAddresses(3)); exit;
        //echo var_dump($this->priceService->getPricesForApp(333, 'NGN')); exit;
        //echo $this->priceService->setApiPrice(222, 224.9876667987, 'USD', 'https://malagbini.co.uk/api-call?key=idf84u48ru4');
        //echo $this->priceService->setAdminPrice(333, 554, 'USD', '10', '15.34', 1001, date('Y-m-d H:i:s', strtotime('+3 hours')));
        
        //setApiPrice(int $productId, float $rateValue, string $currency, string $sourceRef = null)
        
        //setAdminPrice(int $productId, float $rateValue, string $currency, string $markupBuy, string $markupSell, int $adminUserId): Prices
        // $data = $this->request->getJsonRawBody(true);
        // $from = $data['from'] ?? null;
        // $to = $data['to'] ?? null;
        
        // echo $from . ' from DB is: ' . \Models\DBMoneyFormat::fromDB($from, 'USD') . '...........'; //($amount, $currency, $inputFormat = 'unit')
        // echo $to . ' to DB is: ' . \Models\DBMoneyFormat::toDB($to, 'USD');
        // $accessToken = $this->jwtService->generateLoginToken('', [
        //         'did' => '9999',99877.989898
        //         'tv' => 1,
        //         'gtv' => 1,
        //         'res' => 2
        //     ], 80);

        // $refreshToken = $this->jwtService->generateRefreshToken(999, 616, [
        //         'tv' => 1,
        //         'gtv' => 1,
        //         'res' => 2
        //     ], 40);

        
        

        // return $this->responseService->success([
        //     'user' => [
        //         'access' => $accessToken,
        //         'refresh' => $refreshToken,
        //     ],
        // ], 'You token are ready');

    }

    public function checki()
    {
        //$this->jwtService->bouncer($_SERVER);
        var_dump($auth = $this->jwtService->bouncer());var_dump([[[]]]);
        var_dump($auth = $this->jwtService->lifeguard());
        exit;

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

    public function changePassword()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $user = $auth['user'];
        $data = $this->request->getJsonRawBody(true);

        $current = $data['currentPassword'] ?? null;
        $newPass = $data['newPassword'] ?? null;
        $confirm = $data['confirmPassword'] ?? null;

        if (empty(trim($current)) || empty(trim($newPass)) || empty(trim($confirm))) {
            return $this->responseService->error('All fields required', 400);
        }

        if ($newPass !== $confirm) {
            return $this->responseService->error('Passwords do not match', 400);
        }

        if (!password_verify($current, $user->password)) {
            return $this->responseService->error('Current password is incorrect', 400);
        }

        if (password_verify($newPass, $user->password)) {
            return $this->responseService->error('New password must be different', 400);
        }

        [$valid, $msg] = $this->validatePassword($newPass);
        if (!$valid) {
            return $this->responseService->error($msg, 400);
        }

        $user->password = password_hash($newPass, PASSWORD_DEFAULT);
        $user->globaltokenversion = (int)$user->globaltokenversion + 1;
        $user->lastupdate = date('Y-m-d H:i:s');
        $user->save();

        return $this->responseService->success([], 'Password changed. Logged out of all devices.');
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
        $otp = $this->randno((int)$_ENV['OTP_DIGIT_COUNT']); // e.g. 4 digits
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

        $payload = [
                'useThisCode'      => $otp,
                'jwtToken'         => $resetToken
            ];

        return $this->responseService->success($payload, 'If your email is registered, a reset link has been sent:' . $otp);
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
        // $user->phonecode = 'US';

        // $user->save();
//return $this->responseService->success('Email done!', $this->randno($_ENV['OTP_DIGIT_COUNT']));

    }

    public function checkAvailability()
    {
        $data = $this->request->getJsonRawBody(true);

        $email = $data['email'] ?? null;
        $mobileNumber = $data['mobileNumber'] ?? null;
        $phoneCode = $data['phoneCode'] ?? null;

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
            // Normalize email
            $email = strtolower(trim($email));
            $mobileNumber = parent::cleanMobileForSystem($mobileNumber);

            // Check availability
            $emailExists = \Models\Users::findFirst(['email = :email:', 'bind' => ['email' => $email]]);
            $phoneExists = \Models\Users::findFirst(['phone = :phone:', 'bind' => ['phone' => $mobileNumber]]);

            $tmobileNumber = ltrim($mobileNumber, '+');
            $tphoneCode = !empty($phoneCode) ?? ltrim($phoneCode, '+');
            if ((!$phoneExists) && (strpos($tmobileNumber, $tphoneCode) !== false)) {
                    
                    $pos   = strpos($tmobileNumber, (int)$tphoneCode);
                    $cutMobileNumber = substr($tmobileNumber, $pos + strlen($tphoneCode));
                    $phoneExists = \Models\Users::findFirst(['phone = :phone:', 'bind' => ['phone' => $cutMobileNumber]]);

            }

            // Return specific error if already taken
            // if ($emailExists) {
            //     return $this->responseService->error('This email is no longer available', 409);
            // }

            // if ($phoneExists) {
            //     return $this->responseService->error('This phone number is no loner available', 409);
            // }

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
                'useThisCode'      => ($emailAvailable && $phoneNoAvailable) ? $otp :'-',
                'jwtToken'         => ($emailAvailable && $phoneNoAvailable) ? $jwtToken :'-', // Note: typo? should be 'jwtToken'?
            ];

            //return $this->responseService->success($payload, 'Availability check successful. OTP sent.');
            $respMsg = ($emailAvailable && $phoneNoAvailable) ? 'Availability check successful. OTP sent.':'';
            return $this->responseService->success($payload, $respMsg);

        } catch (\Exception $e) {
            // Log error (optional)
            // $this->logger->error($e->getMessage());

            return $this->responseService->error('An unexpected error occurred', 500);
        }
    }

    public function login()
    {
        $data = $this->request->getJsonRawBody(true);

        $email = isset($data['email']) ? trim($data['email']) : null;
        $password = isset($data['password']) ? trim($data['password']) : null;
        $deviceId = isset($data['deviceId']) ? trim($data['deviceId']) : null;

        // 1. Validate inputs
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responseService->error('Valid email is required', 400);
        }

        if (!$password) {
            return $this->responseService->error('Password is required: (password)', 400);
        }

        if (!$deviceId) {
            return $this->responseService->error('Device ID is required: (deviceId)', 400);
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
        [$canUse, $message] = $this->userCanUseApp($user, 'login');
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
        $now = date('Y-m-d H:i:s');

        if (!$device) {
            // First time using this device
            $device = new \Models\UserDevices();
            $device->userid = $user->ai;
            $device->status = \Models\UserDevices::STATUS_ACTIVE;
            $device->deviceid = $deviceId;
            $device->pushtoken = '-';
            $device->tokenversion = 1;
            $device->createdat = $now;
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
                'did' => $device->deviceid,
                'tv' => $device->tokenversion,
                'gtv' => $user->globaltokenversion,
                'res' => $resources
            ], (int)$_ENV['ACCESS_TOKEN_EXPIRY_SECS']);

            $refreshToken = $this->jwtService->generateRefreshToken($user->intid, $device->deviceid, [
                'tv' => $device->tokenversion,
                'gtv' => $user->globaltokenversion,
                'res' => $resources
            ], (int)$_ENV['REFRESH_TOKEN_EXPIRY_SECS']);

        } catch (Exception $e) {
            error_log('Token generation failed: ' . $e->getMessage());
            return $this->responseService->error('Login failed: token generation error', 500);
        }

        // 12. Return success
        return $this->responseService->success([
            'user' => [
                'id' => $user->intid,
                'name' => $user->firstname,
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
        // Detect if multipart (form data)
        if (!isset($_POST['name']) && $this->request->hasFiles()) {
            return $this->responseService->error('No form data received', 400);
        }

        // Get form fields from $_POST
        $name         = $_POST['name']        ?? null;
        $firstname    = $_POST['firstname']   ?? null;
        $surname      = $_POST['surname']     ?? null;
        $otherNames   = $_POST['otherNames']  ?? null;
        $email        = $_POST['email']       ?? null;
        $password     = $_POST['password']    ?? null;
        $phoneCode  = $_POST['phoneCode'] ?? null;
        $mobileNumber = parent::cleanMobileForSystem($_POST['mobileNumber']) ?? null;
        $deviceId     = $_POST['deviceId']    ?? null;
        $otpCode      = $_POST['otpCode']     ?? null;

        // Image files
        $portrait = $_FILES['portrait'] ?? null;
        $idFront  = $_FILES['idFront']  ?? null;
        $idBack   = $_FILES['idBack']   ?? null;

        if ($email) {
            $email = strtolower($email); // Normalize to lowercase
        }

        if (!$this->isEmailAvailable($email)) {
            return $this->responseService->error('Email is no longer available', 409);
        }

        if (!$this->isPhoneAvailable($mobileNumber)) {
            return $this->responseService->error('Phone number is no longer available', 409);
        }

        foreach (['portrait', 'idFront', 'idBack'] as $field) {
            $file = $_FILES[$field] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                return $this->responseService->error(ucfirst($field) . ' image upload failed', 400);
            }

            $maxImageSize = $_ENV['MAX_IMAGE_UPLOAD_MB'] ?? 1;
            $size = $file['size'];
            if ($size === 0 || $size > $maxImageSize * 1024 * 1024) {
                return $this->responseService->error(ucfirst($field) . ' must be between 1KB and ' . $maxImageSize . 'MB max', 400);
            }

            $mime = mime_content_type($file['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])) {
                return $this->responseService->error(ucfirst($field) . ' must be a valid image (JPG, PNG, WEBP)', 400);
            }
        }
        
        // Fallback: parse from $name only if firstname not provided
        if (!$firstname && $name) {
            $parsed = $this->parseNameParts($name);

            $firstname  = $parsed['firstname'];
            $surname    = $parsed['surname'];    // only set if >=2 parts
            $otherNames = $parsed['otherNames']; // only set if >2 parts
        }

        // ---- VALIDATE RAW INPUT FIRST ----
        [$nameValid, $nameMsg] = parent::validateName($firstname);
        if (!$nameValid) return $this->responseService->error($nameMsg, 400);

        [$emailValid, $emailMsg] = parent::validateEmail($email);
        if (!$emailValid) return $this->responseService->error($emailMsg, 400);

        [$passValid, $passMsg] = parent::validatePassword($password);
        if (!$passValid) return $this->responseService->error($passMsg, 400);

        [$countryValid, $countryMsg] = parent::validateCountryCode($phoneCode);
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

        // ---- CLEAN NAME CASE AFTER VALIDATION ----
        $firstname  = self::cleanNameCase($firstname);
        $surname    = self::cleanNameCase($surname);
        $otherNames = self::cleanNameCase($otherNames);
        $name       = self::cleanNameCase($name); // for legacy fullName in details

        // All validations passed so we proceed
        try {
            // Upload images
            $uploader = new \Services\ImageUploaderService();
            $imageUrls = $uploader->uploadUserImages($files);

            // Build detailsjson
            // $details = [
            //     'signup_upload_images' => [
            //         'portrait' => $imageUrls['portrait'],
            //         'idFront'  => $imageUrls['idFront'],
            //         'idBack'   => $imageUrls['idBack']
            //     ]
            // ];

            // $details['surname']     = $surname ?? '';
            // $details['otherNames']  = $otherNames ?? '';
            // $details['fullName']    = $name ? trim($name) : '';

            // $detailsJson = $this->je($details);

            // Create user
            $user = new \Models\Users();
            $user->intid             = $this->generateIntId();
            $user->firstname         = trim($firstname); // only firstname in column
            $user->email             = $email;
            $user->password          = password_hash($password, PASSWORD_DEFAULT);
            $user->phone             = $this->cleanMobileForSystem($mobileNumber);
            $user->phonecode         = $this->cleanMobileForSystem($phoneCode);
            $user->referralcode      = $this->generateReferralCode();
            $user->globaltokenversion = '1';
            $user->verified          = \Models\Users::VERIFIED_NO;
            $user->tierid            = '1';
            $user->status            = \Models\Users::STATUS_REGISTERED;
            $user->activekey         = $user->active_key();
            $user->createdat         = date('Y-m-d H:i:s');
            $user->lastupdate        = $user->createdat;
            $user->lastlogin         = $user->createdat;
            //$user->detailsjson       = $detailsJson;

            if (!$user->save()) {
                $messages = $user->getMessages();
                error_log('New user creation failed: ' . implode(', ', $messages));
                return $this->responseService->error('User save failed: ' . implode(', ', $messages), 500);
                return $this->responseService->error('Registration failed. Please try again.', 500);
            }

            // Create UserProperties record
            $userProperties = new \Models\UserProperties();
            $userProperties->userid = $user->intid;
            $userProperties->status = \Models\UserProperties::STATUS_ACTIVE;
            $userProperties->dob = null;
            $userProperties->gender = null;

            // Fetching to save the countryName and countryCode
            $countryResult = \Models\CountryCodes::processCountryData($_POST, [], false); // empty existing data

            if (!$countryResult['success']) {
                return $this->responseService->error($countryResult['message'], 400);
            }

            // Move the old "details" content into otherpropertiesjson
            $otherProperties = [
                'signup_upload_images' => [
                    'portrait' => $imageUrls['portrait'],
                    'idFront'  => $imageUrls['idFront'],
                    'idBack'   => $imageUrls['idBack']
                ]
            ];

            // Include surname, otherNames if they exist or empty if not
            $otherProperties['surname'] = $surname ?:'';
            $otherProperties['otherNames'] = $otherNames ?:'';
            if ($name)          $otherProperties['fullName'] = trim($name);

            // Merge country data if available
            if (!empty($countryResult['data'])) {
                $otherProperties = array_merge($otherProperties, $countryResult['data']);
            }

            if ($name) {
                $otherProperties['fullName'] = trim($name);
            }

            $userProperties->otherpropertiesjson = $this->je($otherProperties); // assuming je() is json encode helper
            $userProperties->createdat = $user->createdat;
            $userProperties->updatedat = $user->createdat;

            if (!$userProperties->save()) {
                error_log('UserProperties save failed: ' . implode(', ', $userProperties->getMessages()));
                return $this->responseService->error('User profile setup failed. Please contact support.', 500);
            }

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
                    'firstname' => $user->firstname,
                    'surname' => $surname,
                    'otherNames' => $otherNames,
                    'email' => $user->email,
                    'status' => 'Registered',
                    'imageUrls' => $imageUrls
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

    /**
     * POST /auth/logout
     * Invalidate current device token
     * Uses getCurrentUser() — minimal, stateless, works for all users
     */
    public function logout()
    {
        // Get decoded JWT (uid, did, tv, gtv)
        $decoded = $this->jwtService->getCurrentUser();
        if (!$decoded) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userId = $decoded->uid;
        $deviceId = $decoded->did;

        if (!$userId || !$deviceId) {
            return $this->responseService->error('Invalid token', 401);
        }

        // Now invalidate this device
        $success = $this->jwtService->invalidateDeviceToken($userId, $deviceId);

        if ($success) {
            return $this->responseService->success([], 'Logged out successfully');
        }

        return $this->responseService->error('Logout failed', 500);
    }

    /**
     * POST /auth/logout-all
     * Log out user from all devices
     * Uses bouncer() — allows suspended/deleted users to terminate all sessions
     */
    public function logoutAllDevices()
    {
        $auth = $this->jwtService->bouncer();
        if (!$auth['success']) {
            return $this->responseService->error($auth['message'], $auth['code']);
        }

        $decoded = $auth['payload'];
        $userId = $decoded->uid ?? null;

        if (!$userId) {
            return $this->responseService->error('Invalid token', 401);
        }

        // Invalidate all devices and increment global token version
        $success = $this->jwtService->invalidateAllDevices($userId);

        if ($success) {
            return $this->responseService->success([], 'Logged out of all devices');
        }

        return $this->responseService->error('Logout failed', 500);
    }

    public function deleteAccount()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $user = $auth['user'];
        $input = $this->request->getJsonRawBody(true);

        // Verify password
        if (empty($input['password']) || !password_verify($input['password'], $user->password)) {
            return $this->responseService->error('Invalid password', 401);
        }

        $db = $this->getDI()->get('db');
        $db->begin();

        try {
            // 1. Check obligations — now via model methods
            if (\Models\Holdings::hasActiveHoldings($user->ai)) {
                return $this->responseService->error('Cannot delete: You have active gold holdings. Sell or deliver first.', 400);
            }

            if (\Models\Deliveries::hasPendingDelivery($user->ai)) {
                return $this->responseService->error('Cannot delete: You have a pending delivery.', 400);
            }

            if (\Models\Wallets::hasPositiveBalance($user->ai)) {
                return $this->responseService->error('Cannot delete: Your wallet has a balance. Withdraw first.', 400);
            }

            // 2. Load UserProperties
            $props = \Models\UserProperties::findFirst(['ai' => $user->ai]);
            if (!$props) {
                throw new \Exception("User properties not found");
            }

            // 3. Archive email
            $other = $this->getOtherProperties($props);
            $other['archived'] = $other['archived'] ?? [];
            $other['archived']['original_email'] = $user->email;
            $other['archived']['deleted_at'] = date('Y-m-d H:i:s');
            $other['archived']['deleted_by'] = 'user_request';

            $props->otherpropertiesjson = json_encode($other);
            $props->status = \Models\UserProperties::STATUS_INACTIVE;
            $props->updatedat = date('Y-m-d H:i:s');

            if (!$props->save()) {
                throw new \Exception("Failed to update user properties");
            }

            // 4. Anonymize email
            $user->email = 'closed-' . $user->intid . '@' . $_ENV['APP_DOMAIN'];
            $user->status = \Models\Users::STATUS_DELETED;
            $user->globaltokenversion = (int)$user->globaltokenversion + 1;
            $user->updatedat = date('Y-m-d H:i:s');

            if (!$user->save()) {
                throw new \Exception("Failed to delete user");
            }

            // 5. Block original email
            $this->blockEmailReuse($other['archived']['original_email']);

            $db->commit();

            // 6. Send confirmation
            $this->sendDeletionConfirmation($other['archived']['original_email']);

            return $this->responseService->success([], 'Account deleted successfully.');

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Account deletion failed for user {$user->ai}: " . $e->getMessage());
            return $this->responseService->error('Account deletion failed', 500);
        }
    }

    public function logina()
    {
        // Get JSON data
        $data = $this->request->getJsonRawBody(true);
$email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        if (!$email) return false;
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
    private function userCanUseApp($user, $context = 'login')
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
        $user = false;
        if($email = filter_var(trim($email), FILTER_VALIDATE_EMAIL))
        {
            $user = \Models\Users::findFirst([
                'conditions' => 'email = :email:',
                'bind' => ['email' => $email]
            ]);
        }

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

    /**
     * Extract and decode otherpropertiesjson safely
     */
    private function getOtherProperties(\Models\UserProperties $props): array
    {
        return $props->otherpropertiesjson
            ? json_decode($props->otherpropertiesjson, true)
            : [];
    }

    /**
     * Prevent original email from being reused
     */
    private function blockEmailReuse(string $email): void
    {
        $sql = "INSERT IGNORE INTO blocked_emails (email, blocked_at) VALUES (?, ?)";
        $this->getDI()->get('db')->execute($sql, [$email, date('Y-m-d H:i:s')]);
    }

    /**
     * Send confirmation email
     */
    private function sendDeletionConfirmation(string $email): void
    {
        $subject = 'Your Account Has Been Deleted';
        $body = "<p>Your account has been successfully deleted.</p>
                <p>All your data has been securely archived.</p>
                <p>If you need support, reference: closed-{$this->jwtService->lifeguard()['user']->intid}</p>";

        $this->emailService->sendHtmlEmail($email, $subject, $body);
    }

}