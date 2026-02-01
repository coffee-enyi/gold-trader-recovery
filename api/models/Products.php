<?php

namespace Models;

class Products extends AaModel
{
    public $ai;               // Auto-increment PK (internal only)
    public $productid;        // Public-facing product ID (random/structured, exposed via API)
    public $status;           // 1=active, 2=inactive, 3=maintenance (soft delete / toggle visibility)
    public $productform;      // Form: bullion, coin, bar, gemstone, jewelry
    public $material;         // Material: gold, silver, platinum, diamond, ruby
    public $symbolcode;       // Symbol: XAU (gold), XAG (silver), BTC, etc.
    public $category;         // "precious_metal"
    public $varianttitle;     // Variant name, e.g., "1oz Coin", "10g Bar"
    public $shortname;        // Display name for UI (e.g., "Gold Coin")
    public $longname;         // Full product name (e.g., "24k Gold Coin – 1oz")
    public $codename;         // Internal codename, for system use
    public $shortdescription; // Brief marketing text
    public $longdescription;  // Full marketing description / product details
    public $sku;              // Stock keeping unit, auto-coined (symbolcode+varianttitle+last4 productid) or fallback (COD-VRT-4digitId)
    public $slug;             // URL slug (seo-friendly name)
    public $unit;             // Measurement unit: gram, ounce, piece
    public $purity;           // Purity measure (e.g., 999.9, 92.5%)
    public $weight;           // Weight per unit (e.g., 1oz = 31.1g)
    public $brandid;          // FK → Brand table (optional, if using brands)
    public $minorderquantity; // Minimum purchase quantity
    public $maxorderquantity; // Maximum purchase quantity
    public $instock;          // Boolean flag: currently in stock (1=yes, 0=no)
    public $backorderable;    // Boolean: allow backorders if stock runs out
    public $lowstockthreshold;// Alert level for low stock
    public $stockquantity;    // Current total quantity in stock (system-managed)
    public $visibility;       // Show/hide in catalog
    public $certification;    // Certification info (e.g., LBMA, GIA cert)
    public $taxclass;         // Tax category mapping
    public $vaultid;          // FK → Vaults.ai (default storage location if not delivered)
    public $propertiesjson;   // Custom properties. Admin will be allowed to name more properties and give values for this product in their dashboard, this is where that is save
    public $createdat;        // When created
    public $updatedat;        // When last updated

    // STATUS CODES
    const STATUS_ACTIVE      = 1;
    const STATUS_INACTIVE    = 2;
    const STATUS_MAINTENANCE = 3;

