<?php

namespace Controllers;

class AssetMockController extends AaController
{
    private $supportedCurrencies = ['AED', 'NGN', 'USD'];
    private $defaultCurrency = 'AED';

    /**
     * POST /asset/buy
     */
    public function buy()
    {
        $body = $this->request->getJsonRawBody(true);
        $confirmBuy = isset($body['confirmBuy']) ? (bool)$body['confirmBuy'] : true;
        
        // Default: no delivery
        $forDelivery = false;
        $deliverTo = null;

        // Only check if forDelivery=true AND deliverTo exists
        if (!empty($body['forDelivery']) && $body['forDelivery'] === true) {
            $deliverTo = $body['deliverTo'] ?? null;
            if ($deliverTo) {
                $forDelivery = true;
            }
        }

        if (!$confirmBuy) {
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

        // Holding & Vault
        $holdingId = 'HLD-2509-8882';
        $vaultName = $forDelivery ? 'Intake Vault' : 'Fractions Vault';
        $vaultId = 'INTAKE-999';

        // Base response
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
            // 👇 Always present: boolean flag
            'deliveryRequired' => $forDelivery
        ];

        // Only add deliveryDetails if requested
        if ($forDelivery && $deliverTo) {
            $address = null;
            if (!empty($deliverTo['addressId'])) {
                $address = [
                    'type' => 'saved',
                    'id' => $deliverTo['addressId']
                ];
            } elseif (!empty($deliverTo['address'])) {
                $addr = $deliverTo['address'];
                $address = [
                    'type' => 'new',
                    'firstName' => $addr['firstName'],
                    'lastName' => $addr['lastName'],
                    'phone' => $addr['phone'],
                    'email' => $addr['email'],
                    'street' => $addr['street'],
                    'city' => $addr['city'],
                    'state' => $addr['state'] ?? '',
                    'countryCode' => $addr['countryCode'],
                    'postalCode' => $addr['postalCode'] ?? ''
                ];
            }

            $data['deliveryDetails'] = [
                'eligible' => false,
                'minDeliveryBlock' => 10.0,
                'additionalNeeded' => 4.5,
                'scheduled' => true,
                'type' => 'physical',
                'recipient' => $address,
                'notes' => 'Gold will be delivered in tamper-evident sealed box with certificate of authenticity'
            ];
        } else {
            // If not delivering, set deliveryDetails to null
            $data['deliveryDetails'] = null;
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
                        'description' => 'Accrued monthly storage fees',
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

    // /**
    //  * GET /asset/quote
    //  * Just to show estimatedAccruedCharges in sell preview
    //  */
    // public function quote()
    // {
    //     $data = [
    //         'quoteToken' => 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.xxxxx.xxxxx',
    //         'validUntil' => '2025-09-18T11:00:00Z',
    //         'expiresInSecs' => 300,
    //         'product' => [
    //             'productId' => 'P-2509-8882',
    //             'name' => 'Gold 24K',
    //             'unit' => 'gram'
    //         ],
    //         'buy' => [
    //             'quantity' => 1.0,
    //             'currency' => 'AED',
    //             'pricePerUnit' => 2200.00,
    //             'subtotal' => 2200.00,
    //             'instantCharges' => [
    //                 [
    //                     'type' => 'vat',
    //                     'description' => 'VAT (7.5%)',
    //                     'amount' => 165.00,
    //                     'formattedAmount' => 'د.إ165.00',
    //                     'currency' => 'AED'
    //                 ]
    //             ],
    //             'futureCharges' => [
    //                 [
    //                     'type' => 'storage',
    //                     'description' => 'Monthly storage fee',
    //                     'rate' => '0.1%',
    //                     'frequency' => 'monthly',
    //                     'estimatedAmount' => ['currency' => 'AED', 'amount' => 2.20, 'formatted' => 'د.إ2.20']
    //                 ]
    //             ],
    //             'total' => 2365.00,
    //             'formatted' => 'د.إ2,365.00'
    //         ],
    //         'sell' => [
    //             'quantity' => 1.0,
    //             'currency' => 'AED',
    //             'pricePerUnit' => 2156.00,
    //             'subtotal' => 2156.00,
    //             'instantCharges' => [
    //                 [
    //                     'type' => 'settlement_fee',
    //                     'description' => 'Settlement processing fee',
    //                     'amount' => 10.00,
    //                     'formatted' => 'د.إ10.00',
    //                     'currency' => 'AED'
    //                 ]
    //             ],
    //             'estimatedAccruedCharges' => [
    //                 [
    //                     'type' => 'storage',
    //                     'description' => 'Monthly storage fee',
    //                     'rate' => '0.1%',
    //                     'frequency' => 'monthly',
    //                     'timesCharged' => 10,
    //                     'amount' => ['currency' => 'AED', 'amount' => 110.00, 'formatted' => 'د.إ110.00']
    //                 ],
    //                 [
    //                     'type' => 'insurance',
    //                     'description' => 'Monthly insurance premium',
    //                     'rate' => '0.05%',
    //                     'frequency' => 'monthly',
    //                     'timesCharged' => 10,
    //                     'amount' => ['currency' => 'AED', 'amount' => 36.05, 'formatted' => 'د.إ36.05']
    //                 ]
    //             ],
    //             'total' => 2039.95,
    //             'formatted' => 'د.إ2,039.95'
    //         ]
    //     ];

    //     return $this->responseService->success($data, 'Price quote generated');
    // }

    /**
     * GET /asset/quote
     */
    public function quote()
    {
        $product = $this->request->get('product', 'string', 'P-2509-8882');
        $quantity = (float)$this->request->get('quantity', 'double', 1.0);
        $currency = $this->request->get('currency', 'string', $this->defaultCurrency);

        // Simulate quoteToken
        $quoteId = 'QTE-' . rand(100000, 999999);
        $validUntil = date('Y-m-d\TH:i:s\Z', strtotime('+5 minutes'));
        $expiresInSecs = 300;

        // Pricing constants
        $pricePerUnitBuy = 2200.00;
        $pricePerUnitSell = 2156.00;

        // Buy pricing
        $buySubtotal = $pricePerUnitBuy * $quantity;
        $vatAmount = $buySubtotal * 0.075; // 7.5%
        $processingFee = 25.00;
        $buyTotal = $buySubtotal + $vatAmount + $processingFee;

        // Sell pricing
        $sellSubtotal = $pricePerUnitSell * $quantity;
        $settlementFee = 10.00;
        $sellNet = $sellSubtotal - $settlementFee;

        // Estimated accrued charges (for sell preview)
        $estimatedStorage = 110.00;
        $estimatedInsurance = 36.05;
        $estimatedServicing = 10.45;

        // ⚖️ Business Rules: Minimums
        $minQuantityToBuy = 1.0;
        $minAmountToBuy = $minQuantityToBuy * $pricePerUnitBuy; // 2200 AED

        $minQuantityToSell = 0.35;
        $minAmountToSell = $minQuantityToSell * $pricePerUnitSell; // 1078 AED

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
                'pricePerUnit' => $pricePerUnitBuy,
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
                        'formattedAmount' => "د.إ" . number_format($vatAmount, 2, '.', ','),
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
                        'formattedAmount' => "د.إ" . number_format($processingFee, 2, '.', ','),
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
                            'formatted' => "د.إ" . number_format($buySubtotal * 0.001, 2, '.', ',')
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
                            'formatted' => "د.إ" . number_format($buySubtotal * 0.0005, 2, '.', ',')
                        ],
                        'firstChargeDate' => date('Y-m-d\TH:i:s\Z', strtotime('+1 month')),
                        'accrualNote' => null
                    ]
                ],
                'total' => round($buyTotal, 2),
                'formatted' => "د.إ" . number_format($buyTotal, 2, '.', ','),
                'prices' => [
                    [
                        'currency' => $currency,
                        'amount' => round($buyTotal, 2),
                        'formatted' => "د.إ" . number_format($buyTotal, 2, '.', ',')
                    ]
                ],

