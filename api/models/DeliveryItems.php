<?php

namespace Models;

use Phalcon\Mvc\Model;
use AaModel;

class DeliveryItems extends AaModel
{
    public $ai;              // Auto-increment primary key
    public $deliveryid;      // Public delivery ID – links to Deliveries.deliveryid
    public $holdingid;       // Public holding ID – links to Holdings.holdingid
    public $productid;       // Product being delivered (for quick lookup)
    public $quantity;        // DECIMAL(10,4) – amount delivered from this holding
    public $vaultfk;         // Vault source (nullable, for reporting)
    public $status;          // TINYINT – active or deleted
    public $createdat;       // DATETIME
    public $updatedat;       // DATETIME

    // Status types
    const STATUS_ACTIVE  = 1;
    const STATUS_DELETED = 2;

    // public function initialize()
    // {
    //     $this->setSource('delivery_items');
    //     $this->setConnectionService('db');
    // }

    // public function beforeCreate()
    // {
    //     $this->createdat = $this->nowtime();
    //     $this->updatedat = $this->createdat;
    //     $this->status = self::STATUS_ACTIVE;
    // }

    // public function beforeUpdate()
    // {
    //     $this->updatedat = $this->nowtime();
    // }

    /**
     * Soft-delete item
     */
    public function markAsDeleted(): bool
    {
        $this->status = self::STATUS_DELETED;
        $this->updatedat = $this->nowtime();
        return $this->save();
    }

    /**
     * Get active items for delivery
     */
    public static function getActiveByDeliveryId(int $deliveryid): array
    {
        return self::find([
            'conditions' => 'deliveryid = ?0 AND status = ?1',
            'bind' => [$deliveryid, self::STATUS_ACTIVE],
            'order' => 'ai ASC'
        ]);
    }

    /**
     * Get total quantity by product for a delivery
     */
    public static function getTotalQuantityByProduct(int $deliveryid, int $productid): float
    {
        $sum = 0.0;
        $items = self::getActiveByDeliveryId($deliveryid);
        foreach ($items as $item) {
            if ($item->productid == $productid) {
                $sum += (float)$item->quantity;
            }
        }
        return $sum;
    }
}