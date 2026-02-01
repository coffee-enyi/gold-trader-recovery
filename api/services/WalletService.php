<?php

namespace Services;

use Models\Wallets;
use Models\DBMoneyFormat;

class WalletService extends AaService
{
    private $chars = 'abcdefghijklmnopqrstuvwxyz'; // 26 chars

    /**
     * Credit wallet: add money (e.g., sell, refund)
     */
    public function giveAmount(
        int $userid,
        float $amount,
        string $reason,
        string $reftype,
        string $refid,
        string $currency = 'AED'
    ): bool {
        return $this->addTransaction($userid, $amount, 'credit', $reason, $reftype, $refid, $currency);
    }

    /**
     * Debit wallet: spend money (e.g., buy, fee)
     */
    public function takeAmount(
        int $userid,
        float $amount,
        string $reason,
        string $reftype,
        string $refid,
        string $currency = 'AED'
    ): bool {
        return $this->addTransaction($userid, $amount, 'debit', $reason, $reftype, $refid, $currency);
    }

    /**
     * Core: Add signed, tamper-evident transaction with enhanced error handling
     */
    private function addTransaction(
        int $userid,
        float $amount,
        string $type,
        string $reason,
        string $reftype,
        string $refid,
        string $currency = 'AED',
        int $recursionDepth = 0
    ): bool {

        if ($recursionDepth > 3) {
            throw new \Exception("Maximum recursion depth exceeded in wallet transactions");
        }

        // Validate inputs first
        $this->validateTransactionInputs($userid, $amount, $type, $reason, $reftype, $refid, $currency);
        
        // Retry logic for deadlocks
        $maxRetries = 3;
        $attempt = 0;
        
        // Initialize variables that need to be used outside the try block
        $transactionId = null;
        $nextCounter = null;
        $today = date('ymd');
        $userProperties = null;
        
        while ($attempt < $maxRetries) {
            $this->db->begin();
            
            try {
                // Lock active wallet with timeout
                $wallet = Wallets::findFirst([
                    'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2',
                    'bind' => [$userid, $currency, Wallets::STATUS_ACTIVE]
                ]);

                // Create wallet if doesn't exist
                if (!$wallet) {
                    $wallet = $this->createInitialWallet($userid, $currency);
                    // Re-lock the newly created wallet
                    $wallet = Wallets::findFirst([
                        'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2',
                        'bind' => [$userid, $currency, Wallets::STATUS_ACTIVE]
                    ]);
                    
                    if (!$wallet) {
                        throw new \Exception("Failed to lock newly created wallet");
                    }
                }

                $nowtime = date('Y-m-d H:i:s');
                $amountThousandths = DBMoneyFormat::toDB($amount, $currency);
                $obThousandths = $wallet->balance;
                
                // Calculate new balance
                $nbThousandths = $type === 'credit'
                    ? $obThousandths + $amountThousandths
                    : $obThousandths - $amountThousandths;

                // Check for insufficient funds
                if ($nbThousandths < 0) {
                    throw new \Exception("Insufficient balance. Required: " . 
                        DBMoneyFormat::fromDB($amountThousandths, $currency, true) . 
                        ", Available: " . DBMoneyFormat::fromDB($obThousandths, $currency, true)
                    );
                }

                // Check for reasonable balance limits
                $maxBalance = 9223372036854775000; // Slightly less than BIGINT max
                if ($nbThousandths > $maxBalance) {
                    throw new \Exception("Transaction would exceed maximum balance limit");
                }

                // Decode and validate detailsjson
                $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    error_log("Invalid JSON in wallet {$wallet->ai}: " . json_last_error_msg());
                    $details = []; // Reset corrupted JSON
                }

                // Initialize flow if missing
                if (!isset($details['flow']) || !is_array($details['flow'])) {
                    $details['flow'] = [];
                }

                // Get UserProperties instance
                if ($userProperties === null) {
                    $userProperties = \Models\UserProperties::getOrCreate($userid);
                }

                // Generate unique transaction ID (but don't update counter yet)
                $transactionId = $this->generateNextTransactionId($details['flow'], $userid, $currency, $today, $userProperties, false);
                
                // Extract the counter value from the transaction ID
                if (preg_match('/-(\d{4})$/', $transactionId, $matches)) {
                    $nextCounter = (int)$matches[1];
                } else {
                    throw new \Exception("Failed to extract counter from transaction ID: $transactionId");
                }

                // Ensure transaction ID is unique
                if (isset($details['flow'][$transactionId])) {
                    throw new \Exception("Transaction ID collision detected: $transactionId");
                }

                // Sign the transaction for tamper evidence
                $signature = $this->sign($transactionId, $amountThousandths, $nbThousandths, $nowtime, $userid, $wallet->ai);

                // Create transaction record
                $transactionRecord = [
                    'rsn' => trim(substr($reason, 0, 255)),
                    'ob'  => $obThousandths,
                    'amt' => $amountThousandths,
                    'nb'  => $nbThousandths,
                    'tm'  => $nowtime,
                    'tpy' => $type,
                    'reftype' => trim(substr($reftype, 0, 50)),
                    'refid' => trim(substr($refid, 0, 100)),
                    'tkn' => $signature
                ];

                // Add to flow
                $details['flow'][$transactionId] = $transactionRecord;

                $details['aggr_tx'] = (string)$this->getTotalLifetimeTxCount($userid) + 1;
                $details['aggr_tx_' . $currency] = (string)$this->getTotalLifetimeCurrencyTxCount($userid, $currency) + 1;

                // Check JSON size before updating
                $newJson = json_encode($details); // echo strlen($newJson) . ' >> ' . $amount . ' >> ';
                if (strlen($newJson) > 1677) { // MySQL MEDIUMTEXT limit 16777215
                    
                    // We refresh resut to avoid saving any unwanted
                    $wallet->refresh();

                    // Force rollover
                    $wallet->status = Wallets::STATUS_FULL;
                    $wallet->filledat = $nowtime;
                    
                    if (!$this->createNewWalletSegment($userid, $wallet->balance, $currency)) {
                        throw new \Exception("Failed to create new wallet segment due to JSON size limit");
                    }
                    
                    // Save current wallet as FULL
                    if (!$wallet->save()) {
                        throw new \Exception("Failed to mark wallet as full");
                    }
                    
                    error_log("Wallet segment rolled over due to JSON size limit for user $userid ($currency)");
                    
                    // Now add the transaction to the new wallet segment
                    $this->db->commit();
                    return $this->addTransaction($userid, $amount, $type, $reason, $reftype, $refid, $currency, $recursionDepth + 1);
                }

                // Update wallet record
                $wallet->balance = $nbThousandths;
                $wallet->txcount += 1;
                $wallet->detailsjson = $newJson;
                $wallet->updatedat = $nowtime;

                // Log warnings for approaching limits
                $this->logNearFullWarning($wallet->txcount);

                // Handle wallet rollover if at capacity
                if ($wallet->txcount >= $this->getMaxTransactions()) {
                    $wallet->status = Wallets::STATUS_FULL;
                    $wallet->filledat = $nowtime;
                    
                    // Create new segment
                    if (!$this->createNewWalletSegment($userid, $nbThousandths, $currency)) {
                        throw new \Exception("Failed to create new wallet segment");
                    }
                    
                    error_log("Wallet segment rolled over for user $userid ($currency). New balance: " . 
                        DBMoneyFormat::fromDB($nbThousandths, $currency, true));
                }

                // Save wallet with validation
                if (!$wallet->save()) {
                    $errors = $wallet->getMessages();
                    $errorMsg = "Wallet save failed: " . implode(', ', array_map(
                        fn($msg) => $msg->getMessage(), 
                        is_array($errors) ? $errors : [$errors]
                    ));
                    throw new \Exception($errorMsg);
                }

                // Extract the counter value from the transaction ID
                if (preg_match('/-(\d{4})$/', $transactionId, $matches)) {
                    $nextCounter = (int)$matches[1];
                } else {
                    throw new \Exception("Failed to extract counter from transaction ID: $transactionId");
                }

                // NOW update the wallet counter - only once after successful transaction
                if (!$userProperties->updateWalletCounter($currency, $today, $nextCounter)) {
                    throw new \Exception("Failed to update wallet counter");
                }

                // Optional: Log successful transaction for audit
                $this->logTransaction($userid, $transactionId, $type, $amount, $currency, $reftype, $refid);

                $this->db->commit();
                return true;

            } catch (\PDOException $e) {
                $this->db->rollback();
                
                // Handle deadlock and timeout
                if (($e->getCode() == 1213 || $e->getCode() == 1205) && $attempt < $maxRetries - 1) {
                    $attempt++;
                    usleep(rand(10000, 50000)); // 10-50ms
                    continue;
                }
                
                error_log("Database error in wallet transaction: " . $e->getMessage());
                throw new \Exception("Database transaction failed: " . $e->getMessage());
                
            } catch (\Exception $e) {
                $this->db->rollback();
                error_log("Wallet transaction failed for user $userid: " . $e->getMessage());
                throw $e;
            }
        }
        
