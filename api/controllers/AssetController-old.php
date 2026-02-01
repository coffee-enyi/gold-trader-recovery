<?php

namespace Controllers;

use Services\PriceService;
use Services\AssetService;
use Services\DeliveryService;
use Models\DBMoneyFormat;

class AssetController extends AaController
{
    /**
     * GET /asset/products
     * Get product catalog with current prices
     */
    public function productsAction()
    {
        $currency = $this->request->get('currency', 'string', 'AED');
        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $products = $this->assetService->getProductsWithPrices($currency);

            return $this->responseService->success([
                'products' => $products
            ], 'Products retrieved');
        } catch (\Exception $e) {
            error_log("AssetController::productsAction failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve products', 500);
        }
    }

    /**
     * GET /asset/prices
     * Get real-time, derived, and historical pricing
     */
    public function pricesAction()
    {
        $productId = $this->request->get('productId', 'string');
        $currency = $this->request->get('currency', 'string', 'AED');

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $prices = $this->priceService->getFullMarketData($productId, $currency);

            return $this->responseService->success([
                'prices' => $prices,
                'meta' => [
                    'primaryCurrency' => $currency,
                    'refreshIntervalSecs' => 30,
                    'disclaimer' => 'Prices are indicative and subject to change.'
                ]
            ], 'Prices retrieved');
        } catch (\Exception $e) {
            error_log("AssetController::pricesAction failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve prices', 500);
        }
    }

    /**
     * GET /asset/quote
     * Generate time-bound price quote (JWT-signed)
     */
    public function quoteAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userid = $auth['user']->intid;

        $product = $this->request->get('product', 'string');
        $side = $this->request->get('side', 'string', 'buy');
        $quantity = (float)($this->request->get('quantity', 'double', 1.0));
        $currency = $this->request->get('currency', 'string', 'AED');

        if (empty($product)) {
            return $this->responseService->error('Product ID is required', 400);
        }

        if (!in_array($side, ['buy', 'sell'], true)) {
            return $this->responseService->error('Side must be "buy" or "sell"', 400);
        }

        if ($quantity <= 0) {
            return $this->responseService->error('Quantity must be greater than zero', 400);
        }

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $payload = $this->priceService->generateQuotePayload(
                $userid,
                $product,
                $side,
                $quantity,
                $currency
            );

