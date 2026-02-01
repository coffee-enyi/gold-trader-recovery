<?php

namespace Services;

use Models\Products;
use Models\Holdings;
use Models\HoldingMovements;
use Models\Prices;
use Models\DBMoneyFormat;
use Phalcon\Di\Di;

class AssetService extends AaService
{
    /**
     * Get all active holdings grouped by product
     */
    public function getUserHoldings(int $userid, string $currency = 'AED'): array
    {
        $holdings = Holdings::find([
            'conditions' => 'userid = ?0 AND status = ?1 ORDER BY createdat ASC',
            'bind' => [$userid, Holdings::STATUS_ACTIVE]
        ]);

        if (!$holdings) {
            return [
                'holdings' => [],
                'totalGrams' => 0.0,
                'totalValue' => 0.0,
                'totalFormatted' => DBMoneyFormat::fromDB(0, $currency, true),
                'primaryCurrency' => $currency
            ];
        }

        $items = [];
        $totalGrams = 0.0;
        $totalValueThousandths = 0;

        foreach ($holdings as $holding) {
            $product = Products::getById($holding->productfk);
            if (!$product) continue;

            $currentPrice = $this->priceService->getCurrentBuyPriceForProduct($product->productid, $currency);
            $currentValueThousandths = (int)round($currentPrice * $holding->quantity);

            $item = [
                'holdingId' => $holding->holdingid,
                'productId' => $product->productid,
                'productName' => $product->shortname,
                'shortName' => $product->shortname,
                'symbolCode' => $product->symbolcode,
                'unit' => $product->unit,
                'grams' => (float)$holding->quantity,
                'acquisitionValue' => DBMoneyFormat::fromDBasNumeric($holding->acquisitionvalue, $currency),
                'formattedAcquisitionValue' => DBMoneyFormat::fromDB($holding->acquisitionvalue, $currency, true),
                'currentValue' => DBMoneyFormat::fromDBasNumeric($currentValueThousandths, $currency),
                'formattedCurrentValue' => DBMoneyFormat::fromDB($currentValueThousandths, $currency, true),
                'currency' => $currency,
                'status' => $holding->status,
                'acquiredAt' => $holding->createdat,
                'vaultLocation' => $product->vaultid ?? null
            ];

            $items[] = $item;
            $totalGrams += $holding->quantity;
            $totalValueThousandths += $currentValueThousandths;
        }

        return [
            'holdings' => $items,
            'totalGrams' => round($totalGrams, 3),
            'totalValue' => DBMoneyFormat::fromDBasNumeric($totalValueThousandths, $currency),
            'totalFormatted' => DBMoneyFormat::fromDB($totalValueThousandths, $currency, true),
            'primaryCurrency' => $currency
        ];
    }

    /**
     * Get single holding with same structure as list
     */
    public function getHoldingById(int $userid, string $holdingId, string $currency = 'AED'): array
    {
        $holding = Holdings::findFirst([
            'conditions' => 'userid = ?0 AND holdingid = ?1 AND status = ?2',
            'bind' => [$userid, $holdingId, Holdings::STATUS_ACTIVE]
        ]);

        if (!$holding) {
            return [
                'holdings' => [],
                'totalGrams' => 0.0,
                'totalValue' => 0.0,
                'totalFormatted' => DBMoneyFormat::fromDB(0, $currency, true),
                'primaryCurrency' => $currency
            ];
        }

        $product = Products::getById($holding->productfk);
        if (!$product) {
            throw new \Exception("Product not found");
        }

        $currentPrice = $this->priceService->getCurrentBuyPriceForProduct($product->productid, $currency);
        $currentValueThousandths = (int)round($currentPrice * $holding->quantity);

        $item = [
            'holdingId' => $holding->holdingid,
            'productId' => $product->productid,
            'productName' => $product->shortname,
            'shortName' => $product->shortname,
            'symbolCode' => $product->symbolcode,
            'unit' => $product->unit,
            'grams' => (float)$holding->quantity,
            'acquisitionValue' => DBMoneyFormat::fromDBasNumeric($holding->acquisitionvalue, $currency),
            'formattedAcquisitionValue' => DBMoneyFormat::fromDB($holding->acquisitionvalue, $currency, true),
            'currentValue' => DBMoneyFormat::fromDBasNumeric($currentValueThousandths, $currency),
            'formattedCurrentValue' => DBMoneyFormat::fromDB($currentValueThousandths, $currency, true),
            'currency' => $currency,
            'status' => $holding->status,
            'acquiredAt' => $holding->createdat,
            'vaultLocation' => $product->vaultid ?? null
        ];

        return [
            'holdings' => [$item],
            'totalGrams' => $item['grams'],
            'totalValue' => $item['currentValue'],
            'totalFormatted' => $item['formattedCurrentValue'],
            'primaryCurrency' => $currency
        ];
    }

    /**
     * Sell gold by productId + quantity (fractional consumption)
     */
    public function sellGold(
        int $userid,
        string $productId,
        float $quantity,
        string $currency = 'AED',
        ?string $quoteToken = null
    ): array {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException("Quantity must be greater than zero");
        }

        if (!$quoteToken) {
            throw new \InvalidArgumentException("Quote token is required for sell");
        }

        $decoded = $this->priceService->verifyQuoteTokenWithExpiry($quoteToken, $userid);
        if (!$decoded || !$decoded['valid']) {
            throw new \Exception("Invalid or expired quote");
        }

        $product = Products::getByProductId($productId);
        if (!$product) {
            throw new \Exception("Product not found");
        }

        // Find all active holdings for this product
        $holdings = Holdings::find([
            'conditions' => 'userid = ?0 AND productfk = ?1 AND status = ?2 ORDER BY createdat ASC',
            'bind' => [$userid, $productId, Holdings::STATUS_ACTIVE]
        ]);

