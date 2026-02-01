<?php
// app/tasks/StorageChargesTask.php

namespace Tasks;

use Phalcon\Cli\Task;
use Models\HoldingCharges;
use Models\DBMoneyFormat;

class StoragechargesTask extends Task
{
    /**
     * Main task to process due storage charges
     */
    public function processAction()
    {
        echo "Processing due storage charges...\n";
        
        // Use the existing getDueCharges() method and convert to array
        $dueCharges = HoldingCharges::getDueCharges();
        
        // Convert resultset to array first
        $dueChargesArray = [];
        foreach ($dueCharges as $charge) {
            $dueChargesArray[] = $charge;
        }
        
        // Now filter for storage charges only
        $storageCharges = array_filter($dueChargesArray, function($charge) {
            return $charge->type === HoldingCharges::TYPE_STORAGE;
        });
        
        $totalDue = count($storageCharges);
        
        echo "Found {$totalDue} due storage charges (out of " . count($dueChargesArray) . " total due charges)\n";
        
        $processed = 0;
        $failed = 0;
        $totalAmount = 0;

        foreach ($storageCharges as $charge) {
            echo "  Processing charge AI: {$charge->ai} for holding: {$charge->holdingid}... ";
            
            if ($charge->calculateAndAccrueCharge()) {
                $processed++;
                $amount = DBMoneyFormat::fromDBasNumeric($charge->accruedamount, $charge->currency);
                $totalAmount += $amount;
                echo "SUCCESS\n";
            } else {
                $failed++;
                echo "FAILED\n";
            }
        }

        echo "   STORAGE PROCESSING COMPLETED:\n";
        echo "   Processed: {$processed}\n";
        echo "   Failed: {$failed}\n";
        echo "   Total Revenue: " . DBMoneyFormat::fromDBFormatted($totalAmount, 'AED') . "\n";
        
        // Log to file
        $this->logResult($processed, $failed, $totalAmount);
        
        // Show other due charges (for information)
        $otherCharges = array_filter($dueChargesArray, function($charge) {
            return $charge->type !== HoldingCharges::TYPE_STORAGE;
        });
        
        if (count($otherCharges) > 0) {
            echo "INFO: " . count($otherCharges) . " other due charges (non-storage) found\n";
        }
    }

    /**
     * Test task for manual execution
     */
    public function testAction()
    {
        echo "TEST MODE: Storage Charges\n";
        
        // Create a test charge using existing method
        $mockCharge = HoldingCharges::createMockStorageCharge(1001, 2001, 3001, 4001, 1);
        echo "Created test charge AI: {$mockCharge->ai}\n";
        echo "Initial next time: {$mockCharge->nexttime}\n";
        
        // Advance time using existing method
        HoldingCharges::advanceChargeTime($mockCharge->ai, 720);
        echo "Advanced time by 30 days\n";
        echo "New next time: {$mockCharge->nexttime}\n";
        
        // Check if it appears in due charges
        $dueCharges = HoldingCharges::getDueCharges();
        $isDue = false;
        foreach ($dueCharges as $charge) {
            if ($charge->ai === $mockCharge->ai) {
                $isDue = true;
                break;
            }
        }
        
        echo "Is charge due: " . ($isDue ? 'YES' : 'NO') . "\n";
        
        // Process it using existing method
        if ($mockCharge->calculateAndAccrueCharge()) {
            $amount = DBMoneyFormat::fromDBFormatted($mockCharge->accruedamount, 'AED');
            echo "Charge processed: {$amount}\n";
            echo "Times charged: {$mockCharge->timescharged}\n";
            echo "Next charge date: {$mockCharge->nexttime}\n";
            
            // Show details
            $details = json_decode($mockCharge->detailsjson, true);
            $lastCharge = end($details['charge_history']);
            echo "   Calculation details:\n";
            echo "   Quantity: {$lastCharge['calculation_data']['quantity_grams']}g\n";
            echo "   Rate: {$lastCharge['calculation_data']['rate_per_gram']} AED/g\n";
            echo "   Raw Amount: {$lastCharge['calculation_data']['calculated_raw_amount']} AED\n";
            echo "   Final Amount: {$lastCharge['calculation_data']['final_calculated_amount']} AED\n";
            echo "   Min Applied: " . ($lastCharge['calculation_data']['min_charge_applied'] ? 'Yes' : 'No') . "\n";
            echo "   Max Applied: " . ($lastCharge['calculation_data']['max_charge_applied'] ? 'Yes' : 'No') . "\n";
        }
        
        // Cleanup
        $mockCharge->delete();
        echo "Test charge cleaned up\n";
    }

