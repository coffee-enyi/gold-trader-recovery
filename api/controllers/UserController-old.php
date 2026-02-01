<?php

namespace Controllers;

use Phalcon\Mvc\Controller;
use Models\Users;
use Models\UserProperties;
use Services\AddressService;
use Exception;

class UserController extends AaController
{
    private $addressService;
    private $responseService;

    public function onConstruct()
    {
        $this->addressService = new AddressService();
        $this->responseService = $this->getDI()->get('responseService');
    }

    // /**
    //  * GET /user/profile
    //  * Return basic user profile info
    //  */
    // public function getProfile()
    // {
    //     $user = $this->auth->getUser();

    //     $props = UserProperties::findFirst(['conditions' => 'ai = ?0', 'bind' => [$user->ai]]);
    //     if (!$props) {
    //         return $this->responseService->error('Profile not found', 500);
    //     }

    //     $json = $props->otherpropertiesjson ? json_decode($props->otherpropertiesjson, true) : [];

    //     $data = [
    //         'intid'       => $user->intid,
    //         'firstname'   => $user->firstname,
    //         'email'       => $user->email,
    //         'phone'       => $user->phone,
    //         'countrycode' => $user->countrycode,
    //         'dob'         => $props->dob,
    //         'gender'      => $props->gender,
    //         'addresses'   => array_values($json['addresses'] ?? []),
    //         'preferences' => $json['preferences'] ?? []
    //     ];

    //     return $this->responseService->success($data, 'Profile retrieved successfully');
    // }

    /**
     * Get full user profile including personal details and custom fields
     */
    public function getProfile($userid)
    {
        $di = Di::getDefault();

        // Get core user data
        $user = Users::findFirst($userid);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }

        // Get extended properties
        $props = UserProperties::findFirst(['userid = :uid:', 'bind' => ['uid' => $userid]]);
        $json = $props ? $this->getOtherProperties($props) : [];

        // Build profile with ALL required fields
        $profile = [
            'userId'         => $user->intid,
            'referralCode'   => $user->referralcode ?? '',
            'verified'       => (int)$user->verified === (int)Users::VERIFIED_YES,
            'countryName'    => $json['countryName'] ?? '',     // Can be updated later
            'countryCode'    => $json['countryCode'] ?? '',     // e.g., NG, AE, GB
            'createdAt'      => $user->createdat,
            'phoneNumber'    => $user->phone ?? '',
            'phoneCode'      => $user->phonecode ?? '',         // From Users table (e.g., 234)
            'firstName'      => $json['firstName'] ?? '',
            'surname'        => $json['surname'] ?? '',
            'otherNames'     => $json['otherNames'] ?? '',
            'dateOfBirth'    => $json['dateOfBirth'] ?? '',     // Blank at first — user fills in app
            'gender'         => $json['gender'] ?? '',          // Blank at first
            'email'          => $user->email,
            'others'         => $json['others'] ?? []           // Custom preferences
        ];

        return [
            'success' => true,
            'data' => $profile
        ];
    }

    /**
     * PUT /user/profile
     * Update name, phone, dob, gender
     */
    public function updateProfile()
    {
        $user = $this->auth->getUser();
        $input = $this->request->getJsonRawBody(true);

        $db = $this->getDI()->get('db');
        $db->begin();

        try {
            // Update Users table
            if (isset($input['firstname'])) {
                $user->firstname = trim($input['firstname']);
            }
            if (isset($input['phone'])) {
                $user->phone = trim($input['phone']);
            }

            if (!$user->save()) {
                throw new Exception("Failed to update user");
            }

            // Update UserProperties
            $props = UserProperties::findFirst(['ai' => $user->ai]);
            if (!$props) {
                throw new Exception("User properties not found");
            }

            $json = $props->otherpropertiesjson ? json_decode($props->otherpropertiesjson, true) : [];

            if (isset($input['dob'])) {
                $props->dob = $input['dob'];
            }
            if (isset($input['gender']) && in_array($input['gender'], ['1', '2'])) {
                $props->gender = $input['gender'];
            }

            if (isset($input['preferences']) && is_array($input['preferences'])) {
                $json['preferences'] = array_merge($json['preferences'] ?? [], $input['preferences']);
                $props->otherpropertiesjson = json_encode($json);
            }

            if (!$props->save()) {
                throw new Exception("Failed to update properties");
            }

            $db->commit();
            return $this->responseService->success([], 'Profile updated successfully');

        } catch (Exception $e) {
            $db->rollback();
            return $this->responseService->error('Update failed', 500);
        }
    }

    /**
     * GET /user/addresses
     * Return list of user's addresses
     */
    public function getAddresses()
    {
        $user = $this->auth->getUser();
        $result = $this->addressService->getAddresses($user->ai);

        if (!$result['success']) {
            return $this->responseService->error($result['message'], 500);
        }

        return $this->responseService->success([
            'addresses' => $result['addresses']
        ], 'Addresses retrieved successfully');
    }

    /**
     * POST /user/addresses
     * Add a new address
     */
    public function addAddress()
    {
        $user = $this->auth->getUser();
        $input = $this->request->getJsonRawBody(true);

        $required = ['title', 'fullname', 'phone', 'address_line1', 'city', 'state'];
        $errors = [];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                $errors[$field] = ucfirst($field) . ' is required';
            }
        }

        if (!empty($errors)) {
            return $this->responseService->validationError($errors);
        }

        $result = $this->addressService->addAddress($user->ai, $input);

        if ($result['success']) {
            return $this->responseService->created([
                'key' => $result['key'],
                'address' => $result['address']
            ], 'Address added successfully');
        }

        return $this->responseService->error($result['message'], 500);
    }

    /**
     * PUT /user/addresses/{key}
     * Update an existing address
     */
    public function updateAddress($key)
    {
        $user = $this->auth->getUser();
        $input = $this->request->getJsonRawBody(true);

        $result = $this->addressService->updateAddress($user->ai, $key, $input);

        if ($result['success']) {
            return $this->responseService->success([
                'address' => $result['address']
            ], 'Address updated successfully');
        }

        if ($result['message'] === 'Address not found') {
            return $this->responseService->notFound($result['message']);
        }

        return $this->responseService->error($result['message'], 500);
    }

    /**
     * DELETE /user/addresses/{key}
     * Remove an address
     */
    public function deleteAddress($key)
    {
        $user = $this->auth->getUser();

        $result = $this->addressService->deleteAddress($user->ai, $key);

        if ($result['success']) {
            return $this->responseService->noContent('Address deleted successfully');
        }

        if ($result['message'] === 'Address not found') {
            return $this->responseService->notFound($result['message']);
        }

        return $this->responseService->error($result['message'], 500);
    }
}