        if (!$holdings) {
            throw new \Exception("You do not own any of this product");
        }

        $remainingToSell = $quantity;
        $totalAmountThousandths = 0;
        $soldFrom = [];

        foreach ($holdings as $holding) {
            if ($remainingToSell <= 0) break;

            $available = $holding->quantity;
            $sellFromThis = min($available, $remainingToSell);

            // Add to total using locked sell rate from quote
            $amountThousandths = (int)round($decoded['payload']['ppu'] * $sellFromThis);
            $totalAmountThousandths += $amountThousandths;

            $soldFrom[] = [
                'holdingId' => $holding->holdingid,
                'quantitySold' => $sellFromThis,
                'acquisitionValue' => $holding->acquisitionvalue,
                'amount' => $amountThousandths
            ];

            // Update or close holding
            if ($sellFromThis >= $available - 0.0001) {
                // Close entirely
                $holding->status = Holdings::STATUS_CLOSED;
            } else {
                // Partial sell
                $holding->quantity -= $sellFromThis;
                $holding->updatedat = $this->nowtime();
            }

            $holding->save();

            $remainingToSell -= $sellFromThis;
        }

        if ($remainingToSell > 0.0001) {
            throw new \Exception("Insufficient holdings to complete sale");
        }

        // Credit wallet
        $this->walletService->giveAmount(
            $userid,
            DBMoneyFormat::fromDBasNumeric($totalAmountThousandths, $currency),
            "Sold {$quantity}g of {$product->shortname}",
            "SELL",
            "S-" . substr($quoteToken, -6),
            $currency
        );

        // Record movement
        $this->createMovement(
            $userid,
            HoldingMovements::ACTION_SOLD,
            $productId,
            $quantity,
            $totalAmountThousandths,
            $currency,
            $decoded['payload']['qid']
        );

        return [
            'productId' => $productId,
            'productName' => $product->shortname,
            'gramsSold' => $quantity,
            'totalReceived' => DBMoneyFormat::fromDBasNumeric($totalAmountThousandths, $currency),
            'formattedTotalReceived' => DBMoneyFormat::fromDB($totalAmountThousandths, $currency, true),
            'currency' => $currency,
            'transactionId' => "TRX-" . $this->randno(8)
        ];
    }

    /**
     * Buy gold → create holding
     */
    public function buyGold(
        int $userid,
        string $productId,
        float $quantity,
        int $costPriceThousandths,
        int $deliveryFeeThousandths,
        string $currency = 'AED',
        ?string $quoteId = null,
        array $deliveryData = []
    ): array {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException("Quantity must be greater than zero");
        }

        $product = Products::getByProductId($productId);
        if (!$product) {
            throw new \Exception("Product not found");
        }

        // Debit wallet
        $totalDebitThousandths = $costPriceThousandths + $deliveryFeeThousandths;
        $totalDebit = DBMoneyFormat::fromDBasNumeric($totalDebitThousandths, $currency);

        $this->walletService->takeAmount(
            $userid,
            $totalDebit,
            "Buy {$quantity}g of {$product->shortname}",
            "BUY",
            "B-" . ($quoteId ? substr($quoteId, -6) : $this->randno(6)),
            $currency
        );

        // Create holding
        $holding = new Holdings();
        $holding->holdingid = $this->generateHoldingId();
        $holding->userid = $userid;
        $holding->productfk = $productId;
        $holding->quantity = $quantity;
        $holding->acquisitionvalue = $costPriceThousandths; // ×1000
        $holding->status = Holdings::STATUS_ACTIVE;
        $holding->createdat = $this->nowtime();
        $holding->updatedat = $this->nowtime();

        if (!$holding->save()) {
            throw new \Exception("Failed to create holding");
        }

        // Record movement
        $this->createMovement(
            $userid,
            HoldingMovements::ACTION_DEPOSIT,
            $productId,
            $quantity,
            $costPriceThousandths,
            $currency,
            $quoteId
        );

        // If delivery requested, trigger delivery
        if (!empty($deliveryData)) {
            $deliveryResult = $this->deliveryService->requestDelivery(
                $userid,
                $holding->holdingid,
                $deliveryData
            );
        }

        return [
            'holdingId' => $holding->holdingid,
            'gramsPurchased' => $quantity,
            'totalPaid' => DBMoneyFormat::fromDBasNumeric($costPriceThousandths, $currency),
            'formattedTotalPaid' => DBMoneyFormat::fromDB($costPriceThousandths, $currency, true),
            'currency' => $currency,
            'deliveryRequested' => !empty($deliveryData),
            'deliveryId' => $deliveryResult['deliveryId'] ?? null,
            'transactionId' => "TRX-" . $this->randno(8)
        ];
    }

    /**
     * Generate PRO-123456789 style ID
     */
    private function generateHoldingId(): string
    {
        $yearMonth = date('ym');
        $sequence = str_pad($this->randno(6), 6, '0', STR_PAD_LEFT);
        return 'PRO-' . $yearMonth . $sequence;
    }

    /**
     * Create holding movement record
     */
    private function createMovement(
        int $userid,
        string $action,
        string $productfk,
        float $quantity,
        int $amount,
        string $currency,
        ?string $reference = null
    ): void {
        $movement = new HoldingMovements();
        $movement->ai = null;
        $movement->userid = $userid;
        $movement->action = $action;
        $movement->productfk = $productfk;
        $movement->quantity = $quantity;
        $movement->amount = $amount;
        $movement->currency = $currency;
        $movement->reference = $reference;
        $movement->createdat = $this->nowtime();

        $movement->save();
    }
}