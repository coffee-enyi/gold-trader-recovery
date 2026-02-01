<?php

namespace Controllers;

use Models\Products;
use Services\PriceService;
use Services\AssetService;
use AaController;

class AssetController extends AaController
{
    /**
     * Get all active products (dynamically from DB)
     */
    public function products()
    {
        try {
            $currency = $this->request->get('currency', 'string', 'AED');

            // Ensure default gold exists
            Products::ensureDefaultGold();

            // Fetch all active products
            $dbProducts = Products::find([
                'conditions' => 'status = ?0',
                'bind' => [Products::STATUS_ACTIVE],
                'order' => 'shortname ASC'
            ]);

            if (!$dbProducts) {
                return $this->responseService->success(['products' => [], 'meta' => [
                    'baseCurrency' => 'AED',
                    'priceRefreshInterval' => 60
                ]], 'No products available');
            }

            $items = [];
            foreach ($dbProducts as $p) {
                $media = json_decode($p->mediajson ?? '[]', true);
                if (!is_array($media)) $media = [];

                $items[] = [
                    'productId' => $p->productid,
                    'material' => $p->material,
                    'shortName' => $p->shortname,
                    'longName' => $p->longname,
                    'unit' => $p->unit,
                    'purity' => $p->purity,
                    'certification' => $p->certification,
                    'status' => $p->status == Products::STATUS_ACTIVE ? 'active' : 'inactive',
                    'media' => array_filter($media, 'is_string'),
                    'minOrderQuantity' => (float)$p->minorderquantity,
                    'maxOrderQuantity' => (float)$p->maxorderquantity,
                    'category' => $p->category,
                    'symbolCode' => $p->symbolcode,
                    'variantTitle' => $p->varianttitle,
                    'sku' => $p->sku,
                    'slug' => $p->slug
                ];
            }

            $data = [
                'products' => $items,
                'meta' => [
                    'baseCurrency' => 'AED',
                    'priceRefreshInterval' => 60,
                    'totalProducts' => count($items)
                ]
            ];

            return $this->responseService->success($data, 'Products retrieved');
        } catch (\Exception $e) {
            error_log("Products fetch failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve products', 500);
        }
    }

    /**
     * Get current price for a product
     */
    public function prices()
    {
        try {
            $productId = (int)$this->request->get('productId', 'int', 1001);

            // Validate product exists
            $product = Products::findByProductId($productId);
            if (!$product) {
                return $this->responseService->error('Product not found', 404);
            }

            // Get current price
            $price = $this->priceService->getCurrentBuyPriceForProduct($productId, 'AED');
            if (!$price) {
                return $this->responseService->error('Price not available for this product', 500);
            }

            $buyRate = $price['buy'];
            $sellRate = $price['sell'];

            $data = [
                'productId' => $productId,
                'buy' => round($buyRate, 2),
                'sell' => round($sellRate, 2),
                'currency' => 'AED',
                'priceId' => $price['priceid'],
                'source' => 'Xignite',
                'updatedAt' => $this->nowtime(),
                'refreshIntervalSecs' => 30
            ];

            return $this->responseService->success($data, 'Prices retrieved');
        } catch (\Exception $e) {
            error_log("Price fetch failed: " . $e->getMessage());
            return $this->responseService->error('Price data not available', 500);
        }
    }

    /**
     * Generate a time-limited quote token
     */
    public function quote()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $productParam = $this->request->get('product', 'string');
        $quantity = (float)($this->request->get('quantity', 'double', 1.0));
        $currency = $this->request->get('currency', 'string', 'AED');

        if (!$productParam) {
            return $this->responseService->error('Product ID is required', 400);
        }

        $productId = (int)$productParam;

        // Validate product exists
        $product = Products::findByProductId($productId);
        if (!$product) {
            return $this->responseService->error('Invalid product', 400);
        }

        // Get current price
        $price = $this->priceService->getCurrentBuyPriceForProduct($productId, $currency);
        if (!$price) {
            return $this->responseService->error('Pricing engine down', 500);
        }

        $buyRate = $price['buy']; // Already ×1000? depends on service
        $totalAmount = $buyRate * $quantity;

        try {
            $quoteToken = $this->jwtService->generateQuoteToken([
                'pid' => $price['priceid'],           // priceid
                'prid' => $productId,                 // productid
                'ppu' => $buyRate,                   // price per unit
                'cur' => $currency,
                'qty' => $quantity,
                'sid' => 'buy',                      // 'buy' or 'sell'
                'usr' => $auth['user']->intid,
                'ttl' => 300                         // 5 min expiry
            ]);

            return $this->responseService->success([
                'quoteToken' => $quoteToken,
                'pricePerUnit' => $buyRate,
                'totalAmount' => $totalAmount,
                'currency' => $currency,
                'expiresIn' => 300
            ], 'Price quote generated');
        } catch (\Exception $e) {
            error_log("Quote generation failed: " . $e->getMessage());
            return $this->responseService->error('Failed to generate quote', 500);
        }
    }

