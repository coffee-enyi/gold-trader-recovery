<?php

namespace Controllers;

use AaController;
use Models\Holdings;
use Models\Orders;
use Models\Prices;
use Models\Products;
use Models\VaultStocks;
use Services\HoldingService;
use Services\WalletService;

class AssetController extends AaController
{
    /**
     * Get current prices for all products
     */
    public function getPrices()
    {
        $products = Products::ensureDefaultGold();
        if (!$products) {
            return $this->responseService->error('Product unavailable', 500);
        }

        $priceData = [];
        $primaryCurrency = 'AED';

        $goldPrice = Prices::findFirst([
            'conditions' => 'productid = ?0 AND effectiveto > ?1',
            'bind' => [1001, $this->nowtime()],
            'order' => 'createdat DESC'
        ]);

        if ($goldPrice) {
            $buyRate = $goldPrice->ratevalue * (1 + (float)$goldPrice->markupbuy / 100);
            $sellRate = $goldPrice->ratevalue * (1 - (float)$goldPrice->markupsell / 100);

            $priceData[] = [
                'productId' => 1001,
                'name' => 'Gold Bar',
                'shortName' => 'AU',
                'unit' => 'gram',
                'buy' => [
                    ['currency' => $primaryCurrency, 'amount' => round($buyRate, 2)]
                ],
                'sell' => [
                    ['currency' => $primaryCurrency, 'amount' => round($sellRate, 2)]
                ],
                'realTimePrice' => [
                    'prices' => [['currency' => $primaryCurrency, 'amount' => $goldPrice->ratevalue]],
                    'source' => 'Xignite',
                    'lastUpdated' => $this->nowtime(),
                    'trend24h' => ['growthRate' => 2.4, 'trajectory' => 'gain']
                ],
                'todaysPrice' => [
                    ['currency' => $primaryCurrency, 'amount' => $goldPrice->ratevalue]
                ]
            ];
        }

        return $this->responseService->success([
            'prices' => $priceData,
            'meta' => [
                'primaryCurrency' => $primaryCurrency,
                'refreshIntervalSecs' => 30,
                'disclaimer' => 'Prices are indicative and subject to change.'
            ]
        ], 'Prices retrieved');
    }

