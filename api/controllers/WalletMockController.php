<?php

namespace Controllers;

class WalletMockController extends AaController
{
    private $supportedCurrencies = ['AED', 'NGN', 'USD'];
    private $defaultCurrency = 'AED';

    /**
     * GET /wallet
     * Balance + recent transactions (filtered by currency)
     */
    public function index()
    {
        $currency = $this->request->get('currency', 'string');
        $zero = $this->request->get('zero', 'bool', false);

        if ($currency && !in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        // Zero mode: show only AED with zero balance
        if ($zero) {
            $balanceToShow = [
                [
                    "currency" => $this->defaultCurrency,
                    "amount" => 0.0,
                    "formattedAmount" => "د.إ0.00"
                ]
            ];
            $recentTransactions = [];
            $totalInPrimary = [
                "currency" => $this->defaultCurrency,
                "amount" => 0.0,
                "formattedAmount" => "د.إ0.00",
                "rates" => null,
                "rateUpdatedAt" => null,
                "disclaimer" => null
            ];
        } else {
            // Real balances
            $fullBalance = $this->getRealBalances();
            $balanceToShow = $currency 
                ? array_values(array_filter($fullBalance, fn($b) => $b['currency'] === $currency))
                : $fullBalance;

            // All transactions (2 per currency)
            $allRecent = [
                // --- AED ---
                [
                    "id" => "250918-abc-1001",
                    "type" => "credit",
                    "reason" => "Sold 5g of Gold",
                    "referenceType" => "sell",
                    "referenceId" => "SL-2509-8882",
                    "currency" => "AED",
                    "amount" => "12100.00",
                    "formattedAmount" => "د.إ12,100.00",
                    "balanceAfter" => "50000.00",
                    "formattedBalanceAfter" => "د.إ50,000.00",
                    "time" => "2025-09-18T10:45:00Z"
                ],
                [
                    "id" => "250918-def-1002",
                    "type" => "debit",
                    "reason" => "Buy 5g of Gold",
                    "referenceType" => "buy",
                    "referenceId" => "BUY-2509-8882",
                    "currency" => "AED",
                    "amount" => "12250.00",
                    "formattedAmount" => "د.إ12,250.00",
                    "balanceAfter" => "37900.00",
                    "formattedBalanceAfter" => "د.إ37,900.00",
                    "time" => "2025-09-18T10:30:00Z"
                ],
                // --- NGN ---
                [
                    "id" => "250918-ghi-1003",
                    "type" => "credit",
                    "reason" => "Bank deposit confirmed",
                    "referenceType" => "funding",
                    "referenceId" => "FND-2509-8882",
                    "currency" => "NGN",
                    "amount" => "500000.00",
                    "formattedAmount" => "₦500,000.00",
                    "balanceAfter" => "19000000.00",
                    "formattedBalanceAfter" => "₦19,000,000.00",
                    "time" => "2025-09-18T09:15:00Z"
                ],
                [
                    "id" => "250918-jkl-1004",
                    "type" => "debit",
                    "reason" => "Buy 10g of Silver",
                    "referenceType" => "buy",
                    "referenceId" => "BUY-2509-8883",
                    "currency" => "NGN",
                    "amount" => "100000.00",
                    "formattedAmount" => "₦100,000.00",
                    "balanceAfter" => "18900000.00",
                    "formattedBalanceAfter" => "₦18,900,000.00",
                    "time" => "2025-09-18T08:45:00Z"
                ],
                // --- USD ---
                [
                    "id" => "250918-mno-1005",
                    "type" => "credit",
                    "reason" => "Withdrawal from US account",
                    "referenceType" => "funding",
                    "referenceId" => "FND-2509-8884",
                    "currency" => "USD",
                    "amount" => "2000.00",
                    "formattedAmount" => "$2,000.00",
                    "balanceAfter" => "15600.00",
                    "formattedBalanceAfter" => "$15,600.00",
                    "time" => "2025-09-18T07:30:00Z"
                ],
                [
                    "id" => "250918-pqr-1006",
                    "type" => "debit",
                    "reason" => "Sell 2g of Gold",
                    "referenceType" => "sell",
                    "referenceId" => "SL-2509-8883",
                    "currency" => "USD",
                    "amount" => "1200.00",
                    "formattedAmount" => "$1,200.00",
                    "balanceAfter" => "14400.00",
                    "formattedBalanceAfter" => "$14,400.00",
                    "time" => "2025-09-18T06:20:00Z"
                ]
            ];

            // Filter by requested currency
            $recentTransactions = $currency 
                ? array_values(array_filter($allRecent, fn($tx) => $tx['currency'] === $currency))
                : $allRecent;
        }

        // Build totalInPrimary
        $totalInPrimary = $zero || !$currency
            ? $this->buildTotalInPrimary(null, $this->getRealBalances(), false)
            : [
                "currency" => $this->defaultCurrency,
                "amount" => null,
                "formattedAmount" => null,
                "rates" => null,
                "rateUpdatedAt" => null,
                "disclaimer" => null
            ];

        $data = [
            'balance' => $balanceToShow,
            'recentTransactions' => $recentTransactions,
            'currenciesAvailable' => $this->supportedCurrencies,
            'primaryCurrency' => $this->defaultCurrency,
            'totalInPrimary' => $totalInPrimary
        ];

        return $this->responseService->success($data, 'Wallet summary retrieved');
    }

    /**
     * GET /wallet/balance
     */
    public function balance()
    {
        $currency = $this->request->get('currency', 'string');
        $zero = $this->request->get('zero', 'bool', false);

        if ($currency && !in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        if ($zero) {
            $balances = [
                [
                    "currency" => $this->defaultCurrency,
                    "amount" => 0.0,
                    "formattedAmount" => "د.إ0.00"
                ]
            ];
            $totalInPrimary = [
                "currency" => $this->defaultCurrency,
                "amount" => 0.0,
                "formattedAmount" => "د.إ0.00",
                "rates" => null,
                "rateUpdatedAt" => null,
                "disclaimer" => null
            ];
        } else {
            $fullBalance = $this->getRealBalances();
            $balances = $currency 
                ? array_values(array_filter($fullBalance, fn($b) => $b['currency'] === $currency))
                : $fullBalance;

            $totalInPrimary = $currency 
                ? [
                    "currency" => $this->defaultCurrency,
                    "amount" => null,
                    "formattedAmount" => null,
                    "rates" => null,
                    "rateUpdatedAt" => null,
                    "disclaimer" => null
                ]
                : $this->buildTotalInPrimary(null, $fullBalance, false);
        }

        $data = [
            'balances' => $balances,
            'primaryCurrency' => $this->defaultCurrency,
            'totalInPrimary' => $totalInPrimary
        ];

        return $this->responseService->success($data, 'Balances retrieved');
    }

    /**
     * GET /wallet/transactions
     */
    public function transactions()
    {
        $limit = max(1, min((int)($this->request->get('limit', 'int', 10)), 15));
        $offset = max(0, (int)$this->request->get('offset', 'int', 0));
        $currency = $this->request->get('currency', 'string');
        $zero = $this->request->get('zero', 'bool', false);

        if ($currency && !in_array($currency, $this->supportedCurrencies)) {
            return $this->responseService->error('Unsupported currency', 400);
        }

        if ($zero) {
            $baseItems = [];
        } else {
            $baseItems = [
                // AED
                [
                    "id" => "250918-abc-1001",
                    "type" => "credit",
                    "reason" => "Sold 5g of Gold",
                    "referenceType" => "sell",
                    "referenceId" => "SL-2509-8882",
                    "currency" => "AED",
                    "amount" => "12100.00",
                    "formattedAmount" => "د.إ12,100.00",
                    "balanceAfter" => "50000.00",
                    "formattedBalanceAfter" => "د.إ50,000.00",
                    "time" => "2025-09-18T10:45:00Z"
                ],
                [
                    "id" => "250918-def-1002",
                    "type" => "debit",
                    "reason" => "Buy 5g of Gold",
                    "referenceType" => "buy",
                    "referenceId" => "BUY-2509-8882",
                    "currency" => "AED",
                    "amount" => "12250.00",
                    "formattedAmount" => "د.إ12,250.00",
                    "balanceAfter" => 37900.00,
                    "formattedBalanceAfter" => "د.إ37,900.00",
                    "time" => "2025-09-18T10:30:00Z"
                ],
                // NGN
                [
                    "id" => "250918-ghi-1003",
                    "type" => "credit",
                    "reason" => "Bank deposit",
                    "referenceType" => "funding",
                    "referenceId" => "FND-2509-8882",
                    "currency" => "NGN",
                    "amount" => "500000.00",
                    "formattedAmount" => "₦500,000.00",
                    "balanceAfter" => "19000000.00",
                    "formattedBalanceAfter" => "₦19,000,000.00",
                    "time" => "2025-09-18T09:15:00Z"
                ],
                [
                    "id" => "250918-jkl-1004",
                    "type" => "debit",
                    "reason" => "Buy Silver",
                    "referenceType" => "buy",
                    "referenceId" => "BUY-2509-8883",
                    "currency" => "NGN",
                    "amount" => "100000.00",
                    "formattedAmount" => "₦100,000.00",
                    "balanceAfter" => "18900000.00",
                    "formattedBalanceAfter" => "₦18,900,000.00",
                    "time" => "2025-09-18T08:45:00Z"
                ],
                // USD
                [
                    "id" => "250918-mno-1005",
                    "type" => "credit",
                    "reason" => "US withdrawal",
                    "referenceType" => "funding",
                    "referenceId" => "FND-2509-8884",
                    "currency" => "USD",
                    "amount" => "2000.00",
                    "formattedAmount" => "$2,000.00",
                    "balanceAfter" => "15600.00",
                    "formattedBalanceAfter" => "$15,600.00",
                    "time" => "2025-09-18T07:30:00Z"
                ],
                [
                    "id" => "250918-pqr-1006",
                    "type" => "debit",
                    "reason" => "Sell Gold",
                    "referenceType" => "sell",
                    "referenceId" => "SL-2509-8883",
                    "currency" => "USD",
                    "amount" => "1200.00",
                    "formattedAmount" => "$1,200.00",
                    "balanceAfter" => "14400.00",
                    "formattedBalanceAfter" => "$14,400.00",
                    "time" => "2025-09-18T06:20:00Z"
                ]
            ];
        }

        $filteredItems = $currency && !$zero
            ? array_values(array_filter($baseItems, fn($tx) => $tx['currency'] === $currency))
            : $baseItems;

        $total = count($filteredItems);
        $items = array_slice($filteredItems, $offset, $limit);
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
        $zero = $this->request->get('zero', 'bool', false);

        $data = [
            'aggregates' => [
                'total' => $zero ? '0' : '127',
                'transactions' => $zero ? [
                    'AED' => '0',
                    'NGN' => '0',
                    'USD' => '0'
                ] : [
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
        $zero = $this->request->get('zero', 'bool', false);

        $data = [
            'wallet_integrity' => !$zero,
            'traxns_balance_match' => !$zero,
            'cross_reference_integrity' => !$zero,
            'overall_status' => !$zero
        ];

        $message = $zero 
            ? 'Wallet has no activity to verify' 
            : 'Wallet integrity verified';

        return $this->responseService->success($data, $message);
    }

    /**
     * Real non-zero balances
     */
    private function getRealBalances(): array
    {
        return [
            ["currency" => "AED", "amount" => "50000.00", "formattedAmount" => "د.إ50,000.00"],
            ["currency" => "NGN", "amount" => "18500000.00", "formattedAmount" => "₦18,500,000.00"],
            ["currency" => "USD", "amount" => "13600.00", "formattedAmount" => "$13,600.00"]
        ];
    }

    private function buildTotalInPrimary(?string $currency, array $fullBalance, bool $isSingleView): array
    {
        $fxRates = ["NGN" => 0.00405405, "USD" => 3.6725];
        $rateUpdatedAt = "2025-09-29T14:30:00Z";
        $disclaimer = "Values converted using daily FX rates. Subject to change.";

        $total = 0.0;
        foreach ($fullBalance as $b) {
            if ($b['currency'] === $this->defaultCurrency) {
                $total += $b['amount'];
            } else {
                $rate = $fxRates[$b['currency']] ?? 1.0;
                $total += $b['amount'] * $rate;
            }
        }
        $total = (string)round($total, 2);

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