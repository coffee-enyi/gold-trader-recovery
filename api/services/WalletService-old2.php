<?php

namespace Services;

use Models\Wallets;
use Models\DBMoneyFormat;

class WalletService
{
    private $chars = 'abcdefghijklmnopqrstuvwxyz'; // 26 chars

    /**
     * Credit wallet: add money (e.g., sell, refund)
     */
    public function giveAmount(
        int $userfk,
        float $amount,
        string $reason,
        string $reftype,
        string $refid
    ): bool {
        return $this->addTransaction($userfk, $amount, 'credit', $reason, $reftype, $refid);
    }

    /**
     * Debit wallet: spend money (e.g., buy, fee)
     */
    public function takeAmount(
        int $userfk,
        float $amount,
        string $reason,
        string $reftype,
        string $refid
    ): bool {
        return $this->addTransaction($userfk, $amount, 'debit', $reason, $reftype, $refid);
    }

    // /**
    //  * Core: Add signed, tamper-evident transaction
    //  */
    // private function addTransaction(
    //     int $userfk,
    //     float $amount,
    //     string $type,
    //     string $reason,
    //     string $reftype,
    //     string $refid
    // ): bool {
    //     $di = \Phalcon\Di::getDefault();
    //     $db = $di->get('db');
    //     $db->begin();

    //     try {
    //         // Lock active wallet
    //         $wallet = Wallets::findFirst([
    //             'conditions' => 'userfk = ?0 AND status = ?1 FOR UPDATE',
    //             'bind' => [$userfk, Wallets::STATUS_ACTIVE]
    //         ]);

    //         if (!$wallet) {
    //             throw new \Exception("Active wallet not found");
    //         }

    //         $nowtime = date('Y-m-d H:i:s');
    //         $amountThousandths = DBMoneyFormat::toDB($amount, $wallet->currency);
    //         $obThousandths = $wallet->balance;
    //         $nbThousandths = $type === 'credit'
    //             ? $obThousandths + $amountThousandths
    //             : $obThousandths - $amountThousandths;

    //         if ($nbThousandths < 0) {
    //             throw new \Exception("Insufficient balance");
    //         }

    //         // Decode detailsjson
    //         $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];

    //         // Initialize flow
    //         if (!isset($details['flow'])) {
    //             $details['flow'] = [];
    //         }

    //         // Generate new ID: ymd-version-counter
    //         $id = $this->generateNextTransactionId($details['flow'], $wallet->createdat);

    //         // Sign core values
    //         $tkn = $this->sign($id, $amountThousandths, $nbThousandths, $nowtime);

    //         // Append to flow
    //         $details['flow'][$id] = [
    //             'rsn' => $reason,
    //             'ob'  => $obThousandths,
    //             'amt' => $amountThousandths,
    //             'nb'  => $nbThousandths,
    //             'tm'  => $nowtime,
    //             'tpy' => $type,
    //             'reftype' => $reftype,
    //             'refid' => $refid,
    //             'tkn' => $tkn
    //         ];

    //         // Ensure aggr_tx exists
    //         if (!isset($details['aggr_tx'])) {
    //             $details['aggr_tx'] = (string)$this->getTotalLifetimeTxCount($userfk);
    //         }

    //         // Update wallet
    //         $wallet->balance = $nbThousandths;
    //         $wallet->txcount += 1;
    //         $wallet->detailsjson = json_encode($details);
    //         $wallet->updatedat = $nowtime;

    //         // Log near-full warning
    //         $this->logNearFullWarning($wallet->txcount);

    //         // Roll over if full
    //         if ($wallet->txcount >= $this->getMaxTransactions()) {
    //             $wallet->status = Wallets::STATUS_FULL;
    //             $wallet->filledat = $nowtime;
    //             $this->createNewWalletSegment($userfk, $nbThousandths, $wallet->currency);
    //         }

    //         if (!$wallet->save()) {
    //             throw new \Exception("Save failed: " . implode(', ', $wallet->getMessages()));
    //         }

    //         $db->commit();
    //         return true;

    //     } catch (\Exception $e) {
    //         $db->rollback();
    //         error_log("Wallet tx failed: " . $e->getMessage());
    //         return false;
    //     }
    // }

    // /**
    //  * Core: Add signed, tamper-evident transaction with enhanced error handling
    //  * 
    //  * @param int $userfk User foreign key
    //  * @param float $amount Transaction amount (in main currency units)
    //  * @param string $type 'credit' or 'debit'
    //  * @param string $reason Human-readable transaction reason
    //  * @param string $reftype Reference type (e.g., 'order', 'system', 'refund')
    //  * @param string $refid Reference ID for linking to other records
    //  * @param string $currency Currency code (default: 'AED')
    //  * @return bool Success status
    //  * @throws \InvalidArgumentException For invalid inputs
    //  * @throws \Exception For transaction failures
    //  */
    // private function addTransaction(
    //     int $userfk,
    //     float $amount,
    //     string $type,
    //     string $reason,
    //     string $reftype,
    //     string $refid,
    //     string $currency = 'AED'
    // ): bool {
    //     // Validate inputs first
    //     $this->validateTransactionInputs($userfk, $amount, $type, $currency, $reason, $reftype, $refid);
        
    //     $di = \Phalcon\Di::getDefault();
    //     $db = $di->get('db');
        
    //     // Retry logic for deadlocks
    //     $maxRetries = 3;
    //     $attempt = 0;
        
    //     while ($attempt < $maxRetries) {
    //         $db->begin();
            
    //         try {
    //             // Lock active wallet with timeout
    //             $wallet = Wallets::findFirst([
    //                 'conditions' => 'userfk = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
    //                 'bind' => [$userfk, $currency, Wallets::STATUS_ACTIVE]
    //             ]);

