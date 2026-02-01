<?php

namespace Controllers;

class AssetController extends AaController
{
    /**
     * GET /asset/products
     */
    public function products()
    {
        try {
            $currency = $this->request->get('currency', 'string', 'AED');
            $products = $this->assetService->getProducts($currency);

            $data = [
                'products' => $products,
                'meta' => [
                    'baseCurrency' => 'AED',
                    'conversionRates' => $this->fxService->getRates(),
                    'ratesUpdatedAt' => '2025-09-30T12:00:00Z',
                    'priceRefreshInterval' => 60
                ]
            ];

            return $this->responseService->success($data, 'Products retrieved');
        } catch (\Exception $e) {
            return $this->responseService->error('Failed to retrieve products', 500);
        }
    }

    /**
     * GET /asset/prices
     */
    public function prices()
    {
        try {
            $productId = $this->request->get('productId', 'string');
            $priceData = $this->priceService->getPriceDetails($productId);

            return $this->responseService->success($priceData, 'Prices retrieved');
        } catch (\Exception $e) {
            return $this->responseService->error('Price data not available', 500);
        }
    }

    /**
     * GET /asset/quote
     */
    public function quote()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $product = $this->request->get('product', 'string');
        $quantity = (float)($this->request->get('quantity', 'double', 1.0));
        $currency = $this->request->get('currency', 'string', 'AED');

        if (!$product) {
            return $this->responseService->error('Product ID is required', 400);
        }

        try {
            $quote = $this->quoteService->generate($auth['user']->intid, $product, $quantity, $currency);
            return $this->responseService->success($quote, 'Price quote generated');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /asset/buy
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
        $confirmBuy = $data['confirmBuy'] ?? true; // Default: true
        $deliverTo = $data['deliverTo'] ?? null;

        if (!$quoteToken || !$productId || $quantity <= 0) {
            return $this->responseService->error('Missing required fields', 400);
        }

        try {
            $result = $this->assetService->buyGold(
                userid: $auth['user']->intid,
                quoteToken: $quoteToken,
                productId: $productId,
                quantity: $quantity,
                currency: $currency,
                confirmBuy: $confirmBuy,
                deliverTo: $deliverTo
            );

            if (!$confirmBuy) {
                return $this->responseService->success($result, 'Purchase preview - no action taken');
            }

            return $this->responseService->success($result, 'Purchase successful');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /asset/sell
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
            return $this->responseService->error('Quote token and holding ID are required', 400);
        }

        try {
            $result = $this->assetService->sellGold(
                userid: $auth['user']->intid,
                quoteToken: $quoteToken,
                holdingId: $holdingId,
                sellAll: $all,
                currency: $currency
            );

            return $this->responseService->success($result, 'Gold sold successfully');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /asset/holdings
     */
    public function holdings()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        try {
            $currency = $this->request->get('currency', 'string', 'AED');
            $summary = $this->holdingService->getUserHoldingsSummary($auth['user']->intid, $currency);

            return $this->responseService->success($summary, 'Holdings retrieved successfully');
        } catch (\Exception $e) {
            return $this->responseService->error('Failed to retrieve holdings', 500);
        }
    }

    /**
     * GET /asset/holdings/{id}
     */
    public function holdingDetail($holdingId)
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        try {
            $detail = $this->holdingService->getHoldingDetail($auth['user']->intid, $holdingId);
            if (!$detail) {
                return $this->responseService->notFound('Holding not found');
            }

            return $this->responseService->success($detail, 'Holding details retrieved');
        } catch (\Exception $e) {
            return $this->responseService->error($e->getMessage(), 500);
        }
    }

    /**
     * GET /asset/movements
     */
    public function movements()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $limit = max(1, min((int)$this->request->get('limit', 'int', 10), 15));
        $offset = max(0, (int)$this->request->get('offset', 'int', 0));
        $currency = $this->request->get('currency', 'string', 'AED');