            return $this->responseService->success([
                'unitType' => 'gram',
                'buy' => [
                    'product' => $product,
                    'quantity' => $payload['qty'],
                    'pricePerUnit' => DBMoneyFormat::fromDBasNumeric($payload['ppu'], $currency),
                    'prices' => [
                        ['currency' => $currency, 'amount' => DBMoneyFormat::fromDBasNumeric($payload['ppu'], $currency)]
                    ],
                    'total' => DBMoneyFormat::fromDBasNumeric($payload['ttl'], $currency),
                    'formattedTotal' => DBMoneyFormat::fromDB($payload['ttl'], $currency, true)
                ],
                'sell' => [
                    'quantity' => $payload['qty'],
                    'pricePerUnit' => DBMoneyFormat::fromDBasNumeric($payload['ppu'], $currency),
                    'prices' => [
                        ['currency' => $currency, 'amount' => DBMoneyFormat::fromDBasNumeric($payload['ppu'], $currency)]
                    ],
                    'total' => DBMoneyFormat::fromDBasNumeric($payload['ttl'], $currency),
                    'formattedTotal' => DBMoneyFormat::fromDB($payload['ttl'], $currency, true)
                ],
                'ttl' => 300,
                'validUntil' => date('c', $payload['exp']),
                'quoteToken' => $this->jwtService->signQuotePayload($payload)
            ], 'Price quote generated');
        } catch (\Exception $e) {
            error_log("AssetController::quoteAction failed: " . $e->getMessage());
            return $this->responseService->error('Failed to generate quote', 500);
        }
    }

    /**
     * POST /asset/buy
     * Buy gold — supports preview (confirmBuy: false) and execution (true)
     */
    public function buyAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userid = $auth['user']->intid;
        $data = $this->request->getJsonRawBody(true);

        $quoteToken = $data['quoteToken'] ?? null;
        $productId = $data['productId'] ?? null;
        $quantity = (float)($data['quantity'] ?? 1.0);
        $currency = $data['currency'] ?? 'AED';
        $confirmBuy = (bool)($data['confirmBuy'] ?? false);

        $deliverToAddressKey = $data['deliverToAddressKey'] ?? null;
        $deliverToNewAddress = $data['deliverToNewAddress'] ?? null;

        // Validate inputs
        if ($quantity <= 0) {
            return $this->responseService->error('Quantity must be greater than zero', 400);
        }

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            // Resolve delivery data
            $deliveryData = null;
            if ($deliverToAddressKey || $deliverToNewAddress) {
                $deliveryData = $this->deliveryService->resolveDeliveryData(
                    $userid,
                    $deliverToAddressKey,
                    $deliverToNewAddress
                );
                if (!$deliveryData) {
                    return $this->responseService->error('Invalid delivery address', 400);
                }
            }

            // Execute via orchestrator
            $result = $this->assetService->buyGold(
                $userid,
                $productId,
                $quantity,
                $quoteToken,
                $currency,
                $deliveryData,
                $confirmBuy
            );

            return $this->responseService->success($result['data'], $result['message']);
        } catch (\Exception $e) {
            error_log("AssetController::buyAction failed: " . $e->getMessage());
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /asset/sell
     * Sell gold using valid quoteToken
     */
    public function sellAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userid = $auth['user']->intid;
        $data = $this->request->getJsonRawBody(true);

        $quoteToken = $data['quoteToken'] ?? null;
        $productId = $data['productId'] ?? null;
        $quantity = (float)($data['quantity'] ?? 0.0);
        $all = (bool)($data['all'] ?? false);
        $currency = $data['currency'] ?? 'AED';

        if (!$quoteToken) {
            return $this->responseService->error('Quote token is required', 400);
        }

        if (!$productId) {
            return $this->responseService->error('Product ID is required', 400);
        }

        if ($quantity <= 0 && !$all) {
            return $this->responseService->error('Either quantity > 0 or "all" = true', 400);
        }

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $result = $this->assetService->sellGold(
                $userid,
                $productId,
                $quantity,
                $currency,
                $quoteToken
            );

            return $this->responseService->success($result, 'Gold sold successfully');
        } catch (\Exception $e) {
            error_log("AssetController::sellAction failed: " . $e->getMessage());
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /asset/holdings
     * List all active holdings grouped by product
     */
    public function holdingsAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userid = $auth['user']->intid;
        $currency = $this->request->get('currency', 'string', 'AED');

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $holdings = $this->assetService->getUserHoldings($userid, $currency);

            return $this->responseService->success($holdings, 'Holdings retrieved');
        } catch (\Exception $e) {
            error_log("AssetController::holdingsAction failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve holdings', 500);
        }
    }

    /**
     * GET /asset/holdings/{id}
     * View single holding details
     */
    public function holdingsByIdAction($holdingId)
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userid = $auth['user']->intid;
        $currency = $this->request->get('currency', 'string', 'AED');

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $holding = $this->assetService->getHoldingById($userid, $holdingId, $currency);

            if (empty($holding['holdings'])) {
                return $this->responseService->error('Holding not found', 404);
            }

            return $this->responseService->success($holding, 'Holding details retrieved');
        } catch (\Exception $e) {
            error_log("AssetController::holdingsByIdAction failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve holding', 500);
        }
    }

    /**
     * GET /asset/movements
     * Unified timeline of gold ownership actions
     */
    public function movementsAction()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->error('Authentication required', 401);
        }

        $userid = $auth['user']->intid;
        $limit = (int)($this->request->get('limit', 'int', 10));
        $offset = (int)($this->request->get('offset', 'int', 0));
        $currency = $this->request->get('currency', 'string', 'AED');

        $limit = max(1, min($limit, 50));
        $offset = max(0, $offset);

        if (!in_array($currency, ['AED', 'NGN', 'USD'])) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        try {
            $movements = $this->assetService->getHoldingMovements($userid, $limit, $offset, $currency);

            return $this->responseService->success($movements, 'Gold movements retrieved');
        } catch (\Exception $e) {
            error_log("AssetController::movementsAction failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve movements', 500);
        }
    }
}