    //             // Create wallet if doesn't exist
    //             if (!$wallet) {
    //                 $wallet = $this->createInitialWallet($userfk, $currency);
    //                 // Re-lock the newly created wallet
    //                 $wallet = Wallets::findFirst([
    //                     'conditions' => 'userfk = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
    //                     'bind' => [$userfk, $currency, Wallets::STATUS_ACTIVE]
    //                 ]);
                    
    //                 if (!$wallet) {
    //                     throw new \Exception("Failed to lock newly created wallet");
    //                 }
    //             }

    //             $nowtime = date('Y-m-d H:i:s');
    //             $amountThousandths = DBMoneyFormat::toDB($amount, $currency);
    //             $obThousandths = $wallet->balance;
                
    //             // Calculate new balance
    //             $nbThousandths = $type === 'credit'
    //                 ? $obThousandths + $amountThousandths
    //                 : $obThousandths - $amountThousandths;

    //             // Check for insufficient funds
    //             if ($nbThousandths < 0) {
    //                 throw new \Exception("Insufficient balance. Required: " . 
    //                     DBMoneyFormat::fromDB($amountThousandths, $currency, 'unit', true) . 
    //                     ", Available: " . DBMoneyFormat::fromDB($obThousandths, $currency, 'unit', true)
    //                 );
    //             }

    //             // Check for reasonable balance limits (prevent overflow)
    //             $maxBalance = 9223372036854775000; // Slightly less than BIGINT max
    //             if ($nbThousandths > $maxBalance) {
    //                 throw new \Exception("Transaction would exceed maximum balance limit");
    //             }

    //             // Decode and validate detailsjson
    //             $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
                
    //             if (json_last_error() !== JSON_ERROR_NONE) {
    //                 error_log("Invalid JSON in wallet {$wallet->ai}: " . json_last_error_msg());
    //                 $details = []; // Reset corrupted JSON
    //             }

    //             // Initialize flow if missing
    //             if (!isset($details['flow']) || !is_array($details['flow'])) {
    //                 $details['flow'] = [];
    //             }

    //             // Generate unique transaction ID
    //             $transactionId = $this->generateNextTransactionId($details['flow'], $wallet->createdat);

    //             // Ensure transaction ID is unique (paranoid check)
    //             if (isset($details['flow'][$transactionId])) {
    //                 throw new \Exception("Transaction ID collision detected: $transactionId");
    //             }

    //             // Sign the transaction for tamper evidence
    //             $signature = $this->sign($transactionId, $amountThousandths, $nbThousandths, $nowtime);

    //             // Create transaction record
    //             $transactionRecord = [
    //                 'rsn' => trim(substr($reason, 0, 255)), // Limit reason length
    //                 'ob'  => $obThousandths,
    //                 'amt' => $amountThousandths,
    //                 'nb'  => $nbThousandths,
    //                 'tm'  => $nowtime,
    //                 'tpy' => $type,
    //                 'reftype' => trim(substr($reftype, 0, 50)), // Limit reftype length
    //                 'refid' => trim(substr($refid, 0, 100)), // Limit refid length
    //                 'tkn' => $signature
    //             ];

    //             // Add to flow
    //             $details['flow'][$transactionId] = $transactionRecord;

    //             // Ensure aggr_tx exists and is valid
    //             if (!isset($details['aggr_tx']) || !is_numeric($details['aggr_tx'])) {
    //                 $details['aggr_tx'] = (string)$this->getTotalLifetimeTxCount($userfk);
    //             }

    //             // Check JSON size before updating (prevent excessive growth)
    //             $newJson = json_encode($details);
    //             if (strlen($newJson) > 16777215) { // MySQL MEDIUMTEXT limit
    //                 throw new \Exception("Wallet JSON data too large. Segment rollover required.");
    //             }

    //             // Update wallet record
    //             $wallet->balance = $nbThousandths;
    //             $wallet->txcount += 1;
    //             $wallet->detailsjson = $newJson;
    //             $wallet->updatedat = $nowtime;

    //             // Log warnings for approaching limits
    //             $this->logNearFullWarning($wallet->txcount);

    //             // Handle wallet rollover if at capacity
    //             if ($wallet->txcount >= $this->getMaxTransactions()) {
    //                 $wallet->status = Wallets::STATUS_FULL;
    //                 $wallet->filledat = $nowtime;
                    
    //                 // Create new segment
    //                 if (!$this->createNewWalletSegment($userfk, $nbThousandths, $currency)) {
    //                     throw new \Exception("Failed to create new wallet segment");
    //                 }
                    
    //                 error_log("Wallet segment rolled over for user $userfk ($currency). New balance: " . 
    //                     DBMoneyFormat::fromDB($nbThousandths, $currency, 'unit', true));
    //             }

    //             // Save wallet with validation
    //             if (!$wallet->save()) {
    //                 $errors = $wallet->getMessages();
    //                 $errorMsg = "Wallet save failed: " . implode(', ', array_map(
    //                     fn($msg) => $msg->getMessage(), 
    //                     is_array($errors) ? $errors : [$errors]
    //                 ));
    //                 throw new \Exception($errorMsg);
    //             }

    //             // Optional: Log successful transaction for audit
    //             $this->logTransaction($userfk, $transactionId, $type, $amount, $currency, $reftype, $refid);

    //             $db->commit();
    //             return true;

    //         } catch (\PDOException $e) {
    //             $db->rollback();
                
    //             // Handle MySQL deadlock (error code 1213) with retry
    //             if ($e->getCode() == 1213 && $attempt < $maxRetries - 1) {
    //                 $attempt++;
    //                 $delayMs = rand(10000, 50000); // Random delay 10-50ms
    //                 error_log("Deadlock detected, retrying transaction. Attempt $attempt/$maxRetries. Delay: {$delayMs}μs");
    //                 usleep($delayMs);
    //                 continue;
    //             }
                
