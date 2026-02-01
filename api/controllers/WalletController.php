<?php

namespace Controllers;

class WalletMockController extends AaController
{
    private $supportedCurrencies = ['AED', 'NGN', 'USD'];
    private $defaultCurrency = 'AED';

    /**
     * GET /wallet
     * Balance + recent transactions
     */
    public function index()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $currency = $this->request->get('currency', 'string');

        if ($currency && !in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        // Full balance set
        $fullBalance = [
            [
                "currency" => "AED",
                "amount" => 50000.00,
                "formattedAmount" => "د.إ50,000.00"
            ],
            [
                "currency" => "NGN",
                "amount" => 18500000.00,
                "formattedAmount" => "₦18,500,000.00"
            ],
            [
                "currency" => "USD",
                "amount" => 13600.00,
                "formattedAmount" => "$13,600.00"
            ]
        ];

        $balanceToShow = $currency 
            ? array_values(array_filter($fullBalance, fn($b) => $b['currency'] === $currency))
            : $fullBalance;

        $recentTransactions = [
            [
                "id" => "250918-abc-1001",
                "type" => "credit",
                "reason" => "Sold 5g of Gold",
                "referenceType" => "sell",
                "referenceId" => "SL-2509-8882",
                "currency" => "AED",
                "amount" => 12100.00,
                "formattedAmount" => "د.إ12,100.00",
                "balanceAfter" => 50000.00,
                "formattedBalanceAfter" => "د.إ50,000.00",
                "time" => "2025-09-18T10:45:00Z"
            ],
            [
                "id" => "250918-abc-1001",
                "type" => "credit",
                "reason" => "Sold 5g of Gold",
                "referenceType" => "sell",
                "referenceId" => "SL-2509-8882",
                "currency" => "NGN",
                "amount" => 120733.00,
                "formattedAmount" => "₦120,733.00",
                "balanceAfter" => 512332.00,
                "formattedBalanceAfter" => "₦512,332.00",
                "time" => "2025-09-18T10:45:00Z"
            ],
            [
                "id" => "250918-def-1002",
                "type" => "debit",
                "reason" => "Buy 5g of Gold",
                "referenceType" => "buy",
                "referenceId" => "BUY-2509-8882",
                "currency" => "AED",
                "amount" => 12250.00,
                "formattedAmount" => "د.إ12,250.00",
                "balanceAfter" => 37900.00,
                "formattedBalanceAfter" => "د.إ37,900.00",
                "time" => "2025-09-18T10:30:00Z"
            ]
        ];

        $totalInPrimary = $this->buildTotalInPrimary($currency, $fullBalance);

        $data = [
            'balance' => $balanceToShow,
            'recentTransactions' => $recentTransactions,
            'currenciesAvailable' => $this->supportedCurrencies
        ];

        if (!$currency) {
            $data['primaryCurrency'] = $this->defaultCurrency;
            $data['totalInPrimary'] = $totalInPrimary;
        } else {
            $data['primaryCurrency'] = null;
            $data['totalInPrimary'] = $totalInPrimary;
        }

        return $this->responseService->success($data, 'Wallet summary retrieved');
    }

    /**
     * GET /wallet/balance
     * Just balances
     */
    public function balance()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $currency = $this->request->get('currency', 'string');

        if ($currency && !in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        $fullBalance = [
            [
                "currency" => "AED",
                "amount" => 50000.00,
                "formattedAmount" => "د.إ50,000.00"
            ],
            [
                "currency" => "NGN",
                "amount" => 18500000.00,
                "formattedAmount" => "₦18,500,000.00"
            ],
            [
                "currency" => "USD",
                "amount" => 13600.00,
                "formattedAmount" => "$13,600.00"
            ]
        ];

        $balanceToShow = $currency 
            ? array_values(array_filter($fullBalance, fn($b) => $b['currency'] === $currency))
            : $fullBalance;

        $totalInPrimary = $this->buildTotalInPrimary($currency, $fullBalance);

        $data = [
            'balances' => $balanceToShow,
            'primaryCurrency' => $currency ? null : $this->defaultCurrency,
            'totalInPrimary' => $totalInPrimary
        ];

        return $this->responseService->success($data, 'Balances retrieved');
    }

    /**
     * GET /wallet/transactions
     * Paginated transaction history
     */
    public function transactions()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $limit = max(1, min((int)($this->request->get('limit', 'int', 10)), 15));
        $offset = max(0, (int)$this->request->get('offset', 'int', 0));
        $currency = $this->request->get('currency', 'string');

