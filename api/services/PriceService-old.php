<?php

namespace Services;

use Models\Prices;

class PriceService
{
    /**
     * Get all prices for a product in a currency.
     * Returns array with: realtime (API), admin, today.
     */
    public function getPricesForApp(int $productId, string $currency): array
    {
        $prices = [
            'realtime' => $this->getLatestByType($productId, Prices::RATETYPE_REALTIME, $currency) ?? 0.0,
            'admin'    => $this->getLatestByType($productId, Prices::RATETYPE_ADMIN, $currency) ?? 0.0,
            'today'    => $this->getLatestByType($productId, Prices::RATETYPE_TODAY, $currency) ?? 0.0
        ];

        return $prices;
    }

    /**
     * Admin sets a manual price (ratetype = ADMIN)
     */
    public function setAdminPrice(int $productId, float $rateValue, string $currency, string $markupBuy, string $markupSell, int $adminUserId, ?string $effectiveTime = null): Prices
    {
        $effectiveTime = $this->closeActivePrice($productId, Prices::RATETYPE_ADMIN, $currency, $effectiveTime);

        $price = new Prices();
        $price->productid     = $productId;
        $price->ratetype      = Prices::RATETYPE_ADMIN;
        $price->ratevalue     = $rateValue;
        $price->currency      = $currency;
        $price->sourcetype    = Prices::SOURCETYPE_MANUAL;
        $price->sourceref     = "admin:$adminUserId";
        $price->markupbuy     = $markupBuy;
        $price->markupsell    = $markupSell;
        $price->effectivefrom = $effectiveTime ?? date('Y-m-d H:i:s');
        $price->createdat     = date('Y-m-d H:i:s');

        $price->save();
        return $price;
    }

    /**
     * Record an API price (ratetype = REALTIME)
     */
    public function setApiPrice(int $productId, float $rateValue, string $currency, string $sourceRef = null): Prices
    {
        $this->closeActivePrice($productId, Prices::RATETYPE_REALTIME, $currency);

        $price = new Prices();
        $price->productid     = $productId;
        $price->ratetype      = Prices::RATETYPE_REALTIME;
        $price->ratevalue     = $rateValue;
        $price->currency      = $currency;
        $price->sourcetype    = Prices::SOURCETYPE_API;
        $price->sourceref     = $sourceRef ?? 'cron';
        $price->markupbuy     = '0'; // default until admin sets
        $price->markupsell    = '0';
        $price->effectivefrom = date('Y-m-d H:i:s');
        $price->createdat     = date('Y-m-d H:i:s');

        $price->save();
        return $price;
    }

    /**
     * End-of-day "Today’s Price" logic.
     */
    // public function generateTodaysPrice(int $productId, string $currency): Prices
    // {
    //     $this->closeActivePrice($productId, Prices::RATETYPE_TODAY, $currency);

    //     $yesterday = date('Y-m-d', strtotime('-1 day'));

    //     // All API prices from yesterday
    //     $apiPrices = Prices::query()
    //         ->where('productid = :pid: AND currency = :cur: AND ratetype = :rtype:')
    //         ->andWhere('DATE(effectivefrom) = :day:')
    //         ->bind([
    //             'pid'   => $productId,
    //             'cur'   => $currency,
    //             'rtype' => Prices::RATETYPE_REALTIME,
    //             'day'   => $yesterday,
    //         ])
    //         ->execute();

    //     $avg = null;
    //     if ($apiPrices->count() > 0) {
    //         $sum = 0;
    //         foreach ($apiPrices as $p) {
    //             $sum += $p->ratevalue;
    //         }
    //         $avg = $sum / $apiPrices->count();
    //     }

    //     if ($avg === null) {
    //         // fallback: use yesterday’s TODAY price
    //         $yesterdayToday = Prices::query()
    //             ->where('productid = :pid: AND currency = :cur: AND ratetype = :rtype:')
    //             ->andWhere('DATE(effectivefrom) = :day:')
    //             ->bind([
    //                 'pid'   => $productId,
    //                 'cur'   => $currency,
    //                 'rtype' => Prices::RATETYPE_TODAY,
    //                 'day'   => $yesterday,
    //             ])
    //             ->execute()
    //             ->getFirst();

    //         $avg = $yesterdayToday ? $yesterdayToday->ratevalue : $this->getLatestByType($productId, $currency, Prices::RATETYPE_ADMIN)?->ratevalue;
    //     }

    //     $price = new Prices();
    //     $price->productid     = $productId;
    //     $price->ratetype      = Prices::RATETYPE_TODAY;
    //     $price->ratevalue     = $avg;
    //     $price->currency      = $currency;
    //     $price->sourcetype    = Prices::SOURCETYPE_CACHED;
    //     $price->sourceref     = 'EOD-cron';
    //     $price->markupbuy     = 0.0;
    //     $price->markupsell    = 0.0;
    //     $price->effectivefrom = date('Y-m-d 00:00:00');
    //     $price->createdat     = date('Y-m-d H:i:s');
    //     $price->save();

