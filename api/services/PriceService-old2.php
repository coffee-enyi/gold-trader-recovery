<?php

namespace Services;

use Models\Prices;
use Exception;

class PriceService
{
    /**
     * Get all prices for a product in a currency.
     * Returns array with: realtime (API), admin, today.
     */
    public function getPricesForApp(int $productId, string $currency): array
    {
        return [
            'realtime' => $this->getLatestByType($productId, Prices::RATETYPE_REALTIME, $currency) ?? 0.0,
            'admin'    => $this->getLatestByType($productId, Prices::RATETYPE_ADMIN, $currency) ?? 0.0,
            'today'    => $this->getLatestByType($productId, Prices::RATETYPE_TODAY, $currency) ?? 0.0,
        ];
    }

    /**
     * Admin sets a manual price (ratetype = ADMIN)
     */
    public function setAdminPrice(
        int $productId,
        float $rateValue,
        string $currency,
        string $markupBuy,
        string $markupSell,
        int $adminUserId,
        ?string $effectiveTime = null
    ): Prices {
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

        // Generate unique public priceid
        $price->priceid = $this->generateUniquePriceId();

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
        $price->markupbuy     = '0.00';
        $price->markupsell    = '0.00';
        $price->effectivefrom = date('Y-m-d H:i:s');
        $price->createdat     = date('Y-m-d H:i:s');

        // Generate unique public priceid
        $price->priceid = $this->generateUniquePriceId();

        $price->save();
        return $price;
    }

    /**
     * End-of-day "Today’s Price" logic with timezone and transaction safety.
     */
    public function generateTodaysPrice(int $productId, string $currency): ?Prices
    {
        $di = \Phalcon\Di::getDefault();
        $db = $di->get('db');
        $db->begin();

        try {
            $timezone = new \DateTimeZone('Africa/Lagos');
            $now = new \DateTime('now', $timezone);
            $cutoff = (new \DateTime('now', $timezone))->setTime(18, 0, 0); // 6 PM

            if ($now < $cutoff) {
                $now->modify('-1 day');
            }
            $yesterday = $now->format('Y-m-d');
            $start = (new \DateTime("$yesterday 00:00:00", $timezone))->format('Y-m-d H:i:s');
            $end   = (new \DateTime("$yesterday 18:00:00", $timezone))->format('Y-m-d H:i:s');

            $this->closeActivePrice($productId, Prices::RATETYPE_TODAY, $currency);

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

            if ($apiPrices->count() === 0) {
                error_log("No API prices found for $productId in $currency on $yesterday");
                $db->rollback();
                return null;
            }

            $sum = 0;
            foreach ($apiPrices as $p) {
                $sum += $p->ratevalue;
            }
            $avg = $sum / $apiPrices->count();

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
            $price->createdat     = date('Y-m-d H:i:s');

            // Generate unique public priceid
            $price->priceid = $this->generateUniquePriceId();

            if (!$price->save()) {
                $db->rollback();
                throw new Exception("Failed to save TODAY price: " . implode(', ', $price->getMessages()));
            }

            $db->commit();
            return $price;

        } catch (Exception $e) {
            $db->rollback();
            error_log("generateTodaysPrice failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get a price by its public priceid (used in OrderService)
     */
    public function getById(int $priceid): ?Prices
    {
        return Prices::findFirst([
            'conditions' => 'priceid = :pid:',
            'bind' => ['pid' => $priceid]
        ]);
    }

    /**
     * Get the current "Today’s Price" based on admin config
     */
    public function getTodaysPrice(int $productId, string $currency): ?Prices
    {
        $controlType = $_ENV['TODAYS_PRICE_SOURCE'] ?? 'today'; // 'realtime', 'admin', 'today'

        $conditions = 'productid = :pid: AND currency = :cur: AND ratetype = :rtype: AND effectiveto IS NULL';
        $bind = [
            'pid' => $productId,
            'cur' => $currency,
        ];

        switch ($controlType) {
            case 'realtime':
                $bind['rtype'] = Prices::RATETYPE_REALTIME;
                break;
            case 'admin':
                $bind['rtype'] = Prices::RATETYPE_ADMIN;
                break;
            default:
                $bind['rtype'] = Prices::RATETYPE_TODAY;
                break;
        }

        return Prices::findFirst([
            'conditions' => $conditions,
            'bind' => $bind
        ]);
    }

    /**
     * Close off the current active record for a product + ratetype + currency.
     */
    protected function closeActivePrice(int $productId, int $rateType, string $currency, ?string $effectiveTime = null): ?string
    {
        $effectiveTime = $effectiveTime ?? date('Y-m-d H:i:s');

        $active = Prices::findFirst([
            'conditions' => 'productid = :pid: AND ratetype = :rtype: AND currency = :cur: AND effectiveto IS NULL',
            'bind' => [
                'pid' => $productId,
                'rtype' => $rateType,
                'cur' => $currency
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
        $markup = str_replace(',', '.', $price->markupbuy);
        return $this->applyMarkup($price->ratevalue, (float)$markup);
    }

    /**
     * Get final SELL price (base ± markup).
     */
    public function getSellPrice(Prices $price): float
    {
        $markup = str_replace(',', '.', $price->markupsell);
        return $this->applyMarkup($price->ratevalue, (float)$markup);
    }

    /**
     * Generate a unique public priceid (random, 10-digit)
     */
    private function generateUniquePriceId(): int
    {
        do {
            $priceid = random_int(1000000000, 2147483647);
        } while (
            Prices::count([
                'conditions' => 'priceid = :pid:',
                'bind' => ['pid' => $priceid]
            ]) > 0
        );
        return $priceid;
    }

    /**
     * Get latest active price by type (returns ratevalue or null)
     */
    private function getLatestByType(int $productId, int $ratetype, string $currency): ?float
    {
        $price = Prices::findFirst([
            'conditions' => 'productid = :pid: AND ratetype = :rtype: AND currency = :cur: AND effectiveto IS NULL',
            'bind' => [
                'pid' => $productId,
                'rtype' => $ratetype,
                'cur' => $currency
            ],
            'order' => 'effectivefrom DESC'
        ]);

        return $price ? (float)$price->ratevalue : null;
    }

    /**
     * Get the CURRENT customer-facing buy/sell rate for display only
     * (respects TODAYS_PRICE_SOURCE)
     */
    public function getCurrentCustomerRate(int $productId, string $currency): ?array
    {
        $price = $this->getTodaysPrice($productId, $currency); // respects config
        if (!$price) return null;

        return [
            'priceId' => $price->priceid,
            'rateValue' => $price->ratevalue,
            'buy' => $this->getBuyPrice($price),
            'sell' => $this->getSellPrice($price),
            'currency' => $price->currency,
            'source' => $this->getRateTypeLabel($price->ratetype),
            'updatedAt' => $price->effectivefrom
        ];
    }
}