        try {
            $result = $this->movementService->getUserMovements(
                userid: $auth['user']->intid,
                limit: $limit,
                offset: $offset,
                currency: $currency
            );

            $pagination = [
                'total' => $result['total'],
                'page' => (int)floor($offset / $limit) + 1,
                'limit' => $limit,
                'pages' => (int)ceil($result['total'] / $limit)
            ];

            return $this->responseService->success([
                'items' => $result['items'],
                'pagination' => $pagination
            ], 'Movements retrieved successfully');
        } catch (\Exception $e) {
            return $this->responseService->error('Failed to retrieve movements', 500);
        }
    }

    /**
     * GET /asset/setup/default-product
     *
     * Ensures the default gold product (ID: 1001) exists
     * If not, creates it
     */
    public function ensureDefaultGoldProduct()
    {
        // Optional: Add admin auth later
        // $auth = $this->jwtService->lifeguard();
        // if (!$auth['success']) return $this->responseService->unauthorized();

        if (!Products::hasDefaultGold()) {
            $this->createDefaultGoldProduct();
        }

        $product = Products::findByProductId(1001);

        return $this->responseService->success([
            'product' => [
                'productId' => $product->productid,
                'name' => $product->shortname,
                'material' => $product->material,
                'status' => $product->status == Products::STATUS_ACTIVE ? 'active' : 'inactive',
                'message' => 'Default gold product is present'
            ]
        ], 'System ready');
    }

    /**
     * Create the default gold product with productid = 1001
     */
    private function createDefaultGoldProduct()
    {
        $product = new Products();

        $product->ai = null;
        $product->productid = 1001;  // 👈 Your required public ID
        $product->status = Products::STATUS_ACTIVE;
        $product->productform = 'bullion';
        $product->material = 'gold';
        $product->symbolcode = 'XAU';
        $product->category = 'precious_metal';
        $product->varianttitle = '1g Bar';
        $product->shortname = 'Gold';
        $product->longname = '24K Gold – 1g Bar';
        $product->codename = 'GOLD-1G-BAR';
        $product->shortdescription = 'Pure 24K gold bar, LBMA-certified';
        $product->longdescription = 'Each 1g gold bar is minted to 99.99% purity and certified by LBMA. Stored in high-security vaults in Dubai and Lagos.';
        
        // Generate SKU: XAU-1GBR-1001
        $product->sku = "XAU-1GBR-" . substr((string)$product->productid, -4);
        
        $product->slug = '24k-gold-1g-bar';
        $product->unit = 'gram';
        $product->purity = '99.99%';
        $product->weight = 1.0;
        $product->brandid = null;
        $product->minorderquantity = 1.0;
        $product->maxorderquantity = 1000.0;
        $product->instock = 1;
        $product->backorderable = 0;
        $product->lowstockthreshold = 50.0;
        $product->stockquantity = 5000.0;
        $product->visibility = 1;
        $product->certification = 'LBMA';
        $product->taxclass = 'precious_metals_vat_7_5';
        $product->vaultid = 1;

        // Charge rules
        $chargeRules = [
            [
                'id' => Products::generateChargeRuleId('delivery'),
                'type' => 'delivery',
                'description' => 'Standard Delivery Fee',
                'calculation' => 'flat',
                'amount' => 50.00,
                'min_charge' => 25.00,
                'max_charge' => 200.00,
                'mandatory' => false,
                'active' => true
            ],
            [
                'id' => Products::generateChargeRuleId('delivery'),
                'type' => 'delivery',
                'description' => 'Weight-Based Delivery',
                'calculation' => 'per_gram',
                'rate_per_gram' => 3.00,
                'min_charge' => 25.00,
                'max_charge' => 200.00,
                'mandatory' => false,
                'active' => true
            ],
            [
                'id' => Products::generateChargeRuleId('storage'),
                'type' => 'storage',
                'description' => 'Monthly Storage Fee',
                'calculation' => 'percentage',
                'rate' => 0.1,
                'applies_to' => 'acquisition_value',
                'frequency' => 'monthly',
                'mandatory' => true,
                'active' => true
            ],
            [
                'id' => Products::generateChargeRuleId('tax'),
                'type' => 'tax',
                'description' => 'VAT',
                'calculation' => 'percentage',
                'rate' => 7.5,
                'applies_to' => 'subtotal',
                'mandatory' => true,
                'active' => true,
                'record_only' => true,
                'auto_calculate' => false
            ]
        ];

        $product->propertiesjson = json_encode(['charge_rules' => $chargeRules]);
        $product->mediajson = json_encode([
            'https://cdn.malagbini.co.uk/gold-1g.jpg',
            'https://cdn.malagbini.co.uk/gold-bar-sealed.jpg',
            'https://cdn.malagbini.co.uk/lbma-cert.jpg'
        ]);

        $product->createdat = date('Y-m-d H:i:s');
        $product->updatedat = date('Y-m-d H:i:s');

        if (!$product->save()) {
            $messages = $product->getMessages();
            throw new \Exception('Failed to create default gold product: ' . implode(', ', $messages));
        }

        error_log("✅ Default gold product created: productid=1001");
    }

    // /**
    //  * Create the default gold product
    //  */
    // private function createDefaultGoldProduct()
    // {
    //     $product = new Products();

    //     $product->ai = null;
    //     $product->productid = 'P-DEFAULT-GOLD';
    //     $product->status = Products::STATUS_ACTIVE;
    //     $product->productform = 'bullion';
    //     $product->material = 'gold';
    //     $product->symbolcode = 'XAU';
    //     $product->category = 'precious_metal';
    //     $product->varianttitle = '1g Bar';
    //     $product->shortname = 'Gold';
    //     $product->longname = '24K Gold – 1g Bar';
    //     $product->codename = 'GOLD-1G-BAR';
    //     $product->shortdescription = 'Pure 24K gold bar, LBMA-certified';
    //     $product->longdescription = 'Each 1g gold bar is minted to 99.99% purity and certified by LBMA. Stored in high-security vaults in Dubai and Lagos.';
    //     $product->sku = 'XAU-1GBR-' . substr($product->productid, -4);
    //     $product->slug = '24k-gold-1g-bar';
    //     $product->unit = 'gram';
    //     $product->purity = '99.99%';
    //     $product->weight = 1.0;
    //     $product->brandid = null;
    //     $product->minorderquantity = 1.0;
    //     $product->maxorderquantity = 1000.0;
    //     $product->instock = 1;
    //     $product->backorderable = 0;
    //     $product->lowstockthreshold = 50.0;
    //     $product->stockquantity = 5000.0;
    //     $product->visibility = 1;
    //     $product->certification = 'LBMA';
    //     $product->taxclass = 'precious_metals_vat_7_5';
    //     $product->vaultid = 1;

    //     // Charge rules from sample
    //     $chargeRules = [
    //         [
    //             'id' => Products::generateChargeRuleId('delivery'),
    //             'type' => 'delivery',
    //             'description' => 'Standard Delivery Fee',
    //             'calculation' => 'flat',
    //             'amount' => 50.00,
    //             'min_charge' => 25.00,
    //             'max_charge' => 200.00,
    //             'mandatory' => false,
    //             'active' => true
    //         ],
    //         [
    //             'id' => Products::generateChargeRuleId('delivery'),
    //             'type' => 'delivery',
    //             'description' => 'Weight-Based Delivery',
    //             'calculation' => 'per_gram',
    //             'rate_per_gram' => 3.00,
    //             'min_charge' => 25.00,
    //             'max_charge' => 200.00,
    //             'mandatory' => false,
    //             'active' => true
    //         ],
    //         [
    //             'id' => Products::generateChargeRuleId('storage'),
    //             'type' => 'storage',
    //             'description' => 'Monthly Storage Fee',
    //             'calculation' => 'percentage',
    //             'rate' => 0.1,
    //             'applies_to' => 'acquisition_value',
    //             'frequency' => 'monthly',
    //             'mandatory' => true,
    //             'active' => true
    //         ],
    //         [
    //             'id' => Products::generateChargeRuleId('tax'),
    //             'type' => 'tax',
    //             'description' => 'VAT',
    //             'calculation' => 'percentage',
    //             'rate' => 7.5,
    //             'applies_to' => 'subtotal',
    //             'mandatory' => true,
    //             'active' => true,
    //             'record_only' => true,
    //             'auto_calculate' => false
    //         ]
    //     ];

    //     $product->propertiesjson = json_encode(['charge_rules' => $chargeRules]);
    //     $product->mediajson = json_encode([
    //         'https://cdn.malagbini.co.uk/gold-1g.jpg',
    //         'https://cdn.malagbini.co.uk/gold-bar-sealed.jpg',
    //         'https://cdn.malagbini.co.uk/lbma-cert.jpg'
    //     ]);

    //     $product->createdat = date('Y-m-d H:i:s');
    //     $product->updatedat = date('Y-m-d H:i:s');

    //     if (!$product->save()) {
    //         throw new \Exception('Failed to create default gold product: ' . implode(', ', $product->getMessages()));
    //     }

    //     error_log("Default gold product created: P-DEFAULT-GOLD");
    // }
}