    //             // Handle lock timeout (error code 1205)
    //             if ($e->getCode() == 1205) {
    //                 error_log("Lock timeout in wallet transaction for user $userfk: " . $e->getMessage());
    //                 throw new \Exception("Transaction timeout. Please try again.");
    //             }
                
    //             error_log("Database error in wallet transaction: " . $e->getMessage());
    //             throw new \Exception("Database transaction failed: " . $e->getMessage());
                
    //         } catch (\Exception $e) {
    //             $db->rollback();
    //             error_log("Wallet transaction failed for user $userfk: " . $e->getMessage());
    //             throw $e; // Re-throw to preserve original exception
    //         }
    //     }
        
    //     // If we get here, all retry attempts failed
    //     throw new \Exception("Transaction failed after $maxRetries attempts due to database conflicts");
    // }

    // /**
    //  * Validate transaction inputs
    //  */
    // private function validateTransactionInputs(
    //     int $userfk, 
    //     float $amount, 
    //     string $type, 
    //     string $currency, 
    //     string $reason, 
    //     string $reftype, 
    //     string $refid
    // ): void {
    //     if ($userfk <= 0) {
    //         throw new \InvalidArgumentException("Invalid user ID: $userfk");
    //     }
        
    //     if ($amount <= 0 || !is_finite($amount)) {
    //         throw new \InvalidArgumentException("Amount must be a positive finite number: $amount");
    //     }
        
    //     if (!in_array($type, ['credit', 'debit'], true)) {
    //         throw new \InvalidArgumentException("Invalid transaction type: $type");
    //     }
        
    //     // Validate currency is supported
    //     if (!isset(DBMoneyFormat::getConfig()[$currency])) {
    //         throw new \InvalidArgumentException("Unsupported currency: $currency");
    //     }
        
    //     // Validate required string fields
    //     if (empty(trim($reason))) {
    //         throw new \InvalidArgumentException("Transaction reason cannot be empty");
    //     }
        
    //     if (empty(trim($reftype))) {
    //         throw new \InvalidArgumentException("Reference type cannot be empty");
    //     }
        
    //     if (empty(trim($refid))) {
    //         throw new \InvalidArgumentException("Reference ID cannot be empty");
    //     }
        
    //     // Add reasonable limits (adjust based on your business needs)
    //     $maxAmount = 1000000; // 1 million in main currency units
    //     if ($amount > $maxAmount) {
    //         throw new \InvalidArgumentException("Amount exceeds maximum limit: " . 
    //             number_format($maxAmount) . " " . $currency);
    //     }
        
    //     // Validate string lengths
    //     if (strlen($reason) > 255) {
    //         throw new \InvalidArgumentException("Transaction reason too long (max 255 characters)");
    //     }
        
    //     if (strlen($reftype) > 50) {
    //         throw new \InvalidArgumentException("Reference type too long (max 50 characters)");
    //     }
        
    //     if (strlen($refid) > 100) {
    //         throw new \InvalidArgumentException("Reference ID too long (max 100 characters)");
    //     }
    // }

    // /**
    //  * Create initial wallet for new user/currency combination
    //  */
    // private function createInitialWallet(int $userfk, string $currency): Wallets
    // {
    //     $wallet = new Wallets();
    //     $wallet->userfk = $userfk;
    //     $wallet->balance = 0;
    //     $wallet->currency = $currency;
    //     $wallet->detailsjson = json_encode([
    //         'aggr_tx' => '0',
    //         'flow' => []
    //     ]);
    //     $wallet->txcount = 0;
    //     $wallet->status = Wallets::STATUS_ACTIVE;
    //     $wallet->createdat = date('Y-m-d H:i:s');
    //     $wallet->updatedat = date('Y-m-d H:i:s');
        
    //     if (!$wallet->save()) {
    //         $errors = $wallet->getMessages();
    //         $errorMsg = "Failed to create wallet: " . implode(', ', array_map(
    //             fn($msg) => $msg->getMessage(), 
    //             is_array($errors) ? $errors : [$errors]
    //         ));
    //         throw new \Exception($errorMsg);
    //     }
        
    //     error_log("Created new wallet for user $userfk ($currency)");
    //     return $wallet;
    // }

    // /**
    //  * Log transaction for audit trail
    //  */
    // private function logTransaction(
    //     int $userfk, 
    //     string $transactionId, 
    //     string $type, 
    //     float $amount, 
    //     string $currency, 
    //     string $reftype, 
    //     string $refid
    // ): void {
    //     $logEntry = sprintf(
    //         "WALLET_TX: User=%d, ID=%s, Type=%s, Amount=%s, Currency=%s, RefType=%s, RefID=%s",
    //         $userfk,
    //         $transactionId,
    //         $type,
    //         number_format($amount, 2),
    //         $currency,
    //         $reftype,
    //         $refid
    //     );
        
    //     error_log($logEntry);
    // }