        throw new \Exception("Transaction failed after $maxRetries attempts due to database conflicts");
    }

    /**
     * Validate transaction inputs
     */
    private function validateTransactionInputs(
        int $userid, 
        float $amount, 
        string $type,
        string $reason, 
        string $reftype, 
        string $refid,  
        string $currency
    ): void {
        if ($userid <= 0) {
            throw new \InvalidArgumentException("Invalid user ID: $userid");
        }
        
        if ($amount <= 0 || !is_finite($amount)) {
            throw new \InvalidArgumentException("Amount must be a positive finite number: $amount");
        }
        
        if (!in_array($type, ['credit', 'debit'], true)) {
            throw new \InvalidArgumentException("Invalid transaction type: $type");
        }
        
        if (!isset(DBMoneyFormat::getConfig()[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }
        
        if (empty(trim($reason))) {
            throw new \InvalidArgumentException("Transaction reason cannot be empty");
        }
        
        if (empty(trim($reftype))) {
            throw new \InvalidArgumentException("Reference type cannot be empty");
        }
        
        if (empty(trim($refid))) {
            throw new \InvalidArgumentException("Reference ID cannot be empty");
        }
        
        $maxAmount = 1000000;
        if ($amount > $maxAmount) {
            throw new \InvalidArgumentException("Amount exceeds maximum limit: " . 
                number_format($maxAmount) . " " . $currency);
        }
        
        if (strlen($reason) > 255) {
            throw new \InvalidArgumentException("Transaction reason too long (max 255 characters)");
        }
        
        if (strlen($reftype) > 50) {
            throw new \InvalidArgumentException("Reference type too long (max 50 characters)");
        }
        
        if (strlen($refid) > 100) {
            throw new \InvalidArgumentException("Reference ID too long (max 100 characters)");
        }
    }

    /**
     * Create initial wallet for new user/currency combination
     */
    private function createInitialWallet(int $userid, string $currency): Wallets
    {
        $wallet = new Wallets();
        $wallet->userid = $userid;
        $wallet->balance = 0;
        $wallet->currency = $currency;
        $wallet->detailsjson = json_encode(['aggr_tx' => '0', 'aggr_tx_' . $currency => '0', 'flow' => []]);
        $wallet->txcount = 0;
        $wallet->status = Wallets::STATUS_ACTIVE;
        $wallet->createdat = date('Y-m-d H:i:s');
        $wallet->updatedat = date('Y-m-d H:i:s');
        
        if (!$wallet->save()) {
            $errors = $wallet->getMessages();
            $errorMsg = "Failed to create wallet: " . implode(', ', array_map(
                fn($msg) => $msg->getMessage(), 
                is_array($errors) ? $errors : [$errors]
            ));
            throw new \Exception($errorMsg);
        }
        
        error_log("Created new wallet for user $userid ($currency)");
        return $wallet;
    }

    // /**
    //  * Sign: id + amt + nb + tm (tamper-evident)
    //  */
    // private function sign(string $id, int $amt, int $nb, string $tm): string
    // {
    //     $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';
    //     $data = $id . '|' .
    //             str_pad((string)$amt, 12, '0', STR_PAD_LEFT) . '|' .
    //             str_pad((string)$nb,  12, '0', STR_PAD_LEFT) . '|' .
    //             $tm;
    //     return hash_hmac('sha256', $data, $secret);
    // }

    /**
     * Sign transaction with additional context to prevent replay attacks
     */
    private function sign(string $id, int $amt, int $nb, string $tm, int $userid = null, int $walletId = null): string
    {
        $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';
        $data = $id . '|' .
                str_pad((string)$amt, 12, '0', STR_PAD_LEFT) . '|' .
                str_pad((string)$nb,  12, '0', STR_PAD_LEFT) . '|' .
                $tm;
        
        // Add context if provided
        if ($userid !== null) {
            $data .= '|' . $userid;
        }
        if ($walletId !== null) {
            $data .= '|' . $walletId;
        }
        
        return hash_hmac('sha256', $data, $secret);
    }

    /**
     * Generate next transaction ID
     */
    private function generateNextTransactionId(array $flow, int $userid, string $currency): string
    {
        $today = date('ymd');
        $randomChars = $this->generateRandomChars(3);
        $nextCounter = $this->getNextCounter($userid, $currency, $today, $flow);
        return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    }

    /**
     * Get next counter
     */
    private function getNextCounter(int $userid, string $currency, string $today, array $currentFlow): int
    {
        try {
            $userProperties = \Models\UserProperties::getOrCreate($userid);
            $maxCounter = $userProperties->getWalletCounter($currency, $today);
            
            if ($maxCounter === 0 && !empty($currentFlow)) {
                $maxCounter = $this->getMaxCounterFromFlow($currentFlow, $today);
                if ($maxCounter > 0) {
                    $userProperties->updateWalletCounter($currency, $today, $maxCounter);
                }
            }
            
            if ($maxCounter === 0) {
                $nextCounter = 1001;
            } else {
                $nextCounter = $maxCounter + 1;
                if ($nextCounter > 9999) {
                    $nextCounter = 1001;
                }
            }
            
            // $userProperties->updateWalletCounter($currency, $today, $nextCounter);
            return $nextCounter;
            
        } catch (\Exception $e) {
            error_log("Counter cache failed, using fallback: " . $e->getMessage());
            $maxCounter = $this->getMaxCounterFromFlow($currentFlow, $today);
            return $maxCounter === 0 ? 1001 : $maxCounter + 1;
        }
    }

    /**
     * Extract max counter from flow
     */
    private function getMaxCounterFromFlow(array $flow, string $today): int
    {
        $maxCounter = 0;
        foreach ($flow as $key => $transaction) {
            if (preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $key, $matches)) {
                $datePart = $matches[1];
                $counter = (int)$matches[3];
                if ($datePart === $today && $counter > $maxCounter) {
                    $maxCounter = $counter;
                }
            }
        }
        return $maxCounter;
    }

    /**
     * Get max transactions per segment
     */
    private function getMaxTransactions(): int
    {
        static $limit = null;
        if ($limit === null) {
            $config = include __DIR__ . '/../config/wallet.php';
            $limit = (int)($config['max_transactions_per_segment'] ?? 5000);
            if ($limit < 100 || $limit > 10000) {
                error_log("Invalid wallet segment limit: {$limit}. Using default 5000");
                $limit = 5000;
            }
        }
        return $limit;
    }

    /**
     * Create new wallet segment when full
     */
    private function createNewWalletSegment(int $userid, int $balance, string $currency): bool
    {
        $newWallet = new Wallets();
        $newWallet->userid = $userid;
        $newWallet->balance = $balance;
        $newWallet->currency = $currency;
        // $newWallet->detailsjson = json_encode(['aggr_tx' => (string)$this->getTotalLifetimeTxCount($userid)]);
        $newWallet->detailsjson = json_encode(['aggr_tx' => (string)$this->getTotalLifetimeTxCount($userid),
                                               'aggr_tx_' . $currency => (string)$this->getTotalLifetimeCurrencyTxCount($userid, $currency)
                                              ]);
        $newWallet->txcount = 0;
        $newWallet->status = Wallets::STATUS_ACTIVE;
        $newWallet->createdat = date('Y-m-d H:i:s');
        $newWallet->updatedat = date('Y-m-d H:i:s');
        return $newWallet->save();
    }

    /**
     * Rebuild total lifetime tx count
     */
    private function getTotalLifetimeTxCount(int $userid): int
    {
        $wallets = Wallets::getAllSegments($userid);
        $total = 0;
        foreach ($wallets as $w) {
            $total += $w->txcount;
        }
        return $total;
    }

    /**
     * Rebuild total lifetime tx count
     */
    private function getTotalLifetimeCurrencyTxCount(int $userid, string $currency): int
    {
        // $wallets = Wallets::getAllSegments($userid);
        $wallets = Wallets::getAllCurrencySegments($userid, $currency);

        $total = 0;
        foreach ($wallets as $w) {
            $total += $w->txcount;
        }
        return $total;
    }

    // /**
    //  * Get total lifetime tx count for specific currency (optimized)
    //  */
    // private function getTotalLifetimeTxCount(int $userid, string $currency): int
    // {
    //     $wallets = Wallets::getAllCurrencySegments($userid, $currency);
        
    //     $total = 0;
    //     foreach ($wallets as $wallet) {
    //         $total += $wallet->txcount;
    //     }
        
    //     return $total;
    // }

    /**
     * Get currency-specific transaction count (optimized)
     */
    private function getCurrencyTxCount(int $userid, string $currency): int
    {
        return $this->getTotalLifetimeTxCount($userid, $currency);
    }

    /**
     * Update aggr_tx for specific currency only (optimized)
     */
    private function updateCurrencyAggrTx(int $userid, string $currency, int $newTotal): void
    {
        $wallets = Wallets::getAllCurrencySegments($userid, $currency);
        
        foreach ($wallets as $wallet) {
            $details = json_decode($wallet->detailsjson ?? '{}', true);
            $details['aggr_tx_' . $currency] = (string)$newTotal;
            
            // Only update if changed to avoid unnecessary saves
            if ($wallet->detailsjson !== json_encode($details)) {
                $wallet->detailsjson = json_encode($details);
                $wallet->save();
            }
        }
    }

    /**
     * Get recent flows (transactions)
     */
    public function getRecentFlows(int $userid, int $limit = 20, int $offset = 0): array
    {
        $wallets = Wallets::getAllSegments($userid);
        $allFlows = [];

        foreach ($wallets as $wallet) {
            $details = json_decode($wallet->detailsjson ?? '{}', true);
            if (!isset($details['flow']) || !is_array($details['flow'])) continue;

            foreach ($details['flow'] as $id => $tx) {
                $allFlows[] = [
                    'id' => $id,
                    'rsn' => $tx['rsn'],
                    'amount' => DBMoneyFormat::fromDB($tx['amt'], $wallet->currency),
                    'balance_after' => DBMoneyFormat::fromDB($tx['nb'], $wallet->currency),
                    'type' => $tx['tpy'],
                    'reftype' => $tx['reftype'],
                    'refid' => $tx['refid'],
                    'time' => $tx['tm']
                ];
            }
        }

        usort($allFlows, function($a, $b) {
            return strcmp($b['time'], $a['time']);
        });

        $total = count($allFlows);
        $items = array_slice($allFlows, $offset, $limit);
        $nextOffset = ($offset + $limit) < $total ? $offset + $limit : null;

        return [
            'items' => $items,
            'total' => $total,
            'next_offset' => $nextOffset
        ];
    }

    /**
     * Verify integrity across all segments
     */
    public function verifyIntegrityAcrossSegments(int $userid): bool
    {
        $wallets = Wallets::getAllSegments($userid);
        if (empty($wallets)) return true;

        $runningBalance = 0;
        $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';

        foreach ($wallets as $wallet) {
            $details = json_decode($wallet->detailsjson ?? '{}', true);
            if (!isset($details['flow']) || !is_array($details['flow'])) continue;

            ksort($details['flow']);

            foreach ($details['flow'] as $id => $tx) {
                if ($tx['ob'] !== $runningBalance) {
                    error_log("Cross-segment balance gap: expected {$runningBalance}, got {$tx['ob']}");
                    return false;
                }

                $expectedNb = $tx['tpy'] === 'credit'
                    ? $tx['ob'] + $tx['amt']
                    : $tx['ob'] - $tx['amt'];

                if ($tx['nb'] !== $expectedNb) {
                    error_log("NB mismatch: computed {$expectedNb}, stored {$tx['nb']}");
                    return false;
                }

                $data = $id . '|' .
                        str_pad((string)$tx['amt'], 12, '0', STR_PAD_LEFT) . '|' .
                        str_pad((string)$tx['nb'],  12, '0', STR_PAD_LEFT) . '|' .
                        $tx['tm'];
                $expectedTkn = hash_hmac('sha256', $data, $secret);

                if ($tx['tkn'] !== $expectedTkn) {
                    error_log("Tamper detected (tkn): {$id}");
                    return false;
                }

                $runningBalance = $tx['nb'];
            }
        }

        $lastWallet = end($wallets);
        return $runningBalance === $lastWallet->balance;
    }

    /**
     * Calculate balance from Traxns for specific currency
     */
    private function calculateBalanceFromTraxns(int $walletId, string $currency): int
    {
        $di = \Phalcon\Di::getDefault();
        $db = $this->db;
        
        $sql = "
            SELECT COALESCE(SUM(
                CASE 
                    WHEN desttype = " . Traxns::TYPE_WALLET . " AND destid = :wallet 
                        AND currency = :currency AND status = " . Traxns::STATUS_COMPLETED . " THEN amount
                    WHEN sourcetype = " . Traxns::TYPE_WALLET . " AND sourceid = :wallet 
                        AND currency = :currency AND status = " . Traxns::STATUS_COMPLETED . " THEN -amount
                    ELSE 0
                END
            ), 0) as balance
            FROM traxns 
            WHERE (sourcetype = " . Traxns::TYPE_WALLET . " AND sourceid = :wallet AND currency = :currency)
            OR (desttype = " . Traxns::TYPE_WALLET . " AND destid = :wallet AND currency = :currency)
        ";
        
        $result = $db->query($sql, ['wallet' => $walletId, 'currency' => $currency]);
        return (int)$result->fetch()['balance'];
    }

    /**
     * Verify Traxns balances match wallet balances for specific currency
     */
    private function verifyTraxnsBalanceMatch(int $userid, string $currency): bool
    {
        $wallets = Wallets::getAllCurrencySegments($userid, $currency);
        
        foreach ($wallets as $wallet) {
            $traxnsBalance = $this->calculateBalanceFromTraxns($wallet->ai, $wallet->currency);
            if ($wallet->balance !== $traxnsBalance) {
                error_log("Balance mismatch for wallet {$wallet->ai} ({$currency}): wallet={$wallet->balance}, traxns={$traxnsBalance}");
                return false;
            }
        }
        
        return true;
    }

    /**
     * Verify integrity for specific currency
     */
    public function verifyCurrencyIntegrity(int $userid, string $currency): array
    {
        $results = [
            'wallet_integrity' => $this->verifyWalletCurrencyIntegrity($userid, $currency),
            'traxns_balance_match' => $this->verifyTraxnsBalanceMatch($userid, $currency),
            'cross_reference_integrity' => $this->verifyCrossReferenceIntegrity($userid, $currency)
        ];

        $results['overall_status'] = array_reduce($results, fn($carry, $item) => $carry && $item, true);
        
        return $results;
    }

    private function verifyWalletCurrencyIntegrity(int $userid, string $currency): bool
    {
        $wallets = Wallets::getAllCurrencySegments($userid, $currency);
        foreach ($wallets as $wallet) {
            if (!$wallet->verifyIntegrity()) return false;
        }
        return true;
    }

    private function verifyCrossReferenceIntegrity(int $userid, string $currency): bool
    {
        $wallets = Wallets::getAllCurrencySegments($userid, $currency);
        foreach ($wallets as $wallet) {
            $details = json_decode($wallet->detailsjson ?? '{}', true);
            if (!isset($details['flow']) || !is_array($details['flow'])) continue;

            foreach ($details['flow'] as $flowTx) {
                if (empty($flowTx['trxnid'])) continue;

                $trxn = Traxns::findFirst([
                    'conditions' => 'trxnid = ?0 AND userid = ?1 AND currency = ?2',
                    'bind' => [$flowTx['trxnid'], $userid, $currency]
                ]);

                if (!$trxn) {
                    error_log("Flow references non-existent trxnid: {$flowTx['trxnid']}");
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Get user's current balance across all currencies
     */
    public function getUserBalances(int $userid): array
    {
        $wallets = Wallets::find([
            'conditions' => 'userid = ?0 AND status = ?1',
            'bind' => [$userid, Wallets::STATUS_ACTIVE]
        ]);
        
        $balances = [];
        foreach ($wallets as $wallet) {
            $balances[$wallet->currency] = [
                'raw' => $wallet->balance,
                'formatted' => DBMoneyFormat::fromDB($wallet->balance, $wallet->currency, true),
                'numeric' => (float)DBMoneyFormat::fromDB($wallet->balance, $wallet->currency, false)
            ];
        }
        
        return $balances;
    }

    /**
     * Check if user has sufficient balance
     */
    public function hasSufficientBalance(int $userid, float $amount, string $currency = 'AED'): bool
    {
        $wallet = Wallets::getActiveWallet($userid, $currency);
        if (!$wallet) return false;
        
        $amountThousandths = DBMoneyFormat::toDB($amount, $currency);
        return $wallet->balance >= $amountThousandths;
    }

    /**
     * Generate secure random lowercase characters
     */
    private function generateRandomChars(int $length): string
    {
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $this->chars[random_int(0, 25)];
        }
        return $result;
    }

    /**
     * Log warning at 90% capacity
     */
    private function logNearFullWarning(int $txcount): void
    {
        $limit = $this->getMaxTransactions();
        $threshold = (int)($limit * 0.9);

        if ($txcount === $threshold) {
            error_log("WALLET WARNING: User wallet approaching full. Transactions: {$txcount}/{$limit}");
        }
    }

    /**
     * Log transaction for audit trail
     */
    private function logTransaction(
        int $userid, 
        string $transactionId, 
        string $type, 
        float $amount, 
        string $currency, 
        string $reftype, 
        string $refid
    ): void {
        $logEntry = sprintf(
            "WALLET_TX: User=%d, ID=%s, Type=%s, Amount=%s, Currency=%s, RefType=%s, RefID=%s",
            $userid,
            $transactionId,
            $type,
            number_format($amount, 2),
            $currency,
            $reftype,
            $refid
        );
        
        error_log($logEntry);
    }
}