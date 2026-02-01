<?php

namespace Services;

use Models\Deliveries;
use Models\Holdings;
use AaService;

class DeliveryService extends AaService
{
    public function onConstruct()
    {
        // Dependencies auto-injected via AaService::__get()
        // $this->storageMovementService
    }

    /**
     * Initiate delivery from order (e.g., immediate delivery)
     */
    public function initiateFromOrder($order, ?int $addressId): ?Deliveries
    {
        $delivery = new Deliveries();
        $delivery->deliveryid = 'del-' . $this->generateShortId();
        $delivery->orderfk = $order->ai;
        $delivery->userid = $order->userid;
        $delivery->holdingfk = null;
        $delivery->addressjson = $this->getUserAddress($order->userid, $addressId);
        $delivery->status = Deliveries::STATUS_PENDING;
        $delivery->estimateddays = (int)($_ENV['DELIVERY_DAYS'] ?? 3);
        $delivery->trackingcode = null;
        $delivery->createdat = $this->nowtime();
        $delivery->updatedat = $this->nowtime();

        if (!$delivery->save()) {
            return null;
        }

        $this->storageMovementService->logWithdraw(
            orderfk: $order->ai,
            userid: $order->userid,
            productfk: $order->productfk,
            holdingfk: 0,
            sourcetype: 'order',
            destinationtype: 'delivery',
            quantity: $order->quantity,
            amount: $order->totalamount,
            currency: $order->currency
        );

        return $delivery;
    }

    /**
     * Initiate delivery from existing holding
     */
    public function initiateFromHolding(int $holdingId, int $adminUserId): ?Deliveries
    {
        $holding = Holdings::findFirst($holdingId);
        if (!$holding || $holding->status != Holdings::STATUS_ACTIVE) {
            return null;
        }

        $delivery = new Deliveries();
        $delivery->deliveryid = 'del-' . $this->generateShortId();
        $delivery->orderfk = 0;
        $delivery->userid = $holding->userid;
        $delivery->holdingfk = $holding->ai;
        $delivery->addressjson = $this->getDefaultUserAddress($holding->userid);
        $delivery->status = Deliveries::STATUS_PENDING;
        $delivery->estimateddays = (int)($_ENV['DELIVERY_DAYS'] ?? 3);
        $delivery->trackingcode = null;
        $delivery->createdat = $this->nowtime();
        $delivery->updatedat = $this->nowtime();

        if (!$delivery->save()) {
            return null;
        }

        $holding->status = Holdings::STATUS_RELEASED;
        $holding->updatedat = $this->nowtime();
        $holding->save();

        $this->storageMovementService->logWithdraw(
            orderfk: 0,
            userid: $holding->userid,
            productfk: $holding->productfk,
            holdingfk: $holding->ai,
            sourcetype: 'vault',
            destinationtype: 'delivery',
            quantity: $holding->quantity,
            amount: $holding->acquisitionvalue,
            currency: 'USD'
        );

        return $delivery;
    }

    /**
     * Update delivery status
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
        $delivery->updatedat = $this->nowtime();

        return $delivery->save();
    }

    /**
     * Extract numeric ID from deliveryid like "del-1234567890"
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

    private function getUserAddress(int $userid, ?int $addressId): array
    {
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

    /**
     * Request delivery (called from AssetController)
     */
    public function requestDelivery(int $userid, string $holdingId, array $deliveryData): array
    {
        // In real app, validate address, schedule DHL, etc.
        return [
            'deliveryId' => 'del-' . $this->generateShortId(),
            'status' => 'scheduled',
            'message' => 'Delivery requested'
        ];
    }
}