    /**
     * Core: Add signed, tamper-evident transaction with enhanced error handling
     * 
     * @param int $userfk User foreign key
     * @param float $amount Transaction amount (in main currency units)
     * @param string $type 'credit' or 'debit'
     * @param string $reason Human-readable transaction reason
     * @param string $reftype Reference type (e.g., 'order', 'system', 'refund')
     * @param string $refid Reference ID for linking to other records
     * @param string $currency Currency code (default: 'AED')
     * @return bool Success status
     * @throws \InvalidArgumentException For invalid inputs
     * @throws \Exception For transaction failures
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
        // Validate inputs first
        $this->validateTransactionInputs($userfk, $amount, $type, $reason, $reftype, $refid, $currency);
        
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        
        // Retry logic for deadlocks
        $maxRetries = 3;
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            $db->begin();
            
            try {
                // Lock active wallet with timeout
                $wallet = Wallets::findFirst([
                    'conditions' => 'userfk = ?0 AND currency = ?1 AND status = ?2 FOR UPDATE',
                    'bind' => [$userfk, $currency, Wallets::STATUS_ACTIVE]
                ]);

                // Create wallet if doesn't exist
                if (!$wallet) {
                    $wallet = $this->createInitialWallet($userfk, $currency);
                    // Re-lock the newly created wallet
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
                        DBMoneyFormat::fromDB($amountThousandths, $currency, 'unit', true) . 
                        ", Available: " . DBMoneyFormat::fromDB($obThousandths, $currency, 'unit', true)
                    );
                }

                // Check for reasonable balance limits (prevent overflow)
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

                // Generate unique transaction ID using improved method
                $transactionId = $this->generateNextTransactionId($details['flow'], $userfk, $currency);

                // Ensure transaction ID is unique (paranoid check)
                if (isset($details['flow'][$transactionId])) {
                    throw new \Exception("Transaction ID collision detected: $transactionId");
                }

                // Sign the transaction for tamper evidence
                $signature = $this->sign($transactionId, $amountThousandths, $nbThousandths, $nowtime);

                // Create transaction record
                $transactionRecord = [
                    'rsn' => trim(substr($reason, 0, 255)), // Limit reason length
                    'ob'  => $obThousandths,
                    'amt' => $amountThousandths,
                    'nb'  => $nbThousandths,
                    'tm'  => $nowtime,
                    'tpy' => $type,
                    'reftype' => trim(substr($reftype, 0, 50)), // Limit reftype length
                    'refid' => trim(substr($refid, 0, 100)), // Limit refid length
                    'tkn' => $signature
                ];

                // Add to flow
                $details['flow'][$transactionId] = $transactionRecord;

                // Ensure aggr_tx exists and is valid
                if (!isset($details['aggr_tx']) || !is_numeric($details['aggr_tx'])) {
                    $details['aggr_tx'] = (string)$this->getTotalLifetimeTxCount($userfk);
                }

                // Check JSON size before updating (prevent excessive growth)
                $newJson = json_encode($details);
                if (strlen($newJson) > 16777215) { // MySQL MEDIUMTEXT limit
                    // Force rollover by creating new segment
                    $wallet->status = Wallets::STATUS_FULL;
                    $wallet->filledat = $nowtime;
                    
                    if (!$this->createNewWalletSegment($userfk, $nbThousandths, $currency)) {
                        throw new \Exception("Failed to create new wallet segment due to JSON size limit");
                    }
                    
                    // Save current wallet as FULL
                    if (!$wallet->save()) {
                        throw new \Exception("Failed to mark wallet as full");
                    }
                    
                    error_log("Wallet segment rolled over due to JSON size limit for user $userfk ($currency)");
                    
                    // Now add the transaction to the new wallet segment
                    $db->commit(); // Commit the rollover first
                    return $this->addTransaction($userfk, $amount, $type, $reason, $reftype, $refid, $currency, $recursionDepth + 1);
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
                    if (!$this->createNewWalletSegment($userfk, $nbThousandths, $currency)) {
                        throw new \Exception("Failed to create new wallet segment");
                    }
                    
                    error_log("Wallet segment rolled over for user $userfk ($currency). New balance: " . 
                        DBMoneyFormat::fromDB($nbThousandths, $currency, 'unit', true));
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

                // Optional: Log successful transaction for audit
                $this->logTransaction($userfk, $transactionId, $type, $amount, $currency, $reftype, $refid);

                $db->commit();
                return true;

            } catch (\PDOException $e) {
                $db->rollback();
                
                // Handle MySQL deadlock (error code 1213) with retry
                if ($e->getCode() == 1213 && $attempt < $maxRetries - 1) {
                    $attempt++;
                    $delayMs = rand(10000, 50000); // Random delay 10-50ms
                    error_log("Deadlock detected, retrying transaction. Attempt $attempt/$maxRetries. Delay: {$delayMs}μs");
                    usleep($delayMs);
                    continue;
                }
                
                // Handle lock timeout (error code 1205)
                if ($e->getCode() == 1205) {
                    error_log("Lock timeout in wallet transaction for user $userfk: " . $e->getMessage());
                    throw new \Exception("Transaction timeout. Please try again.");
                }
                
                error_log("Database error in wallet transaction: " . $e->getMessage());
                throw new \Exception("Database transaction failed: " . $e->getMessage());
                
            } catch (\Exception $e) {
                $db->rollback();
                error_log("Wallet transaction failed for user $userfk: " . $e->getMessage());
                throw $e; // Re-throw to preserve original exception
            }
        }
        
        // If we get here, all retry attempts failed
        throw new \Exception("Transaction failed after $maxRetries attempts due to database conflicts");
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
        
        // Validate currency is supported
        if (!isset(DBMoneyFormat::getConfig()[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency: $currency");
        }
        
        // Validate required string fields
        if (empty(trim($reason))) {
            throw new \InvalidArgumentException("Transaction reason cannot be empty");
        }
        
        if (empty(trim($reftype))) {
            throw new \InvalidArgumentException("Reference type cannot be empty");
        }
        
        if (empty(trim($refid))) {
            throw new \InvalidArgumentException("Reference ID cannot be empty");
        }
        
        // Add reasonable limits (adjust based on your business needs)
        $maxAmount = 1000000; // 1 million in main currency units
        if ($amount > $maxAmount) {
            throw new \InvalidArgumentException("Amount exceeds maximum limit: " . 
                number_format($maxAmount) . " " . $currency);
        }
        
        // Validate string lengths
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
        $wallet->detailsjson = json_encode([
            'aggr_tx' => '0',
            'flow' => []
        ]);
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

    /**
     * Log transaction for audit trail
     */
    private function logTransaction(
        int $userfk, 
        string $transactionId, 
        string $type, 
        float $amount, 
        string $currency, 
        string $reftype, 
        string $refid
    ): void {
        $logEntry = sprintf(
            "WALLET_TX: User=%d, ID=%s, Type=%s, Amount=%s, Currency=%s, RefType=%s, RefID=%s",
            $userfk,
            $transactionId,
            $type,
            number_format($amount, 2),
            $currency,
            $reftype,
            $refid
        );
        
        error_log($logEntry);
    }