                // 🔑 NEW: Minimums for Buy
                'minQuantityToBuy' => $minQuantityToBuy,
                'minAmountToBuy' => [
                    'currency' => $currency,
                    'amount' => $minAmountToBuy,
                    'formatted' => "د.إ" . number_format($minAmountToBuy, 2, '.', ',')
                ],

                // 📜 NEW: Policy Notes for Buy
                'policyNotes' => [
                    "Storage fees will be charged monthly. The first month's fee is included with your purchase.",
                    "Insurance premiums begin accruing from the second month of ownership.",
                    "Fees are deducted from proceeds when you sell or request physical delivery.",
                    "No additional charges apply if you hold your gold in our vault."
                ]
            ],
            'sell' => [
                'quantity' => $quantity,
                'currency' => $currency,
                'pricePerUnit' => $pricePerUnitSell,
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
                        'formattedAmount' => "د.إ" . number_format($settlementFee, 2, '.', ','),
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
                            'formatted' => "د.إ" . number_format($estimatedStorage, 2, '.', ',')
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
                            'formatted' => "د.إ" . number_format($estimatedInsurance, 2, '.', ',')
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
                            'formatted' => "د.إ" . number_format($estimatedServicing, 2, '.', ',')
                        ]
                    ]
                ],
                'total' => round($sellNet - ($estimatedStorage + $estimatedInsurance + $estimatedServicing), 2),
                'formatted' => "د.إ" . number_format($sellNet - ($estimatedStorage + $estimatedInsurance + $estimatedServicing), 2, '.', ','),
                'prices' => [
                    [
                        'currency' => $currency,
                        'amount' => round($sellNet - ($estimatedStorage + $estimatedInsurance + $estimatedServicing), 2),
                        'formatted' => "د.إ" . number_format($sellNet - ($estimatedStorage + $estimatedInsurance + $estimatedServicing), 2, '.', ',')
                    ]
                ],

                // 🔑 NEW: Minimums for Sell
                'minQuantityToSell' => $minQuantityToSell,
                'minAmountToSell' => [
                    'currency' => $currency,
                    'amount' => $minAmountToSell,
                    'formatted' => "د.إ" . number_format($minAmountToSell, 2, '.', ',')
                ],

                // 📜 NEW: Policy Notes for Sell
                'policyNotes' => [
                    "All accrued custody fees (storage, insurance, servicing) will be deducted from your sale proceeds.",
                    "Settlement fee covers transaction processing and fund transfer costs.",
                    "Proceeds will be credited to your wallet within 24 hours of confirmation.",
                    "Selling does not cancel future recurring fees until holding is fully closed."
                ]
            ]
        ];

        return $this->responseService->success($data, 'Price quote generated');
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
                ]
            ]
        ];

        return $this->responseService->success($data, 'Holdings retrieved successfully');
    }

    /**
     * GET /asset/movements
     */
    public function movements()
    {
        $data = [
            'items' => [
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
            ],
            'pagination' => [
                'total' => 156,
                'page' => 1,
                'limit' => 20,
                'pages' => 8
            ]
        ];

        return $this->responseService->success($data, 'Movements retrieved successfully');
    }

    /**
     * GET /asset/prices
     */
    public function prices()
    {
        $productId = $this->request->get('productId', 'string');

        if (!$productId) {
            //return $this->responseService->error('Product ID is required', 400);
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
}