    /**
     * Create default Gold product (productid 1001) if it doesn't exist
     * Returns the product model instance or false on failure
     */
    public static function createDefaultGold(): ?self
    {
        // Check if default gold product already exists
        if (self::hasDefaultGold()) {
            return self::findByProductId(1001);
        }

        try {
            $product = new self();
            
            // Set basic product information
            $product->productid = 1001;
            $product->status = self::STATUS_ACTIVE;
            $product->productform = 'bullion';
            $product->material = 'gold';
            $product->symbolcode = 'XAU';
            $product->category = 'precious_metal';
            $product->varianttitle = 'Standard';
            $product->shortname = 'Gold Bar';
            $product->longname = '24K Gold Bar';
            $product->codename = 'XAU-BAR-STD';
            $product->shortdescription = '24-karat gold bullion bar, 99.99% purity, suitable for investment and delivery.';
            $product->longdescription = 'A standard gold bar minted to 99.99% purity. Stored in secure vaults and available for digital ownership or physical delivery in eligible quantities. Fully backed by physical reserves.';
            $product->sku = 'XAU-BAR-STD-1001';
            $product->slug = '24k-gold-bar';
            $product->unit = 'gram';
            $product->purity = '99.99%';
            $product->weight = 1.0;
            $product->brandid = null;
            $product->minorderquantity = 1.0;
            $product->maxorderquantity = 1000.0;
            $product->instock = 1;
            $product->backorderable = 0;
            $product->lowstockthreshold = 50.0;
            $product->stockquantity = 5000.0;
            $product->visibility = 1;
            $product->certification = 'LBMA';
            $product->taxclass = 'precious_metals_vat_7_5';
            $product->vaultid = 1;
            
            // Set current timestamps
            $now = date('Y-m-d H:i:s');
            $product->createdat = $now;
            $product->updatedat = $now;
            
            // Build the properties JSON with charge rules and other metadata (camelCase)
            $properties = [
                'chargeRules' => [
                    [
                        'id' => self::generateChargeRuleId('delivery'),
                        'type' => 'delivery',
                        'description' => 'Standard Delivery Fee',
                        'calculation' => 'flat',
                        'amount' => 50.00,
                        'minCharge' => 25.00,
                        'maxCharge' => 200.00,
                        'mandatory' => false,
                        'active' => true
                    ],
                    [
                        'id' => self::generateChargeRuleId('delivery'),
                        'type' => 'delivery',
                        'description' => 'Weight-Based Delivery',
                        'calculation' => 'perGram',
                        'ratePerGram' => 3.00,
                        'minCharge' => 25.00,
                        'maxCharge' => 200.00,
                        'mandatory' => false,
                        'active' => true
                    ],
                    [
                        'id' => self::generateChargeRuleId('storage'),
                        'type' => 'storage',
                        'description' => 'Monthly Storage Fee',
                        'calculation' => 'perGram',
                        'ratePerGram' => 2.50,
                        'minCharge' => 10.00,
                        'maxCharge' => 100.00,
                        'frequency' => 'monthly',
                        'mandatory' => true,
                        'active' => true
                    ],
                    [
                        'id' => self::generateChargeRuleId('tax'),
                        'type' => 'tax',
                        'description' => 'VAT',
                        'calculation' => 'percentage',
                        'rate' => 7.5,
                        'appliesTo' => 'subtotal',
                        'mandatory' => true,
                        'active' => true,
                        'recordOnly' => true,
                        'autoCalculate' => false
                    ]
                ],
                'delivery' => [
                    'allowed' => true,
                    'minBlock' => 10.0,
                    'handlingTimeDays' => 3
                ],
                'custody' => [
                    'insuranceRate' => 0.05,
                    'valuationSource' => 'livePriceFeed'
                ],
                'media' => [
                    'primaryImage' => 'https://cdn.example.com/gold-bar-sealed.jpg',
                    'gallery' => [
                        'https://cdn.example.com/gold-bar-sealed.jpg',
                        'https://cdn.example.com/lbma-cert.jpg'
                    ],
                    'certifications' => [
                        'https://cdn.example.com/lbma-cert.jpg'
                    ]
                ],
                'attributes' => [
                    'grade' => '24K',
                    'fineness' => '999.9',
                    'form' => 'bar',
                    'suitableForDelivery' => true,
                    'suitableForGifting' => true,
                    'blockSizes' => [10, 50, 100]
                ]
            ];
            
            $product->propertiesjson = json_encode($properties);
            
            // Save the product
            if ($product->save()) {
                return $product;
            } else {
                // Log the error if save fails
                error_log('Failed to create default Gold product: ' . implode(', ', $product->getMessages()));
                return null;
            }
            
        } catch (\Exception $e) {
            error_log('Exception creating default Gold product: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if default gold product (1001) exists
     */
    public static function hasDefaultGold(): bool
    {
        return self::count([
            'conditions' => 'productid = ?0 AND material = ?1 AND status = ?2',
            'bind' => [1001, 'gold', self::STATUS_ACTIVE]
        ]) > 0;
    }

    /**
     * Find product by productid (public ID)
     */
    public static function findByProductId($productid)
    {
        return self::findFirst([
            'conditions' => 'productid = ?0',
            'bind' => [$productid]
        ]);
    }

    /**
     * Ensure default Gold product exists - safe to call multiple times
     * Returns the product model instance or null if creation failed
     */
    public static function ensureDefaultGold(): ?self
    {
        $existingProduct = self::findByProductId(1001);
        if ($existingProduct) {
            return $existingProduct;
        }
        
        return self::createDefaultGold();
    }

    // ───────────────────────────────
    // CHARGE RULES MANAGEMENT (Updated for camelCase)
    // ───────────────────────────────

    /**
     * Get all charge rules for this product
     */
    public function getChargeRules(): array
    {
        $properties = json_decode($this->propertiesjson, true) ?? [];
        return $properties['chargeRules'] ?? [];
    }

    /**
     * Set/update charge rules for this product
     */
    public function setChargeRules(array $chargeRules): bool
    {
        $properties = json_decode($this->propertiesjson, true) ?? [];
        $properties['chargeRules'] = $chargeRules;
        $this->propertiesjson = json_encode($properties);
        $this->updatedat = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Add or update a specific charge rule
     */
    public function upsertChargeRule(array $newRule): bool
    {
        $chargeRules = $this->getChargeRules();
        $found = false;
        
        foreach ($chargeRules as &$rule) {
            if ($rule['id'] === $newRule['id']) {
                $rule = $newRule;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $chargeRules[] = $newRule;
        }
        
        return $this->setChargeRules($chargeRules);
    }

    /**
     * Remove a charge rule by ID
     */
    public function removeChargeRule(string $ruleId): bool
    {
        $chargeRules = $this->getChargeRules();
        $newRules = array_filter($chargeRules, function($rule) use ($ruleId) {
            return $rule['id'] !== $ruleId;
        });
        
        return $this->setChargeRules(array_values($newRules));
    }

    /**
     * Get a specific charge rule by type
     */
    public function getChargeRuleByType(string $type): ?array
    {
        $chargeRules = $this->getChargeRules();
        
        foreach ($chargeRules as $rule) {
            if ($rule['type'] === $type) {
                return $rule;
            }
        }
        
        return null;
    }

    /**
     * Get a specific charge rule by ID
     */
    public function getChargeRuleById(string $ruleId): ?array
    {
        $chargeRules = $this->getChargeRules();
        
        foreach ($chargeRules as $rule) {
            if ($rule['id'] === $ruleId) {
                return $rule;
            }
        }
        
        return null;
    }

    /**
     * Validate charge rule structure (All 3 types, but tax has special rules)
     */
    public static function validateChargeRule(array $rule): array
    {
        $errors = [];

        // Required fields
        $required = ['id', 'type', 'description', 'calculation'];
        foreach ($required as $field) {
            if (empty($rule[$field])) {
                $errors[] = "Missing required field: {$field}";
            }
        }

        // Type validation (All 3 types allowed)
        $validTypes = ['delivery', 'storage', 'tax'];
        if (!in_array($rule['type'], $validTypes)) {
            $errors[] = "Invalid type: {$rule['type']}. Must be: " . implode(', ', $validTypes);
        }

        // Calculation validation
        $validCalculations = ['flat', 'perGram', 'percentage'];
        if (!in_array($rule['calculation'], $validCalculations)) {
            $errors[] = "Invalid calculation: {$rule['calculation']}. Must be: " . implode(', ', $validCalculations);
        }

        // Delivery & Storage validations
        if (in_array($rule['type'], ['delivery', 'storage'])) {
            // Rate validation for perGram
            if ($rule['calculation'] === 'perGram' && !isset($rule['ratePerGram'])) {
                $errors[] = "Missing ratePerGram for perGram calculation";
            }

            // Amount validation for flat
            if ($rule['calculation'] === 'flat' && !isset($rule['amount'])) {
                $errors[] = "Missing amount for flat calculation";
            }

            // Frequency required for storage
            if ($rule['type'] === 'storage' && !isset($rule['frequency'])) {
                $errors[] = "Missing frequency for storage charge";
            }
        }

        // Tax validations
        if ($rule['type'] === 'tax') {
            // Rate required for percentage
            if ($rule['calculation'] === 'percentage' && !isset($rule['rate'])) {
                $errors[] = "Missing rate for percentage calculation";
            }

            // AppliesTo field for documentation
            if (!isset($rule['appliesTo'])) {
                $errors[] = "Missing appliesTo for tax charge";
            }
        }

        return $errors;
    }

    /**
     * Generate a new charge rule ID
     */
    public static function generateChargeRuleId(string $type): string
    {
        $prefix = strtoupper($type);
        $timestamp = date('Ymd-His');
        $random = bin2hex(random_bytes(2));
        return "{$prefix}-{$timestamp}-{$random}";
    }

    /**
     * Get charge rules summary for admin UI
     */
    public function getChargeRulesSummary(): array
    {
        $chargeRules = $this->getChargeRules();
        $summary = [];

        foreach ($chargeRules as $rule) {
            $summary[] = [
                'id' => $rule['id'],
                'type' => $rule['type'],
                'description' => $rule['description'],
                'calculation' => $rule['calculation'],
                'rate' => $rule['rate'] ?? null,
                'amount' => $rule['amount'] ?? null,
                'minCharge' => $rule['minCharge'] ?? null,
                'maxCharge' => $rule['maxCharge'] ?? null,
                'frequency' => $rule['frequency'] ?? null,
                'mandatory' => $rule['mandatory'] ?? true,
                'active' => $rule['active'] ?? true
            ];
        }

        return $summary;
    }

    /**
     * Check if product has specific charge type
     */
    public function hasChargeType(string $type): bool
    {
        return $this->getChargeRuleByType($type) !== null;
    }

    /**
     * Enable/disable a charge rule
     */
    public function setChargeRuleActive(string $ruleId, bool $active): bool
    {
        $chargeRules = $this->getChargeRules();
        $updated = false;
        
        foreach ($chargeRules as &$rule) {
            if ($rule['id'] === $ruleId) {
                $rule['active'] = $active;
                $updated = true;
                break;
            }
        }
        
        if ($updated) {
            return $this->setChargeRules($chargeRules);
        }
        
        return false;
    }

    /**
     * Get only active charge rules
     */
    public function getActiveChargeRules(): array
    {
        $chargeRules = $this->getChargeRules();
        return array_filter($chargeRules, function($rule) {
            return ($rule['active'] ?? true) === true;
        });
    }

    // ───────────────────────────────
    // BULK OPERATIONS
    // ───────────────────────────────

    /**
     * Copy charge rules from another product
     */
    public function copyChargeRulesFrom(Products $sourceProduct): bool
    {
        $sourceRules = $sourceProduct->getChargeRules();
        
        // Generate new IDs to avoid conflicts
        foreach ($sourceRules as &$rule) {
            $rule['id'] = self::generateChargeRuleId($rule['type']);
        }
        
        return $this->setChargeRules($sourceRules);
    }

    /**
     * Reset charge rules to default template (DELIVERY + STORAGE + TAX for records)
     */
    public function resetChargeRulesToDefault(): bool
    {
        $defaultRules = [
            // Delivery - Flat rate
            [
                'id' => self::generateChargeRuleId('delivery'),
                'type' => 'delivery',
                'description' => 'Standard Delivery Fee',
                'calculation' => 'flat',
                'amount' => 50.00,
                'minCharge' => 25.00,
                'maxCharge' => 200.00,
                'mandatory' => false,
                'active' => true
            ],
            // Delivery - Per gram  
            [
                'id' => self::generateChargeRuleId('delivery'),
                'type' => 'delivery',
                'description' => 'Weight-Based Delivery',
                'calculation' => 'perGram',
                'ratePerGram' => 3.00,
                'minCharge' => 25.00,
                'maxCharge' => 200.00,
                'mandatory' => false,
                'active' => true
            ],
            // Storage - Monthly
            [
                'id' => self::generateChargeRuleId('storage'),
                'type' => 'storage',
                'description' => 'Monthly Storage Fee',
                'calculation' => 'perGram',
                'ratePerGram' => 2.50,
                'minCharge' => 10.00,
                'maxCharge' => 100.00,
                'frequency' => 'monthly',
                'mandatory' => true,
                'active' => true
            ],
            // Tax - For record purposes (not auto-calculated)
            [
                'id' => self::generateChargeRuleId('tax'),
                'type' => 'tax',
                'description' => 'VAT',
                'calculation' => 'percentage',
                'rate' => 7.5,
                'appliesTo' => 'subtotal',
                'mandatory' => true,
                'active' => true,
                'recordOnly' => true, // Flag to indicate this is for records
                'autoCalculate' => false // Not automatically calculated by system
            ]
        ];

        return $this->setChargeRules($defaultRules);
    }
}