    // private function validateTransactionInputs(int $userfk, float $amount, string $type): void
    // {
    //     if ($userfk <= 0) {
    //         throw new \InvalidArgumentException("Invalid user ID");
    //     }
        
    //     if ($amount <= 0) {
    //         throw new \InvalidArgumentException("Amount must be positive");
    //     }
        
    //     if (!in_array($type, ['credit', 'debit'])) {
    //         throw new \InvalidArgumentException("Invalid transaction type");
    //     }
        
    //     // Add reasonable limits
    //     $maxAmount = 1000000; // Configure based on your needs
    //     if ($amount > $maxAmount) {
    //         throw new \InvalidArgumentException("Amount exceeds maximum limit");
    //     }
    // }

    /**
     * Get transaction summary for period
     */
    public function getTransactionSummary(int $userfk, string $startDate, string $endDate, string $currency = 'AED'): array
    {
        $flows = $this->getRecentFlows($userfk, 10000); // Get all for period
        
        $summary = [
            'total_credits' => 0,
            'total_debits' => 0,
            'transaction_count' => 0,
            'net_change' => 0
        ];
        
        foreach ($flows['items'] as $flow) {
            if ($flow['time'] >= $startDate && $flow['time'] <= $endDate) {
                $amount = (float)$flow['amount'];
                
                if ($flow['type'] === 'credit') {
                    $summary['total_credits'] += $amount;
                } else {
                    $summary['total_debits'] += $amount;
                }
                
                $summary['transaction_count']++;
            }
        }
        
        $summary['net_change'] = $summary['total_credits'] - $summary['total_debits'];
        
        return $summary;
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
     * Generate next transaction ID with efficient counter tracking
     */
    private function generateNextTransactionId(array $flow, int $userfk, string $currency): string
    {
        $today = date('ymd');
        $randomChars = $this->generateRandomChars(3);
        
        // Get the next counter (this handles cleanup automatically)
        $nextCounter = $this->getNextCounter($userfk, $currency, $today, $flow);
        
        return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    }

    /**
     * Get the next counter value, handling cache and fallback
     */
    private function getNextCounter(int $userfk, string $currency, string $today, array $currentFlow): int
    {
        try {
            $userProperties = \Models\UserProperties::getOrCreate($userfk);
            $maxCounter = $userProperties->getWalletCounter($currency, $today);
            
            // If no counter in cache, check current flow
            if ($maxCounter === 0 && !empty($currentFlow)) {
                $maxCounter = $this->getMaxCounterFromFlow($currentFlow, $today);
                
                // If found in flow, update cache
                if ($maxCounter > 0) {
                    $userProperties->updateWalletCounter($currency, $today, $maxCounter);
                }
            }
            
            // Determine next counter
            if ($maxCounter === 0) {
                $nextCounter = 1001;
            } else {
                $nextCounter = $maxCounter + 1;
                if ($nextCounter > 9999) {
                    $nextCounter = 1001;
                }
            }
            
            // Update cache with new counter
            $userProperties->updateWalletCounter($currency, $today, $nextCounter);
            
            return $nextCounter;
            
        } catch (\Exception $e) {
            error_log("Counter cache failed, using fallback: " . $e->getMessage());
            
            // Fallback: get counter from current flow only
            $maxCounter = $this->getMaxCounterFromFlow($currentFlow, $today);
            return $maxCounter === 0 ? 1001 : $maxCounter + 1;
        }
    }

    /**
     * Extract max counter from current wallet flow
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

    // /**
    //  * Generate next transaction ID: {ymd}-{random3chars}-{counter}
    //  * Uses UserProperties for efficient counter tracking
    //  */
    // private function generateNextTransactionId(array $flow, int $userfk, string $currency): string
    // {
    //     $today = date('ymd');
    //     $randomChars = $this->generateRandomChars(3);
        
    //     // Get max counter from UserProperties cache
    //     $maxCounter = $this->getMaxCounterForToday($today, $userfk, $currency);
        
    //     // If no counter found, check current wallet flow as fallback
    //     if ($maxCounter === 0 && !empty($flow)) {
    //         foreach ($flow as $key => $transaction) {
    //             if (preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $key, $matches)) {
    //                 $datePart = $matches[1];
    //                 $counter = (int)$matches[3];
                    
    //                 if ($datePart === $today && $counter > $maxCounter) {
    //                     $maxCounter = $counter;
    //                 }
    //             }
    //         }
            
    //         // Update cache with the found value
    //         if ($maxCounter > 0) {
    //             $this->updateMaxCounterCache($userfk, $currency, $today, $maxCounter);
    //         }
    //     }
        
    //     // If still no counter found, start from 1001
    //     if ($maxCounter === 0) {
    //         $nextCounter = 1001;
    //     } else {
    //         $nextCounter = $maxCounter + 1;
            
    //         // Safety check: if somehow we exceed 9999, wrap around
    //         if ($nextCounter > 9999) {
    //             $nextCounter = 1001;
    //         }
    //     }
        
    //     // Update cache with new counter
    //     $this->updateMaxCounterCache($userfk, $currency, $today, $nextCounter);
        
    //     return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    // }

    // /**
    //  * Generate next transaction ID with efficient counter tracking
    //  */
    // private function generateNextTransactionId(array $flow, int $userfk, string $currency): string
    // {
    //     $today = date('ymd');
    //     $randomChars = $this->generateRandomChars(3);
        
    //     // Get the next counter (this handles cleanup automatically)
    //     $nextCounter = $this->getNextCounter($userfk, $currency, $today, $flow);
        
    //     return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    // }

    // /**
    //  * Get the next counter value, handling cache and fallback
    //  */
    // private function getNextCounter(int $userfk, string $currency, string $today, array $currentFlow): int
    // {
    //     try {
    //         $userProperties = \Models\UserProperties::getOrCreate($userfk);
    //         $maxCounter = $userProperties->getWalletCounter($currency, $today);
            
    //         // If no counter in cache, check current flow
    //         if ($maxCounter === 0 && !empty($currentFlow)) {
    //             $maxCounter = $this->getMaxCounterFromFlow($currentFlow, $today);
                
    //             // If found in flow, update cache
    //             if ($maxCounter > 0) {
    //                 $userProperties->updateWalletCounter($currency, $today, $maxCounter);
    //             }
    //         }
            
    //         // Determine next counter
    //         if ($maxCounter === 0) {
    //             $nextCounter = 1001;
    //         } else {
    //             $nextCounter = $maxCounter + 1;
    //             if ($nextCounter > 9999) {
    //                 $nextCounter = 1001;
    //             }
    //         }
            
    //         // Update cache with new counter
    //         $userProperties->updateWalletCounter($currency, $today, $nextCounter);
            
    //         return $nextCounter;
            
    //     } catch (\Exception $e) {
    //         error_log("Counter cache failed, using fallback: " . $e->getMessage());
            
    //         // Fallback: get counter from current flow only
    //         $maxCounter = $this->getMaxCounterFromFlow($currentFlow, $today);
    //         return $maxCounter === 0 ? 1001 : $maxCounter + 1;
    //     }
    // }

    // /**
    //  * Extract max counter from current wallet flow
    //  */
    // private function getMaxCounterFromFlow(array $flow, string $today): int
    // {
    //     $maxCounter = 0;
        
    //     foreach ($flow as $key => $transaction) {
    //         if (preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $key, $matches)) {
    //             $datePart = $matches[1];
    //             $counter = (int)$matches[3];
                
    //             if ($datePart === $today && $counter > $maxCounter) {
    //                 $maxCounter = $counter;
    //             }
    //         }
    //     }
        
    //     return $maxCounter;
    // }

    /**
     * Get max counter from UserProperties cache
     */
    private function getMaxCounterForToday(string $today, int $userfk, string $currency): int
    {
        try {
            $userProperties = \Models\UserProperties::getOrCreate($userfk);
            return $userProperties->getWalletCounter($currency, $today);
        } catch (\Exception $e) {
            error_log("Failed to get wallet counter from UserProperties: " . $e->getMessage());
            return 0; // Fallback to 0 if cache fails
        }
    }

    /**
     * Update counter cache in UserProperties
     */
    private function updateMaxCounterCache(int $userfk, string $currency, string $today, int $counter): void
    {
        try {
            $userProperties = \Models\UserProperties::getOrCreate($userfk);
            $userProperties->updateWalletCounter($currency, $today, $counter);
        } catch (\Exception $e) {
            error_log("Failed to update wallet counter in UserProperties: " . $e->getMessage());
            // Continue without cache - system will still work
        }
    }

    /**
     * Fallback method for initial migration or cache failures
     */
    private function queryMaxCounterFromDatabase(int $userfk, string $currency, string $today): int
    {
        $maxCounter = 0;
        
        $wallets = Wallets::find([
            'conditions' => 'userfk = ?0 AND currency = ?1',
            'bind' => [$userfk, $currency],
            'order' => 'createdat DESC',
            'limit' => 10 // Only check recent segments
        ]);
        
        foreach ($wallets as $wallet) {
            $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
            
            if (isset($details['flow']) && is_array($details['flow'])) {
                foreach ($details['flow'] as $key => $transaction) {
                    if (preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $key, $matches)) {
                        $datePart = $matches[1];
                        $counter = (int)$matches[3];
                        
                        if ($datePart === $today && $counter > $maxCounter) {
                            $maxCounter = $counter;
                        }
                    }
                }
            }
        }
        
        return $maxCounter;
    }

