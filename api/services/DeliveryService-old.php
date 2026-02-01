<?php

namespace Services;

use Models\Deliveries;
use Services\StorageMovementService;

class DeliveryService
{
    private $storageMovementService;

    public function __construct()
    {
        // $this->storageMovementService = new StorageMovementService();
    }

    /**
     * Initiate delivery from a completed buy order
     */
    public function initiateFromOrder($order, ?int $addressId): ?Deliveries
    {
        $delivery = new Deliveries();
        $delivery->deliveryid = 'del-' . $this->generateShortId(); // e.g., del-883746291
        $delivery->orderfk = $order->ai;
        $delivery->userid = $order->userid;
        $delivery->holdingfk = null; // set if delivering from vault holding
        $delivery->addressjson = $this->getUserAddress($order->userid, $addressId);
        $delivery->status = Deliveries::STATUS_PENDING;
        $delivery->estimateddays = (int)($_ENV['DELIVERY_DAYS'] ?? 3);
        $delivery->trackingcode = null;
        $delivery->createdat = date('Y-m-d H:i:s');
        $delivery->updatedat = date('Y-m-d H:i:s');

        if (!$delivery->save()) {
            return null;
        }

        // Log movement: order > delivery
        $this->storageMovementService->logWithdraw(
            $order->ai,
            $order->userid,
            $order->productfk,
            0,
            'order',
            'delivery',
            $order->quantity,
            $order->totalamount,
            $order->currency
        );

        return $delivery;
    }

    /**
     * Initiate delivery from an existing vault holding
     */
    public function initiateFromHolding(int $holdingId, int $adminUserId): ?Deliveries
    {
        $holding = \Models\Holdings::findFirst($holdingId);
        if (!$holding || $holding->status != \Models\Holdings::STATUS_ACTIVE) {
            return null;
        }

        $user = \Models\Users::findFirst($holding->userid);

        $delivery = new Deliveries();
        $delivery->deliveryid = 'del-' . $this->generateShortId();
        $delivery->orderfk = 0;
        $delivery->userid = $holding->userid;
        $delivery->holdingfk = $holding->ai;
        $delivery->addressjson = $this->getDefaultUserAddress($holding->userid);
        $delivery->status = Deliveries::STATUS_PENDING;
        $delivery->estimateddays = (int)($_ENV['DELIVERY_DAYS'] ?? 3);
        $delivery->trackingcode = null;
        $delivery->createdat = date('Y-m-d H:i:s');
        $delivery->updatedat = date('Y-m-d H:i:s');

        if (!$delivery->save()) {
            return null;
        }

        // Update holding status
        $holding->status = \Models\Holdings::STATUS_RELEASED;
        $holding->updatedat = date('Y-m-d H:i:s');
        $holding->save();

        // Log movement: vault → delivery
        $this->storageMovementService->logWithdraw(
            0,
            $holding->userid,
            $holding->productfk,
            $holding->ai,
            'vault',
            'delivery',
            $holding->quantity,
            $holding->acquisition_value,
            'USD' // could be stored in holding
        );

        return $delivery;
    }

    /**
     * Update delivery status and set tracking
     */
    public function updateStatus(string $deliveryId, int $status, ?string $trackingCode = null): bool
    {
        $delivery = Deliveries::findFirst([
            'conditions' => 'deliveryid = :did:',
            'bind' => ['did' => $deliveryId]
        ]);

        if (!$delivery) {
            return false;
        }

        $delivery->status = $status;
        if ($trackingCode) {
            $delivery->trackingcode = $trackingCode;
        }
        $delivery->updatedat = date('Y-m-d H:i:s');

        return $delivery->save();
    }

    /**
     * Extract numeric part from deliveryid like 'del-883746291'
     */
    public function extractId(string $input): ?int
    {
        $parts = explode('-', $input);
        if (count($parts) !== 2 || $parts[0] !== 'del' || !is_numeric($parts[1])) {
            return null;
        }
        return (int)$parts[1];
    }

    private function generateShortId(): int
    {
        do {
            $id = random_int(1000000000, 1099999999);
            $exists = Deliveries::count([
                'conditions' => 'deliveryid = ?0',
                'bind' => ["del-$id"]
            ]);
        } while ($exists > 0);

        return $id;
    }

    // private function generateShortId(): int
    // {
    //     return random_int(100000000, 999999999);
    // }

    private function getUserAddress(int $userid, ?int $addressId): array
    {
        // Fetch from UserAddresses or fallback
        $address = \Models\UserAddresses::findFirst($addressId ?? 0);
        if (!$address) {
            $address = \Models\UserAddresses::findFirst(['userid = ?0', 'bind' => [$userid]]);
        }

        if (!$address) {
            return [
                'fullname' => 'User ' . $userid,
                'phone' => 'N/A',
                'street' => 'Not provided',
                'city' => 'N/A',
                'state' => 'N/A',
                'country' => 'NG',
                'postal' => ''
            ];
        }

        return [
            'fullname' => $address->fullname,
            'phone' => $address->phone,
            'street' => $address->address_line1,
            'city' => $address->city,
            'state' => $address->state,
            'country' => $address->country,
            'postal' => $address->postal_code
        ];
    }

    private function getDefaultUserAddress(int $userid): array
    {
        return $this->getUserAddress($userid, null);
    }
}