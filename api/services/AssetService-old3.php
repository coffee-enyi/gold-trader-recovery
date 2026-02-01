<?php

namespace Services;

use Models\Holdings;
use Models\Products;
use Models\Prices;
use Models\DBMoneyFormat;
use AaService;

class AssetService extends AaService
{
    /**
     * Get user's active holdings with current valuation
     */
    public function getUserHoldings(int $userid, string $currency = 'AED'): array
    {
        $holdings = Holdings::find([
            'conditions' => 'userid = ?0 AND status = ?1',
            'bind' => [$userid, Holdings::STATUS_ACTIVE],
            'order' => 'createdat ASC'
        ]);

        if (!$holdings) {
            return $this->emptyHoldingsResponse($currency);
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
     * Get single holding with current valuation
     */
    public function getHoldingById(int $userid, string $holdingId, string $currency = 'AED'): array
    {
        $holding = Holdings::findFirst([
            'conditions' => 'userid = ?0 AND holdingid = ?1 AND status = ?2',
            'bind' => [$userid, $holdingId, Holdings::STATUS_ACTIVE]
        ]);

        if (!$holding) {
            return $this->emptyHoldingsResponse($currency);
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
     * Sell gold: reduce/close holdings, credit wallet, log movement
     */
    public function sellGold(int $userid, string $productId, float $quantity, string $currency = 'AED', ?string $quoteToken = null): array
    {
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

        $soldResult = Holdings::sellFromUser(
            userid: $userid,
            productId: $productId,
            quantity: $quantity,
            ppu: $decoded['payload']['ppu']
        );

        if (!$soldResult['success']) {
            throw new \Exception($soldResult['message']);
        }

        $totalAmountThousandths = $soldResult['totalProceeds'];

        // Credit wallet
        $this->walletService->giveAmount(
            userid: $userid,
            amount: DBMoneyFormat::fromDBasNumeric($totalAmountThousandths, $currency),
            reason: "Sold {$quantity}g of {$product->shortname}",
            reftype: "SELL",
            refid: "S-" . substr($quoteToken, -6),
            currency: $currency
        );

        // Log movement
        $this->storageMovementService->logSell(
            orderfk: 0,
            userid: $userid,
            productfk: $productId,
            holdingfk: 0,
            quantity: $quantity,
            amount: $totalAmountThousandths,
            currency: $currency,
            reference: $decoded['payload']['qid']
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
     * Buy gold: create holding, debit wallet, log movement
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

        $totalDebitThousandths = $costPriceThousandths + $deliveryFeeThousandths;
        $totalDebit = DBMoneyFormat::fromDBasNumeric($totalDebitThousandths, $currency);

        // Debit wallet
        $this->walletService->takeAmount(
            userid: $userid,
            amount: $totalDebit,
            reason: "Buy {$quantity}g of {$product->shortname}",
            reftype: "BUY",
            refid: "B-" . ($quoteId ? substr($quoteId, -6) : $this->randno(6)),
            currency: $currency
        );

        // Create holding
        $holding = Holdings::createForBuy(
            userid: $userid,
            productId: $productId,
            quantity: $quantity,
            acquisitionValue: $costPriceThousandths,
            costBasisPerUnit: (int)($costPriceThousandths / $quantity)
        );

        if (!$holding) {
            throw new \Exception("Failed to create holding");
        }

        // Log movement
        $this->storageMovementService->logDeposit(
            orderfk: 0,
            userid: $userid,
            productfk: $productId,
            holdingfk: $holding->ai,
            quantity: $quantity,
            amount: $costPriceThousandths,
            currency: $currency
        );

        // Request delivery if needed
        $deliveryResult = null;
        if (!empty($deliveryData)) {
            $deliveryResult = $this->deliveryService->requestDelivery($userid, $holding->holdingid, $deliveryData);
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

    private function emptyHoldingsResponse(string $currency): array
    {
        return [
            'holdings' => [],
            'totalGrams' => 0.0,
            'totalValue' => 0.0,
            'totalFormatted' => DBMoneyFormat::fromDB(0, $currency, true),
            'primaryCurrency' => $currency
        ];
    }
}