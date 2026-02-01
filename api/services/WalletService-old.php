<?php

namespace Services;

use Models\Wallets;
use Models\DBMoneyFormat;

class WalletService
{
    private $chars = 'abcdefghijkmnopqrstuvwxyz'; // 25 chars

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

    /**
     * Core: Add a signed, tamper-evident transaction to wallet
     *
     * - Uses structured detailsjson with isolated tx log
     * - Derives counter from last tx key
     * - Single $nowtime to prevent time drift
     * - Wallet locked during write
     *
     * @param int    $userfk
     * @param float  $amount
     * @param string $type      'debit' or 'credit'
     * @param string $reason
     * @param string $reftype
     * @param string $refid
     * @return bool
     */
    private function addTransaction(
        int $userfk,
        float $amount,
        string $type,
        string $reason,
        string $reftype,
        string $refid
    ): bool {
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        $db->begin();

        try {
            // Lock active wallet
            $wallet = Wallets::findFirst([
                'conditions' => 'userfk = ?0 AND status = ?1 FOR UPDATE',
                'bind' => [$userfk, Wallets::STATUS_ACTIVE]
            ]);

            if (!$wallet) {
                throw new \Exception("Active wallet not found");
            }

            // Use single time for consistency
            $nowtime = date('Y-m-d H:i:s');

            // Convert to ×1000
            $amountThousandths = DBMoneyFormat::toDB($amount, $wallet->currency);
            $obThousandths = $wallet->balance;
            $nbThousandths = $type === 'credit'
                ? $obThousandths + $amountThousandths
                : $obThousandths - $amountThousandths;

            if ($nbThousandths < 0) {
                throw new \Exception("Insufficient balance");
            }

            // Decode detailsjson
            $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];

            // Initialize obfuscated transaction log
            if (!isset($details['flow'])) {
                $details['flow'] = [];
            }

            // Derive next counter from last key in 'flow'
            $counter = $this->getNextCounterFromFlow($details['flow']);
            $salt = $this->randomSalt();
            $nowKey = date('ymdHi'); // 2509151030
            $publicid = "$nowKey-$salt-" . $counter; // 2509151030-iug-1001

            // Avoid collision
            if (isset($details['flow'][$publicid])) {
                $publicid = "$nowKey-$salt-" . ($counter + 1);
            }

            // Sign core values
            $tx = [
                'rsn' => $reason,
                'ob'  => $obThousandths,
                'amt' => $amountThousandths,
                'nb'  => $nbThousandths,
                'tm'  => $nowtime,
                'tpy' => $type,
                'reftype' => $reftype,
                'refid' => $refid,
                'tkn' => $this->sign($publicid, [
                    'amt' => $amountThousandths,
                    'nb'  => $nbThousandths,
                    'tm'  => $nowtime
                ])
            ];

            // Append to 'flow' (obfuscated transaction log)
            $details['flow'][$publicid] = $tx;

            // Ensure aggr_tx exists
            if (!isset($details['aggr_tx'])) {
                $details['aggr_tx'] = (string)$wallet->txcount;
            }

            // Update wallet
            $wallet->balance = $nbThousandths;
            $wallet->txcount += 1;
            $wallet->detailsjson = json_encode($details);
            $wallet->updatedat = $nowtime;

            // Roll if full
            if ($wallet->txcount >= 500) {
                $wallet->status = Wallets::STATUS_FULL;
                $this->createNewWalletSegment($userfk, $wallet->balance, $wallet->currency);
            }

            if (!$wallet->save()) {
                throw new \Exception("Save failed");
            }

            $db->commit();
            return true;

        } catch (\Exception $e) {
            $db->rollback();
            error_log("Wallet tx failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get next counter by reading last key in 'flow'
     * Format: ymdHi-salt-#### → extract ####, increment
     * Start at 1001 if empty
     */
    private function getNextCounterFromFlow(array $flow): int
    {
        if (empty($flow)) {
            return 1001;
        }

        $keys = array_keys($flow);
        $lastKey = end($keys); // e.g., 2509151030-iug-1001

        $parts = explode('-', $lastKey);
        if (count($parts) !== 3) {
            return 1001;
        }

        $counterStr = $parts[2];
        if (!is_numeric($counterStr)) {
            return 1001;
        }

        return (int)$counterStr + 1;
    }

    /**
     * Generate 3-char random salt
     */
    private function randomSalt(): string
    {
        return $this->chars[random_int(0, 24)] .
               $this->chars[random_int(0, 24)] .
               $this->chars[random_int(0, 24)];
    }

    /**
     * Create new wallet segment when current is full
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
     * Rebuild total lifetime tx count from all wallet segments
     */
    private function getTotalLifetimeTxCount(int $userfk): int
    {
        $wallets = Wallets::find([
            'conditions' => 'userfk = ?0',
            'bind' => [$userfk]
        ]);

        $total = 0;
        foreach ($wallets as $w) {
            $total += $w->txcount;
        }
        return $total;
    }

    /**
     * Sign: amt + nb + tm (fixed-length)
     */
    private function sign(string $publicid, array $tx): string
    {
        $secret = $_ENV['WALLET_TAMPER_SECRET'] ?? 'your_super_secret';
        $amt = str_pad((string)$tx['amt'], 12, '0', STR_PAD_LEFT);
        $nb  = str_pad((string)$tx['nb'],  12, '0', STR_PAD_LEFT);
        $tm  = $tx['tm']; // 19 chars

        $data = $amt . $nb . $tm;
        return hash_hmac('sha256', $data, $secret);
    }

    /**
     * Get recent wallet flows (transactions) with pagination
     *
     * @param int $userfk
     * @param int $limit  Default 20
     * @param int $offset Default 0
     * @return array [items => [...], total => int, next_offset => ?int]
     */
    public function getRecentFlows(int $userfk, int $limit = 20, int $offset = 0): array
    {
        $wallets = Wallets::find([
            'conditions' => 'userfk = ?0 ORDER BY createdat DESC',
            'bind' => [$userfk]
        ]);

        $allFlows = [];

        foreach ($wallets as $wallet) {
            $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];
            if (!isset($details['flow']) || !is_array($details['flow'])) {
                continue;
            }

            // Prepend to maintain time order (newest first)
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

        // Sort by time (newest first)
        usort($allFlows, function ($a, $b) {
            return $b['time'] <=> $a['time'];
        });

        $total = count($allFlows);
        $items = array_slice($allFlows, $offset, $limit);
        $nextOffset = $offset + $limit < $total ? $offset + $limit : null;

        return [
            'items' => $items,
            'total' => $total,
            'next_offset' => $nextOffset
        ];
    }

    /**
     * Verify integrity of all wallet segments, including seed balance
     *
     * - First segment may start with non-zero balance (promo, airdrop, admin)
     * - Uses wallet->balance of first segment as seed
     * - Then validates continuity across all txs
     *
     * @param int $userfk
     * @return bool
     */
    public function verifyIntegrityAcrossSegments(int $userfk): bool
    {
        $wallets = Wallets::find([
            'conditions' => 'userfk = ?0 ORDER BY createdat ASC',
            'bind' => [$userfk]
        ]);

        if (empty($wallets)) {
            return true; // No wallets = no problem
        }

        $expectedNextBalance = 0;
        $firstWallet = $wallets[0];
        $details = $firstWallet->detailsjson ? json_decode($firstWallet->detailsjson, true) : [];

        // Use first wallet's balance as seed only if it has no transactions
        if (empty($details['flow'])) {
            $expectedNextBalance = $firstWallet->balance;
        }
        // If it has transactions, we expect chain to start from 0 or first ob

        foreach ($wallets as $wallet) {
            $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];

            if (!isset($details['flow']) || !is_array($details['flow'])) {
                continue;
            }

            // Sort flow by key (oldest first)
            ksort($details['flow']);

            foreach ($details['flow'] as $id => $tx) {
                // Verify token
                $expectedTkn = $this->sign($id, [
                    'amt' => $tx['amt'],
                    'nb'  => $tx['nb'],
                    'tm'  => $tx['tm']
                ]);

                if ($expectedTkn !== $tx['tkn']) {
                    error_log("Tamper detected (tkn): $id");
                    return false;
                }

                // On first transaction ever, allow ob ≠ 0 only if it matches wallet->balance of first segment
                if ($expectedNextBalance === 0 && !isset($firstTxChecked)) {
                    if ($tx['ob'] != $firstWallet->balance) {
                        error_log("First ob mismatch: expected {$firstWallet->balance}, got {$tx['ob']}");
                        return false;
                    }
                    $firstTxChecked = true;
                } else {
                    if ($tx['ob'] !== $expectedNextBalance) {
                        error_log("Balance gap: $id");
                        return false;
                    }
                }

                $computedNb = $tx['ob'] + ($tx['tpy'] === 'credit' ? $tx['amt'] : -$tx['amt']);
                if ($computedNb !== $tx['nb']) {
                    error_log("NB mismatch: $id");
                    return false;
                }

                $expectedNextBalance = $tx['nb'];
            }
        }

        // Final wallet balance must match
        $last = end($wallets);
        if ($expectedNextBalance !== $last->balance) {
            error_log("Final balance mismatch: computed $expectedNextBalance, wallet {$last->balance}");
            return false;
        }

        return true;
    }

    // /**
    //  * Verify integrity of all wallet segments, including seed balance
    //  *
    //  * - First segment may start with non-zero balance (promo, airdrop, admin)
    //  * - Uses wallet->balance of first segment as seed
    //  * - Then validates continuity across all txs
    //  *
    //  * @param int $userfk
    //  * @return bool
    //  */
    // public function verifyIntegrityAcrossSegments(int $userfk): bool
    // {
    //     $wallets = Wallets::find([
    //         'conditions' => 'userfk = ?0 ORDER BY createdat ASC',
    //         'bind' => [$userfk]
    //     ]);

    //     if (empty($wallets)) {
    //         return true; // No wallets = no problem
    //     }

    //     $expectedNextBalance = 0;
    //     $firstWallet = $wallets[0];
    //     $details = $firstWallet->detailsjson ? json_decode($firstWallet->detailsjson, true) : [];

    //     // Use first wallet's balance as seed only if it has no transactions
    //     if (empty($details['flow'])) {
    //         $expectedNextBalance = $firstWallet->balance;
    //     }
    //     // If it has transactions, we expect chain to start from 0 or first ob

    //     foreach ($wallets as $wallet) {
    //         $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];

    //         if (!isset($details['flow']) || !is_array($details['flow'])) {
    //             continue;
    //         }

    //         // Sort flow by key (oldest first)
    //         ksort($details['flow']);

    //         foreach ($details['flow'] as $id => $tx) {
    //             // Verify token
    //             $expectedTkn = $this->sign($id, [
    //                 'amt' => $tx['amt'],
    //                 'nb'  => $tx['nb'],
    //                 'tm'  => $tx['tm']
    //             ]);

    //             if ($expectedTkn !== $tx['tkn']) {
    //                 error_log("Tamper detected (tkn): $id");
    //                 return false;
    //             }

    //             // On first transaction ever, allow ob ≠ 0 only if it matches wallet->balance of first segment
    //             if ($expectedNextBalance === 0 && !isset($firstTxChecked)) {
    //                 if ($tx['ob'] != $firstWallet->balance) {
    //                     error_log("First ob mismatch: expected {$firstWallet->balance}, got {$tx['ob']}");
    //                     return false;
    //                 }
    //                 $firstTxChecked = true;
    //             } else {
    //                 if ($tx['ob'] !== $expectedNextBalance) {
    //                     error_log("Balance gap: $id");
    //                     return false;
    //                 }
    //             }

    //             $computedNb = $tx['ob'] + ($tx['tpy'] === 'credit' ? $tx['amt'] : -$tx['amt']);
    //             if ($computedNb !== $tx['nb']) {
    //                 error_log("NB mismatch: $id");
    //                 return false;
    //             }

    //             $expectedNextBalance = $tx['nb'];
    //         }
    //     }

    //     // Final wallet balance must match
    //     $last = end($wallets);
    //     if ($expectedNextBalance !== $last->balance) {
    //         error_log("Final balance mismatch: computed $expectedNextBalance, wallet {$last->balance}");
    //         return false;
    //     }

    //     return true;
    // }

    // /**
    //  * Verify integrity across all wallet segments
    //  *
    //  * - Checks token validity
    //  * - Validates balance continuity
    //  * - Ensures final balance matches
    //  *
    //  * @param int $userfk
    //  * @return bool
    //  */
    // public function verifyIntegrityAcrossSegments(int $userfk): bool
    // {
    //     $wallets = Wallets::find([
    //         'conditions' => 'userfk = ?0 ORDER BY createdat ASC',
    //         'bind' => [$userfk]
    //     ]);

    //     $expectedNextBalance = 0;

    //     foreach ($wallets as $wallet) {
    //         $details = $wallet->detailsjson ? json_decode($wallet->detailsjson, true) : [];

    //         if (!isset($details['flow']) || !is_array($details['flow'])) {
    //             continue;
    //         }

    //         ksort($details['flow']); // oldest first

    //         foreach ($details['flow'] as $id => $tx) {
    //             // Verify token
    //             $expectedTkn = $this->sign($id, [
    //                 'amt' => $tx['amt'],
    //                 'nb'  => $tx['nb'],
    //                 'tm'  => $tx['tm']
    //             ]);

    //             if ($expectedTkn !== $tx['tkn']) {
    //                 error_log("Tamper detected: $id");
    //                 return false;
    //             }

    //             // Verify balance continuity
    //             if ($tx['ob'] !== $expectedNextBalance) {
    //                 error_log("Balance gap: $id");
    //                 return false;
    //             }

    //             $computedNb = $tx['ob'] + ($tx['tpy'] === 'credit' ? $tx['amt'] : -$tx['amt']);
    //             if ($computedNb !== $tx['nb']) {
    //                 error_log("NB mismatch: $id");
    //                 return false;
    //             }

    //             $expectedNextBalance = $tx['nb'];
    //         }
    //     }

    //     // Final wallet balance must match
    //     $last = end($wallets);
    //     return $expectedNextBalance === $last->balance;
    // }
}