    /**
     * Monitor task for stuck charges
     */
    public function monitorAction()
    {
        echo "MONITORING: Storage Charges\n";
        
        // Check for stuck charges using direct query
        $stuckCharges = HoldingCharges::find([
            'conditions' => 'processinglock IS NOT NULL AND processinglock < ?0',
            'bind' => [date('Y-m-d H:i:s', time() - 3600)] // Older than 1 hour
        ]);

        if (count($stuckCharges) > 0) {
            echo "ALERT: " . count($stuckCharges) . " stuck charges found!\n";
            
            foreach ($stuckCharges as $charge) {
                $charge->unlock();
                echo "  Unlocked charge AI: {$charge->ai} (Type: {$charge->getTypeName()})\n";
            }
        } else {
            echo "No stuck charges found\n";
        }

        // Check overdue storage charges specifically
        $overdueCharges = HoldingCharges::find([
            'conditions' => 'type = ?0 AND status = ?1 AND nexttime < ?2',
            'bind' => [
                HoldingCharges::TYPE_STORAGE, 
                HoldingCharges::STATUS_ACTIVE, 
                date('Y-m-d H:i:s', time() - 86400) // Overdue by 1 day
            ]
        ]);

        if (count($overdueCharges) > 0) {
            echo "WARNING: " . count($overdueCharges) . " storage charges overdue by >1 day\n";
        } else {
            echo "No overdue storage charges\n";
        }
    }

    /**
     * Report task for billing summaries
     */
    public function reportAction(array $params = [])
    {
        $month = $params[0] ?? date('m');
        $year = $params[1] ?? date('Y');
        
        echo "STORAGE FEES REPORT - {$month}/{$year}\n";
        
        $charges = HoldingCharges::find([
            'conditions' => 'type = ?0 AND MONTH(lasttime) = ?1 AND YEAR(lasttime) = ?2',
            'bind' => [HoldingCharges::TYPE_STORAGE, $month, $year]
        ]);

        $totalRevenue = 0;
        $holdings = [];

        foreach ($charges as $charge) {
            $amount = DBMoneyFormat::fromDBasNumeric($charge->accruedamount, $charge->currency);
            $totalRevenue += $amount;
            
            if (!isset($holdings[$charge->holdingid])) {
                $holdings[$charge->holdingid] = 0;
            }
            $holdings[$charge->holdingid] += $amount;
        }

        echo "   Total Charges: " . count($charges) . "\n";
        echo "   Total Revenue: " . DBMoneyFormat::fromDBFormatted($totalRevenue, 'AED') . "\n";
        echo "   Unique Holdings: " . count($holdings) . "\n";
        
        if (count($holdings) > 0) {
            echo "   Top Holdings:\n";
            arsort($holdings);
            $count = 0;
            foreach ($holdings as $holdingId => $amount) {
                if ($count++ < 5) { // Show top 5
                    echo "     - Holding {$holdingId}: " . DBMoneyFormat::fromDBFormatted($amount, 'AED') . "\n";
                }
            }
        }
    }

    private function logResult($processed, $failed, $totalAmount)
    {
        $logEntry = sprintf(
            "[%s] Processed: %d, Failed: %d, Revenue: %s\n",
            date('Y-m-d H:i:s'),
            $processed,
            $failed,
            DBMoneyFormat::fromDBFormatted($totalAmount, 'AED')
        );
        
        file_put_contents(APP_PATH . '/storage/charge_processing.log', $logEntry, FILE_APPEND);
    }
}