    // /**
    //  * Generate next transaction ID: {ymd}-{random3chars}-{counter}
    //  *
    //  * Format: 250918-gtd-1001, 250918-efr-1002, 250918-ser-1003
    //  * - ymd: today's date (changes daily)
    //  * - random3chars: 3 random lowercase letters for each transaction  
    //  * - counter: sequential counter continuing from previous segments for the same day
    //  *
    //  * @param array $flow Current flow from detailsjson
    //  * @param int $userfk User foreign key
    //  * @param string $currency Currency code
    //  * @return string New transaction ID
    //  */
    // private function generateNextTransactionId(array $flow, int $userfk, string $currency): string
    // {
    //     $today = date('ymd');
        
    //     // Generate random 3 characters
    //     $randomChars = $this->generateRandomChars(3);
        
    //     // Get the maximum counter from ALL segments for today
    //     $maxCounter = $this->getMaxCounterForToday($today, $userfk, $currency);
        
    //     // If no transactions found for today, start from 1001
    //     if ($maxCounter === 0) {
    //         return "$today-$randomChars-1001";
    //     }
        
    //     // Continue sequence from last counter across all segments
    //     $nextCounter = $maxCounter + 1;
        
    //     // Safety check: if somehow we exceed 9999, wrap around (unlikely but safe)
    //     if ($nextCounter > 9999) {
    //         $nextCounter = 1001;
    //     }
        
    //     return sprintf("%s-%s-%04d", $today, $randomChars, $nextCounter);
    // }

    // /**
    //  * Get the maximum counter value from ALL wallet segments for today
    //  * 
    //  * @param string $today Date in ymd format
    //  * @param int $userfk User foreign key
    //  * @param string $currency Currency code
    //  * @return int Maximum counter found for today
    //  */
    // private function getMaxCounterForToday(string $today, int $userfk, string $currency): int
    // {
    //     $maxCounter = 0;
        