    /**
     * Buy gold
     */
    public function buy()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }
        $user = $auth['user'];

        $data = $this->request->getJsonRawBody(true);
        $quantity = (float)($data['quantity'] ?? 0);
        $forDelivery = (bool)($data['forDelivery'] ?? false);
        $confirmBuy = (bool)($data['confirmBuy'] ?? false);
        $quoteToken = $data['quoteToken'] ?? null;

        if (!$confirmBuy) {
            return $this->responseService->error('Confirm buy required', 400);
        }
        if (!$quoteToken) {
            return $this->responseService->error('Quote token required', 400);
        }
        if ($quantity <= 0 || $quantity > 1000) {
            return $this->responseService->error('Invalid quantity', 400);
        }

        // Verify quote
        $quote = $this->jwtService->verifyQuoteToken($quoteToken, 'buy');
        if (!$quote || $quote['qty'] != $quantity) {
            return $this->responseService->error('Invalid or expired quote', 400);
        }

        $db = $this->getDI()->get('db');
        $db->begin();

        try {
            // Create order
            $order = new Orders();
            $order->orderid = $this->generateIntId();
            $order->userid = $user->intid;
            $order->productid = 1001;
            $order->type = Orders::TYPE_BUY;
            $order->quantity = $quantity;
            $order->priceid = $quote['pid'];
            $order->totalamount = $quote['ta']; // ×1000
            $order->currency = $quote['cur'];
            $order->paymentmethod = Orders::PAYMENT_WALLET;
            $order->deliveryrequired = $forDelivery ? 1 : 0;
            $order->status = Orders::STATUS_PROCESSING;
            $order->createdat = $this->nowtime();
            $order->updatedat = $this->nowtime();
            $order->detailsjson = json_encode([
                'quoteToken' => $quoteToken,
                'subtotal' => $quote['ppu'] * $quantity,
                'deliveryFee' => $forDelivery ? 50.00 : 0.00,
                'total' => $quote['ta'] / 1000
            ]);

            if (!$order->save()) {
                throw new \Exception('Order save failed: ' . implode(', ', $order->getMessages()));
            }

            // Deduct wallet
            $walletAmount = $quote['ta'] / 1000; // Back to AED
            if (!$this->walletService->takeAmount(
                $user->intid,
                $walletAmount,
                "Buy {$quantity}g gold",
                "buy",
                "ORD-{$order->orderid}",
                $quote['cur']
            )) {
                throw new \Exception('Wallet deduction failed');
            }

            // Allocate to vault
            $vaultfk = $forDelivery ? 1 : 2; // Intake or Regular
            $holding = Holdings::createForBuy(
                $order,
                $user->intid,
                1001,
                $quantity,
                $vaultfk
            );

            if (!$holding) {
                throw new \Exception('Failed to create holding');
            }

            // Create charges
            $chargeIds = \Models\HoldingCharges::createFromPurchase(
                purchaseData: ['buy' => ['currency' => $quote['cur']], 'purchase' => ['quantity' => $quantity]],
                holdingId: $holding->holdingid,
                userId: $user->intid,
                productId: 1001,
                vaultId: $vaultfk,
                holdingFk: $holding->ai
            );

            if (empty($chargeIds)) {
                throw new \Exception('Failed to create charges');
            }

            // Update order
            $order->holdingid = $holding->holdingid;
            $order->status = Orders::STATUS_COMPLETED;
            $order->fulfilledat = $this->nowtime();
            $order->updatedat = $this->nowtime();
            $order->save();

            $db->commit();

            return $this->responseService->success([
                'orderId' => $order->orderid,
                'holdingId' => $holding->holdingid,
                'quantity' => $quantity,
                'totalAmount' => $walletAmount,
                'currency' => $quote['cur'],
                'deliveryRequired' => $forDelivery
            ], 'Purchase successful');

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Buy failed: " . $e->getMessage());
            return $this->responseService->error('Purchase failed', 500);
        }
    }

    /**
     * Sell gold
     */
    public function sell()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }
        $user = $auth['user'];

        $data = $this->request->getJsonRawBody(true);
        $holdingId = (int)($data['holdingId'] ?? 0);
        $quantity = (float)($data['quantity'] ?? 0);
        $confirmSell = (bool)($data['confirmSell'] ?? false);
        $quoteToken = $data['quoteToken'] ?? null;

        if (!$confirmSell) {
            return $this->responseService->error('Confirm sell required', 400);
        }
        if (!$quoteToken) {
            return $this->responseService->error('Quote token required', 400);
        }
        if ($quantity <= 0) {
            return $this->responseService->error('Invalid quantity', 400);
        }

        // Verify quote
        $quote = $this->jwtService->verifyQuoteToken($quoteToken, 'sell');
        if (!$quote || $quote['qty'] != $quantity) {
            return $this->responseService->error('Invalid or expired quote', 400);
        }

        $db = $this->getDI()->get('db');
        $db->begin();

        try {
            // Load holding
            $holding = Holdings::findFirst([
                'conditions' => 'holdingid = ?0 AND userid = ?1 AND status = ?2',
                'bind' => [$holdingId, $user->intid, Holdings::STATUS_ACTIVE]
            ]);

            if (!$holding || $holding->quantity < $quantity) {
                return $this->responseService->error('Insufficient balance', 400);
            }

            // Create order
            $order = new Orders();
            $order->orderid = $this->generateIntId();
            $order->userid = $user->intid;
            $order->productid = 1001;
            $order->type = Orders::TYPE_SELL;
            $order->quantity = $quantity;
            $order->priceid = $quote['pid'];
            $order->totalamount = $quote['ta']; // ×1000
            $order->currency = $quote['cur'];
            $order->paymentmethod = Orders::PAYMENT_WALLET;
            $order->deliveryrequired = 0;
            $order->status = Orders::STATUS_PROCESSING;
            $order->createdat = $this->nowtime();
            $order->updatedat = $this->nowtime();
            $order->detailsjson = json_encode(['quoteToken' => $quoteToken]);
            $order->save();

            // Accrued fees
            $accruedFees = $this->holdingService->getAccruedFeesForSale($holding->ai);
            $instantFee = DBMoneyFormat::toDB(10.00, $quote['cur']); // Settlement fee
            $totalDeductions = $accruedFees + $instantFee;

            // Net proceeds
            $grossProceeds = $quote['ta'];
            $netProceeds = $grossProceeds - $totalDeductions;

            if ($netProceeds <= 0) {
                return $this->responseService->error('Net proceeds too low', 400);
            }

            // Close/reduce holding
            if ($quantity >= $holding->quantity) {
                $holding->status = Holdings::STATUS_CLOSED;
            }
            $holding->quantity -= $quantity;
            $holding->updatedat = $this->nowtime();
            $holding->save();

            // Settle charges
            $this->holdingService->settleCharges($holding->ai);

            // Credit wallet
            $walletAmount = $netProceeds / 1000; // Back to currency
            if (!$this->walletService->giveAmount(
                $user->intid,
                $walletAmount,
                "Sell {$quantity}g gold",
                "sell",
                "SL-{$order->orderid}",
                $quote['cur']
            )) {
                throw new \Exception('Wallet credit failed');
            }

            // Update order
            $order->status = Orders::STATUS_COMPLETED;
            $order->fulfilledat = $this->nowtime();
            $order->updatedat = $this->nowtime();
            $order->save();

            $db->commit();

            return $this->responseService->success([
                'orderId' => $order->orderid,
                'quantitySold' => $quantity,
                'grossProceeds' => $grossProceeds / 1000,
                'accruedFees' => $accruedFees / 1000,
                'instantFee' => $instantFee / 1000,
                'netProceeds' => $walletAmount,
                'currency' => $quote['cur']
            ], 'Sale successful');

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Sell failed: " . $e->getMessage());
            return $this->responseService->error('Sale failed', 500);
        }
    }

    /**
     * Get user holdings
     */
    public function getHoldings()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $holdings = Holdings::find([
            'conditions' => 'userid = ?0 AND status = ?1',
            'bind' => [$auth['user']->intid, Holdings::STATUS_ACTIVE],
            'order' => 'createdat DESC'
        ]);

        $result = [];
        foreach ($holdings as $h) {
            $result[] = [
                'holdingId' => $h->holdingid,
                'productId' => $h->productid,
                'quantity' => $h->quantity,
                'acquisitionValue' => DBMoneyFormat::fromDB($h->acquisitionvalue, $h->currency),
                'costBasisPerUnit' => DBMoneyFormat::fromDB($h->costbasisperunit, $h->currency),
                'acquiredAt' => $h->acquiredat,
                'status' => $h->status,
                'vaultId' => $h->vaultfk
            ];
        }

        return $this->responseService->success(['holdings' => $result], 'Holdings retrieved');
    }
}