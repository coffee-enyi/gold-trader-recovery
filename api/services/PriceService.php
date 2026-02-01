<?php

namespace Services;

use Models\Prices;
//use AaService;
//use Services\AaService;

class PriceService extends AaService
{
    public function onConstruct()
    {
        // Ready for DI injection
    }

    /**
     * Get real-time, admin, today prices for app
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
     * Set manual admin price
     */
    public function setAdminPrice(int $productId, float $rateValue, string $currency, string $markupBuy, string $markupSell, int $adminUserId, ?string $effectiveTime = null): Prices
    {
        $effectiveTime = $this->closeActivePrice($productId, Prices::RATETYPE_ADMIN, $currency, $effectiveTime);

        $price = new Prices();
        $price->productid = $productId;
        $price->ratetype = Prices::RATETYPE_ADMIN;
        $price->ratevalue = $rateValue;
        $price->currency = $currency;
        $price->sourcetype = Prices::SOURCETYPE_MANUAL;
        $price->sourceref = "admin:$adminUserId";
        $price->markupbuy = $markupBuy;
        $price->markupsell = $markupSell;
        $price->effectivefrom = $effectiveTime ?? $this->nowtime();
        $price->createdat = $this->nowtime();
        $price->priceid = $this->generateUniquePriceId();

        if (!$price->save()) {
            throw new \Exception("Failed to save admin price: " . implode(', ', $price->getMessages()));
        }

        return $price;
    }

    /**
     * Set API price (cron)
     */
    public function setApiPrice(int $productId, float $rateValue, string $currency, string $sourceRef = null): Prices
    {
        $this->closeActivePrice($productId, Prices::RATETYPE_REALTIME, $currency);

        $price = new Prices();
        $price->productid = $productId;
        $price->ratetype = Prices::RATETYPE_REALTIME;
        $price->ratevalue = $rateValue;
        $price->currency = $currency;
        $price->sourcetype = Prices::SOURCETYPE_API;
        $price->sourceref = $sourceRef ?? 'cron';
        $price->markupbuy = '0.00';
        $price->markupsell = '0.00';
        $price->effectivefrom = $this->nowtime();
        $price->createdat = $this->nowtime();
        $price->priceid = $this->generateUniquePriceId();

        if (!$price->save()) {
            throw new \Exception("Failed to save API price: " . implode(', ', $price->getMessages()));
        }

        return $price;
    }

    /**
     * Generate TODAY price from yesterday's average
     */
    public function generateTodaysPrice(int $productId, string $currency): ?Prices
    {
        $db = $this->db;
        $db->begin();

        try {
            $timezone = new \DateTimeZone('Africa/Lagos');
            $now = new \DateTime('now', $timezone);
            $cutoff = (new \DateTime('now', $timezone))->setTime(18, 0, 0);

            if ($now < $cutoff) {
                $now->modify('-1 day');
            }

            $yesterday = $now->format('Y-m-d');
            $start = (new \DateTime("$yesterday 00:00:00", $timezone))->format('Y-m-d H:i:s');
            $end = (new \DateTime("$yesterday 18:00:00", $timezone))->format('Y-m-d H:i:s');

            $this->closeActivePrice($productId, Prices::RATETYPE_TODAY, $currency);

            $apiPrices = Prices::query()
                ->where('productid = :pid:')
                ->andWhere('currency = :cur:')
                ->andWhere('ratetype = :rtype:')
                ->andWhere('effectivefrom BETWEEN :start: AND :end:')
                ->bind([
                    'pid' => $productId,
                    'cur' => $currency,
                    'rtype' => Prices::RATETYPE_REALTIME,
                    'start' => $start,
                    'end' => $end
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
            $price->productid = $productId;
            $price->ratetype = Prices::RATETYPE_TODAY;
            $price->ratevalue = $avg;
            $price->currency = $currency;
            $price->sourcetype = Prices::SOURCETYPE_CACHED;
            $price->sourceref = "EOD-cron-$yesterday";
            $price->markupbuy = "0.00";
            $price->markupsell = "0.00";
            $price->effectivefrom = (new \DateTime("$yesterday 00:00:00", $timezone))->format('Y-m-d H:i:s');
            $price->createdat = $this->nowtime();
            $price->priceid = $this->generateUniquePriceId();

            if (!$price->save()) {
                $db->rollback();
                throw new \Exception("Failed to save TODAY price: " . implode(', ', $price->getMessages()));
            }

            $db->commit();
            return $price;
        } catch (\Exception $e) {
            $db->rollback();
            error_log("generateTodaysPrice failed: " . $e->getMessage());
            return null;
        }
    }

    public function getById(int $priceid): ?Prices
    {
        return Prices::findFirst(['conditions' => 'priceid = :pid:', 'bind' => ['pid' => $priceid]]);
    }

    public function getTodaysPrice(int $productId, string $currency): ?Prices
    {
        $controlType = $_ENV['TODAYS_PRICE_SOURCE'] ?? 'today';

        $conditions = 'productid = :pid: AND currency = :cur: AND ratetype = :rtype: AND effectiveto IS NULL';
        $bind = ['pid' => $productId, 'cur' => $currency];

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

        return Prices::findFirst(['conditions' => $conditions, 'bind' => $bind]);
    }

    protected function closeActivePrice(int $productId, int $rateType, string $currency, ?string $effectiveTime = null): ?string
    {
        $effectiveTime = $effectiveTime ?? $this->nowtime();

        $active = Prices::findFirst([
            'conditions' => 'productid = :pid: AND ratetype = :rtype: AND currency = :cur: AND effectiveto IS NULL',
            'bind' => ['pid' => $productId, 'rtype' => $rateType, 'cur' => $currency],
            'order' => 'effectivefrom DESC'
        ]);

        if (!$active) {
            return null;
        }

        $active->effectiveto = $effectiveTime;
        $active->update();

        return $effectiveTime;
    }

    public function applyMarkup(float $basePrice, float $markupPercent): float
    {
        return $basePrice + ($basePrice * $markupPercent / 100);
    }

    public function getBuyPrice(Prices $price): float
    {
        $markup = str_replace(',', '.', $price->markupbuy);
        return $this->applyMarkup($price->ratevalue, (float)$markup);
    }

    public function getSellPrice(Prices $price): float
    {
        $markup = str_replace(',', '.', $price->markupsell);
        return $this->applyMarkup($price->ratevalue, (float)$markup);
    }

    private function generateUniquePriceId(): int
    {
        do {
            $priceid = random_int(1000000000, 2147483647);
        } while (Prices::count(['conditions' => 'priceid = :pid:', 'bind' => ['pid' => $priceid]]) > 0);
        return $priceid;
    }

    private function getLatestByType(int $productId, int $ratetype, string $currency): ?float
    {
        $price = Prices::findFirst([
            'conditions' => 'productid = :pid: AND ratetype = :rtype: AND currency = :cur: AND effectiveto IS NULL',
            'bind' => ['pid' => $productId, 'rtype' => $ratetype, 'cur' => $currency],
            'order' => 'effectivefrom DESC'
        ]);
        return $price ? (float)$price->ratevalue : null;
    }

    public function getCurrentCustomerRate(int $productId, string $currency): ?array
    {
        $price = $this->getTodaysPrice($productId, $currency);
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

    private function getRateTypeLabel(int $type): string
    {
        return match($type) {
            Prices::RATETYPE_REALTIME => 'realtime',
            Prices::RATETYPE_ADMIN => 'admin',
            Prices::RATETYPE_TODAY => 'today',
            default => 'unknown'
        };
    }
}