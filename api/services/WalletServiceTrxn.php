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
     * Core: Add transaction to both Traxns and Wallets system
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

        $this->validateTransactionInputs($userid, $amount, $type, $reason, $reftype, $refid, $currency);
        
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        
        $maxRetries = 3;
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            $db->begin();
            
            try {
                // 1. Lock active wallet
                $wallet = Wallets::findFirst([
                    'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
                    'bind' => [$userid, $currency, Wallets::STATUS_ACTIVE]
                ]);

                if (!$wallet) {
                    $wallet = $this->createInitialWallet($userid, $currency);
                    $wallet = Wallets::findFirst([
                        'conditions' => 'userid = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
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
                $this->handleWalletRollover($wallet, $userid, $nbThousandths, $currency, $nowtime);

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
                $this->logTransaction($userid, $trxn->trxnid, $type, $amount, $currency, $reftype, $refid);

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
                error_log("Wallet transaction failed for user $userid: " . $e->getMessage());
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
        $trxn->userid = $wallet->userid;
        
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

        $flowTransactionId = $this->generateNextTransactionId($details['flow'], $wallet->userid, $wallet->currency);
        $signature = $this->sign($flowTransactionId, $trxn->amount, $newBalance, $trxn->createdat);

        $details['flow'][$flowTransactionId] = [
            'trxnid' => $trxn->trxnid,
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

        if (!isset($details['aggr_tx']) || !is_numeric($details['aggr_tx'])) {
            $details['aggr_tx'] = (string)$this->getTotalLifetimeTxCount($wallet->userid);
        }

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
            $wallet->status = Wallets::STATUS_FULL;
            $wallet->filledat = date('Y-m-d H:i:s');
            
            if (!$this->createNewWalletSegment($wallet->userid, $balance, $wallet->currency)) {
                throw new \Exception("Failed to create new wallet segment due to JSON size limit");
            }
            
            error_log("Wallet segment rolled over due to JSON size limit for user {$wallet->userid} ({$wallet->currency})");
        } else {
            $wallet->detailsjson = $newJson;
        }
    }

    /**
     * Handle wallet capacity rollover
     */
    private function handleWalletRollover(Wallets $wallet, int $userid, int $balance, string $currency, string $nowtime): void
    {
        $this->logNearFullWarning($wallet->txcount);

        if ($wallet->txcount >= $this->getMaxTransactions()) {
            $wallet->status = Wallets::STATUS_FULL;
            $wallet->filledat = $nowtime;
            
            if (!$this->createNewWalletSegment($userid, $balance, $currency)) {
                throw new \Exception("Failed to create new wallet segment");
            }
            
            error_log("Wallet segment rolled over for user $userid ($currency). New balance: " . 
                DBMoneyFormat::fromDB($balance, $currency, true));
        }
    }

    /**
     * Get unified transaction history from both systems
     */
    public function getTransactionHistory(int $userid, int $limit = 20, int $offset = 0): array
    {
        $traxnsSql = "
            SELECT t.trxnid, t.amount, t.currency, t.status, t.reference, t.notes, t.createdat,
                   CASE 
                       WHEN t.sourcetype = " . Traxns::TYPE_WALLET . " THEN 'debit'
                       WHEN t.desttype = " . Traxns::TYPE_WALLET . " THEN 'credit'
                   END as type
            FROM traxns t
            WHERE t.userid = :userid 
            ORDER BY t.createdat DESC
            LIMIT :limit OFFSET :offset
        ";

        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        
        // $result = $db->query($traxnsSql, [
        //     'userid' => $userid,
        //     'limit' => $limit,
        //     'offset' => $offset
        // ]);

        $result = $db->query($traxnsSql, [
            'userid' => $userid,
            'limit' => [ 'value' => $limit, 'type' => \PDO::PARAM_INT ],
            'offset' => [ 'value' => $offset, 'type' => \PDO::PARAM_INT ]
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

        $countSql = "
            SELECT COUNT(*) as total
            FROM traxns t
            WHERE t.userid = :userid
        ";
        
        $countResult = $db->query($countSql, ['userid' => $userid]);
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
    public function verifyIntegrityAcrossBothSystems(int $userid): array
    {
        $results = [
            'wallet_integrity' => $this->verifyWalletIntegrity($userid),
            'traxns_balance_match' => $this->verifyTraxnsBalanceMatch($userid),
            'cross_reference_integrity' => $this->verifyCrossReferenceIntegrity($userid)
        ];

        $results['overall_status'] = array_reduce($results, fn($carry, $item) => $carry && $item, true);
        
        return $results;
    }

    private function verifyWalletIntegrity($userid): bool
    {
        $wallets = Wallets::getAllSegments($userid);
        foreach ($wallets as $wallet) {
            if (!$wallet->verifyIntegrity()) return false;
        }
        return true;
    }

    private function verifyTraxnsBalanceMatch(int $userid): bool
    {
        $wallets = Wallets::find([
            'conditions' => 'userid = ?0 AND status = ?1',
            'bind' => [$userid, Wallets::STATUS_ACTIVE]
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

    private function verifyCrossReferenceIntegrity(int $userid): bool
    {
        $wallets = Wallets::getAllSegments($userid);
        foreach ($wallets as $wallet) {
            $details = json_decode($wallet->detailsjson ?? '{}', true);
            if (!isset($details['flow']) || !is_array($details['flow'])) continue;

            foreach ($details['flow'] as $flowTx) {
                if (empty($flowTx['trxnid'])) continue;

                $trxn = Traxns::findFirst([
                    'conditions' => 'trxnid = ?0 AND userid = ?1',
                    'bind' => [$flowTx['trxnid'], $userid]
                ]);

                if (!$trxn) {
                    error_log("Flow references non-existent trxnid: {$flowTx['trxnid']}");
                    return false;
                }
            }
        }

        return true;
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
        
        error_log("Created new wallet for user $userid ($currency)");
        return $wallet;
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
     * Generate next transaction ID for wallet flow
     */
    private function generateNextTransactionId(array $flow, int $userid, string $currency): string
    {
        $today = date('ymd');
        $randomChars = $this->generateRandomChars(3);
        $nextCounter = $this->getNextCounter($userid, $currency, $today, $flow);
        return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    }

    /**
     * Sign transaction for tamper evidence
     */
    private function sign(string $id, int $amt, int $nb, string $tm): string
    {
        $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';
        $data = $id . '|' .
                str_pad((string)$amt, 12, '0', STR_PAD_LEFT) . '|' .
                str_pad((string)$nb,  12, '0', STR_PAD_LEFT) . '|' .
                $tm;
        return hash_hmac('sha256', $data, $secret);
    }

    /**
     * Get total lifetime transaction count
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
     * Get max transactions per segment
     */
    private function getMaxTransactions(): int
    {
        static $limit = null;
        if ($limit === null) {
            $config = include APP_PATH . '/config/wallet.php';
            $limit = (int)($config['max_transactions_per_segment'] ?? 5000);
            if ($limit < 100 || $limit > 10000) {
                error_log("Invalid wallet segment limit: {$limit}. Using default 5000");
                $limit = 5000;
            }
        }
        return $limit;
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
     * Create new wallet segment
     */
    private function createNewWalletSegment(int $userid, int $balance, string $currency): bool
    {
        $newWallet = new Wallets();
        $newWallet->userid = $userid;
        $newWallet->balance = $balance;
        $newWallet->currency = $currency;
        $newWallet->detailsjson = json_encode(['aggr_tx' => (string)$this->getTotalLifetimeTxCount($userid)]);
        $newWallet->txcount = 0;
        $newWallet->status = Wallets::STATUS_ACTIVE;
        $newWallet->createdat = date('Y-m-d H:i:s');
        $newWallet->updatedat = date('Y-m-d H:i:s');
        return $newWallet->save();
    }

    /**
     * Log successful transaction
     */
    private function logTransaction(
        int $userid, 
        int $transactionId, 
        string $type, 
        float $amount, 
        string $currency, 
        string $reftype, 
        string $refid
    ): void {
        $logEntry = sprintf(
            "WALLET_TX: User=%d, ID=%d, Type=%s, Amount=%s, Currency=%s, RefType=%s, RefID=%s",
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

    public function processBatch(array $transactions): array
    {
        $results = [];
        foreach ($transactions as $tx) {
            try {
                $results[] = $this->addTransaction(...$tx);
            } catch (\Exception $e) {
                $results[] = ['error' => $e->getMessage()];
            }
        }
        return $results;
    }

    private function notifyUser(int $userid, Traxns $trxn): void
    {
        $message = sprintf(
            "Transaction %s: %s %s",
            Traxns::formatForDisplay($trxn->trxnid),
            $trxn->getTypeText($trxn->sourcetype, $trxn->desttype),
            DBMoneyFormat::fromDB($trxn->amount, $trxn->currency, true)
        );
        
        $this->notificationService->send($userid, $message);
    }
}