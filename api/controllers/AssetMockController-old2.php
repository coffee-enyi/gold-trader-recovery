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
        $productId = $this->request->get('productId', 'string', 'P-2509-8882');

        $data = [
            'product' => [
                'productId' => $productId,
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
        $product = $this->request->get('product', 'string', 'P-2509-8882');
        $quantity = (float)$this->request->get('quantity', 'double', 1.0);
        $currency = $this->request->get('currency', 'string', $this->defaultCurrency);

        $quoteId = 'QTE-' . rand(100000, 999999);
        $validUntil = date('Y-m-d\TH:i:s\Z', strtotime('+5 minutes'));
        $expiresInSecs = 300;

        // Buy pricing
        $buySubtotal = 2200.00 * $quantity;
        $vatAmount = $buySubtotal * 0.075; // 7.5%
        $processingFee = 25.00;

        // Sell pricing
        $sellSubtotal = 2156.00 * $quantity;
        $settlementFee = 10.00;

        // Estimated Accrued Charges (for quote preview)
        $estimatedStorage = 110.00;
        $estimatedInsurance = 36.05;
        $estimatedServicing = 10.45;
        $estimatedTotalAccrued = $estimatedStorage + $estimatedInsurance + $estimatedServicing;

        $data = [
            'quoteToken' => 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.xxxxx.xxxxx',
            'quoteId' => $quoteId,
            'validUntil' => $validUntil,
            'expiresInSecs' => $expiresInSecs,
            'product' => [
                'productId' => $product,
                'name' => 'Gold 24K',
                'unit' => 'gram'
            ],
            'buy' => [
                'quantity' => $quantity,
                'currency' => $currency,
                'pricePerUnit' => 2200.00,
                'subtotal' => round($buySubtotal, 2),
                'instantCharges' => [
                    [
                        'type' => 'vat',
                        'description' => 'Value Added Tax',
                        'calculationOrigin' => 'derived',
                        'calculationType' => 'percentage',
                        'calculationDetails' => [
                            'percentageRate' => 7.5,
                            'basePath' => 'buy.subtotal',
                            'baseAmount' => $buySubtotal,
                            'baseType' => 'subtotal'
                        ],
                        'amount' => round($vatAmount, 2),
                        'formattedAmount' => "د.إ" . number_format($vatAmount, 2),
                        'currency' => $currency,
                        'isMandatory' => true
                    ],
                    [
                        'type' => 'transaction_processing',
                        'description' => 'Transaction processing fee',
                        'calculationOrigin' => 'fixed',
                        'calculationType' => 'flat',
                        'calculationDetails' => [
                            'fixedAmount' => $processingFee
                        ],
                        'amount' => $processingFee,
                        'formattedAmount' => "د.إ" . number_format($processingFee, 2),
                        'currency' => $currency,
                        'isMandatory' => true
                    ]
                ],
                'futureCharges' => [
                    [
                        'type' => 'storage',
                        'chargeTiming' => 'recurring',
                        'description' => 'Monthly storage fee',
                        'calculation' => 'percentage',
                        'rate' => 0.1,
                        'appliesTo' => 'acquisition_value',
                        'frequency' => 'monthly',
                        'estimatedAmount' => [
                            'currency' => $currency,
                            'amount' => round($buySubtotal * 0.001, 2),
                            'formatted' => "د.إ" . number_format($buySubtotal * 0.001, 2)
                        ],
                        'firstChargeDate' => date('Y-m-d\TH:i:s\Z', strtotime('+1 month')),
                        'accrualNote' => 'Fees accrue monthly and are deducted when you sell or request delivery'
                    ],
                    [
                        'type' => 'insurance',
                        'chargeTiming' => 'recurring',
                        'description' => 'Monthly insurance premium',
                        'calculation' => 'percentage',
                        'rate' => 0.05,
                        'appliesTo' => 'acquisition_value',
                        'frequency' => 'monthly',
                        'estimatedAmount' => [
                            'currency' => $currency,
                            'amount' => round($buySubtotal * 0.0005, 2),
                            'formatted' => "د.إ" . number_format($buySubtotal * 0.0005, 2)
                        ],
                        'firstChargeDate' => date('Y-m-d\TH:i:s\Z', strtotime('+1 month')),
                        'accrualNote' => null
                    ]
                ],
                'total' => round($buySubtotal + $vatAmount + $processingFee, 2),
                'formatted' => "د.إ" . number_format($buySubtotal + $vatAmount + $processingFee, 2),
                'prices' => [
                    ['currency' => $currency, 'amount' => round($buySubtotal + $vatAmount + $processingFee, 2), 'formatted' => "د.إ" . number_format($buySubtotal + $vatAmount + $processingFee, 2)]
                ]
            ],
            'sell' => [
                'quantity' => $quantity,
                'currency' => $currency,
                'pricePerUnit' => 2156.00,
                'subtotal' => round($sellSubtotal, 2),
                'instantCharges' => [
                    [
                        'type' => 'settlement_fee',
                        'description' => 'Settlement processing fee',
                        'calculationOrigin' => 'fixed',
                        'calculationType' => 'flat',
                        'calculationDetails' => [
                            'fixedAmount' => $settlementFee
                        ],
                        'amount' => $settlementFee,
                        'formattedAmount' => "د.إ" . number_format($settlementFee, 2),
                        'currency' => $currency,
                        'isMandatory' => true
                    ]
                ],
                'estimatedAccruedCharges' => [
                    [
                        'type' => 'storage',
                        'description' => 'Monthly storage fee',
                        'rate' => '0.1%',
                        'frequency' => 'monthly',
                        'timesCharged' => 10,
                        'amount' => [
                            'currency' => $currency,
                            'amount' => $estimatedStorage,
                            'formatted' => "د.إ" . number_format($estimatedStorage, 2)
                        ]
                    ],
                    [
                        'type' => 'insurance',
                        'description' => 'Monthly insurance premium',
                        'rate' => '0.05%',
                        'frequency' => 'monthly',
                        'timesCharged' => 10,
                        'amount' => [
                            'currency' => $currency,
                            'amount' => $estimatedInsurance,
                            'formatted' => "د.إ" . number_format($estimatedInsurance, 2)
                        ]
                    ],
                    [
                        'type' => 'vault_servicing',
                        'description' => 'Quarterly vault servicing',
                        'rate' => 'د.إ3.50 flat',
                        'frequency' => 'quarterly',
                        'timesCharged' => 3,
                        'amount' => [
                            'currency' => $currency,
                            'amount' => $estimatedServicing,
                            'formatted' => "د.إ" . number_format($estimatedServicing, 2)
                        ]
                    ]
                ],
                'total' => round($sellSubtotal - $settlementFee - $estimatedTotalAccrued, 2),
                'formatted' => "د.إ" . number_format($sellSubtotal - $settlementFee - $estimatedTotalAccrued, 2),
                'prices' => [
                    ['currency' => $currency, 'amount' => round($sellSubtotal - $settlementFee - $estimatedTotalAccrued, 2), 'formatted' => "د.إ" . number_format($sellSubtotal - $settlementFee - $estimatedTotalAccrued, 2)]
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
        $body = $this->request->getJsonRawBody(true);
        $confirmBuy = isset($body['confirmBuy']) ? (bool)$body['confirmBuy'] : true;
        $forDelivery = !empty($body['forDelivery']) && $body['forDelivery'] === true;
        $deliverTo = $body['deliverTo'] ?? [];

        if (!$confirmBuy) {
            // Preview — return preview logic if needed
            return $this->responseService->success([
                'message' => 'Preview mode not implemented in mock',
                'note' => 'This mock returns executed response only'
            ]);
        }

        // Simulate transaction ID
        $transactionId = 'TRX-' . rand(100000, 999999);

        // Pricing
        $quantity = 5.5;
        $pricePerUnit = 2200.00;
        $subtotal = $quantity * $pricePerUnit; // 12100.00
        $vatAmount = $subtotal * 0.075; // 907.50
        $total = $subtotal + $vatAmount; // 13007.50

        // Wallet balance
        $previousBalance = 50000.00;
        $remainingBalance = $previousBalance - $total;

        // Holding
        $holdingId = 'HLD-2509-8882';
        $vaultName = $forDelivery ? 'Intake Vault' : 'Fractions Vault';
        $vaultId = 'INTAKE-999';

        // Build delivery section conditionally
        $deliveryData = [
            'eligible' => false,
            'minDeliveryBlock' => 10.0,
            'additionalNeeded' => 4.5
        ];

        $deliveryMeta = [];
        if ($forDelivery) {
            $address = null;
            if (!empty($deliverTo['addressId'])) {
                $address = "Saved address ID: {$deliverTo['addressId']}";
            } elseif (!empty($deliverTo['address'])) {
                $addr = $deliverTo['address'];
                $address = "{$addr['firstName']} {$addr['lastName']}, {$addr['street']}, {$addr['city']}";
            }

            $deliveryMeta = [
                'deliveryScheduled' => true,
                'type' => 'physical',
                'vaultTransfer' => [
                    'fromVault' => 'Intake Vault',
                    'toVault' => 'Lagos Vault',
                    'estimatedProcessingDays' => 3
                ],
                'shipping' => [
                    'carrier' => 'DHL Secure',
                    'trackingUrl' => 'https://track.dhl.com/ABC123XYZ',
                    'estimatedDeliveryDays' => 7
                ],
                'recipient' => $address
            ];
        }

        $data = [
            'transactionId' => $transactionId,
            'purchase' => [
                'productName' => 'Gold 24K',
                'quantity' => (float)$quantity,
                'unit' => 'gram',
                'pricePerUnit' => [
                    'currency' => 'AED',
                    'amount' => number_format($pricePerUnit, 2),
                    'formatted' => "د.إ" . number_format($pricePerUnit, 2) . "/gram"
                ],
                'executedAt' => '2025-09-18T10:30:00Z'
            ],
            'pricing' => [
                'subtotal' => [
                    'currency' => 'AED',
                    'amount' => number_format($subtotal, 2),
                    'formatted' => "د.إ" . number_format($subtotal, 2)
                ],
                'instantCharges' => [
                    [
                        'type' => 'vat',
                        'description' => 'VAT (7.5%)',
                        'amount' => number_format($vatAmount, 2),
                        'formatted' => "د.إ" . number_format($vatAmount, 2),
                        'currency' => 'AED'
                    ]
                ],
                'total' => [
                    'currency' => 'AED',
                    'amount' => number_format($total, 2),
                    'formatted' => "د.إ" . number_format($total, 2)
                ]
            ],
            'payment' => [
                'walletDeduction' => [
                    'currency' => 'AED',
                    'amount' => number_format($total, 2),
                    'formatted' => "د.إ" . number_format($total, 2)
                ],
                'remainingBalance' => [
                    'currency' => 'AED',
                    'amount' => number_format($remainingBalance, 2),
                    'formatted' => "د.إ" . number_format($remainingBalance, 2)
                ]
            ],
            'holding' => [
                'holdingId' => $holdingId,
                'vaultName' => $vaultName,
                'vaultId' => $vaultId,
                'acquisitionValue' => [
                    'currency' => 'AED',
                    'amount' => number_format($subtotal, 2),
                    'formatted' => "د.إ" . number_format($subtotal, 2)
                ],
                'costBasisPerUnit' => [
                    'currency' => 'AED',
                    'amount' => number_format($pricePerUnit, 2),
                    'formatted' => "د.إ" . number_format($pricePerUnit, 2) . "/gram"
                ],
                'acquiredAt' => '2025-09-18T10:30:00Z',
                'status' => 'active'
            ],
            'custody' => [
                'firstChargeDue' => '2025-10-18',
                'estimatedMonthlyFee' => [
                    'currency' => 'AED',
                    'amount' => number_format($subtotal * 0.001, 2),
                    'formatted' => "د.إ" . number_format($subtotal * 0.001, 2)
                ]
            ],
            'delivery' => $deliveryData
        ];

        // Add delivery meta only if forDelivery=true
        if ($forDelivery) {
            $data['delivery'] = array_merge($data['delivery'], $deliveryMeta);
        }

        return $this->responseService->success($data, 'Purchase successful');
    }

    /**
     * POST /asset/sell
     */
    public function sell()
    {
        $data = [
            'transactionId' => 'TRX-25098885',
            'totalSold' => [
                'quantity' => 7.0,
                'unit' => 'gram',
                'productName' => 'Gold 24K'
            ],
            'holdingsSold' => [
                [
                    'holdingId' => 'HLD-25098882',
                    'vaultName' => 'Lagos Vault',
                    'quantitySold' => 5.0,
                    'proceeds' => [
                        'currency' => 'AED',
                        'amount' => '10909.09',
                        'formatted' => 'د.إ10,909.09'
                    ],
                    'accruedCharges' => [
                        'currency' => 'AED',
                        'amount' => '102.75',
                        'formatted' => 'د.إ102.75'
                    ]
                ],
                [
                    'holdingId' => 'HLD-2509-8883',
                    'vaultName' => 'Fractions Vault',
                    'quantitySold' => 2.0,
                    'proceeds' => [
                        'currency' => 'AED',
                        'amount' => '4363.64',
                        'formatted' => 'د.إ4,363.64'
                    ],
                    'accruedCharges' => [
                        'currency' => 'AED',
                        'amount' => '26.40',
                        'formatted' => 'د.إ26.40'
                    ]
                ]
            ],
            'grossProceeds' => [
                'currency' => 'AED',
                'amount' => '15272.73',
                'formatted' => 'د.إ15,272.73'
            ],
            'deductions' => [
                'instantCharges' => [
                    [
                        'type' => 'settlement_fee',
                        'description' => 'Settlement processing fee',
                        'amount' => '10.00',
                        'formatted' => 'د.إ10.00',
                        'currency' => 'AED'
                    ]
                ],
                'accruedCharges' => [
                    [
                        'type' => 'storage',
                        'description' => 'Accrued storage fees over 10 months',
                        'amount' => '102.75',
                        'formatted' => 'د.إ102.75',
                        'currency' => 'AED'
                    ],
                    [
                        'type' => 'insurance',
                        'description' => 'Accrued insurance premiums',
                        'amount' => '26.40',
                        'formatted' => 'د.إ26.40',
                        'currency' => 'AED'
                    ]
                ],
                'total' => [
                    'currency' => 'AED',
                    'amount' => '139.15',
                    'formatted' => 'د.إ139.15'
                ]
            ],
            'netProceeds' => [
                'currency' => 'AED',
                'amount' => '15133.58',
                'formatted' => 'د.إ15,133.58'
            ]
        ];

        return $this->responseService->success($data, 'Sold 7.0g from 2 holdings');
    }

    /**
     * POST /asset/buy (delivery variant demo)
     * This method shows what happens when user buys with delivery intent
     */
    public function buyForDeliveryDemo()
    {
        $body = $this->request->getJsonRawBody(true);
        $forDelivery = !empty($body['forDelivery']) && $body['forDelivery'] === true;

        if (!$forDelivery) {
            return $this->responseService->error('This endpoint only simulates delivery purchases', 400);
        }

        // Simulate delivery address (from saved or new)
        $deliverTo = $body['deliverTo'] ?? [];
        $address = null;

        if (!empty($deliverTo['addressId'])) {
            $address = [
                'addressId' => $deliverTo['addressId'],
                'firstName' => 'John',
                'lastName' => 'Doe',
                'phone' => '+2348012345678',
                'email' => 'john@example.com',
                'street' => 'Plot 123, Victoria Island',
                'city' => 'Lagos',
                'state' => 'Lagos',
                'countryCode' => 'NG',
                'postalCode' => '101241',
                'isDefault' => true
            ];
        } elseif (!empty($deliverTo['address'])) {
            $addr = $deliverTo['address'];
            $address = array_merge([
                'addressId' => null,
                'isDefault' => false
            ], $addr);
        } else {
            return $this->responseService->error('Valid delivery address required', 400);
        }

        $quantity = 12.0;
        $pricePerUnit = 2200.00;
        $subtotal = $quantity * $pricePerUnit; // 26400.00
        $vatAmount = $subtotal * 0.075; // 1980.00
        $total = $subtotal + $vatAmount; // 28380.00

        $data = [
            'transactionId' => 'TRX-DEL-2509-8882',
            'purchase' => [
                'productName' => 'Gold 24K',
                'quantity' => $quantity,
                'unit' => 'gram',
                'executedAt' => '2025-09-18T11:15:00Z'
            ],
            'pricing' => [
                'total' => [
                    'currency' => 'AED',
                    'amount' => number_format($total, 2),
                    'formatted' => "د.إ" . number_format($total, 2)
                ]
            ],
            'delivery' => [
                'scheduled' => true,
                'type' => 'physical',
                'status' => 'processing',
                'estimatedProcessingDays' => 3,
                'estimatedDeliveryDays' => 7,
                'trackingUrl' => 'https://track.malagbini.co.uk/TRX-DEL-2509-8882',
                'vaultTransfer' => [
                    'fromVault' => 'Intake Vault',
                    'toVault' => 'Lagos Vault',
                    'processingTimeDays' => 3
                ],
                'shipping' => [
                    'carrier' => 'DHL Secure',
                    'serviceLevel' => 'Express',
                    'signatureRequired' => true
                ],
                'recipient' => $address
            ],
            'holding' => [
                'holdingId' => 'HLD-2509-8885',
                'status' => 'released_for_delivery',
                'vaultName' => 'Lagos Vault',
                'acquiredAt' => '2025-09-18T11:15:00Z'
            ]
        ];

        return $this->responseService->success($data, 'Gold purchase confirmed for delivery');
    }

    /**
     * GET /asset/holdings
     */
    public function holdings()
    {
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
    public function holdingsDetail()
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
        $limit = max(1, min((int)$this->request->get('limit', 'int', 10), 20));
        $offset = max(0, (int)$this->request->get('offset', 'int', 0));

        $items = [
            [
                'movementId' => 'MOV-202509-0156',
                'type' => 'deposit',
                'typeLabel' => 'Purchase',
                'holdingId' => 'HLD-2509-8882',
                'productName' => 'Gold 24K',
                'quantity' => 5.5,
                'unit' => 'gram',
                'totalCost' => ['currency' => 'AED', 'amount' => 12100.00, 'formatted' => 'د.إ12,100.00'],
                'pricePerUnit' => ['currency' => 'AED', 'amount' => 2200.00, 'formatted' => 'د.إ2,200.00/gram'],
                'feeAmount' => null,
                'source' => 'market',
                'destination' => 'vault',
                'vaultName' => 'Lagos Vault',
                'reference' => 'ORD-1500039485',
                'status' => 'confirmed',
                'statusLabel' => 'Completed',
                'notes' => 'Gold purchase - Order #1500039485',
                'createdAt' => '2025-09-18T10:30:00Z'
            ],
            [
                'movementId' => 'MOV-202509-0145',
                'type' => 'fee',
                'typeLabel' => 'Storage Fee',
                'holdingId' => 'HLD-2509-8882',
                'productName' => 'Gold 24K',
                'quantity' => 0,
                'unit' => 'gram',
                'totalCost' => null,
                'pricePerUnit' => null,
                'feeAmount' => ['currency' => 'AED', 'amount' => 13.75, 'formatted' => 'د.إ13.75'],
                'source' => 'holding',
                'destination' => 'fee_accrual',
                'vaultName' => 'Lagos Vault',
                'reference' => 'CHARGE-2509888201',
                'status' => 'confirmed',
                'statusLabel' => 'Accrued',
                'notes' => 'Monthly storage fee - September 2025',
                'createdAt' => '2025-09-01T00:00:00Z'
            ]
        ];

        $total = count($items);
        $pagedItems = array_slice($items, $offset, $limit);
        $nextOffset = ($offset + $limit) < $total ? ($offset + $limit) : null;

        $data = [
            'items' => $pagedItems,
            'pagination' => [
                'total' => $total,
                'page' => (int)floor($offset / $limit) + 1,
                'limit' => $limit,
                'pages' => (int)ceil($total / $limit)
            ]
        ];

        return $this->responseService->success($data, 'Movements retrieved successfully');
    }
}