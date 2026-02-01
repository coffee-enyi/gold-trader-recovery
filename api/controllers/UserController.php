<?php

namespace Controllers;

// use Phalcon\Mvc\Controller;
use Services\UserService;
use App\Services\ResponseService;
use App\Services\JwtService;

class UserController extends AaController
{
    // protected $userService;
    // protected $responseService;
    // protected $jwtService;
    // protected $request;

    // public function onConstruct()
    // {
    //     $this->responseService = $this->di->getShared('responseService');
    //     $this->jwtService      = $this->di->getShared('jwtService');
    //     $this->request         = $this->di->getShared('request');
    //     $this->userService     = $this->di->getShared('userService');
    // }

    /**
     * GET /user/profile
     * Get full user profile
     */
    public function getProfile(): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;//$auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $result = $this->userService->getProfile($userid);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 500);
        }

        return $this->responseService->success($result['data'], 'Profile retrieved');
    }

    /**
     * PUT /user/profile
     * Update editable profile fields
     *
     * Payload:
     * {
     *   "firstName": "Chinedu",
     *   "surname": "Okeke",
     *   "dateOfBirth": "1990-05-15",
     *   "gender": "male",           // "male", "female", "other"
     *   "fullname": "Chinedu Okeke",
     *   "others": {
     *     "favoriteColor": "blue"
     *   },
     *   "deleteOtherFields": ["temp_key", "old_data"]
     * }
     */
    public function updateProfile(): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;//$auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $input = $this->request->getJsonRawBody(true);
        if (!is_array($input)) {
            return $this->responseService->error('Invalid JSON input', 400);
        }

        $result = $this->userService->updateProfile($userid, $input);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 400);
        }

        return $this->responseService->success(null, 'Profile updated successfully');
    }

    /**
     * GET /user/addresses
     * Get all addresses (delegated to UserService)
     */
    public function getAddresses(): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;// $auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $result =$this->userService->getAddresses($userid);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 500);
        }

        return $this->responseService->success([
            'hasAddress' => $result['hasAddress'] ?? false,
            'addresses' => $result['addresses']
        ], 'Address fetch successful');
    }

    /**
     * POST /user/address
     * Add new address (delegated)
     */
    public function addAddress(): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;// $auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $input = $this->request->getJsonRawBody(true);
        if (!is_array($input)) {
            return $this->responseService->error('Invalid JSON input', 400);
        }

        $result = $this->userService->addAddress($userid, $input);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 400);
        }

        return $this->responseService->success(['address' => $result['address']], 'Address added');
    }

    /**
     * PUT /user/address/{id}
     * Update existing address
     */
    public function updateAddress(string $id): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;// $auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $input = $this->request->getJsonRawBody(true);
        if (!is_array($input)) {
            return $this->responseService->error('Invalid JSON input', 400);
        }

        $result = $this->userService->updateAddress($userid, $id, $input);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 400);
        }

        return $this->responseService->success(['address' => $result['address'] ?? []], 'Address updated');
    }

    /**
     * DELETE /user/address/{id}
     * Delete an address
     */
    public function deleteAddress(string $id): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;// $auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $result = $this->userService->deleteAddress($userid, $id);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 400);
        }

        return $this->responseService->success(null, 'Address deleted');
    }

    /**
     * PUT /user/address/{id}/default
     * Set default address
     */
    public function setDefaultAddress(string $id): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;// $auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $result = $this->userService->setDefaultAddress($userid, $id);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 400);
        }

        return $this->responseService->success(null, 'Default address set');
    }

    /**
     * GET /user/address/default
     * Get default address
     */
    public function getDefaultAddress(): \Phalcon\Http\Response
    {
        // $auth = $this->jwtService->bouncer();
        // if (!$auth['success']) {
        //     return $this->responseService->error('Authentication required', 401);
        // }

        $userid = 1907267242;// $auth['payload']->uid ?? null;
        if (!$userid) {
            return $this->responseService->error('User ID missing', 400);
        }

        $result = $this->userService->getDefaultAddress($userid);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 404);
        }

        return $this->responseService->success(['address' => $result['address']], 'Default address retrieved');
    }
}