        if ($currency && !in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        $allItems = [
            [
                "id" => "250918-abc-1001",
                "type" => "credit",
                "reason" => "Sold 5g of Gold",
                "referenceType" => "sell",
                "referenceId" => "SL-2509-8882",
                "currency" => "AED",
                "amount" => 12100.00,
                "formattedAmount" => "د.إ12,100.00",
                "balanceAfter" => 50000.00,
                "formattedBalanceAfter" => "د.إ50,000.00",
                "time" => "2025-09-18T10:45:00Z"
            ],
            [
                "id" => "250918-def-1002",
                "type" => "debit",
                "reason" => "Buy 5g of Gold",
                "referenceType" => "buy",
                "referenceId" => "BUY-2509-8882",
                "currency" => "NGN",
                "amount" => 200000.00,
                "formattedAmount" => "₦200,000.00",
                "balanceAfter" => 300900.00,
                "formattedBalanceAfter" => "₦300,900.00",
                "time" => "2025-09-18T10:35:00Z"
            ],
            [
                "id" => "250918-def-1002",
                "type" => "debit",
                "reason" => "Buy 9g of Gold",
                "referenceType" => "buy",
                "referenceId" => "BUY-2509-8882",
                "currency" => "AED",
                "amount" => 12250.00,
                "formattedAmount" => "د.إ12,250.00",
                "balanceAfter" => 37900.00,
                "formattedBalanceAfter" => "د.إ37,900.00",
                "time" => "2025-09-18T10:30:00Z"
            ],
            [
                "id" => "250918-ghi-1003",
                "type" => "credit",
                "reason" => "Bank deposit confirmed",
                "referenceType" => "funding",
                "referenceId" => "FND-2509-8882",
                "currency" => "AED",
                "amount" => 25000.00,
                "formattedAmount" => "د.إ25,000.00",
                "balanceAfter" => 50150.00,
                "formattedBalanceAfter" => "د.إ50,150.00",
                "time" => "2025-09-18T09:15:00Z"
            ]
        ];

        // Filter by currency if requested
        if ($currency && $currency !== 'ALL') {
            $filteredItems = array_values(array_filter($allItems, fn($tx) => $tx['currency'] === $currency));
            $total = count($filteredItems);
            $items = array_slice($filteredItems, $offset, $limit);
        } else {
            $total = count($allItems);
            $items = array_slice($allItems, $offset, $limit);
        }

        $nextOffset = ($offset + $limit) < $total ? ($offset + $limit) : null;

        $pagination = [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'nextOffset' => $nextOffset,
            'hasMore' => $nextOffset !== null,
            'totalPages' => (int)ceil($total / $limit),
            'currentPage' => (int)floor($offset / $limit) + 1
        ];

        $data = [
            'items' => $items,
            'pagination' => $pagination,
            'currenciesAvailable' => $this->supportedCurrencies
        ];

        return $this->responseService->success($data, 'Transactions retrieved');
    }

    /**
     * GET /wallet/aggregates
     */
    public function aggregates()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $data = [
            'aggregates' => [
                'total' => '127',
                'transactions' => [
                    'AED' => '89',
                    'NGN' => '35',
                    'USD' => '3'
                ],
                'currencies' => $this->supportedCurrencies
            ]
        ];

        return $this->responseService->success($data, 'Transaction aggregates retrieved');
    }

    /**
     * POST /wallet/verify-integrity
     */
    public function verifyIntegrity()
    {
        $auth = $this->jwtService->lifeguard();
        if (!$auth['success']) {
            return $this->responseService->unauthorized('Authentication required');
        }

        $data = [
            'wallet_integrity' => true,
            'traxns_balance_match' => true,
            'cross_reference_integrity' => true,
            'overall_status' => true
        ];

        return $this->responseService->success($data, 'Wallet integrity verified');
    }

    /**
     * Build totalInPrimary with conditional FX data
     */
    private function buildTotalInPrimary(?string $currency, array $fullBalance): array
    {
        $fxRates = [
            "NGN" => 0.00405405,
            "USD" => 3.6725
        ];
        $rateUpdatedAt = "2025-09-29T14:30:00Z";
        $disclaimer = "Values converted using daily FX rates. Subject to change.";

        if ($currency) {
            // Single currency view → no conversion needed
            foreach ($fullBalance as $b) {
                if ($b['currency'] === $currency) {
                    return [
                        "currency" => $currency,
                        "amount" => $b['amount'],
                        "formattedAmount" => $b['formattedAmount'],
                        "rates" => null,
                        "rateUpdatedAt" => null,
                        "disclaimer" => null
                    ];
                }
            }
            // Fallback
            return [
                "currency" => $this->defaultCurrency,
                "amount" => 0.0,
                "formattedAmount" => DBMoneyFormat::fromDB(0, $this->defaultCurrency, true),
                "rates" => null,
                "rateUpdatedAt" => null,
                "disclaimer" => null
            ];
        }

        // Multi-currency → calculate total in AED
        $total = 0.0;
        foreach ($fullBalance as $b) {
            if ($b['currency'] === $this->defaultCurrency) {
                $total += $b['amount'];
            } else {
                $rate = $fxRates[$b['currency']] ?? 1.0;
                $total += $b['amount'] * $rate;
            }
        }
        $total = round($total, 2);

        return [
            "currency" => $this->defaultCurrency,
            "amount" => $total,
            "formattedAmount" => "د.إ" . number_format($total, 2, '.', ','),
            "rates" => $fxRates,
            "rateUpdatedAt" => $rateUpdatedAt,
            "disclaimer" => $disclaimer
        ];
    }
}