    //     return $price;
    // }


    
    /**
     * End-of-day "Today’s Price" logic with timezone and transaction safety.
     */
    public function generateTodaysPrice(int $productId, string $currency): ?Prices
    {
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');

        $db->begin();

        try {
            // Define business day: ends at 6 PM local time
            $timezone = new \DateTimeZone('Africa/Lagos');
            $now = new \DateTime('now', $timezone);

            // Determine yesterday's business day end
            $cutoff = (new \DateTime('now', $timezone))->setTime(18, 0, 0); // 6 PM

            if ($now < $cutoff) {
                $now->modify('-1 day');
            }
            $yesterday = $now->format('Y-m-d');

            // Get start and end of yesterday's business day
            $start = (new \DateTime("$yesterday 00:00:00", $timezone))->format('Y-m-d H:i:s');
            $end   = (new \DateTime("$yesterday 18:00:00", $timezone))->format('Y-m-d H:i:s');

            // Close any existing TODAY price for this product/currency
            $this->closeActivePrice($productId, Prices::RATETYPE_TODAY, $currency);

            // Fetch all REALTIME prices from yesterday's business window
            $apiPrices = Prices::query()
                ->where('productid = :pid: AND currency = :cur: AND ratetype = :rtype:')
                ->andWhere('effectivefrom BETWEEN :start: AND :end:')
                ->bind([
                    'pid'   => $productId,
                    'cur'   => $currency,
                    'rtype' => Prices::RATETYPE_REALTIME,
                    'start' => $start,
                    'end'   => $end,
                ])
                ->execute();

            // Calculate average
            $count = $apiPrices->count();
            if ($count === 0) {
                error_log("No API prices found for $productId in $currency on $yesterday");
                $db->rollback();
                return null;
            }

            $sum = 0;
            foreach ($apiPrices as $p) {
                $sum += $p->ratevalue;
            }
            $avg = $sum / $count;

            // Create new TODAY price
            $price = new Prices();
            $price->productid     = $productId;
            $price->ratetype      = Prices::RATETYPE_TODAY;
            $price->ratevalue     = $avg;
            $price->currency      = $currency;
            $price->sourcetype    = Prices::SOURCETYPE_CACHED;
            $price->sourceref     = "EOD-cron-$yesterday";
            $price->markupbuy     = "0.00";
            $price->markupsell    = "0.00";
            $price->effectivefrom = (new \DateTime("$yesterday 00:00:00", $timezone))->format('Y-m-d H:i:s');
            $price->createdat     = date('Y-m-d H:i:s'); // server time OK here

            if (!$price->save()) {
                $db->rollback();
                throw new Exception("Failed to save TODAY price: " . implode(', ', $price->getMessages()));
            }

            $db->commit();
            return $price;

        } catch (\Exception $e) {
            $db->rollback();
            error_log("generateTodaysPrice failed: " . $e->getMessage());
            return null;
        }
    }

    function getTodaysPrice($productId, $currency)
    {
        // Admin setting: what controls today's price?
        $controlType = Config::get('todays_price_source'); // 'realtime', 'admin', 'today'

        switch ($controlType) {
            case 'realtime':
                return Prices::findFirst([
                    'productid = ? AND ratetype = ? AND currency = ? AND effectiveto IS NULL',
                    'bind' => [$productId, Prices::RATETYPE_REALTIME, $currency]
                ]);

            case 'admin':
                return Prices::findFirst([
                    'productid = ? AND ratetype = ? AND currency = ? AND effectiveto IS NULL',
                    'bind' => [$productId, Prices::RATETYPE_ADMIN, $currency]
                ]);

            case 'today':
            default:
                return Prices::findFirst([
                    'productid = ? AND ratetype = ? AND currency = ? AND effectiveto IS NULL',
                    'bind' => [$productId, Prices::RATETYPE_TODAY, $currency]
                ]);
        }
    }

    /**
     * Close off the current active record for a product + ratetype + currency.
     * 
     * @param int    $productId
     * @param int    $rateType
     * @param string $currency
     * @param string|null $effectiveTime Time to close (defaults to now). If in the future, caller should use the same time as new effectiveFrom.
     * 
     * @return string|null The time used to close (so caller can reuse for opening), or null if no active found.
     */
    protected function closeActivePrice(int $productId, int $rateType, string $currency, ?string $effectiveTime = null): ?string
    {
        $effectiveTime = $effectiveTime ?? date('Y-m-d H:i:s');
        
        $active = Prices::findFirst([
            'conditions' => 'productid = :pid: AND ratetype = :rtype: AND currency = :cur: AND effectiveto IS NULL',
            'bind'       => [
                'pid'   => $productId,
                'rtype' => $rateType,
                'cur'   => $currency
            ],
            'order' => 'effectivefrom DESC'
        ]);

        if (!$active) {
            return null;
        }

        $active->effectiveto = $effectiveTime;
        $active->update();

        return $effectiveTime;
    }

    /**
     * Apply % markup to a base rate.
     */
    public function applyMarkup(float $basePrice, float $markupPercent): float
    {
        return $basePrice + ($basePrice * $markupPercent / 100);
    }

    /**
     * Get final BUY price (base + markup).
     */
    public function getBuyPrice(Prices $price): float
    {
        return $this->applyMarkup($price->ratevalue, $price->markupbuy);
    }

    /**
     * Get final SELL price (base ± markup).
     */
    public function getSellPrice(Prices $price): float
    {
        return $this->applyMarkup($price->ratevalue, $price->markupsell);
    }

    // === private helpers ===

    private function getLatestByType(int $productId, int $ratetype, string $currency): string
    {
        $price = Prices::findFirst([
            'conditions' => 'productid = ?1 AND ratetype = ?2 AND currency = ?3',
            'bind'       => [1 => $productId, 2 => $ratetype, 3 => $currency],
            'order'      => 'effectivefrom DESC'
        ]);

        return $price ? (float)$price->ratevalue : null;
    }
}