    /**
     * Buy gold using quote token
     */
    public function buy()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $data = $this->request->getJsonRawBody(true);
        $quoteToken = $data['quoteToken'] ?? null;
        $productId = $data['productId'] ?? null;
        $quantity = (float)($data['quantity'] ?? 0);
        $currency = $data['currency'] ?? 'AED';
        $confirmBuy = $data['confirmBuy'] ?? true;
        $deliverTo = $data['deliverTo'] ?? null;

        if (!$quoteToken || !$productId || $quantity <= 0) {
            return $this->responseService->error('Missing required fields', 400);
        }

        // Verify quote
        $quote = $this->jwtService->verifyQuoteToken($quoteToken);
        if (!$quote['success']) {
            return $this->responseService->error($quote['message'], 400);
        }

        $payload = $quote['data'];
        if ($payload['qty'] != $quantity || $payload['prid'] != $productId || $payload['sid'] !== 'buy') {
            return $this->responseService->error('Quote does not match request', 400);
        }

        if (!$confirmBuy) {
            return $this->responseService->success([
                'preview' => [
                    'quantity' => $quantity,
                    'pricePerUnit' => $payload['ppu'],
                    'totalAmount' => $payload['ppu'] * $quantity,
                    'currency' => $payload['cur']
                ]
            ], 'Purchase preview - no action taken');
        }

        $costPriceThousandths = $payload['ppu'] * $quantity; // Assuming ppu is already in thousandths
        $deliveryFeeThousandths = $deliverTo ? 50000 : 0; // 50.000 AED → ×1000

        try {
            $result = $this->assetService->buyGold(
                userid: $auth['user']->intid,
                productId: $productId,
                quantity: $quantity,
                costPriceThousandths: $costPriceThousandths,
                deliveryFeeThousandths: $deliveryFeeThousandths,
                currency: $currency,
                quoteId: $payload['pid'],
                deliveryData: $deliverTo
            );

            return $this->responseService->success($result, 'Purchase successful');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * Sell gold
     */
    public function sell()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $data = $this->request->getJsonRawBody(true);
        $quoteToken = $data['quoteToken'] ?? null;
        $holdingId = $data['holdingId'] ?? null;
        $all = $data['all'] ?? false;
        $currency = $data['currency'] ?? 'AED';

        if (!$quoteToken || !$holdingId) {
            return $this->responseService->error('Quote token and holding ID required', 400);
        }

        // Verify quote
        $quote = $this->jwtService->verifyQuoteToken($quoteToken);
        if (!$quote['success']) {
            return $this->responseService->error($quote['message'], 400);
        }

        $payload = $quote['data'];
        if ($payload['sid'] !== 'sell') {
            return $this->responseService->error('Invalid quote type', 400);
        }

        $quantity = $all ? 9999.0 : $payload['qty'];

        try {
            $result = $this->assetService->sellGold(
                userid: $auth['user']->intid,
                productId: 1001, // Could extract from holdings
                quantity: $quantity,
                currency: $currency,
                quoteToken: $quoteToken
            );

            return $this->responseService->success($result, 'Gold sold successfully');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * Get user holdings summary
     */
    public function holdings()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        try {
            $currency = $this->request->get('currency', 'string', 'AED');
            $summary = $this->assetService->getUserHoldings($auth['user']->intid, $currency);
            return $this->responseService->success($summary, 'Holdings retrieved successfully');
        } catch (\Exception $e) {
            error_log("Holdings fetch failed: " . $e->getMessage());
            return $this->responseService->error('Failed to retrieve holdings', 500);
        }
    }

    /**
     * Get single holding detail
     */
    public function holdingDetail($holdingId)
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        try {
            $detail = $this->assetService->getHoldingById($auth['user']->intid, $holdingId);
            if (empty($detail['holdings'])) {
                return $this->responseService->notFound('Holding not found');
            }
            return $this->responseService->success($detail, 'Holding details retrieved');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 500);
        }
    }

    /**
     * Ensure default gold product exists
     */
    public function ensureDefaultGoldProduct()
    {
        try {
            Products::ensureDefaultGold();
            $product = Products::findByProductId(1001);

            if (!$product) {
                throw new \Exception("Failed to create or find default gold product");
            }

            return $this->responseService->success([
                'product' => [
                    'productId' => $product->productid,
                    'name' => $product->shortname,
                    'material' => $product->material,
                    'status' => $product->status == Products::STATUS_ACTIVE ? 'active' : 'inactive',
                    'message' => 'Default gold product is present'
                ]
            ], 'System ready');
        } catch (\Exception $e) {
            error_log("ensureDefaultGoldProduct failed: " . $e->getMessage());
            return $this->responseService->error('Failed to ensure default product', 500);
        }
    }
}