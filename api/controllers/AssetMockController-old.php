<?php

namespace Controllers;

class AssetMockController extends AaController
{
    private $supportedCurrencies = ['AED', 'NGN', 'USD'];
    private $defaultCurrency = 'AED';

    /**
     * GET /asset/products
     */
    public function products()
    {
        $currency = $this->request->get('currency', 'string', $this->defaultCurrency);

        if (!in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        $data = [
            'products' => [
                [
                    'productId' => 'P-2509-8882',
                    'name' => 'Gold',
                    'symbolCode' => 'XAU',
                    'grade' => '24K',
                    'purity' => '99.99%',
                    'unit' => 'gram',
                    'minBuyQuantity' => 1.0,
                    'maxBuyQuantity' => 1000.0,
                    'deliveryBlocks' => [10, 50, 100],
                    'minDeliveryBlock' => 10.0,
                    'certification' => 'LBMA',
                    'availableForPurchase' => true,
                    'pricing' => [
                        'buy' => [
                            ['currency' => 'NGN', 'amount' => 500000.00, 'formatted' => '₦500,000.00'],
                            ['currency' => 'AED', 'amount' => 2200.00, 'formatted' => 'د.إ2,200.00']
                        ],
                        'sell' => [
                            ['currency' => 'NGN', 'amount' => 490000.00, 'formatted' => '₦490,000.00'],
                            ['currency' => 'AED', 'amount' => 2156.00, 'formatted' => 'د.إ2,156.00']
                        ],
                        'lastUpdated' => '2025-09-30T14:30:00Z',
                        'expiresAt' => '2025-09-30T14:31:00Z'
                    ],
                    'media' => [
                        'https://cdn.malagbini.co.uk/gold-1g.jpg'
                    ]
                ]
            ],
            'meta' => [
                'baseCurrency' => $this->defaultCurrency,
                'conversionRates' => [
                    'NGN' => 0.00405405,
                    'USD' => 3.6725
                ],
                'ratesUpdatedAt' => '2025-09-30T12:00:00Z',
                'priceRefreshInterval' => 60
            ]
        ];

        return $this->responseService->success($data, 'Products retrieved');
    }

    /**
     * GET /asset/prices
     */
    public function prices()
    {
        $productId = $this->request->get('productId', 'string');

        if (!$productId) {
            return $this->responseService->error('Product ID is required', 400);
        }

        $data = [
            'product' => [
                'productId' => 'P-25098882',
                'name' => 'Gold',
                'symbolCode' => 'XAU',
                'unit' => 'gram',
                'purity' => '99.99%'
            ],
            'pricing' => [
                'buy' => [
                    ['currency' => 'NGN', 'amount' => 500000.00, 'formatted' => '₦500,000.00'],
                    ['currency' => 'AED', 'amount' => 2200.00, 'formatted' => 'د.إ2,200.00'],
                    ['currency' => 'USD', 'amount' => 599.05, 'formatted' => '$599.05']
                ],
                'sell' => [
                    ['currency' => 'NGN', 'amount' => 490000.00, 'formatted' => '₦490,000.00'],
                    ['currency' => 'AED', 'amount' => 2156.00, 'formatted' => 'د.إ2,156.00'],
                    ['currency' => 'USD', 'amount' => 587.10, 'formatted' => '$587.10']
                ],
                'lastUpdated' => '2025-09-30T14:30:00Z'
            ],
            'market' => [
                'livePrice' => [
                    ['currency' => 'NGN', 'amount' => 495000.00, 'formatted' => '₦495,000.00'],
                    ['currency' => 'AED', 'amount' => 2178.00, 'formatted' => 'د.إ2,178.00'],
                    ['currency' => 'USD', 'amount' => 593.08, 'formatted' => '$593.08']
                ],
                'todaysPrice' => [
                    ['currency' => 'NGN', 'amount' => 498000.00, 'formatted' => '₦498,000.00'],
                    ['currency' => 'AED', 'amount' => 2191.20, 'formatted' => 'د.إ2,191.20'],
                    ['currency' => 'USD', 'amount' => 596.68, 'formatted' => '$596.68']
                ],
                'source' => 'Xignite',
                'lastUpdated' => '2025-09-30T14:30:15Z',
                'nextUpdateIn' => 28,
                'trend24h' => [
                    'priceYesterday' => 483000.00,
                    'change' => 12000.00,
                    'changePercent' => '2.48',
                    'direction' => 'up'
                ]
            ],
            'meta' => [
                'baseCurrency' => $this->defaultCurrency,
                'conversionRates' => [
                    'NGN' => 0.00405405,
                    'USD' => 3.6725
                ],
                'ratesUpdatedAt' => '2025-09-30T12:00:00Z',
                'refreshInterval' => 30,
                'disclaimer' => 'Prices are indicative and subject to change'
            ]
        ];

        return $this->responseService->success($data, 'Prices retrieved');
    }

    /**
     * GET /asset/quote
     */
    public function quote()
    {
        $auth = $this->jwtService->lifeguard(); // No real validation in mock
        $product = $this->request->get('product', 'string');
        $quantity = (float)$this->request->get('quantity', 'double', 1.0);
        $currency = $this->request->get('currency', 'string', $this->defaultCurrency);

        if (!$product) {
            return $this->responseService->error('Product ID is required', 400);
        }

        $validUntil = date('Y-m-d\TH:i:s\Z', strtotime('+5 minutes'));
        $subtotal = 2200.00 * $quantity;
        $vat = $subtotal * 0.075;
        $totalAed = $subtotal + $vat;
        $totalNgn = $totalAed / 0.00405405;

        $data = [
            'quoteToken' => 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.xxxxx.xxxxx',
            'validUntil' => $validUntil,
            'expiresInSecs' => 300,
            'product' => [
                'productId' => 'P-2509-8882',
                'name' => 'Gold 24K',
                'unit' => 'gram'
            ],
            'buy' => [
                'quantity' => $quantity,
                'currency' => $currency,
                'pricePerUnit' => 2200.00,
                'subtotal' => $subtotal,
                'instantCharges' => [
                    [
                        'type' => 'vat',
                        'description' => 'Value Added Tax (7.5%)',
                        'amount' => $vat,
                        'formatted' => 'د.إ' . number_format($vat, 2),
                        'mandatory' => true
                    ]
                ],
                'total' => $totalAed,
                'formatted' => 'د.إ' . number_format($totalAed, 2),
                'prices' => [
                    ['currency' => 'AED', 'amount' => $totalAed, 'formatted' => 'د.إ' . number_format($totalAed, 2)],
                    ['currency' => 'NGN', 'amount' => $totalNgn, 'formatted' => '₦' . number_format($totalNgn, 2)]
                ]
            ],
            'sell' => [
                'quantity' => $quantity,
                'currency' => $currency,
                'pricePerUnit' => 2156.00,
                'subtotal' => 2156.00 * $quantity,
                'instantCharges' => [
                    [
                        'type' => 'processing',
                        'description' => 'Transaction processing fee',
                        'amount' => 10.00,
                        'formatted' => 'د.إ10.00',
                        'mandatory' => true
                    ]
                ],
                'total' => (2156.00 * $quantity) - 10.00,
                'formatted' => 'د.إ' . number_format((2156.00 * $quantity) - 10.00, 2),
                'prices' => [
                    ['currency' => 'AED', 'amount' => (2156.00 * $quantity) - 10.00, 'formatted' => 'د.إ' . number_format((2156.00 * $quantity) - 10.00, 2)],
                    ['currency' => 'NGN', 'amount' => ((2156.00 * $quantity) - 10.00) / 0.00405405, 'formatted' => '₦' . number_format(((2156.00 * $quantity) - 10.00) / 0.00405405, 2)]
                ]
            ]
        ];

        return $this->responseService->success($data, 'Price quote generated');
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
        $quantity = (float)($data['quantity'] ?? 1.0);
        $currency = $data['currency'] ?? $this->defaultCurrency;
        $confirmBuy = $data['confirmBuy'] ?? true;
        $deliverTo = $data['deliverTo'] ?? null;

        if (!$quoteToken || !$productId) {
            return $this->responseService->error('Quote token and product ID are required', 400);
        }

        $subtotal = 2200.00 * $quantity;
        $total = $subtotal; // No VAT in mock preview

        if ($confirmBuy === false) {
            $data = [
                'quoteToken' => $quoteToken,
                'tokenStatus' => [
                    'valid' => true,
                    'expiresAt' => date('Y-m-d\TH:i:s\Z', strtotime('+4 minutes')),
                    'expiresInSecs' => 239
                ],
                'product' => [
                    'productId' => $productId,
                    'name' => 'Gold 24K',
                    'quantity' => $quantity,
                    'unit' => 'gram'
                ],
                'pricing' => [
                    'currency' => $currency,
                    'pricePerUnit' => 2200.00,
                    'subtotal' => $subtotal,
                    'formattedSubtotal' => 'د.إ' . number_format($subtotal, 2),
                    'instantCharges' => [],
                    'total' => $total,
                    'formattedTotal' => 'د.إ' . number_format($total, 2)
                ],
                'custody' => [
                    'futureCharges' => [
                        [
                            'type' => 'storage',
                            'description' => 'Monthly storage fee',
                            'rate' => '0.1%',
                            'frequency' => 'monthly',
                            'estimatedMonthly' => 12.10,
                            'formattedEstimatedMonthly' => 'د.إ12.10',
                            'firstChargeDate' => '2025-10-18'
                        ],
                        [
                            'type' => 'vault-servicing',
                            'description' => 'Quarterly vault servicing',
                            'rate' => 'د.إ3.50 flat',
                            'frequency' => 'quarterly',
                            'estimatedQuarterly' => 3.50,
                            'formattedEstimatedQuarterly' => 'د.إ3.50',
                            'firstChargeDate' => '2025-12-18'
                        ]
                    ],
                    'note' => 'Fees accrue automatically and are deducted when you sell or request delivery'
                ],
                'delivery' => [
                    'eligible' => $quantity >= 10.0,
                    'minDeliveryBlock' => 10.0,
                    'additionalNeeded' => max(0, 10.0 - $quantity),
                    'message' => $quantity >= 10.0 
                        ? 'Eligible for delivery in 10g blocks' 
                        : 'Buy ' . number_format(10.0 - $quantity, 1) . 'g more to unlock 10g delivery'
                ],
                'wallet' => [
                    'availableBalance' => 50000.00,
                    'formattedAvailableBalance' => 'د.إ50,000.00',
                    'currency' => $currency,
                    'sufficientFunds' => true
                ]
            ];

            return $this->responseService->success($data, 'Preview: Review costs before confirming purchase');
        }

        // Executed buy
        $holdingId = 'HLD-' . date('ym') . '-' . rand(1000, 9999);
        $data = [
            'action' => 'buy',
            'product' => 'Gold 24K',
            'quantity' => $quantity,
            'unit' => 'gram',
            'unitPrice' => 2200.00,
            'totalAmount' => $total,
            'formattedTotal' => 'د.إ' . number_format($total, 2),
            'walletDeduction' => [
                'currency' => $currency,
                'amount' => $total,
                'formattedAmount' => 'د.إ' . number_format($total, 2)
            ],
            'holding' => [
                'holdingId' => $holdingId,
                'acquisitionValue' => $total,
                'costBasisPerUnit' => 2200.00,
                'acquiredAt' => date('Y-m-d\TH:i:s\Z'),
                'status' => 'active'
            ],
            'delivery' => $deliverTo ? [
                'scheduled' => true,
                'type' => 'physical',
                'address' => $deliverTo['address'] ?? ['addressId' => $deliverTo['addressId']]
            ] : [
                'type' => 'vault',
                'address' => null
            ],
            'fees' => [
                'firstChargeDue' => date('Y-m-d', strtotime('+1 month')),
                'estimatedMonthlyFee' => [
                    'currency' => $currency,
                    'amount' => $total * 0.001,
                    'formatted' => 'د.إ' . number_format($total * 0.001, 2)
                ]
            ],
            'status' => 'executed'
        ];

        return $this->responseService->success($data, 'Purchase successful');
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
        $currency = $data['currency'] ?? $this->defaultCurrency;

        if (!$quoteToken || !$holdingId) {
            return $this->responseService->error('Quote token and holding ID are required', 400);
        }

        $gramsSold = $all ? 15.5 : (float)($data['quantity'] ?? 5.5);
        $totalReceived = $gramsSold * 2146.00;

        $data = [
            'holdingId' => $holdingId,
            'gramsSold' => $gramsSold,
            'totalReceived' => $totalReceived,
            'formattedTotalReceived' => 'د.إ' . number_format($totalReceived, 2),
            'currency' => $currency,
            'transactionId' => 'TRX-' . date('ym') . '-' . rand(1000, 9999)
        ];

        return $this->responseService->success($data, 'Gold sold successfully');
    }

    /**
     * GET /asset/holdings
     */
    public function holdings()
    {
        $currency = $this->request->get('currency', 'string', $this->defaultCurrency);

        $data = [
            'summary' => [
                'totalQuantity' => 23.7,
                'totalValues' => [
                    ['currency' => 'AED', 'amount' => 52146.00, 'formatted' => 'د.إ52,146.00'],
                    ['currency' => 'NGN', 'amount' => 11850000.00, 'formatted' => '₦11,850,000.00'],
                    ['currency' => 'USD', 'amount' => 14201.10, 'formatted' => '$14,201.10']
                ],
                'grandTotalValue' => ['currency' => 'AED', 'amount' => 52146.00, 'formatted' => 'د.إ52,146.00'],
                'totalAcquisitionValues' => [
                    ['currency' => 'AED', 'amount' => 49820.00, 'formatted' => 'د.إ49,820.00'],
                    ['currency' => 'NGN', 'amount' => 11320000.00, 'formatted' => '₦11,320,000.00'],
                    ['currency' => 'USD', 'amount' => 13566.30, 'formatted' => '$13,566.30']
                ],
                'grandTotalAcquisitionValue' => ['currency' => 'AED', 'amount' => 49820.00, 'formatted' => 'د.إ49,820.00'],
                'performance' => [
                    'allTime' => [
                        'value' => ['currency' => 'AED', 'amount' => 2326.00, 'formatted' => 'د.إ2,326.00'],
                        'percentage' => '4.67',
                        'trajectory' => 'gain'
                    ],
                    'thirtyDays' => [
                        'value' => ['currency' => 'AED', 'amount' => 1252.10, 'formatted' => 'د.إ1,252.10'],
                        'percentage' => '2.46',
                        'trajectory' => 'gain'
                    ],
                    'conversionRates' => [
                        'baseCurrency' => 'AED',
                        'rates' => ['NGN' => 0.00405405, 'USD' => 3.6725],
                        'lastUpdated' => '2025-09-30T12:00:00Z'
                    ]
                ],
                'totalAccruedFees' => ['currency' => 'AED', 'amount' => 156.50, 'formatted' => 'د.إ156.50'],
                'netValue' => ['currency' => 'AED', 'amount' => 51989.50, 'formatted' => 'د.إ51,989.50']
            ],
            'holdings' => [
                [
                    'holdingId' => 'HLD-2509-8882',
                    'productName' => 'Gold 24K',
                    'quantity' => 15.5,
                    'vaultName' => 'Lagos Vault',
                    'acquisitionValue' => ['currency' => 'AED', 'amount' => 34100.00, 'formatted' => 'د.إ34,100.00'],
                    'currentValue' => ['currency' => 'AED', 'amount' => 35650.00, 'formatted' => 'د.إ35,650.00'],
                    'fees' => [
                        'totalAccrued' => ['currency' => 'AED', 'amount' => 102.75, 'formatted' => 'د.إ102.75'],
                        'estimatedMonthly' => ['currency' => 'AED', 'amount' => 35.65, 'formatted' => 'د.إ35.65']
                    ],
                    'growth' => ['percentage' => '4.55', 'trajectory' => 'gain'],
                    'status' => 'active'
                ],
                [
                    'holdingId' => 'HLD-2509-8883',
                    'productName' => 'Gold 24K',
                    'quantity' => 5.2,
                    'vaultName' => 'Fractions Vault',
                    'acquisitionValue' => ['currency' => 'AED', 'amount' => 11440.00, 'formatted' => 'د.إ11,440.00'],
                    'currentValue' => ['currency' => 'AED', 'amount' => 11960.00, 'formatted' => 'د.إ11,960.00'],
                    'fees' => [
                        'totalAccrued' => ['currency' => 'AED', 'amount' => 34.32, 'formatted' => 'د.إ34.32'],
                        'estimatedMonthly' => ['currency' => 'AED', 'amount' => 11.96, 'formatted' => 'د.إ11.96']
                    ],
                    'growth' => ['percentage' => '4.55', 'trajectory' => 'gain'],
                    'status' => 'active'
                ],
                [
                    'holdingId' => 'HLD-2509-8884',
                    'productName' => 'Silver',
                    'quantity' => 3.0,
                    'vaultName' => 'Lagos Vault',
                    'acquisitionValue' => ['currency' => 'AED', 'amount' => 4280.00, 'formatted' => 'د.إ4,280.00'],
                    'currentValue' => ['currency' => 'AED', 'amount' => 4536.00, 'formatted' => 'د.إ4,536.00'],
                    'fees' => [
                        'totalAccrued' => ['currency' => 'AED', 'amount' => 19.43, 'formatted' => 'د.إ19.43'],
                        'estimatedMonthly' => ['currency' => 'AED', 'amount' => 4.54, 'formatted' => 'د.إ4.54']
                    ],
                    'growth' => ['percentage' => '5.98', 'trajectory' => 'gain'],
                    'status' => 'active'
                ]
            ]
        ];

        return $this->responseService->success($data, 'Holdings retrieved successfully');
    }

    /**
     * GET /asset/holdings/{id}
     */
    public function holdingDetail($holdingId)
    {
        $data = [
            'holdingId' => 'HLD-25098882',
            'product' => [
                'productId' => 'P-25098882',
                'name' => 'Gold',
                'grade' => '24K',
                'purity' => '99.99%',
                'unit' => 'gram',
                'certification' => 'LBMA'
            ],
            'ownership' => [
                'quantity' => 15.5,
                'acquiredAt' => '2024-12-01 09:00:00',
                'reference' => 'ORD-1500039485',
                'sourceType' => 'purchase'
            ],
            'valuation' => [
                'acquisitionValue' => ['currency' => 'AED', 'amount' => 34100.00, 'formatted' => 'د.إ34,100.00'],
                'costBasisPerUnit' => ['currency' => 'AED', 'amount' => 2200.00, 'formatted' => 'د.إ2,200.00/gram'],
                'currentValue' => ['currency' => 'AED', 'amount' => 35650.00, 'formatted' => 'د.إ35,650.00'],
                'currentMarketPricePerUnit' => ['currency' => 'AED', 'amount' => 2300.00, 'formatted' => 'د.إ2,300.00/gram'],
                'performance' => [
                    'value' => ['currency' => 'AED', 'amount' => 1550.00, 'formatted' => 'د.إ1,550.00'],
                    'percentage' => '4.55',
                    'trajectory' => 'gain'
                ],
                'prices' => [
                    ['currency' => 'AED', 'amount' => 35650.00, 'formatted' => 'د.إ35,650.00'],
                    ['currency' => 'NGN', 'amount' => 8100000.00, 'formatted' => '₦8,100,000.00'],
                    ['currency' => 'USD', 'amount' => 9707.44, 'formatted' => '$9,707.44']
                ]
            ],
            'custody' => [
                'vault' => [
                    'id' => 1001,
                    'vaultId' => 'LAGOS-001',
                    'name' => 'Lagos High-Security Vault',
                    'location' => 'Lagos, Nigeria',
                    'type' => 'physical'
                ],
                'status' => 'active'
            ],
            'fees' => [
                'totalAccrued' => ['currency' => 'AED', 'amount' => 102.75, 'formatted' => 'د.إ102.75'],
                'breakdown' => [
                    [
                        'type' => 'storage',
                        'description' => 'Monthly storage fee',
                        'rate' => '0.1%',
                        'frequency' => 'monthly',
                        'calculation' => 'percentage',
                        'nextChargeDate' => '2025-10-01',
                        'daysUntilCharge' => 1,
                        'accruedAmount' => ['currency' => 'AED', 'amount' => 75.25, 'formatted' => 'د.إ75.25'],
                        'timesCharged' => 9,
                        'lastChargedAt' => '2025-09-01 00:05:15'
                    ],
                    [
                        'type' => 'insurance',
                        'description' => 'Monthly insurance premium',
                        'rate' => '0.05%',
                        'frequency' => 'monthly',
                        'calculation' => 'percentage',
                        'nextChargeDate' => '2025-10-01',
                        'daysUntilCharge' => 1,
                        'accruedAmount' => ['currency' => 'AED', 'amount' => 17.05, 'formatted' => 'د.إ17.05'],
                        'timesCharged' => 9,
                        'lastChargedAt' => '2025-09-01 00:05:18'
                    ],
                    [
                        'type' => 'vault-servicing',
                        'description' => 'Quarterly vault servicing',
                        'rate' => 'د.إ3.50 flat',
                        'frequency' => 'quarterly',
                        'calculation' => 'flat',
                        'nextChargeDate' => '2025-11-01',
                        'daysUntilCharge' => 32,
                        'accruedAmount' => ['currency' => 'AED', 'amount' => 10.45, 'formatted' => 'د.إ10.45'],
                        'timesCharged' => 3,
                        'lastChargedAt' => '2025-08-01 00:05:22'
                    ]
                ],
                'estimatedMonthlyFee' => ['currency' => 'AED', 'amount' => 35.65, 'formatted' => 'د.إ35.65']
            ],
            'delivery' => [
                'eligible' => true,
                'minDeliveryBlock' => 10.0,
                'availableBlocks' => [10, 50, 100],
                'currentlyDeliverable' => 10.0,
                'additionalNeeded' => 0,
                'blocksYouCanDeliver' => [10],
                'remainderAfterDelivery' => 5.5,
                'remainderDestination' => 'Fractions Vault'
            ],
            'actions' => [
                'canSell' => true,
                'canRequestDelivery' => true,
                'canTransfer' => false
            ]
        ];

        return $this->responseService->success($data, 'Holding details retrieved');
    }

    /**
     * GET /asset/movements
     */
    public function movements()
    {
        $limit = max(1, min((int)$this->request->get('limit', 'int', 10), 15));
        $offset = max(0, (int)$this->request->get('offset', 'int', 0));
        $currency = $this->request->get('currency', 'string', $this->defaultCurrency);

        $allItems = [
            [
                "movementId" => "MOV-202509-0156",
                "type" => "deposit",
                "typeLabel" => "Purchase",
                "holdingId" => "HLD-2509-8882",
                "productName" => "Gold 24K",
                "quantity" => 5.5,
                "unit" => "gram",
                "totalCost" => ["currency" => "AED", "amount" => 12100.00, "formatted" => "د.إ12,100.00"],
                "pricePerUnit" => ["currency" => "AED", "amount" => 2200.00, "formatted" => "د.إ2,200.00/gram"],
                "feeAmount" => null,
                "source" => "market",
                "destination" => "vault",
                "vaultName" => "Lagos Vault",
                "reference" => "ORD-1500039485",
                "status" => "confirmed",
                "statusLabel" => "Completed",
                "notes" => "Gold purchase - Order #1500039485",
                "createdAt" => "2025-09-18T10:30:00Z"
            ],
            [
                "movementId" => "MOV-202509-0145",
                "type" => "fee",
                "typeLabel" => "Storage Fee",
                "holdingId" => "HLD-2509-8882",
                "productName" => "Gold 24K",
                "quantity" => 0,
                "unit" => "gram",
                "totalCost" => null,
                "pricePerUnit" => null,
                "feeAmount" => ["currency" => "AED", "amount" => 13.75, "formatted" => "د.إ13.75"],
                "source" => "holding",
                "destination" => "fee_accrual",
                "vaultName" => "Lagos Vault",
                "reference" => "CHARGE-2509888201",
                "status" => "confirmed",
                "statusLabel" => "Accrued",
                "notes" => "Monthly storage fee - September 2025",
                "createdAt" => "2025-09-01T00:00:00Z"
            ]
        ];

        $total = count($allItems);
        $items = array_slice($allItems, $offset, $limit);
        $nextOffset = ($offset + $limit) < $total ? ($offset + $limit) : null;

        $pagination = [
            'total' => $total,
            'page' => (int)floor($offset / $limit) + 1,
            'limit' => $limit,
            'pages' => (int)ceil($total / $limit)
        ];

        $data = [
            'items' => $items,
            'pagination' => $pagination
        ];

        return $this->responseService->success($data, 'Movements retrieved successfully');
    }
}