    //     // Get all wallet segments for the user and currency
    //     $wallets = Wallets::find([
    //         'conditions' => 'userfk = ?0 AND currency = ?1',
    //         'bind' => [$userfk, $currency],
    //         'order' => 'createdat DESC'
    //     ]);
        
    //     foreach ($wallets as $wallet) {
    //         $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
            
    //         if (isset($details['flow']) && is_array($details['flow'])) {
    //             foreach ($details['flow'] as $key => $transaction) {
    //                 if (preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $key, $matches)) {
    //                     $datePart = $matches[1];
    //                     $counter = (int)$matches[3];
                        
    //                     // Only consider transactions from today
    //                     if ($datePart === $today && $counter > $maxCounter) {
    //                         $maxCounter = $counter;
    //                     }
    //                 }
    //             }
    //         }
    //     }
        
    //     return $maxCounter;
    // }

    // /**
    //  * Generate next ID: {ymd}-{version}-{counter}
    //  */
    // private function generateNextTransactionId(array $flow, string $walletCreatedAt): string
    // {
    //     $today = date('ymd');

    //     if (empty($flow)) {
    //         return "$today-aaa-1001";
    //     }

    //     krsort($flow); // newest first
    //     $lastKey = key($flow);

    //     $parts = explode('-', $lastKey);
    //     if (count($parts) !== 3 || !is_numeric($parts[2])) {
    //         return "$today-aaa-1001";
    //     }

    //     $prefix = substr($lastKey, 0, 6);
    //     $version = $parts[1];
    //     $counter = (int)$parts[2];

    //     if ($prefix !== $today) {
    //         return "$today-aaa-1001";
    //     }

    //     if ($counter < 9999) {
    //         return sprintf("%s-%s-%04d", $today, $version, $counter + 1);
    //     }

    //     $nextVersion = $this->incrementVersion($version);
    //     if ($nextVersion === null) {
    //         throw new \Exception("Daily transaction limit exceeded (17.5M)");
    //     }

    //     return "$today-$nextVersion-1001";
    // }

    // /**
    //  * Generate next transaction ID: {ymd}-{version}-{counter}
    //  *
    //  * Format: 250918-aaa-1001
    //  * - ymd: today only (user thinks in days)
    //  * - version: aaa → aab → ... → zzz (17.5k versions = 157M daily tx cap)
    //  * - counter: 1001 to 9999 (8.9k per version)
    //  *
    //  * @param array $flow Current flow from detailsjson
    //  * @param string $walletCreatedAt When wallet was created (for day check)
    //  * @return string New public ID
    //  * @throws \Exception If daily limit exceeded
    //  */
    // private function generateNextTransactionId(array $flow, string $walletCreatedAt): string
    // {
    //     $today = date('ymd');

    //     // Case 1: No transactions yet
    //     if (empty($flow)) {
    //         return "$today-aaa-1001";
    //     }

    //     // Sort descending by key → newest first
    //     krsort($flow);
    //     $lastKey = key($flow);

    //     // Validate format: must be ymd-version-counter
    //     if (!preg_match('/^(\d{6})-([a-z]{3})-(\d{4})$/', $lastKey, $matches)) {
    //         // Invalid format → start fresh today
    //         return "$today-aaa-1001";
    //     }

    //     [$full, $prefix, $version, $counterStr] = $matches;
    //     $counter = (int)$counterStr;

    //     // Case 2: New day
    //     if ($prefix !== $today) {
    //         return "$today-aaa-1001";
    //     }

    //     // Case 3: Same day, within range
    //     if ($counter < 9999) {
    //         return sprintf("%s-%s-%04d", $today, $version, $counter + 1);
    //     }

    //     // Case 4: Counter full → increment version
    //     $nextVersion = $this->incrementVersion($version);
    //     if ($nextVersion === null) {
    //         throw new \Exception("Daily transaction limit exceeded (157 million)");
    //     }

    //     return "$today-$nextVersion-1001";
    // }

    // private function incrementVersion(string $version): ?string
    // {
    //     if (strlen($version) !== 3) return null;
    //     [$a, $b, $c] = array_map(fn($ch) => strpos($this->chars, $ch), str_split($version));
    //     $c++;
    //     if ($c >= 26) { $c = 0; $b++; if ($b >= 26) { $b = 0; $a++; if ($a >= 26) return null; } } }
    //     return $this->chars[$a] . $this->chars[$b] . $this->chars[$c];
    // }

    private function incrementVersion(string $version): ?string
    {
        if (strlen($version) !== 3) return null;
        
        $positions = array_map(fn($ch) => strpos($this->chars, $ch), str_split($version));
        
        // Check if any character wasn't found
        if (in_array(false, $positions, true)) return null;
        
        [$a, $b, $c] = $positions;
        
        $c++;
        if ($c >= 26) { 
            $c = 0; 
            $b++; 
            if ($b >= 26) { 
                $b = 0; 
                $a++; 
                if ($a >= 26) return null; 
            } 
        }
        
        return $this->chars[$a] . $this->chars[$b] . $this->chars[$c];
    }

