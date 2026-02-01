<?php

namespace Services;

use Models\Wallets;
use Models\Traxns;
use Models\DBMoneyFormat;

class WalletService
{
    private $chars = 'abcdefghijklmnopqrstuvwxyz';

    /**
     * Credit wallet: add money (e.g., sell, refund)
     */
    public function giveAmount(
        int $userfk,
        float $amount,
        string $reason,
        string $reftype,
        string $refid,
        string $currency = 'AED'
    ): bool {
        return $this->addTransaction($userfk, $amount, 'credit', $reason, $reftype, $refid, $currency);
    }

    /**
     * Debit wallet: spend money (e.g., buy, fee)
     */
    public function takeAmount(
        int $userfk,
        float $amount,
        string $reason,
        string $reftype,
        string $refid,
        string $currency = 'AED'
    ): bool {
        return $this->addTransaction($userfk, $amount, 'debit', $reason, $reftype, $refid, $currency);
    }

    /**
     * Core: Add transaction to both Traxns and Wallets system
     */
    private function addTransaction(
        int $userfk,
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

        $this->validateTransactionInputs($userfk, $amount, $type, $reason, $reftype, $refid, $currency);
        
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        
        $maxRetries = 3;
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            $db->begin();
            
            try {
                // 1. Lock active wallet
                $wallet = Wallets::findFirst([
                    'conditions' => 'userfk = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
                    'bind' => [$userfk, $currency, Wallets::STATUS_ACTIVE]
                ]);

                if (!$wallet) {
                    $wallet = $this->createInitialWallet($userfk, $currency);
                    $wallet = Wallets::findFirst([
                        'conditions' => 'userfk = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
                        'bind' => [$userfk, $currency, Wallets::STATUS_ACTIVE]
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

                // Check balance limits
                $maxBalance = 9223372036854775000;
                if ($nbThousandths > $maxBalance) {
                    throw new \Exception("Transaction would exceed maximum balance limit");
                }

                // 2. Create Traxns record first (source of truth)
                $trxn = $this->createTraxnsRecord(
                    $wallet, $type, $amountThousandths, $currency, $reason, $reftype, $refid, $nowtime
                );

                // 3. Update wallet balance
                $wallet->balance = $nbThousandths;
                $wallet->txcount += 1;
                $wallet->updatedat = $nowtime;

                // 4. Sync to wallet flow (for tamper-evident backup)
                $this->syncToWalletFlow($wallet, $trxn, $obThousandths, $nbThousandths, $type, $recursionDepth);

                // 5. Handle rollover scenarios
                $this->handleWalletRollover($wallet, $userfk, $nbThousandths, $currency, $nowtime);

                // 6. Save wallet
                if (!$wallet->save()) {
                    $errors = $wallet->getMessages();
                    $errorMsg = "Wallet save failed: " . implode(', ', array_map(
                        fn($msg) => $msg->getMessage(), 
                        is_array($errors) ? $errors : [$errors]
                    ));
                    throw new \Exception($errorMsg);
                }

                // 7. Log successful transaction
                $this->logTransaction($userfk, $trxn->trxnid, $type, $amount, $currency, $reftype, $refid);

                $db->commit();
                return true;

            } catch (\PDOException $e) {
                $db->rollback();
                
                if (($e->getCode() == 1213 || $e->getCode() == 1205) && $attempt < $maxRetries - 1) {
                    $attempt++;
                    usleep(rand(10000, 50000));
                    continue;
                }
                
                error_log("Database error in wallet transaction: " . $e->getMessage());
                throw new \Exception("Database transaction failed: " . $e->getMessage());
                
            } catch (\Exception $e) {
                $db->rollback();
                error_log("Wallet transaction failed for user $userfk: " . $e->getMessage());
                throw $e;
            }
        }
        
        throw new \Exception("Transaction failed after $maxRetries attempts due to database conflicts");
    }

    private function createTraxnsRecord(
        Wallets $wallet, 
        string $type, 
        int $amountThousandths, 
        string $currency, 
        string $reason, 
        string $reftype, 
        string $refid, 
        string $nowtime
    ): Traxns {
        $trxn = new Traxns();
        
        // Generate numeric ID (BIGINT)
        $trxn->trxnid = Traxns::generateNumericId();
        
        // Set user ID
        $trxn->userid = $wallet->userfk;
        
        // Set source/destination
        if ($type === 'credit') {
            $trxn->sourcetype = $this->getSourceTypeForCredit($reftype);
            $trxn->sourceid = $this->getSourceIdForCredit($reftype, $refid);
            $trxn->desttype = Traxns::TYPE_WALLET;
            $trxn->destid = $wallet->ai;
        } else {
            $trxn->sourcetype = Traxns::TYPE_WALLET;
            $trxn->sourceid = $wallet->ai;
            $trxn->desttype = $this->getDestTypeForDebit($reftype);
            $trxn->destid = $this->getDestIdForDebit($reftype, $refid);
        }
        
        $trxn->amount = $amountThousandths;
        $trxn->currency = $currency;
        $trxn->status = Traxns::STATUS_COMPLETED;
        $trxn->reference = $refid;
        $trxn->notes = $reason;
        $trxn->createdat = $nowtime;
        $trxn->updatedat = $nowtime;

        if (!$trxn->save()) {
            throw new \Exception("Failed to create transaction record");
        }

        return $trxn;
    }

    /**
     * Get display ID for logging/API responses
     */
    private function getDisplayId(Traxns $trxn): string
    {
        return Traxns::formatForDisplay($trxn->trxnid);
    }

    // /**
    //  * Create Traxns record (source of truth)
    //  */
    // private function createTraxnsRecord(
    //     Wallets $wallet, 
    //     string $type, 
    //     int $amountThousandths, 
    //     string $currency, 
    //     string $reason, 
    //     string $reftype, 
    //     string $refid, 
    //     string $nowtime
    // ): Traxns {
    //     $trxn = new Traxns();
    //     $trxn->trxnid = $this->generatePublicId();
        
    //     // Set source and destination based on transaction type
    //     if ($type === 'credit') {
    //         // Money coming into wallet (from system/external)
    //         $trxn->sourcetype = $this->getSourceTypeForCredit($reftype);
    //         $trxn->sourceid = $this->getSourceIdForCredit($reftype, $refid);
    //         $trxn->desttype = Traxns::TYPE_WALLET;
    //         $trxn->destid = $wallet->ai;
    //     } else {
    //         // Money leaving wallet (to system/external)
    //         $trxn->sourcetype = Traxns::TYPE_WALLET;
    //         $trxn->sourceid = $wallet->ai;
    //         $trxn->desttype = $this->getDestTypeForDebit($reftype);
    //         $trxn->destid = $this->getDestIdForDebit($reftype, $refid);
    //     }
        
    //     $trxn->amount = $amountThousandths;
    //     $trxn->currency = $currency;
    //     $trxn->status = Traxns::STATUS_COMPLETED;
    //     $trxn->reference = $refid;
    //     $trxn->notes = $reason;
    //     $trxn->createdat = $nowtime;
    //     $trxn->updatedat = $nowtime;

    //     if (!$trxn->save()) {
    //         throw new \Exception("Failed to create transaction record: " . implode(', ', $trxn->getMessages()));
    //     }

    //     return $trxn;
    // }

    /**
     * Sync transaction to wallet flow (tamper-evident backup)
     */
    private function syncToWalletFlow(
        Wallets $wallet, 
        Traxns $trxn, 
        int $oldBalance, 
        int $newBalance, 
        string $type,
        int $recursionDepth
    ): void {
        $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Invalid JSON in wallet {$wallet->ai}: " . json_last_error_msg());
            $details = [];
        }

        if (!isset($details['flow']) || !is_array($details['flow'])) {
            $details['flow'] = [];
        }

        // Generate wallet flow transaction ID
        $flowTransactionId = $this->generateNextTransactionId($details['flow'], $wallet->userfk, $wallet->currency);

        // Sign the transaction for tamper evidence
        $signature = $this->sign($flowTransactionId, $trxn->amount, $newBalance, $trxn->createdat);

        // Add to flow with cross-reference to Traxns
        $details['flow'][$flowTransactionId] = [
            'trxnid' => $trxn->trxnid, // Cross-reference to Traxns table
            'rsn' => $trxn->notes,
            'ob'  => $oldBalance,
            'amt' => $trxn->amount,
            'nb'  => $newBalance,
            'tm'  => $trxn->createdat,
            'tpy' => $type,
            'reftype' => substr($trxn->reference, 0, strpos($trxn->reference, '-') ?: 50),
            'refid' => $trxn->reference,
            'tkn' => $signature
        ];

        // Ensure aggr_tx exists
        if (!isset($details['aggr_tx']) || !is_numeric($details['aggr_tx'])) {
            $details['aggr_tx'] = (string)$this->getTotalLifetimeTxCount($wallet->userfk);
        }

        // Check JSON size and handle rollover
        $newJson = json_encode($details);
        if (strlen($newJson) > 16777215) {
            $this->handleJsonSizeRollover($wallet, $newBalance, $newJson, $recursionDepth);
            return;
        }

        $wallet->detailsjson = $newJson;
    }

    /**
     * Handle JSON size rollover
     */
    private function handleJsonSizeRollover(Wallets $wallet, int $balance, string $newJson, int $recursionDepth): void
    {
        if ($recursionDepth > 0) {
            // If we're already in recursion due to JSON size, force create new segment
            $wallet->status = Wallets::STATUS_FULL;
            $wallet->filledat = date('Y-m-d H:i:s');
            
            if (!$this->createNewWalletSegment($wallet->userfk, $balance, $wallet->currency)) {
                throw new \Exception("Failed to create new wallet segment due to JSON size limit");
            }
            
            error_log("Wallet segment rolled over due to JSON size limit for user {$wallet->userfk} ({$wallet->currency})");
        } else {
            // Store the new JSON anyway and let the next transaction handle rollover
            $wallet->detailsjson = $newJson;
        }
    }

    /**
     * Handle wallet capacity rollover
     */
    private function handleWalletRollover(Wallets $wallet, int $userfk, int $balance, string $currency, string $nowtime): void
    {
        $this->logNearFullWarning($wallet->txcount);

        if ($wallet->txcount >= $this->getMaxTransactions()) {
            $wallet->status = Wallets::STATUS_FULL;
            $wallet->filledat = $nowtime;
            
            if (!$this->createNewWalletSegment($userfk, $balance, $currency)) {
                throw new \Exception("Failed to create new wallet segment");
            }
            
            error_log("Wallet segment rolled over for user $userfk ($currency). New balance: " . 
                DBMoneyFormat::fromDB($balance, $currency, true));
        }
    }

    /**
     * Get unified transaction history from both systems
     */
    public function getTransactionHistory(int $userfk, int $limit = 20, int $offset = 0): array
    {
        // Primary source: Traxns table
        $traxnsSql = "
            SELECT t.trxnid, t.amount, t.currency, t.status, t.reference, t.notes, t.createdat,
                   CASE 
                       WHEN t.sourcetype = " . Traxns::TYPE_WALLET . " AND w.userfk = :userfk THEN 'debit'
                       WHEN t.desttype = " . Traxns::TYPE_WALLET . " AND w.userfk = :userfk THEN 'credit'
                   END as type
            FROM traxns t
            LEFT JOIN wallets w ON (w.ai = t.sourceid AND t.sourcetype = " . Traxns::TYPE_WALLET . ")
                                OR (w.ai = t.destid AND t.desttype = " . Traxns::TYPE_WALLET . ")
            WHERE w.userfk = :userfk 
            ORDER BY t.createdat DESC
            LIMIT :limit OFFSET :offset
        ";

        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        
        $result = $db->query($traxnsSql, [
            'userfk' => $userfk,
            'limit' => $limit,
            'offset' => $offset
        ]);

        $transactions = [];
        while ($row = $result->fetch()) {
            $transactions[] = [
                'id' => $row['trxnid'],
                'type' => $row['type'],
                'amount' => DBMoneyFormat::fromDB($row['amount'], $row['currency']),
                'formatted_amount' => DBMoneyFormat::fromDB($row['amount'], $row['currency'], true),
                'currency' => $row['currency'],
                'status' => $this->getStatusLabel($row['status']),
                'reference' => $row['reference'],
                'notes' => $row['notes'],
                'time' => $row['createdat'],
                'source' => 'traxns'
            ];
        }

        // Get total count
        $countSql = "
            SELECT COUNT(*) as total
            FROM traxns t
            LEFT JOIN wallets w ON (w.ai = t.sourceid AND t.sourcetype = " . Traxns::TYPE_WALLET . ")
                                OR (w.ai = t.destid AND t.desttype = " . Traxns::TYPE_WALLET . ")
            WHERE w.userfk = :userfk
        ";
        
        $countResult = $db->query($countSql, ['userfk' => $userfk]);
        $totalCount = $countResult->fetch()['total'];

        return [
            'items' => $transactions,
            'total' => (int)$totalCount,
            'next_offset' => ($offset + $limit) < $totalCount ? $offset + $limit : null
        ];
    }

    /**
     * Verify integrity across both systems
     */
    public function verifyIntegrityAcrossBothSystems(int $userfk): array
    {
        $results = [
            'wallet_integrity' => $this->verifyWalletIntegrity($userfk),
            'traxns_balance_match' => $this->verifyTraxnsBalanceMatch($userfk),
            'cross_reference_integrity' => $this->verifyCrossReferenceIntegrity($userfk)
        ];

        $results['overall_status'] = array_reduce($results, fn($carry, $item) => $carry && $item, true);
        
        return $results;
    }

    /**
     * Verify Traxns balances match wallet balances
     */
    private function verifyTraxnsBalanceMatch(int $userfk): bool
    {
        $wallets = Wallets::find([
            'conditions' => 'userfk = ?0 AND status = ?1',
            'bind' => [$userfk, Wallets::STATUS_ACTIVE]
        ]);

        foreach ($wallets as $wallet) {
            $traxnsBalance = $this->calculateBalanceFromTraxns($wallet->ai);
            if ($wallet->balance !== $traxnsBalance) {
                error_log("Balance mismatch for wallet {$wallet->ai}: wallet={$wallet->balance}, traxns={$traxnsBalance}");
                return false;
            }
        }

        return true;
    }

    /**
     * Calculate balance from Traxns records
     */
    private function calculateBalanceFromTraxns(int $walletId): int
    {
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        
        $sql = "
            SELECT COALESCE(SUM(
                CASE 
                    WHEN desttype = " . Traxns::TYPE_WALLET . " AND destid = :wallet AND status = " . Traxns::STATUS_COMPLETED . " THEN amount
                    WHEN sourcetype = " . Traxns::TYPE_WALLET . " AND sourceid = :wallet AND status = " . Traxns::STATUS_COMPLETED . " THEN -amount
                    ELSE 0
                END
            ), 0) as balance
            FROM traxns 
            WHERE (sourcetype = " . Traxns::TYPE_WALLET . " AND sourceid = :wallet)
               OR (desttype = " . Traxns::TYPE_WALLET . " AND destid = :wallet)
        ";
        
        $result = $db->query($sql, ['wallet' => $walletId]);
        return (int)$result->fetch()['balance'];
    }

    // Helper methods for source/dest type determination
    private function getSourceTypeForCredit(string $reftype): string
    {
        return match(strtoupper($reftype)) {
            'DEPOSIT', 'BANK' => Traxns::TYPE_BANK,
            'CARD' => Traxns::TYPE_CARD,
            default => Traxns::TYPE_SYSTEM
        };
    }

    private function getDestTypeForDebit(string $reftype): string
    {
        return match(strtoupper($reftype)) {
            'WITHDRAWAL', 'BANK' => Traxns::TYPE_BANK,
            'CARD' => Traxns::TYPE_CARD,
            default => Traxns::TYPE_SYSTEM
        };
    }

    private function getSourceIdForCredit(string $reftype, string $refid): int
    {
        // Implement logic to extract actual source ID from reference
        // This would depend on your specific reference format
        return 0; // Default to system
    }

    private function getDestIdForDebit(string $reftype, string $refid): int
    {
        // Implement logic to extract actual destination ID from reference
        return 0; // Default to system
    }

    private function getStatusLabel(string $status): string
    {
        return match($status) {
            Traxns::STATUS_PENDING => 'Pending',
            Traxns::STATUS_COMPLETED => 'Completed',
            Traxns::STATUS_FAILED => 'Failed',
            Traxns::STATUS_REVERSED => 'Reversed',
            default => 'Unknown'
        };
    }

    /**
     * Validate transaction inputs
     */
    private function validateTransactionInputs(
        int $userfk, 
        float $amount, 
        string $type,
        string $reason, 
        string $reftype, 
        string $refid,  
        string $currency
    ): void {
        if ($userfk <= 0) {
            throw new \InvalidArgumentException("Invalid user ID: $userfk");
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
    private function createInitialWallet(int $userfk, string $currency): Wallets
    {
        $wallet = new Wallets();
        $wallet->userfk = $userfk;
        $wallet->balance = 0;
        $wallet->currency = $currency;
        $wallet->detailsjson = json_encode(['aggr_tx' => '0', 'flow' => []]);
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
        
        error_log("Created new wallet for user $userfk ($currency)");
        return $wallet;
    }

    // Include all the existing helper methods from your original WalletService
    // (generatePublicId, validateTransactionInputs, createInitialWallet, etc.)
}