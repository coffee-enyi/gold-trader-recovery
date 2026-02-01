<?php

namespace Tasks;

use App\Services\FeeProcessingService;
use Phalcon\Cli\Task;
use Phalcon\Di\Injectable;

/**
 * Fee Processing Cron Task
 * 
 * Usage:
 * php cli.php fees process
 * php cli.php fees status
 * php cli.php fees cleanup
 */
class FeesTask extends Task
{
    /**
     * Process due fees
     * Run this every hour: 0 * * * * /path/to/php /path/to/cli.php fees process
     */
    public function processAction()
    {
        $this->logger->info("=== Starting Fee Processing Cron ===");
        
        try {
            /** @var FeeProcessingService $feeService */
            $feeService = $this->di->getShared('feeProcessingService');
            
            $result = $feeService->processDueFees();
            
            echo "Fee processing completed:\n";
            echo " - Processed: {$result['processed']} charges\n";
            echo " - Errors: {$result['errors']} charges\n";
            echo " - Batch ID: {$result['batchid']}\n";
            
            if ($result['errors'] > 0) {
                $this->logger->warning("Some fees failed to process - check logs");
                exit(1); // Non-zero exit for monitoring systems
            }
            
        } catch (\Exception $e) {
            $this->logger->error("Fee processing cron failed: " . $e->getMessage());
            echo "Fee processing failed: " . $e->getMessage() . "\n";
            exit(1);
        }
        
        $this->logger->info("=== Fee Processing Cron Completed ===");
    }
    
    /**
     * Check processing status and stuck locks
     */
    public function statusAction()
    {
        echo "Fee Processing Status:\n\n";
        
        // Due for processing
        $due = \Models\HoldingCharges::count([
            'conditions' => 'nextdate <= NOW() AND status = 1 AND activekey = 1 AND processinglock IS NULL'
        ]);
        echo "Due for processing: {$due}\n";
        
        // Currently locked
        $locked = \Models\HoldingCharges::count([
            'conditions' => 'processinglock IS NOT NULL'
        ]);
        echo "Currently locked: {$locked}\n";
        
        // Stuck locks (older than timeout)
        $stuck = \Models\HoldingCharges::count([
            'conditions' => 'processinglock < DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        ]);
        echo "Stuck locks: {$stuck}\n";
        
        // Recent batches
        $recentBatches = $this->db->fetchAll(
            "SELECT batchid, COUNT(*) as count, MIN(processinglock) as started
             FROM holding_charges 
             WHERE batchid IS NOT NULL AND processinglock > DATE_SUB(NOW(), INTERVAL 1 HOUR)
             GROUP BY batchid 
             ORDER BY started DESC 
             LIMIT 5"
        );
        
        if ($recentBatches) {
            echo "\n Recent Batches:\n";
            foreach ($recentBatches as $batch) {
                echo "   {$batch['batchid']}: {$batch['count']} records (started: {$batch['started']})\n";
            }
        }
        
        // Error records
        $errors = \Models\HoldingCharges::count([
            'conditions' => 'status = 2' // Error status
        ]);
        echo "\n Error records needing review: {$errors}\n";
    }
    
    /**
     * Clean up stuck locks (emergency use only)
     */
    public function cleanupAction()
    {
        $minutes = $this->dispatcher->getParam(0) ?? 30;
        
        echo "Cleaning up locks older than {$minutes} minutes...\n";
        
        $query = "
            UPDATE holding_charges 
            SET batchid = NULL, processinglock = NULL 
            WHERE processinglock < DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
        ";
        
        $result = $this->db->execute($query, ['minutes' => (int)$minutes]);
        $affected = $this->db->affectedRows();
        
        echo "Released {$affected} stuck locks\n";
        
        $this->logger->warning("Manual cleanup performed: released {$affected} locks older than {$minutes} minutes");
    }
    
    /**
     * Test fee calculation for specific holding (debug)
     */
    public function testAction()
    {
        $holdingId = $this->dispatcher->getParam(0);
        
        if (!$holdingId) {
            echo "Usage: php cli.php fees test <holding_id>\n";
            return;
        }
        
        echo "Testing fee calculation for holding {$holdingId}...\n";
        
        $charge = \Models\HoldingCharges::findFirst([
            'conditions' => 'holdingid = :holding_id:',
            'bind' => ['holding_id' => $holdingId]
        ]);
        
        if (!$charge) {
            echo "No charge record found for holding {$holdingId}\n";
            return;
        }
        
        try {
            /** @var FeeProcessingService $feeService */
            $feeService = $this->di->getShared('feeProcessingService');
            
            $details = json_decode($charge->detailsjson, true);
            echo "Current config: " . json_encode($details, JSON_PRETTY_PRINT) . "\n";
            echo "Next charge date: {$charge->nextdate}\n";
            echo "Current total charge: " . number_format($charge->totalcharge / 1000, 2) . "\n";
            echo "Times charged: {$charge->timescharged}\n";
            
        } catch (\Exception $e) {
            echo "Test failed: " . $e->getMessage() . "\n";
        }
    }
}