    /**
     * Get max transactions per segment (configurable)
     */
    private function getMaxTransactions(): int
    {
        static $limit = null;
        if ($limit === null) {
            $config = include APP_PATH . '/config/wallet.php';
            $limit = (int)($config['max_transactions_per_segment'] ?? 5000);

            // Enforce bounds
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
     * Create new wallet segment when full
     */
    private function createNewWalletSegment(int $userfk, int $balance, string $currency): bool
    {
        $newWallet = new Wallets();
        $newWallet->userfk = $userfk;
        $newWallet->balance = $balance;
        $newWallet->currency = $currency;
        $newWallet->detailsjson = json_encode([
            'aggr_tx' => (string)$this->getTotalLifetimeTxCount($userfk)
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
    private function getTotalLifetimeTxCount(int $userfk): int
    {
        $wallets = Wallets::getAllSegments($userfk);
        $total = 0;
        foreach ($wallets as $w) {
            $total += $w->txcount;
        }
        return $total;
    }

    /**
     * Sign: amt + nb + tm (fixed-length)
     */
    private function sign(string $id, int $amt, int $nb, string $tm): string
    {
        $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';
        $data = str_pad((string)$amt, 12, '0', STR_PAD_LEFT) .
                str_pad((string)$nb,  12, '0', STR_PAD_LEFT) .
                $tm;
        return hash_hmac('sha256', $data, $secret);
    }

    /**
     * Get recent flows (transactions)
     */
    public function getRecentFlows(int $userfk, int $limit = 20, int $offset = 0): array
    {
        $wallets = Wallets::getAllSegments($userfk);
        $allFlows = [];

        foreach ($wallets as $wallet) {
            $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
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

        usort($allFlows, fn($a, $b) => $b['time'] <=> $a['time']);
        $total = count($allFlows);
        $items = array_slice($allFlows, $offset, $limit);
        $nextOffset = $offset + $limit < $total ? $offset + $limit : null;

        return compact('items', 'total', 'next_offset');
    }

    /**
     * Verify integrity across all segments
     */
    public function verifyIntegrityAcrossSegments(int $userfk): bool
    {
        $wallets = Wallets::getAllSegments($userfk);
        if (empty($wallets)) return true;

        $expectedNextBalance = 0;
        $firstWallet = $wallets[0];
        $details = $firstWallet->detailsjson ? json_decode($firstWallet->detailsjson, true) : [];

        if (empty($details['flow'])) {
            $expectedNextBalance = $firstWallet->balance;
        }

        foreach ($wallets as $wallet) {
            $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
            if (!isset($details['flow']) || !is_array($details['flow'])) continue;

            ksort($details['flow']);
            foreach ($details['flow'] as $id => $tx) {
                $expectedTkn = $this->sign($id, $tx['amt'], $tx['nb'], $tx['tm']);
                if ($expectedTkn !== $tx['tkn']) return false;

                if ($expectedNextBalance === 0 && !isset($firstTxChecked)) {
                    if ($tx['ob'] != $firstWallet->balance) return false;
                    $firstTxChecked = true;
                } else if ($tx['ob'] !== $expectedNextBalance) {
                    return false;
                }

                $computedNb = $tx['ob'] + ($tx['tpy'] === 'credit' ? $tx['amt'] : -$tx['amt']);
                if ($computedNb !== $tx['nb']) return false;

                $expectedNextBalance = $tx['nb'];
            }
        }

        $last = end($wallets);
        return $expectedNextBalance === $last->balance;
    }

    /**
     * Get user's current balance across all currencies
     */
    public function getUserBalances(int $userfk): array
    {
        $wallets = Wallets::find([
            'conditions' => 'userfk = ?0 AND status = ?1',
            'bind' => [$userfk, Wallets::STATUS_ACTIVE]
        ]);
        
        $balances = [];
        foreach ($wallets as $wallet) {
            $balances[$wallet->currency] = [
                'raw' => $wallet->balance,
                'formatted' => DBMoneyFormat::fromDB($wallet->balance, $wallet->currency, 'unit', true),
                'numeric' => (float)DBMoneyFormat::fromDB($wallet->balance, $wallet->currency, 'unit', false)
            ];
        }
        
        return $balances;
    }

    /**
     * Check if user has sufficient balance
     */
    public function hasSufficientBalance(int $userfk, float $amount, string $currency = 'AED'): bool
    {
        $wallet = $this->getActiveWallet($userfk, $currency);
        if (!$wallet) return false;
        
        $amountThousandths = DBMoneyFormat::toDB($amount, $currency);
        return $wallet->balance >= $amountThousandths;
    }

    /**
     * Get or create active wallet for user
     */
    private function getActiveWallet(int $userfk, string $currency = 'AED'): ?Wallets
    {
        $wallet = Wallets::findFirst([
            'conditions' => 'userfk = ?0 AND currency = ?1 AND status = ?2',
            'bind' => [$userfk, $currency, Wallets::STATUS_ACTIVE]
        ]);
        
        if (!$wallet) {
            $wallet = $this->createInitialWallet($userfk, $currency);
        }
        
        return $wallet;
    }

    // /**
    //  * Create initial wallet for user
    //  */
    // private function createInitialWallet(int $userfk, string $currency): Wallets
    // {
    //     $wallet = new Wallets();
    //     $wallet->userfk = $userfk;
    //     $wallet->balance = 0;
    //     $wallet->currency = $currency;
    //     $wallet->detailsjson = json_encode(['aggr_tx' => '0', 'flow' => []]);
    //     $wallet->txcount = 0;
    //     $wallet->status = Wallets::STATUS_ACTIVE;
    //     $wallet->createdat = date('Y-m-d H:i:s');
    //     $wallet->updatedat = date('Y-m-d H:i:s');
        
    //     if (!$wallet->save()) {
    //         throw new \Exception("Failed to create wallet: " . implode(', ', $wallet->getMessages()));
    //     }
        
    //     return $wallet;
    // }

    private function validateWalletConfig(): void
    {
        $configPath = APP_PATH . '/config/wallet.php';
        
        if (!file_exists($configPath)) {
            throw new \Exception("Wallet configuration file not found");
        }
        
        $config = include $configPath;
        
        if (!isset($_ENV['WALLET_TAMPER_SECRET']) || strlen($_ENV['WALLET_TAMPER_SECRET']) < 32) {
            throw new \Exception("WALLET_TAMPER_SECRET must be at least 32 characters");
        }
    }
}