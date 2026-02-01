-- Adminer 4.8.1 MySQL 5.7.44 dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `admin_settings`;
CREATE TABLE `admin_settings` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `settingkey` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `settingvalue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`),
  UNIQUE KEY `settingkey` (`settingkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `card_balance`;
CREATE TABLE `card_balance` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userfk` int(10) unsigned NOT NULL,
  `cardnumber` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cardtoken` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `balance` bigint(20) unsigned NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime DEFAULT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `deliveries`;
CREATE TABLE `deliveries` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `deliveryid` int(10) unsigned NOT NULL,
  `orderfk` int(10) unsigned NOT NULL,
  `userfk` int(10) unsigned NOT NULL,
  `holdingfk` int(10) unsigned NOT NULL,
  `addressjson` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `estimateddays` tinyint(3) unsigned DEFAULT NULL,
  `trackingcode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `delivery_items`;
CREATE TABLE `delivery_items` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `deliveryid` int(10) unsigned NOT NULL,
  `holdingid` int(10) unsigned NOT NULL,
  `productid` int(10) unsigned NOT NULL,
  `quantity` decimal(10,4) NOT NULL,
  `vaultfk` smallint(6) unsigned DEFAULT NULL,
  `status` tinyint(3) unsigned NOT NULL DEFAULT '1',
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `holdings`;
CREATE TABLE `holdings` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `holdingid` int(10) unsigned NOT NULL,
  `userfk` int(10) unsigned NOT NULL,
  `productfk` int(10) unsigned NOT NULL,
  `vaultfk` smallint(5) unsigned NOT NULL,
  `quantity` decimal(15,6) NOT NULL,
  `acquisitionvalue` bigint(20) NOT NULL COMMENT 'Stored ×1000 (e.g., $45.00 = 45000)',
  `costbasisperunit` bigint(20) NOT NULL COMMENT 'Price per unit ×1000',
  `acquiredat` datetime NOT NULL,
  `reference` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sourcetype` tinyint(3) unsigned DEFAULT '1',
  `status` tinyint(3) unsigned DEFAULT '1',
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`),
  KEY `idx_user_product` (`userfk`,`productfk`),
  KEY `idx_vault` (`vaultfk`),
  KEY `idx_status` (`status`),
  KEY `idx_acquiredat` (`acquiredat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `holding_charges`;
CREATE TABLE `holding_charges` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chargeid` int(10) unsigned NOT NULL,
  `holdingfk` int(10) unsigned NOT NULL,
  `holdingid` int(10) unsigned NOT NULL,
  `userid` int(10) unsigned NOT NULL,
  `productid` int(10) unsigned NOT NULL,
  `vaultid` smallint(5) unsigned NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AED',
  `type` tinyint(2) unsigned NOT NULL,
  `enddate` date DEFAULT NULL,
  `starttime` datetime NOT NULL,
  `lasttime` datetime DEFAULT NULL,
  `nexttime` datetime DEFAULT NULL,
  `timescharged` smallint(5) unsigned NOT NULL DEFAULT '0',
  `accruedamount` bigint(20) NOT NULL DEFAULT '0',
  `status` tinyint(2) unsigned NOT NULL DEFAULT '1',
  `activekey` tinyint(1) NOT NULL DEFAULT '1',
  `detailsjson` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `batchid` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `processinglock` datetime DEFAULT NULL,
  `createdat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `holding_charges` (`ai`, `chargeid`, `holdingfk`, `holdingid`, `userid`, `productid`, `vaultid`, `currency`, `type`, `enddate`, `starttime`, `lasttime`, `nexttime`, `timescharged`, `accruedamount`, `status`, `activekey`, `detailsjson`, `batchid`, `processinglock`, `createdat`, `updatedat`) VALUES
(1,	907450699,	1,	1003,	2003,	3003,	4003,	'AED',	3,	NULL,	'2025-10-15 12:02:38',	NULL,	'2025-11-15 12:02:38',	0,	0,	1,	1,	'{\"version\":\"1.0\",\"created_at\":\"2025-10-15 12:02:38\",\"source\":\"mock_testing\",\"current_rule\":{\"id\":\"STORAGE-2025-001\",\"type\":\"storage\",\"calculation\":\"per_gram\",\"rate_per_gram\":2.5,\"min_charge\":10,\"max_charge\":100,\"frequency\":\"monthly\"},\"rule_history\":[],\"charge_history\":[]}',	NULL,	NULL,	'2025-10-15 12:02:38',	'2025-10-15 12:02:38'),
(2,	987110535,	1,	1004,	2004,	3004,	4004,	'AED',	3,	NULL,	'2025-10-15 12:12:10',	NULL,	'2025-10-15 12:12:10',	0,	0,	1,	1,	'{\"version\":\"1.0\",\"created_at\":\"2025-10-15 12:12:10\",\"source\":\"mock_testing\",\"current_rule\":{\"id\":\"STORAGE-2025-001\",\"type\":\"storage\",\"calculation\":\"per_gram\",\"rate_per_gram\":2.5,\"min_charge\":10,\"max_charge\":100,\"frequency\":\"monthly\"},\"rule_history\":[],\"charge_history\":[]}',	'CHARGE-20251015193552',	NULL,	'2025-10-15 12:12:10',	'2025-10-15 19:35:52'),
(3,	902108812,	1,	1005,	2005,	3005,	4005,	'AED',	3,	NULL,	'2025-10-15 12:13:03',	NULL,	'2025-11-15 12:13:03',	0,	0,	1,	1,	'{\"version\":\"1.0\",\"created_at\":\"2025-10-15 12:13:03\",\"source\":\"mock_testing\",\"current_rule\":{\"id\":\"STORAGE-2025-001\",\"type\":\"storage\",\"calculation\":\"per_gram\",\"rate_per_gram\":2.5,\"min_charge\":10,\"max_charge\":100,\"frequency\":\"monthly\"},\"rule_history\":[],\"charge_history\":[]}',	NULL,	NULL,	'2025-10-15 12:13:03',	'2025-10-15 12:13:03'),
(4,	923913794,	1,	1006,	2006,	3006,	4006,	'AED',	3,	NULL,	'2025-10-15 12:13:19',	NULL,	'2025-10-15 12:13:19',	0,	0,	1,	1,	'{\"version\":\"1.0\",\"created_at\":\"2025-10-15 12:13:19\",\"source\":\"mock_testing\",\"current_rule\":{\"id\":\"STORAGE-2025-001\",\"type\":\"storage\",\"calculation\":\"per_gram\",\"rate_per_gram\":2.5,\"min_charge\":10,\"max_charge\":100,\"frequency\":\"monthly\"},\"rule_history\":[],\"charge_history\":[]}',	NULL,	NULL,	'2025-10-15 12:13:19',	'2025-10-15 12:14:39'),
(5,	961494846,	1,	1007,	2007,	3007,	4007,	'AED',	3,	NULL,	'2025-10-15 12:13:58',	NULL,	'2025-11-15 12:13:58',	0,	0,	1,	1,	'{\"version\":\"1.0\",\"created_at\":\"2025-10-15 12:13:58\",\"source\":\"mock_testing\",\"current_rule\":{\"id\":\"STORAGE-2025-001\",\"type\":\"storage\",\"calculation\":\"per_gram\",\"rate_per_gram\":2.5,\"min_charge\":10,\"max_charge\":100,\"frequency\":\"monthly\"},\"rule_history\":[],\"charge_history\":[]}',	NULL,	NULL,	'2025-10-15 12:13:58',	'2025-10-15 12:13:58');

DROP TABLE IF EXISTS `holding_movements`;
CREATE TABLE `holding_movements` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `movementid` int(10) unsigned NOT NULL,
  `userid` int(10) unsigned NOT NULL,
  `productid` int(10) unsigned NOT NULL,
  `holdingid` int(10) unsigned NOT NULL,
  `sourcetype` tinyint(3) unsigned NOT NULL,
  `destinationtype` tinyint(3) unsigned NOT NULL,
  `quantity` decimal(15,6) NOT NULL,
  `action` tinyint(3) unsigned NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `referencetype` tinyint(3) unsigned DEFAULT NULL,
  `reference` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detailsjson` text COLLATE utf8mb4_unicode_ci,
  `createdat` datetime NOT NULL,
  PRIMARY KEY (`ai`),
  UNIQUE KEY `movementid` (`movementid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `orderid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userfk` int(10) unsigned NOT NULL,
  `productfk` int(10) unsigned NOT NULL,
  `type` tinyint(3) NOT NULL,
  `quantity` decimal(15,6) NOT NULL,
  `priceid` int(10) unsigned NOT NULL,
  `totalamount` bigint(20) NOT NULL COMMENT 'Stored ×1000 (e.g., $120.50 = 120500)',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paymentmethod` tinyint(3) NOT NULL,
  `deliveryrequired` tinyint(1) NOT NULL DEFAULT '0',
  `status` tinyint(3) NOT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `prices`;
CREATE TABLE `prices` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `priceid` int(10) unsigned NOT NULL,
  `productid` int(10) unsigned NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `ratetype` tinyint(3) NOT NULL,
  `ratevalue` decimal(20,8) NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sourcetype` tinyint(3) NOT NULL,
  `sourceref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `markupbuy` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT '0.00',
  `markupsell` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT '0.00',
  `effectivefrom` datetime NOT NULL,
  `effectiveto` datetime DEFAULT NULL,
  `createdat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ai`),
  KEY `idx_lookup` (`productid`,`ratetype`,`currency`,`effectivefrom`),
  KEY `idx_active_price_lookup` (`productid`,`currency`,`ratetype`,`effectiveto`),
  KEY `priceid` (`priceid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `prices` (`ai`, `priceid`, `productid`, `status`, `ratetype`, `ratevalue`, `currency`, `sourcetype`, `sourceref`, `markupbuy`, `markupsell`, `effectivefrom`, `effectiveto`, `createdat`) VALUES
(1,	0,	222,	0,	2,	224.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:26:49',	'2025-09-05 07:28:53',	'2025-09-05 07:26:49'),
(2,	0,	222,	0,	2,	224.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:28:53',	'2025-09-05 07:29:59',	'2025-09-05 07:28:53'),
(3,	0,	222,	0,	2,	224.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:29:59',	'2025-09-05 07:30:29',	'2025-09-05 07:29:59'),
(4,	0,	222,	0,	2,	224.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:30:29',	'2025-09-05 07:30:29',	'2025-09-05 07:30:29'),
(5,	0,	222,	0,	2,	224.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:30:29',	'2025-09-05 07:30:30',	'2025-09-05 07:30:29'),
(6,	0,	222,	0,	2,	224.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:30:30',	NULL,	'2025-09-05 07:30:30'),
(7,	0,	222,	0,	1,	224.00000000,	'NGN',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 07:40:04',	'2025-09-05 07:41:00',	'2025-09-05 07:40:04'),
(8,	0,	222,	0,	1,	224.00000000,	'NGN',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 07:41:00',	'2025-09-05 07:41:53',	'2025-09-05 07:41:00'),
(9,	0,	222,	0,	1,	224.98766670,	'NGN',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 07:41:53',	'2025-09-05 07:42:47',	'2025-09-05 07:41:53'),
(10,	0,	222,	0,	1,	224.98766680,	'NGN',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 07:42:47',	'2025-09-05 08:47:00',	'2025-09-05 07:42:47'),
(11,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:43:46',	'2025-09-05 07:51:39',	'2025-09-05 07:43:46'),
(12,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:51:39',	'2025-09-05 07:54:00',	'2025-09-05 07:51:39'),
(13,	0,	444,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:53:17',	NULL,	'2025-09-05 07:53:17'),
(14,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:54:00',	'2025-09-05 07:56:49',	'2025-09-05 07:54:00'),
(15,	0,	333,	0,	2,	554.00000000,	'USD',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:54:40',	'2025-09-05 08:40:51',	'2025-09-05 07:54:40'),
(16,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 07:56:49',	'2025-09-05 08:39:35',	'2025-09-05 07:56:49'),
(17,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 08:39:35',	'2025-09-05 08:40:11',	'2025-09-05 08:39:35'),
(18,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 08:40:11',	'2025-09-05 08:40:12',	'2025-09-05 08:40:11'),
(19,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 08:40:12',	'2025-09-05 08:40:13',	'2025-09-05 08:40:12'),
(20,	0,	333,	0,	2,	554.00000000,	'NGN',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 08:40:13',	NULL,	'2025-09-05 08:40:13'),
(21,	0,	333,	0,	2,	554.00000000,	'USD',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 08:40:51',	'2025-09-05 11:43:19',	'2025-09-05 08:40:51'),
(22,	0,	333,	0,	2,	554.00000000,	'USD',	2,	'admin:1001',	'10',	'15.34',	'2025-09-05 11:43:19',	NULL,	'2025-09-05 08:43:19'),
(23,	0,	222,	0,	1,	224.98766680,	'NGN',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 08:47:00',	NULL,	'2025-09-05 08:47:00'),
(24,	0,	222,	0,	1,	224.98766680,	'USD',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 08:48:30',	'2025-09-05 08:49:37',	'2025-09-05 08:48:30'),
(25,	0,	222,	0,	1,	224.98766680,	'AED',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 08:49:15',	NULL,	'2025-09-05 08:49:15'),
(26,	0,	222,	0,	1,	224.98766680,	'USD',	1,	'https://malagbini.co.uk/api-call?key=idf84u48ru4',	'0',	'0',	'2025-09-05 08:49:37',	NULL,	'2025-09-05 08:49:37');

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `productid` int(10) unsigned NOT NULL,
  `status` tinyint(2) unsigned NOT NULL DEFAULT '1',
  `productform` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `material` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `symbolcode` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `varianttitle` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shortname` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `longname` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codename` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shortdescription` text COLLATE utf8mb4_unicode_ci,
  `longdescription` text COLLATE utf8mb4_unicode_ci,
  `sku` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purity` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `weight` decimal(12,6) NOT NULL,
  `brandid` int(10) unsigned DEFAULT NULL,
  `minorderquantity` decimal(10,6) NOT NULL DEFAULT '1.000000',
  `maxorderquantity` decimal(10,6) NOT NULL DEFAULT '1000.000000',
  `instock` tinyint(1) NOT NULL DEFAULT '1',
  `backorderable` tinyint(1) NOT NULL DEFAULT '0',
  `lowstockthreshold` decimal(10,6) NOT NULL DEFAULT '50.000000',
  `stockquantity` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `visibility` tinyint(1) NOT NULL DEFAULT '1',
  `certification` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taxclass` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vaultid` int(10) unsigned NOT NULL,
  `propertiesjson` text COLLATE utf8mb4_unicode_ci,
  `createdat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ai`),
  UNIQUE KEY `productid` (`productid`),
  UNIQUE KEY `sku` (`sku`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `products` (`ai`, `productid`, `status`, `productform`, `material`, `symbolcode`, `category`, `varianttitle`, `shortname`, `longname`, `codename`, `shortdescription`, `longdescription`, `sku`, `slug`, `unit`, `purity`, `weight`, `brandid`, `minorderquantity`, `maxorderquantity`, `instock`, `backorderable`, `lowstockthreshold`, `stockquantity`, `visibility`, `certification`, `taxclass`, `vaultid`, `propertiesjson`, `createdat`, `updatedat`) VALUES
(1,	1001,	1,	'bullion',	'gold',	'XAU',	'precious_metal',	'Standard',	'Gold Bar',	'24K Gold Bar',	'XAU-BAR-STD',	'24-karat gold bullion bar, 99.99% purity, suitable for investment and delivery.',	'A standard gold bar minted to 99.99% purity. Stored in secure vaults and available for digital ownership or physical delivery in eligible quantities. Fully backed by physical reserves.',	'XAU-BAR-STD-1001',	'24k-gold-bar',	'gram',	'99.99%',	1.000000,	NULL,	1.000000,	1000.000000,	1,	0,	50.000000,	5000.000000,	1,	'LBMA',	'precious_metals_vat_7_5',	1,	'{\"chargeRules\":[{\"id\":\"DELIVERY-20251023-164447-6794\",\"type\":\"delivery\",\"description\":\"Standard Delivery Fee\",\"calculation\":\"flat\",\"amount\":50,\"minCharge\":25,\"maxCharge\":200,\"mandatory\":false,\"active\":true},{\"id\":\"DELIVERY-20251023-164447-8c63\",\"type\":\"delivery\",\"description\":\"Weight-Based Delivery\",\"calculation\":\"perGram\",\"ratePerGram\":3,\"minCharge\":25,\"maxCharge\":200,\"mandatory\":false,\"active\":true},{\"id\":\"STORAGE-20251023-164447-c5ab\",\"type\":\"storage\",\"description\":\"Monthly Storage Fee\",\"calculation\":\"perGram\",\"ratePerGram\":2.5,\"minCharge\":10,\"maxCharge\":100,\"frequency\":\"monthly\",\"mandatory\":true,\"active\":true},{\"id\":\"TAX-20251023-164447-9163\",\"type\":\"tax\",\"description\":\"VAT\",\"calculation\":\"percentage\",\"rate\":7.5,\"appliesTo\":\"subtotal\",\"mandatory\":true,\"active\":true,\"recordOnly\":true,\"autoCalculate\":false}],\"delivery\":{\"allowed\":true,\"minBlock\":10,\"handlingTimeDays\":3},\"custody\":{\"insuranceRate\":0.05,\"valuationSource\":\"livePriceFeed\"},\"media\":{\"primaryImage\":\"https:\\/\\/cdn.example.com\\/gold-bar-sealed.jpg\",\"gallery\":[\"https:\\/\\/cdn.example.com\\/gold-bar-sealed.jpg\",\"https:\\/\\/cdn.example.com\\/lbma-cert.jpg\"],\"certifications\":[\"https:\\/\\/cdn.example.com\\/lbma-cert.jpg\"]},\"attributes\":{\"grade\":\"24K\",\"fineness\":\"999.9\",\"form\":\"bar\",\"suitableForDelivery\":true,\"suitableForGifting\":true,\"blockSizes\":[10,50,100]}}',	'2025-10-23 16:44:47',	'2025-10-23 16:44:47');

DROP TABLE IF EXISTS `referrals`;
CREATE TABLE `referrals` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `referrerfk` int(10) unsigned NOT NULL,
  `refereefk` int(10) unsigned NOT NULL,
  `status` tinyint(3) NOT NULL DEFAULT '1',
  `rewardamount` bigint(20) unsigned NOT NULL DEFAULT '0',
  `payoutdate` datetime DEFAULT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `storages`;
CREATE TABLE `storages` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `storageid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userfk` int(10) unsigned DEFAULT NULL,
  `productfk` int(10) unsigned NOT NULL,
  `vaultfk` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `status` tinyint(3) NOT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `storage_movements`;
CREATE TABLE `storage_movements` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `movementid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userfk` int(10) unsigned NOT NULL,
  `productfk` int(10) unsigned NOT NULL,
  `storagefk` int(10) unsigned DEFAULT NULL,
  `source` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `destination` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `action` tinyint(3) NOT NULL,
  `status` tinyint(3) NOT NULL,
  `reference` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `createdat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `traxns`;
CREATE TABLE `traxns` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `trxnid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `userfk` int(10) unsigned NOT NULL,
  `sourcetype` tinyint(3) unsigned NOT NULL,
  `sourceid` int(10) unsigned DEFAULT NULL,
  `desttype` tinyint(3) unsigned NOT NULL,
  `destid` int(10) unsigned DEFAULT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`),
  UNIQUE KEY `uniq_trxnid` (`trxnid`),
  KEY `idx_userfk` (`userfk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `unallocated`;
CREATE TABLE `unallocated` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `unallocatedid` int(10) unsigned NOT NULL,
  `productfk` int(10) unsigned NOT NULL,
  `userfk` int(10) unsigned NOT NULL,
  `quantity` decimal(15,6) NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(3) NOT NULL,
  `createdat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolvedat` datetime DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `intid` int(10) unsigned NOT NULL,
  `firstname` tinytext COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `password` tinytext COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referralcode` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `globaltokenversion` smallint(5) unsigned NOT NULL,
  `verified` tinyint(3) unsigned NOT NULL,
  `tierid` tinyint(3) unsigned NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `activekey` tinyint(3) unsigned NOT NULL,
  `createdat` datetime NOT NULL,
  `lastupdate` datetime NOT NULL,
  `lastlogin` datetime NOT NULL,
  `phonecode` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`ai`),
  UNIQUE KEY `intid` (`intid`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`ai`, `intid`, `firstname`, `email`, `password`, `phone`, `referralcode`, `globaltokenversion`, `verified`, `tierid`, `status`, `activekey`, `createdat`, `lastupdate`, `lastlogin`, `phonecode`) VALUES
(1,	100123,	'Alice Johnson',	'aliceb@example.com',	'hashed_password_here',	'555-1234',	'ALICE1',	1,	1,	2,	1,	1,	'2025-08-26 01:57:33',	'2025-08-26 01:57:33',	'2025-08-26 01:57:33',	'US'),
(2,	1001239,	'Alice Johnson',	'john.doje@example.com',	'hashed_password_here',	'555-1234',	'ALICE1',	1,	1,	2,	1,	1,	'2025-08-26 01:57:59',	'2025-08-26 01:57:59',	'2025-08-26 01:57:59',	'US'),
(3,	1001236,	'Alice Johnson',	'alicehb@example.com',	'hashed_password_here',	'50123456',	'ALICE1',	1,	1,	2,	1,	1,	'2025-08-26 01:58:00',	'2025-08-26 01:58:00',	'2025-08-26 01:58:00',	'US'),
(4,	100124,	'Alice Johnson',	'alice@example.com',	'hashed_password_here',	'5551234',	'ALICE1',	1,	1,	2,	1,	1,	'2025-08-26 01:58:01',	'2025-08-26 01:58:01',	'2025-08-26 01:58:01',	'US'),
(5,	1907267242,	'kwekwa',	'john.doje@example.comj',	'$2y$10$cjixXfkmIJ7MIVU.8gavQuswPi0OqHknfF/u4AElzWIrY6AqBMBc.',	'55512394',	'WL7XV5',	1,	2,	1,	2,	1,	'2025-08-27 03:43:20',	'2025-09-14 16:36:21',	'2025-08-27 03:43:20',	'234'),
(6,	1206876655,	'Umar James',	'johnisster.doje@example.com',	'$2y$10$HbWKBSR.8VdGbvsp6z.3CeXrb.2Gp2hX5Qded9uKNjjWBZcWbwFO.',	'+55512399',	'726MYB',	1,	1,	1,	2,	1,	'2025-08-27 03:47:52',	'2025-08-27 03:47:52',	'2025-08-27 03:47:52',	'234'),
(7,	1960553824,	'Umar James',	'johnisstjer.doje@example.com',	'$2y$10$zKz7wBnc8vRPfY3bsFLPO.O5GrGbfrf6ACQIOQTqdb9f0qoL70t1W',	'+59512399',	'M9YXES',	1,	1,	1,	2,	1,	'2025-08-27 04:55:16',	'2025-08-27 04:55:16',	'2025-08-27 04:55:16',	'234'),
(8,	1800764771,	'Umar James',	'johlstjer.doje@example.com',	'$2y$10$Qlz5M5tjm2OAuh5A56L8COxEphiGtZyZg8R6MpdG3DNLMQXdEAhzm',	'+509512399',	'FK5U8P',	1,	1,	1,	2,	1,	'2025-08-27 05:49:48',	'2025-08-27 05:49:48',	'2025-08-27 05:49:48',	'234'),
(9,	1401521981,	'Umar James',	'johlstkjer.doje@example.com',	'$2y$10$Zhcbw3YtY3pFNe5AILq1LuDSIcCrNebSZyg43jD6AvO3wXANUpLgu',	'+5909512399',	'QMXP44',	1,	1,	1,	2,	1,	'2025-08-27 05:50:43',	'2025-08-27 05:50:43',	'2025-08-27 05:50:43',	'234'),
(10,	1479531311,	'Umar James',	'johlstkjker.doje@example.com',	'$2y$10$SqFyfsDWmFt3rr5DIYUi7..dcNI9KYRblfhYiG3LxWju13McQOe7.',	'+59090512399',	'UCRQDF',	1,	1,	1,	2,	1,	'2025-08-27 05:52:52',	'2025-08-27 05:52:52',	'2025-08-27 05:52:52',	'234'),
(11,	1772509024,	'Umar James',	'johlstkjker.dojke@example.com',	'$2y$10$.8zNffoDbMCmE72ZIeEH3OPTWGFLBtHyxy0DbUIiirAJS9110Z8S.',	'+59090512349',	'Z543WY',	1,	1,	1,	2,	1,	'2025-08-27 05:55:49',	'2025-08-27 05:55:49',	'2025-08-27 05:55:49',	'234'),
(12,	1502647712,	'Umar James',	'johlsokjker.dojke@example.com',	'$2y$10$orgqtVFG9VFYFNdSJQAhceiU87Taa/OGdw4ztTMoebQvNaergr8nO',	'+590909512349',	'KMMP8D',	1,	1,	1,	2,	1,	'2025-08-27 06:00:58',	'2025-08-27 06:00:58',	'2025-08-27 06:00:58',	'234'),
(13,	1353412676,	'Umar James',	'johlsodsdkjker.dojke@example.com',	'$2y$10$JLy7NelphfcgJ7ZipBS/wOTUb8L07/RLY8spSU1WowTazJv45ltTi',	'+5909309512349',	'YSPHKS',	1,	1,	1,	2,	1,	'2025-08-27 06:02:23',	'2025-08-27 06:02:23',	'2025-08-27 06:02:23',	'234'),
(14,	1777429069,	'Umar James',	'johlsodshdkjker.dojke@example.com',	'$2y$10$oSfgIW4uM78nVVQnaHmlDe1ANJpobLiHaw4.Etai0IO9sT8v8NmjG',	'+59093809512349',	'NAYDXQ',	1,	1,	1,	2,	1,	'2025-08-27 06:09:26',	'2025-08-27 06:09:26',	'2025-08-27 06:09:26',	'234'),
(15,	1457168120,	'Umar James',	'johlsodshdjkjker.dojke@example.com',	'$2y$10$RuvcLQqj06jAha/NTm8KoOB9.yEuPpu7JOLw1b.XLyA5jfvuLmcjK',	'+59093808512349',	'TSSQHC',	1,	1,	1,	2,	1,	'2025-08-28 05:33:26',	'2025-08-28 05:33:26',	'2025-08-28 05:33:26',	'234'),
(16,	1450097433,	'Umar James',	'johlsodshdjker.dojke@example.com',	'$2y$10$DSBupNp3ry3WEdIcM18uTOd6fCfcp/xh.KYnkYdcz3jGTjOmBWGhG',	'+59043808512349',	'LL9XXH',	1,	1,	1,	2,	1,	'2025-08-28 09:18:18',	'2025-08-28 09:18:18',	'2025-08-28 09:18:18',	'234'),
(17,	1065874051,	'Umar James',	'johlsodshdjker.doj@example.com',	'$2y$10$AOWf/6uKqNh86PgB6994vusl3mqrIcOPmMmnxwSs0LSwn/PMu6Rim',	'+590438085149',	'X5RLRM',	1,	1,	1,	2,	1,	'2025-08-28 09:22:39',	'2025-08-28 09:22:39',	'2025-08-28 09:22:39',	'234'),
(18,	1271815114,	'Umar James',	'johldshdjker.doj@example.com',	'$2y$10$L/c3XUNtXefzKyu/r2QHBeJYSmjeWv4h4Kx9PHgPfD49JmvHp9bTS',	'+599438085149',	'TCUPUA',	1,	1,	1,	2,	1,	'2025-08-28 09:39:29',	'2025-08-28 09:39:29',	'2025-08-28 09:39:29',	'234'),
(19,	1848574003,	'Umar James',	'johldshdjkers.doj@example.com',	'$2y$10$K5kugoOKmhxdPXqsf0Sq1ONxnQOs0K4vMRI2L1e7bC8o7Z8uzaUk2',	'+5929438085149',	'WXENQ3',	1,	1,	1,	2,	1,	'2025-08-28 10:06:23',	'2025-08-28 10:06:23',	'2025-08-28 10:06:23',	'234'),
(20,	1648347364,	'Umar James',	'johldshdjkerks.doj@example.com',	'$2y$10$zf/IgyELE0N8m1iUiNu9V.O0XBU0FyU4708lJC20C2hIBwi3Wsz2a',	'+5929438985149',	'973D5L',	1,	1,	1,	2,	1,	'2025-08-28 11:33:43',	'2025-08-28 11:33:43',	'2025-08-28 11:33:43',	'234'),
(21,	1786254510,	'Umar James',	'johldshdjkerks.dfj@example.com',	'$2y$10$0zgYGbhfdcw6IQh913DfjeM3KItbWu/snz/p3Vn/f1hGNsdYZH3iC',	'+5929438982149',	'V9EBAA',	1,	1,	1,	2,	1,	'2025-08-28 11:52:20',	'2025-08-28 11:52:20',	'2025-08-28 11:52:20',	'234'),
(22,	1910384775,	'Umar James',	'johldshdjperks.dfj@example.com',	'$2y$10$j93IxnrSL8Lz1dEMaGmHBeftIvEF2mt4Fp4EvRT7dfW3RzEyKY0..',	'+5929488982149',	'TRMVZP',	1,	1,	1,	2,	1,	'2025-08-28 11:53:13',	'2025-08-28 11:53:13',	'2025-08-28 11:53:13',	'234'),
(23,	1314063521,	'Umar James',	'johldshdjplrks.dfj@example.com',	'$2y$10$HARoM10aYQAqFU5qX6M1ouBy3eOSNoOlfLZM2JHBqCGLL2MN5Y5TK',	'+5929489982149',	'KVFR9X',	1,	1,	1,	2,	1,	'2025-08-28 11:53:52',	'2025-08-28 11:53:52',	'2025-08-28 11:53:52',	'234'),
(24,	1037804463,	'Umar James',	'johldshdplrks.dfj@example.com',	'$2y$10$/03ZXZifTfbKpiw4dQz0COsZdbJlOXH4M15rpvGl2MXNpk1pwnCp.',	'+592949982149',	'4YLWND',	1,	1,	1,	2,	1,	'2025-08-28 11:54:43',	'2025-08-28 11:54:43',	'2025-08-28 11:54:43',	'234'),
(25,	1479984535,	'Umar James',	'johldshplrks.dfj@example.com',	'$2y$10$VHhe/ZavYRBPYkkTjCXU/uftrjt1FOAhJeS3DuuGyCWBNi5WJ.XD6',	'+59294982149',	'NNYJ8T',	1,	1,	1,	2,	1,	'2025-08-28 11:58:19',	'2025-08-28 11:58:19',	'2025-08-28 11:58:19',	'234'),
(26,	1223332366,	'Umar James',	'johldbshplrks.dfj@example.com',	'$2y$10$ywhRctMJmIfIB5KzR3ETou/sp./jy3NU.ZjfeumfjEmiW6M9hG5hq',	'+592940982149',	'XVB4CG',	1,	1,	1,	2,	1,	'2025-08-28 12:01:14',	'2025-08-28 12:01:14',	'2025-08-28 12:01:14',	'234'),
(27,	1389726344,	'Umar James',	'johldblshplrks.dfj@example.com',	'$2y$10$l6Q1KU/CygGbn/AWwNJdiOWz10z6m2IB4PbFpSpWAa2/ukFxqlgMC',	'+5929402982149',	'96YLGH',	1,	1,	1,	2,	1,	'2025-08-28 12:08:18',	'2025-08-28 12:08:18',	'2025-08-28 12:08:18',	'234'),
(28,	1232021923,	'Umar James',	'johldbclshplrks.dfj@example.com',	'$2y$10$6oqwKbX6Qn5Nqmqr7EApyOZXAs8HRB3dzRP7IGy4a9LzqyrvXTuAa',	'+5929422982149',	'2YMPLL',	1,	1,	1,	2,	1,	'2025-08-28 12:11:44',	'2025-08-28 12:11:44',	'2025-08-28 12:11:44',	'234'),
(29,	1853606404,	'Umar James',	'johlddbclshplrks.dfj@example.com',	'$2y$10$ot7O5McydoYbllxi3Lkt6ulvRexIoNTpQYtuoqgcb1X/G3pz3n3Na',	'+59294322982149',	'Z8JRY6',	1,	1,	1,	2,	1,	'2025-08-28 12:12:05',	'2025-08-28 12:12:05',	'2025-08-28 12:12:05',	'234'),
(30,	1849873863,	'Umar James',	'johmlddbclshplrks.dfj@example.com',	'$2y$10$TH6mwJIBxYXFe66EsUTxTO01DHRczwmfwobxTxLyAb/WFHZI46LF.',	'+592943322982149',	'LKR9ZV',	1,	1,	1,	2,	1,	'2025-08-28 12:13:11',	'2025-08-28 12:13:11',	'2025-08-28 12:13:11',	'234'),
(31,	1874355199,	'Umar James',	'johmlddbxclshplrks.dfj@example.com',	'$2y$10$3Il2V0TdTVQ0iWA3NzsCGu3KklVJPnr/D5bZhKJn8ZpmoNjNgGSDe',	'+59293322982149',	'H5KY4Y',	1,	1,	1,	2,	1,	'2025-08-28 12:13:37',	'2025-08-28 12:13:37',	'2025-08-28 12:13:37',	'234'),
(32,	1444973043,	'Umar James',	'johmbxclshplrks.dfj@example.com',	'$2y$10$C/4XibjnBYNAK9yS93PCweYAs4qwmdEQqR7e4Uk.7DllSrAzbwatG',	'+5923322982149',	'P5365L',	1,	1,	1,	2,	1,	'2025-08-28 12:13:49',	'2025-08-28 12:13:49',	'2025-08-28 12:13:49',	'234'),
(33,	1346393869,	'Umar James',	'johhmbxclshplrks.dfj@example.com',	'$2y$10$tfofgeLyjtEEI/8yrhU5U.Zn2C7v5bwCDX504iCHSQo6uMJwQtpTK',	'+59233422982149',	'SUXFY5',	1,	1,	1,	2,	1,	'2025-08-28 12:14:03',	'2025-08-28 12:14:03',	'2025-08-28 12:14:03',	'234'),
(34,	1973861829,	'Umar James',	'johhmbxlshplrks.dfj@example.com',	'$2y$10$3Sku9m7.vAVLAuZYUPpuXOb8CwyBdjZL2yHZO.Kza6ynjexqbghhC',	'+592332982149',	'3GRQ5J',	1,	1,	1,	2,	1,	'2025-08-28 12:14:30',	'2025-08-28 12:14:30',	'2025-08-28 12:14:30',	'234'),
(35,	1462672849,	'Umar James',	'johhbxlshplrks.dfj@example.com',	'$2y$10$E9zoxzaZLU6zyYN9oNej0.424sN8DLqeX8DfMHOqz8o06FsJ6AzXy',	'+5902332982149',	'477R4R',	1,	2,	1,	2,	1,	'2025-08-28 12:15:01',	'2025-08-31 07:17:27',	'2025-08-31 07:17:27',	'234'),
(36,	1083564556,	'Umar James',	'johhblshplrks.dfj@example.com',	'$2y$10$8AtSe3BRzZ8DrpYvDwaPROV1MmlojRpJdiv41wYU6g3mPMGccloym',	'+502332982149',	'P4GYY2',	1,	1,	1,	2,	1,	'2025-08-28 12:15:10',	'2025-08-28 12:15:10',	'2025-08-28 12:15:10',	'234'),
(37,	1326377660,	'Umar James',	'johhblshlrks.dfj@example.com',	'$2y$10$UPz7apNRoGQPxZ1LUzpFMuo5MTccu63LSZSKQxQ2.qvkWtpuc0yGu',	'+502332922149',	'GY4YJS',	1,	1,	1,	2,	1,	'2025-08-28 12:16:31',	'2025-08-28 12:16:31',	'2025-08-28 12:16:31',	'234'),
(38,	1710846856,	'Umar James',	'johhblshlsrks.dfj@example.com',	'$2y$10$JbMGegYsTnMvLsK1gIYbaOW89XZWUEU8yNmRVrgsosSYjz.jGIS7.',	'+5023329242149',	'GKZXXA',	1,	1,	1,	2,	1,	'2025-08-28 12:16:41',	'2025-08-28 12:16:41',	'2025-08-28 12:16:41',	'234'),
(39,	1161600969,	'Umar James',	'johhblshrks.dfj@example.com',	'$2y$10$WrF7CkSBhJb/P3E.qKuvn.VHejL1wRo5wtyxAuIYOYAS6mnc5eP6u',	'+50233942149',	'X7ANN5',	1,	1,	1,	2,	1,	'2025-08-28 12:17:36',	'2025-08-28 12:17:36',	'2025-08-28 12:17:36',	'234'),
(40,	1517314650,	'Umar James',	'johhblshjrks.dfj@example.com',	'$2y$10$aGjOxd07mKVNJZ.rARsYjeqXqHhlbUW6K3Qt80aBjA6UwWjOVNfv2',	'+502339462149',	'9HM6EV',	1,	1,	1,	2,	1,	'2025-08-28 12:17:47',	'2025-08-28 12:17:47',	'2025-08-28 12:17:47',	'234'),
(41,	1563797322,	'Umar James',	'johhblshjrsks.dfj@example.com',	'$2y$10$P8zpf8LtMoc513bH1SPi0eo5Dk80Oo8hSYmzssnN1hSbTm3UwR9X2',	'+5023394462149',	'F3DC2X',	1,	1,	1,	2,	1,	'2025-08-28 12:18:00',	'2025-08-28 12:18:00',	'2025-08-28 12:18:00',	'234'),
(42,	1500301288,	'Umar James',	'johhblshjrsfks.dfj@example.com',	'$2y$10$YpqYpbY/KnAxsk1QjA4ZU.mjpFP3qep3VTb9mcihjo8sw5qU6DKJe',	'+50233924462149',	'UFXSHE',	1,	1,	1,	2,	1,	'2025-08-28 14:56:15',	'2025-08-28 14:56:15',	'2025-08-28 14:56:15',	'234'),
(43,	1435202498,	'Umar James',	'johhblskhjrsfkks.dfj@example.com',	'$2y$10$W6mzY1EU2JemCu560xrWh.RjcT4DsnDMXjthmOl.EySKGTCoZCTSG',	'+502339244562149',	'JDYQ43',	1,	1,	1,	2,	1,	'2025-08-28 15:06:08',	'2025-08-28 15:06:08',	'2025-08-28 15:06:08',	'234'),
(44,	1856458066,	'Umar James',	'johhblskhjrsfwkks.dfj@example.com',	'$2y$10$ERePphYw4TS/RTn9BPgmrem45sXoSYFfSMuk4ysgG2EoSa61I2ST6',	'+50233244562149',	'5YK3VV',	1,	1,	1,	2,	1,	'2025-08-28 21:42:45',	'2025-08-28 21:42:45',	'2025-08-28 21:42:45',	'234'),
(45,	1638033021,	'Umar',	'johhblskhjarsfwkks.dfj@example.com',	'$2y$10$cCyzhW0cvjme2WOkIygtBeTX5MXbyc8E3n7G06o0CvAguTpfjv63i',	'+502332144562149',	'RCNFK2',	1,	1,	1,	2,	1,	'2025-08-29 08:29:09',	'2025-08-29 08:29:09',	'2025-08-29 08:29:09',	'234'),
(46,	1110376076,	'Umar',	'johhpkhjarsfwkks.dfj@example.com',	'$2y$10$7mHilg2FUU8bUl2YLbrZMeHNSB8xM8Dm61TCUJVv98I/2uCAD1Bem',	'+502332111562149',	'D9YUCQ',	1,	1,	1,	2,	1,	'2025-08-29 08:30:48',	'2025-08-29 08:30:48',	'2025-08-29 08:30:48',	'234'),
(47,	1051328242,	'Umar',	'johhpkhjarzzwkks.dfj@example.com',	'$2y$10$oV0R9rJvT2zkGmPZX2eQ9eB7QTpC/wk0Tlo9wy7/HOUhhqu638Lau',	'+502330011562149',	'63XN6N',	1,	1,	1,	2,	1,	'2025-08-29 08:31:34',	'2025-08-29 08:31:34',	'2025-08-29 08:31:34',	'234'),
(48,	1827999121,	'Umar',	'johhpkhjarzwkks.dfj@example.com',	'$2y$10$bKYKquo//Qe9ZWPmnZKnm.WbWnMCuzu9U2692zSD8XTeefKX4FWBq',	'+50233011562149',	'LBJ8K3',	1,	1,	1,	2,	1,	'2025-08-29 08:46:45',	'2025-08-29 08:46:45',	'2025-08-29 08:46:45',	'234'),
(49,	1294355028,	'Umar',	'johhpkhjarzkks.dfj@example.com',	'$2y$10$9w/eWG.Pv/ZcQkvpcxYgs.m40cRAgihX2Grj9AMEBU8bf5tOsJLxi',	'+5023311562149',	'7RJY7K',	1,	1,	1,	2,	1,	'2025-08-29 08:48:36',	'2025-08-29 08:48:36',	'2025-08-29 08:48:36',	'234'),
(50,	1958099105,	'Abdul',	'johhpkljarzkks.dfj@example.com',	'$2y$10$OVPyWE0FOFgmnkQQf5txMu7ZzVI15WkuGwWSFq.XeB9dR8ph86mdi',	'+5023312562149',	'D6PTH8',	1,	2,	1,	2,	1,	'2025-08-29 08:51:39',	'2025-08-31 07:06:53',	'2025-08-31 07:06:53',	'234'),
(51,	1166142320,	'Khalid',	'johhp0kljarzkks.dfj@example.com',	'$2y$10$4yktTK56zfilD0prZ59VdemIVAXDH/XlCTHw3f1XPuJ8UvsqnRHiu',	'+5023314562149',	'G6X3QC',	1,	1,	1,	2,	1,	'2025-08-29 08:52:33',	'2025-08-29 08:52:33',	'2025-08-29 08:52:33',	'234'),
(52,	1398526365,	'KHALID-bassey',	'johhp0kljardzkks.dfj@example.com',	'$2y$10$vsmVX2Ot3ELir1aczf/gBuHWOsftKZNXBbj3qYODENMQUiPiXohGm',	'+5023214562149',	'F5BCA5',	1,	1,	1,	2,	1,	'2025-08-29 08:53:19',	'2025-08-29 08:53:19',	'2025-08-29 08:53:19',	'234'),
(53,	1353388648,	'Khalid-Bassey',	'johhp0kljasrdzkks.dfj@example.com',	'$2y$10$G4UUFHHYEZgFuL1daM0aMOIN8CK0HgXtUxz23JzxlPqfuQZS74zyC',	'+50232145162149',	'KUFAG4',	1,	1,	1,	2,	1,	'2025-08-29 08:53:58',	'2025-08-29 08:53:58',	'2025-08-29 08:53:58',	'234'),
(54,	1190643140,	'Khalid-Bassey',	'johhp0k9ljasrdzkks.dfj@example.com',	'$2y$10$.u/X9VczWzPrhxKwg3hjtuhVjSuWoeq/sZFiz1yMSrDc.UQlsxgMu',	'502324145162149',	'UKVR98',	1,	1,	1,	2,	1,	'2025-08-29 08:54:52',	'2025-08-29 08:54:52',	'2025-08-29 08:54:52',	'234'),
(55,	1354110740,	'KHALID-bASSEY',	'johhp0kasrdzkks.dfj@example.com',	'$2y$10$uw1sqPrTy9tX8.iEcxeoGulxGatoMxKxZQNBHCdyNgy.KBgXTHtD.',	'502324745162149',	'7767J2',	1,	1,	1,	2,	1,	'2025-08-29 08:55:39',	'2025-08-29 08:55:39',	'2025-08-29 08:55:39',	'234'),
(56,	1401641236,	'do',	'johhp0kasrdzkdks.dfj@example.com',	'$2y$10$NffvIqvd2Z4UfN.KViDQpO4k35WsnEN.KM5OlaEiZniRR5iKIlbaO',	'502324715162149',	'LTLD4R',	1,	1,	1,	2,	1,	'2025-08-29 08:56:46',	'2025-08-29 08:56:46',	'2025-08-29 08:56:46',	'234'),
(57,	1938794577,	'Don',	'johhp0kasr9dzkdks.dfj@example.com',	'$2y$10$XByOwA3rrmBa0VmTDQ.Xw.yTYgjqO6x3n.Ka9zieOsKIpYgyGWPbC',	'502323335162149',	'GQTVAF',	1,	1,	1,	2,	1,	'2025-08-29 09:05:48',	'2025-08-29 09:05:48',	'2025-08-29 09:05:48',	'234'),
(58,	1526065606,	'DONeddie',	'johhp0kasr9drkdks.dfj@example.com',	'$2y$10$2jFxFfAPnkdgKEKfQCHCQ.CB5BijYccd6qG/Bwh7ToKmWvKWuAEZG',	'502323235162149',	'T4EAZG',	1,	1,	1,	2,	1,	'2025-08-29 09:09:34',	'2025-08-29 09:09:34',	'2025-08-29 09:09:34',	'234'),
(59,	1193980299,	'Deddie',	'johhp0kaskr9drkdks.dfj@example.com',	'$2y$10$AhB9hdq.mO.xxQocrj60NuNNNpHmB6kbF.V3Q3Ebk7ps9dzG/9ejq',	'50232335162149',	'H7C79V',	1,	1,	1,	2,	1,	'2025-08-29 09:10:03',	'2025-08-29 09:10:03',	'2025-08-29 09:10:03',	'234'),
(60,	1715150619,	'Deddie',	'MASTERP@YAHMAIL.COM',	'$2y$10$73LmBVXnAqvCUoeovGq8mOsDWLHU2Whij2F6wtAynRlSJvJwal4jq',	'50232135162149',	'RN5K82',	1,	1,	1,	2,	1,	'2025-08-29 10:21:23',	'2025-08-29 10:21:23',	'2025-08-29 10:21:23',	'234'),
(61,	1714307136,	'Deddie',	'masterpee@yahmail.com',	'$2y$10$sPAIm8antyxIO/v1zCVfwOLjHlL6OgYUG5Ag0K1XOCIs9Xky2.mvK',	'502321300162149',	'PNXH2Q',	1,	1,	1,	2,	1,	'2025-08-29 10:32:45',	'2025-08-29 10:32:45',	'2025-08-29 10:32:45',	'234'),
(62,	1717708322,	'Deddie',	'ma-ste.rpee@yahmail.com',	'$2y$10$oX.FivoX.yKYGpx/T3IFyucqauGMpq3x3kcvY1kewfRFIEw9HZ1ou',	'5023213090162149',	'XSE5GR',	1,	1,	1,	2,	1,	'2025-08-29 10:33:19',	'2025-08-29 10:33:19',	'2025-08-29 10:33:19',	'234'),
(63,	1471251862,	'Deddie',	'ma-stme.rpkebe@yahmail.com',	'$2y$10$1pDVZ7IZOI9vGXZR7JAlY.ZcpDdQCSbajiXplOOZP0H18D8ksFiBe',	'5023239330162149',	'SPK4BK',	1,	1,	1,	2,	1,	'2025-09-04 04:17:03',	'2025-09-04 04:17:03',	'2025-09-04 04:17:03',	'234'),
(64,	1193207843,	'Deddie',	'ma-stme.rp01kebe@yahmail.com',	'$2y$10$/lUEqyD5Tv/AJ9DyMB70quD6ySXmMsBA2ijJHjfX689sgFE3j1ugO',	'5023110330162149',	'X59CZL',	1,	1,	1,	2,	1,	'2025-09-04 04:18:32',	'2025-09-04 04:18:32',	'2025-09-04 04:18:32',	'234'),
(65,	1901478421,	'Deddie',	'ma-stme.rp1kebe@yahmail.com',	'$2y$10$1xSv1CmD7i5.pq0cCO4DuuZHKazIH7nSuFlYJCwoTHNW1lTEW.7oa',	'5023110440162149',	'E7SR9R',	1,	1,	1,	2,	1,	'2025-09-04 04:20:58',	'2025-09-04 04:20:58',	'2025-09-04 04:20:58',	'234'),
(66,	1052059217,	'Deddie',	'ma-stme.kebe@yahmail.com',	'$2y$10$2inBiLoxaWCiff9qdsBmA.aegjebouTeR0pXqeBfmAvvZoV6n945.',	'50231840162149',	'S28P8T',	1,	1,	1,	2,	1,	'2025-09-04 04:25:01',	'2025-09-04 04:25:01',	'2025-09-04 04:25:01',	'234'),
(67,	1281740006,	'Deddie',	'ma-stme.k02ebe@yahmail.com',	'$2y$10$9reHqNfpKagxdGJmUV4zvuTlT1btsD7qYN.fcNu5y3SlkICL0nHua',	'50231550162149',	'V63EUR',	1,	1,	1,	2,	1,	'2025-09-04 04:25:56',	'2025-09-04 04:25:56',	'2025-09-04 04:25:56',	'234'),
(68,	1264730613,	'Deddie',	'ma-stme.k99ebe@yahmail.com',	'$2y$10$9MmW0WMno2JdpyuKIr0iw.U0cO//CZOZWw24xzrDXYr22.FC7N/Eq',	'50231990162149',	'TC7RGS',	1,	1,	1,	2,	1,	'2025-09-04 04:26:45',	'2025-09-04 04:26:45',	'2025-09-04 04:26:45',	'234'),
(69,	1716134285,	'Deddie',	'ma-stme.klikbe@yahmail.com',	'$2y$10$FDKkDAS0JeNPQBiXvRiYvub/zSLUgSKkpbR5eyCQ1UpPuiUc.BwFC',	'50277790162149',	'87SUSE',	1,	1,	1,	2,	1,	'2025-09-04 04:27:34',	'2025-09-04 04:27:34',	'2025-09-04 04:27:34',	'234'),
(70,	1377594417,	'Deddie',	'ma-mime.rpjkebe@yahmail.com',	'$2y$10$Cd5Dt7We8I9/Tbe9VgtDJuO.LuZihSDQHtsFxlmmEopA20wROw/Ma',	'+502103330162149',	'RCVN5T',	1,	1,	1,	2,	1,	'2025-09-13 03:55:11',	'2025-09-13 03:55:11',	'2025-09-13 03:55:11',	'234');

DROP TABLE IF EXISTS `user_devices`;
CREATE TABLE `user_devices` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userfk` int(10) unsigned NOT NULL,
  `status` tinyint(3) unsigned NOT NULL,
  `deviceid` tinytext COLLATE utf8mb4_unicode_ci NOT NULL,
  `pushtoken` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenversion` smallint(5) unsigned NOT NULL,
  `lastlogin` datetime NOT NULL,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_devices` (`ai`, `userfk`, `status`, `deviceid`, `pushtoken`, `tokenversion`, `lastlogin`, `createdat`, `updatedat`) VALUES
(1,	35,	2,	'f425f4',	'23r23f',	2,	'2025-08-26 01:48:53',	'2025-08-26 01:48:53',	'2025-08-26 01:48:53'),
(2,	35,	2,	'f425f4',	'23r23f',	2,	'2025-08-26 01:49:33',	'2025-08-26 01:49:33',	'2025-08-26 01:49:33'),
(3,	14,	1,	'jfu83jej3',	'-',	1,	'2025-08-27 06:09:26',	'2025-08-27 06:09:26',	'2025-08-27 06:09:26'),
(4,	15,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 05:33:26',	'2025-08-28 05:33:26',	'2025-08-28 05:33:26'),
(5,	16,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 09:18:18',	'2025-08-28 09:18:18',	'2025-08-28 09:18:18'),
(6,	17,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 09:22:39',	'2025-08-28 09:22:39',	'2025-08-28 09:22:39'),
(7,	18,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 09:39:29',	'2025-08-28 09:39:29',	'2025-08-28 09:39:29'),
(8,	19,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 10:06:23',	'2025-08-28 10:06:23',	'2025-08-28 10:06:23'),
(9,	20,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 11:33:43',	'2025-08-28 11:33:43',	'2025-08-28 11:33:43'),
(10,	21,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 11:52:20',	'2025-08-28 11:52:20',	'2025-08-28 11:52:20'),
(11,	22,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 11:53:13',	'2025-08-28 11:53:13',	'2025-08-28 11:53:13'),
(12,	23,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 11:53:52',	'2025-08-28 11:53:52',	'2025-08-28 11:53:52'),
(13,	24,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 11:54:43',	'2025-08-28 11:54:43',	'2025-08-28 11:54:43'),
(14,	25,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 11:58:19',	'2025-08-28 11:58:19',	'2025-08-28 11:58:19'),
(15,	26,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:01:14',	'2025-08-28 12:01:14',	'2025-08-28 12:01:14'),
(16,	27,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:08:18',	'2025-08-28 12:08:18',	'2025-08-28 12:08:18'),
(17,	28,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:11:44',	'2025-08-28 12:11:44',	'2025-08-28 12:11:44'),
(18,	29,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:12:05',	'2025-08-28 12:12:05',	'2025-08-28 12:12:05'),
(19,	30,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:13:11',	'2025-08-28 12:13:11',	'2025-08-28 12:13:11'),
(20,	31,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:13:37',	'2025-08-28 12:13:37',	'2025-08-28 12:13:37'),
(21,	32,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:13:49',	'2025-08-28 12:13:49',	'2025-08-28 12:13:49'),
(22,	33,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:14:03',	'2025-08-28 12:14:03',	'2025-08-28 12:14:03'),
(23,	34,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:14:30',	'2025-08-28 12:14:30',	'2025-08-28 12:14:30'),
(24,	35,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:15:01',	'2025-08-28 12:15:01',	'2025-08-28 12:15:01'),
(25,	36,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:15:10',	'2025-08-28 12:15:10',	'2025-08-28 12:15:10'),
(26,	37,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:16:31',	'2025-08-28 12:16:31',	'2025-08-28 12:16:31'),
(27,	38,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:16:41',	'2025-08-28 12:16:41',	'2025-08-28 12:16:41'),
(28,	39,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:17:36',	'2025-08-28 12:17:36',	'2025-08-28 12:17:36'),
(29,	40,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:17:47',	'2025-08-28 12:17:47',	'2025-08-28 12:17:47'),
(30,	41,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 12:18:00',	'2025-08-28 12:18:00',	'2025-08-28 12:18:00'),
(31,	42,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 14:56:15',	'2025-08-28 14:56:15',	'2025-08-28 14:56:15'),
(32,	43,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 15:06:08',	'2025-08-28 15:06:08',	'2025-08-28 15:06:08'),
(33,	44,	1,	'jfu83jej3',	'-',	1,	'2025-08-28 21:42:45',	'2025-08-28 21:42:45',	'2025-08-28 21:42:45'),
(34,	45,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:29:09',	'2025-08-29 08:29:09',	'2025-08-29 08:29:09'),
(35,	46,	1,	'jfu83jej35',	'-',	1,	'2025-08-29 08:30:48',	'2025-08-29 08:30:48',	'2025-08-29 08:30:48'),
(36,	47,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:31:34',	'2025-08-29 08:31:34',	'2025-08-29 08:31:34'),
(37,	48,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:46:45',	'2025-08-29 08:46:45',	'2025-08-29 08:46:45'),
(38,	49,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:48:36',	'2025-08-29 08:48:36',	'2025-08-29 08:48:36'),
(39,	50,	1,	'jfu83jej50',	'-',	3,	'2025-08-31 06:47:31',	'2025-08-29 08:51:39',	'2025-08-31 06:47:31'),
(40,	51,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:52:33',	'2025-08-29 08:52:33',	'2025-08-29 08:52:33'),
(41,	52,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:53:19',	'2025-08-29 08:53:19',	'2025-08-29 08:53:19'),
(42,	53,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:53:58',	'2025-08-29 08:53:58',	'2025-08-29 08:53:58'),
(43,	54,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:54:52',	'2025-08-29 08:54:52',	'2025-08-29 08:54:52'),
(44,	55,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:55:39',	'2025-08-29 08:55:39',	'2025-08-29 08:55:39'),
(45,	56,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 08:56:46',	'2025-08-29 08:56:46',	'2025-08-29 08:56:46'),
(46,	57,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 09:05:48',	'2025-08-29 09:05:48',	'2025-08-29 09:05:48'),
(47,	58,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 09:09:34',	'2025-08-29 09:09:34',	'2025-08-29 09:09:34'),
(48,	59,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 09:10:03',	'2025-08-29 09:10:03',	'2025-08-29 09:10:03'),
(49,	60,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 10:21:23',	'2025-08-29 10:21:23',	'2025-08-29 10:21:23'),
(50,	61,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 10:32:45',	'2025-08-29 10:32:45',	'2025-08-29 10:32:45'),
(51,	62,	1,	'jfu83jej3',	'-',	1,	'2025-08-29 10:33:19',	'2025-08-29 10:33:19',	'2025-08-29 10:33:19'),
(52,	50,	1,	'jfu83jej51',	'-',	3,	'2025-08-31 07:06:53',	'2025-08-31 07:02:18',	'2025-08-31 07:06:53'),
(53,	35,	1,	'jfu83jej35',	'-',	1,	'2025-08-31 07:17:27',	'2025-08-31 07:17:27',	'2025-08-31 07:17:27'),
(54,	63,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:17:03',	'2025-09-04 04:17:03',	'2025-09-04 04:17:03'),
(55,	64,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:18:32',	'2025-09-04 04:18:32',	'2025-09-04 04:18:32'),
(56,	65,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:20:58',	'2025-09-04 04:20:58',	'2025-09-04 04:20:58'),
(57,	66,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:25:01',	'2025-09-04 04:25:01',	'2025-09-04 04:25:01'),
(58,	67,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:25:56',	'2025-09-04 04:25:56',	'2025-09-04 04:25:56'),
(59,	68,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:26:45',	'2025-09-04 04:26:45',	'2025-09-04 04:26:45'),
(60,	69,	1,	'jfu83jej3',	'-',	1,	'2025-09-04 04:27:34',	'2025-09-04 04:27:34',	'2025-09-04 04:27:34'),
(61,	70,	1,	'jfu83jej3',	'-',	1,	'2025-09-13 03:55:11',	'2025-09-13 03:55:11',	'2025-09-13 03:55:11');

DROP TABLE IF EXISTS `user_properties`;
CREATE TABLE `user_properties` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL,
  `status` tinyint(3) unsigned NOT NULL DEFAULT '1',
  `dob` date DEFAULT NULL,
  `gender` tinyint(1) unsigned DEFAULT NULL,
  `otherpropertiesjson` text COLLATE utf8mb4_unicode_ci,
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_properties` (`ai`, `userid`, `status`, `dob`, `gender`, `otherpropertiesjson`, `createdat`, `updatedat`) VALUES
(1,	3,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/RB3VSGEH\\/portrait_RB3VSGEH.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/RB3VSGEH\\/idFront_RB3VSGEH.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/RB3VSGEH\\/idBack_RB3VSGEH.jpg\"},\"fullName\":\"Deddie\",\"addresses\":{\"yvajf\":{\"id\":\"yvajf\",\"title\":\"Apt 21, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"\",\"apartmentNo\":\"21\",\"blockNo\":\"\",\"plotNo\":\"\",\"city\":\"Nembe\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"200234\",\"countryText\":\"\",\"countryCode\":\"US\",\"isDefault\":false,\"createdAt\":\"2025-09-12 18:03:56\",\"updatedAt\":\"2025-09-12 18:03:56\"},\"tbzdu\":{\"id\":\"tbzdu\",\"title\":\"Block 11, From may bus stop Uwani and all the environs for the main thing which is for the glory of the Lord\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani and all the environs for the main thing which is for the glory of the Lord\",\"addressLine2\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"11\",\"plotNo\":\"\",\"city\":\"Nembe\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"200234\",\"countryText\":\"\",\"countryCode\":\"US\",\"isDefault\":false,\"createdAt\":\"2025-09-12 18:10:44\",\"updatedAt\":\"2025-09-12 18:10:44\"},\"smykd\":{\"id\":\"smykd\",\"title\":\"Plot 25, From may bus stop Uwani and all the en...\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani and all the environs for the main thing which is for the glory of the Lord\",\"addressLine2\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"25\",\"city\":\"Nembe\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"200234\",\"countryText\":\"\",\"countryCode\":\"US\",\"isDefault\":false,\"createdAt\":\"2025-09-12 18:16:45\",\"updatedAt\":\"2025-09-12 18:16:45\"},\"rdtwj\":{\"id\":\"rdtwj\",\"title\":\"Apt 12, Plot 25, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"\",\"apartmentNo\":\"12\",\"blockNo\":\"\",\"plotNo\":\"25\",\"city\":\"Nembe\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"200234\",\"countryText\":\"\",\"countryCode\":\"US\",\"isDefault\":false,\"createdAt\":\"2025-09-12 18:19:49\",\"updatedAt\":\"2025-09-12 18:19:49\"},\"rhygr\":{\"id\":\"rhygr\",\"title\":\"Block 12, Plot 25, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"12\",\"plotNo\":\"25\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"\",\"countryText\":\"\",\"countryCode\":\"GH\",\"isDefault\":false,\"createdAt\":\"2025-09-12 18:22:20\",\"updatedAt\":\"2025-09-12 18:22:20\"},\"yvqvk\":{\"id\":\"yvqvk\",\"title\":\"Block 12, Plot 25, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"12\",\"plotNo\":\"25\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"\",\"countryText\":\"\",\"countryCode\":\"GH\",\"isDefault\":true,\"createdAt\":\"2025-09-12 19:28:59\",\"updatedAt\":\"2025-09-12 19:28:59\"}}}',	'2025-09-04 04:17:03',	'2025-09-04 04:17:03'),
(2,	0,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/YTUTWWW6\\/portrait_YTUTWWW6.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/YTUTWWW6\\/idFront_YTUTWWW6.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/YTUTWWW6\\/idBack_YTUTWWW6.jpg\"},\"surname\":\"Umaru\",\"fullName\":\"Deddie Umaru\"}',	'2025-09-04 04:18:32',	'2025-09-04 04:18:32'),
(3,	41,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/WNLREU9D\\/portrait_WNLREU9D.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/WNLREU9D\\/idFront_WNLREU9D.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/WNLREU9D\\/idBack_WNLREU9D.jpg\"},\"fullName\":\"Deddie\",\"addresses\":{\"ogbgy\":{\"id\":\"ogbgy\",\"title\":\"Plot 25, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"25\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"\",\"countryText\":\"\",\"countryCode\":\"GH\",\"isDefault\":false,\"createdAt\":\"2025-09-13 16:27:15\",\"updatedAt\":\"2025-09-13 16:27:15\"},\"xeecb\":{\"id\":\"xeecb\",\"title\":\"Plot 103, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"This is line 2 now abeg\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"103 Main St\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"Wanamo\",\"region\":\"\",\"postalCode\":\"k09485\",\"countryText\":\"Japan\",\"countryCode\":\"JP\",\"isDefault\":true,\"createdAt\":\"2025-09-13 16:39:43\",\"updatedAt\":\"2025-09-13 18:50:05\"},\"fuedo\":{\"id\":\"fuedo\",\"title\":\"Block 44, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"Bayan layin uwambi\",\"apartmentNo\":\"\",\"blockNo\":\"44\",\"plotNo\":\"\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"\",\"region\":\"\",\"postalCode\":\"\",\"countryText\":\"United Kingdom\",\"countryCode\":\"AE\",\"isDefault\":false,\"createdAt\":\"2025-09-13 16:44:39\",\"updatedAt\":\"2025-09-13 16:44:39\"},\"dgvfe\":{\"id\":\"dgvfe\",\"title\":\"Plot 103, From may bus stop Uwani\",\"fullName\":\"Maliba Angali\",\"phone\":\"0704993992\",\"phoneCode\":\"01\",\"addressLine1\":\"From may bus stop Uwani\",\"addressLine2\":\"This is line 2 now abeg\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"103 Main St\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"Wanamo\",\"region\":\"\",\"postalCode\":\"k09485\",\"countryText\":\"Japan\",\"countryCode\":\"JP\",\"isDefault\":false,\"createdAt\":\"2025-09-13 19:19:32\",\"updatedAt\":\"2025-09-13 19:19:32\"}}}',	'2025-09-04 04:20:58',	'2025-09-04 04:20:58'),
(4,	0,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/CNPKF2SN\\/portrait_CNPKF2SN.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/CNPKF2SN\\/idFront_CNPKF2SN.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/CNPKF2SN\\/idBack_CNPKF2SN.jpg\"},\"surname\":\"\",\"otherNames\":\"\",\"fullName\":\"Deddie\"}',	'2025-09-04 04:25:01',	'2025-09-04 04:25:01'),
(5,	1907267242,	1,	NULL,	3,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/N524UWGF\\/portrait_N524UWGF.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/N524UWGF\\/idFront_N524UWGF.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/N524UWGF\\/idBack_N524UWGF.jpg\"},\"surname\":\"Mariba\",\"otherNames\":\"Sumali\",\"fullName\":\"Kiwali Malinga Barasata\",\"firstName\":\"balo\",\"others\":{\"area\":\"kelebuj\",\"hawaj\":\"ekwek\",\"uwalima\":{\"hamil\":\"jingol\",\"uwali\":\"malima\"},\"bangala\":\"holima\"},\"wallet_counter_KRW_250921\":1007,\"wallet_counter_SEK_250921\":1008,\"wallet_counter_CHF_250921\":1009,\"wallet_counter_NZD_250921\":1009,\"wallet_counter_NOK_250921\":1008,\"wallet_counter_MXN_250921\":1008,\"wallet_counter_INR_250921\":1008,\"wallet_counter_RUB_250921\":1015,\"countryName\":\"Nigeria\",\"countryCode\":\"NG\",\"addresses\":{\"eogsc\":{\"id\":\"eogsc\",\"title\":\"Plot 1034, Addr three, From may bus stop Uwani\",\"fullName\":\"Maliba three Angali\",\"phone\":\"0304993992\",\"phoneCode\":\"01\",\"postalCode\":\"k09485\",\"flatNo\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"1034 Main St\",\"street\":\"1034 Main St\",\"addressLine1\":\"Addr three, From may bus stop Uwani\",\"addressLine2\":\"This is four line 2 now abeg\",\"landmark\":\"Near Uwani Market\",\"area\":\"Uwani\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"Wanamo\",\"region\":\"\",\"countryText\":\"Nigeria\",\"countryCode\":\"NG\",\"isDefault\":false,\"createdAt\":\"2025-09-28 11:32:09\",\"updatedAt\":\"2025-09-28 11:32:09\"},\"uhvfo\":{\"id\":\"uhvfo\",\"title\":\"Plot 1034, Addr three, From may bus stop Uwani\",\"fullName\":\"Maliba three Angali\",\"phone\":\"0304993992\",\"phoneCode\":\"01\",\"postalCode\":\"k09485\",\"flatNo\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"1034 Main St\",\"street\":\"223 Main St\",\"addressLine1\":\"Addr three, From may bus stop Uwani\",\"addressLine2\":\"This when time is line 2 now abeg\",\"landmark\":\"Near Uwani Market\",\"area\":\"Uwani\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"Wanamo\",\"region\":\"\",\"countryText\":\"Nigeria\",\"countryCode\":\"NG\",\"isDefault\":true,\"createdAt\":\"2025-09-28 11:39:53\",\"updatedAt\":\"2025-09-28 11:51:57\"},\"njgsr\":{\"id\":\"njgsr\",\"title\":\"Plot 334, Addr two, From may bus stop Uwani\",\"fullName\":\"Maliba three Angali\",\"phone\":\"0304993992\",\"phoneCode\":\"01\",\"postalCode\":\"k09485\",\"flatNo\":\"\",\"apartmentNo\":\"\",\"blockNo\":\"\",\"plotNo\":\"334 Main St\",\"street\":\"334 Main St\",\"addressLine1\":\"Addr two, From may bus stop Uwani\",\"addressLine2\":\"This is wanna line 2 now abeg\",\"landmark\":\"Near Uwani Market\",\"area\":\"Uwani\",\"city\":\"\",\"state\":\"Bayelsa\",\"province\":\"Wanamo\",\"region\":\"\",\"countryText\":\"Nigeria\",\"countryCode\":\"NG\",\"isDefault\":false,\"createdAt\":\"2025-09-28 11:40:17\",\"updatedAt\":\"2025-09-28 11:40:17\"}}}',	'2025-09-04 04:25:56',	'2025-09-28 03:05:43'),
(6,	0,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/H3JQDVSV\\/portrait_H3JQDVSV.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/H3JQDVSV\\/idFront_H3JQDVSV.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/H3JQDVSV\\/idBack_H3JQDVSV.jpg\"},\"surname\":\"Wana\",\"otherNames\":\"Maggie\",\"fullName\":\"Deddie Maggie wana\"}',	'2025-09-04 04:26:45',	'2025-09-04 04:26:45'),
(7,	0,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/AZPKZTF4\\/portrait_AZPKZTF4.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/AZPKZTF4\\/idFront_AZPKZTF4.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d04\\/t001\\/AZPKZTF4\\/idBack_AZPKZTF4.jpg\"},\"surname\":\"Smart\",\"otherNames\":\"Maggie wana Perry\",\"fullName\":\"Deddie Maggie wana Perry Smart\"}',	'2025-09-04 04:27:34',	'2025-09-04 04:27:34'),
(8,	1377594417,	1,	NULL,	NULL,	'{\"signup_upload_images\":{\"portrait\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d13\\/t001\\/WN8WLGHX\\/portrait_WN8WLGHX.jpg\",\"idFront\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d13\\/t001\\/WN8WLGHX\\/idFront_WN8WLGHX.jpeg\",\"idBack\":\"http:\\/\\/localhost:8080\\/images\\/y2025\\/m09\\/d13\\/t001\\/WN8WLGHX\\/idBack_WN8WLGHX.jpg\"},\"surname\":\"\",\"otherNames\":\"\",\"fullName\":\"Deddie\"}',	'2025-09-13 03:55:11',	'2025-09-13 03:55:11'),
(9,	1206876655,	1,	NULL,	NULL,	'{\"wallet_counter_NGN_251031\":1003}',	'2025-10-31 07:37:38',	'2025-10-31 07:45:54');

DROP TABLE IF EXISTS `vaults`;
CREATE TABLE `vaults` (
  `ai` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `vaultid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` mediumtext COLLATE utf8mb4_unicode_ci,
  `capacity` int(10) unsigned NOT NULL DEFAULT '0',
  `status` tinyint(3) unsigned NOT NULL DEFAULT '1',
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `vault_stocks`;
CREATE TABLE `vault_stocks` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vaultfk` smallint(5) unsigned NOT NULL,
  `productfk` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT '0',
  `reserved` int(10) unsigned NOT NULL DEFAULT '0',
  `createdat` datetime NOT NULL,
  `updatedat` datetime NOT NULL,
  PRIMARY KEY (`ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `wallets`;
CREATE TABLE `wallets` (
  `ai` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NGN',
  `status` tinyint(3) NOT NULL DEFAULT '1',
  `balance` bigint(20) NOT NULL DEFAULT '0',
  `txcount` smallint(5) unsigned NOT NULL DEFAULT '0',
  `detailsjson` mediumtext COLLATE utf8mb4_unicode_ci,
  `createdat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `filledat` datetime DEFAULT NULL COMMENT 'When this wallet was marked full',
  PRIMARY KEY (`ai`),
  KEY `idx_filledat` (`filledat`),
  KEY `idx_user_currency_status` (`userid`,`currency`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `wallets` (`ai`, `userid`, `currency`, `status`, `balance`, `txcount`, `detailsjson`, `createdat`, `updatedat`, `filledat`) VALUES
(1,	1907267242,	'KRW',	2,	834450,	6,	'{\"aggr_tx\":23,\"aggr_tx_KRW\":6,\"flow\":{\"250921-ixb-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":878370,\"nb\":878370,\"tm\":\"2025-09-21 12:46:31\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"d8d794d0950c46d8049bb4b806f61cbef69cdf392b1a1650362a0794ac5b6c8e\"},\"250921-wwt-1002\":{\"rsn\":\"reverse for the good of mankind\",\"ob\":878370,\"amt\":20220,\"nb\":858150,\"tm\":\"2025-09-21 12:47:54\",\"tpy\":\"debit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"7f8caf2160d76a45a0ef864b6f55ca5adb0c93ea9d234465cc4a3739d54c7967\"},\"250921-yfz-1003\":{\"rsn\":\"reverse for the good of mankind\",\"ob\":858150,\"amt\":20220,\"nb\":837930,\"tm\":\"2025-09-21 12:47:55\",\"tpy\":\"debit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"bf89e40229c6522ee501cd5a35afc37eb776068f534b63cfaa39397d9691981f\"},\"250921-vsa-1004\":{\"rsn\":\"reverse for the good of mankind\",\"ob\":837930,\"amt\":20220,\"nb\":817710,\"tm\":\"2025-09-21 12:47:56\",\"tpy\":\"debit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"aa0cb2d06662d0dba0c795585edcadf42531309a69cbc2ce9c488d7636586e7b\"},\"250921-fgh-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":817710,\"amt\":8370,\"nb\":826080,\"tm\":\"2025-09-21 12:59:08\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"3975220f2fc57bde105587db7af82d968e461bce08ee02814d2dd1db646e8a09\"},\"250921-cyz-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":826080,\"amt\":8370,\"nb\":834450,\"tm\":\"2025-09-21 12:59:59\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"74e0fc9a4dfd588a196d06a0193fa90cfb979e353d1d3fa8ab565711bcbfb65a\"}}}',	'2025-09-21 12:46:31',	'2025-09-21 12:00:01',	'2025-09-21 13:00:01'),
(2,	1907267242,	'SEK',	2,	5270220,	6,	'{\"aggr_tx\":7,\"aggr_tx_SEK\":6,\"flow\":{\"250921-fxb-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":878370,\"nb\":878370,\"tm\":\"2025-09-21 12:47:16\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"cfad8d443a8b10fb811b675b147c8c4507ffce73ce8393a1de5d7197a61a2360\"},\"250921-yiy-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":878370,\"amt\":878370,\"nb\":1756740,\"tm\":\"2025-09-21 12:47:16\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"1bc16ca62dc316f87aa0b0007f3b2ba5d6be49b39524a3c879c41db46b71b589\"},\"250921-oco-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":1756740,\"amt\":878370,\"nb\":2635110,\"tm\":\"2025-09-21 12:47:17\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"4b5a58d57bb98c3ad7a9e47c3fa36daec43d48175421abc1837e360c1634dde6\"},\"250921-tga-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":2635110,\"amt\":878370,\"nb\":3513480,\"tm\":\"2025-09-21 12:47:18\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6966af643e6d31afb7a6d23b3046467d366ef0339c84a4a0eb04170e0238a8f6\"},\"250921-zel-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":3513480,\"amt\":878370,\"nb\":4391850,\"tm\":\"2025-09-21 12:47:19\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"a89c01d0cf00b25f6cd755bbc3617aecc04631d7c79b475a1a7d71ed7d793f5a\"},\"250921-wrf-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":4391850,\"amt\":878370,\"nb\":5270220,\"tm\":\"2025-09-21 12:47:20\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"907fca23fc946f4433ab1e22715a96916270af6198b00392ea3286360b26125a\"}}}',	'2025-09-21 12:47:16',	'2025-09-21 11:47:39',	'2025-09-21 12:47:39'),
(3,	1907267242,	'SEK',	1,	7905330,	2,	'{\"aggr_tx\":9,\"aggr_tx_SEK\":8,\"flow\":{\"250921-qqf-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":6148590,\"amt\":878370,\"nb\":7026960,\"tm\":\"2025-09-21 12:47:39\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"0d1f91ad8fcbceb0be0e17cbd494ed412fe1266615019af97e9a429eca7482fe\"},\"250921-drn-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":7026960,\"amt\":878370,\"nb\":7905330,\"tm\":\"2025-09-21 12:47:40\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6805074276b678d4311a7d2d1ff1ec60003541a6905f07425cb9a4a2ba2f1880\"}}}',	'2025-09-21 12:47:39',	'2025-09-21 12:47:40',	NULL),
(5,	1907267242,	'CHF',	2,	58590,	7,	'{\"aggr_tx\":19,\"aggr_tx_CHF\":7,\"flow\":{\"250921-udi-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":8370,\"nb\":8370,\"tm\":\"2025-09-21 12:50:54\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"944430bf7a86e8762a24120cc456c42c9f1100622f3a449d0dbbd4d3a8c87167\"},\"250921-hef-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":8370,\"amt\":8370,\"nb\":16740,\"tm\":\"2025-09-21 12:50:55\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6ae183c25cdddebe73b13d4cc966d6921813be447365bded936b41fbe9c034d5\"},\"250921-iqc-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":16740,\"amt\":8370,\"nb\":25110,\"tm\":\"2025-09-21 12:50:56\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"68824ecf3b5ab677d61ba1b6598d99a33d1bb73f658a88c21f2faa1f13f88f24\"},\"250921-oet-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":25110,\"amt\":8370,\"nb\":33480,\"tm\":\"2025-09-21 12:50:57\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"ed2cf7f2fd274cd01812f542eb967ef068937761035f719fc15c80a38989eb01\"},\"250921-oam-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":33480,\"amt\":8370,\"nb\":41850,\"tm\":\"2025-09-21 12:50:57\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"11cd2a9b63074ef8e24ec19607b47fe245f2fa3e20575f8ad3ea0e617a3d2acf\"},\"250921-zgl-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":41850,\"amt\":8370,\"nb\":50220,\"tm\":\"2025-09-21 12:50:58\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"0761dc17d22584c9189b7d68e49ded7ab8a54f839d285f2f9c07fa52368552ff\"},\"250921-gmu-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":50220,\"amt\":8370,\"nb\":58590,\"tm\":\"2025-09-21 12:50:59\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"e2d29abd9ace8a240832acd27490fe22f93c3289f8182d3ef5d5a3a0544e18f6\"}}}',	'2025-09-21 12:50:54',	'2025-09-21 11:50:59',	'2025-09-21 12:50:59'),
(6,	1907267242,	'CHF',	1,	83700,	2,	'{\"aggr_tx\":21,\"aggr_tx_CHF\":9,\"flow\":{\"250921-ivc-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":66960,\"amt\":8370,\"nb\":75330,\"tm\":\"2025-09-21 12:50:59\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"bbea14f51a6c4e5e0c4c45feae3223ed67334fac8da408767919eaebb4401485\"},\"250921-ytn-1009\":{\"rsn\":\"for the good of mankind\",\"ob\":75330,\"amt\":8370,\"nb\":83700,\"tm\":\"2025-09-21 12:51:04\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"9257752d74de687f1501ec3a69daa61dda7dafd53334b6117bee494424075f60\"}}}',	'2025-09-21 12:50:59',	'2025-09-21 12:51:04',	NULL),
(7,	1907267242,	'KRW',	1,	851190,	1,	'{\"aggr_tx\":24,\"aggr_tx_KRW\":7,\"flow\":{\"250921-oqu-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":842820,\"amt\":8370,\"nb\":851190,\"tm\":\"2025-09-21 13:00:01\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"24659f119e159c1150f28862cce50c237fee2c973f1b53635a9b9bab91f0ac00\"}}}',	'2025-09-21 13:00:01',	'2025-09-21 12:00:01',	NULL),
(8,	1907267242,	'NZD',	2,	58590,	7,	'{\"aggr_tx\":31,\"aggr_tx_NZD\":7,\"flow\":{\"250921-kmx-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":8370,\"nb\":8370,\"tm\":\"2025-09-21 13:07:36\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"fc57eb8d87caa4c7e54a053382be044c5b26571c4acf6ec06b180d5e227865d1\"},\"250921-gon-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":8370,\"amt\":8370,\"nb\":16740,\"tm\":\"2025-09-21 13:07:38\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"a8772f4e4793feece05394de305ac0faa74d8f2301b42efcf0b61544ca9d95f1\"},\"250921-msu-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":16740,\"amt\":8370,\"nb\":25110,\"tm\":\"2025-09-21 13:07:41\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"a4b3bdea9df371e991f8924254ed4475be9e4a634d5625e9dd8b3b709416efcb\"},\"250921-bmz-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":25110,\"amt\":8370,\"nb\":33480,\"tm\":\"2025-09-21 13:07:44\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"e9063c9d38cd18e331792aa3009e0f41779ce8e4d5a9e2ded4897e489202f25d\"},\"250921-sxj-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":33480,\"amt\":8370,\"nb\":41850,\"tm\":\"2025-09-21 13:07:47\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"1ababfce12c3355ee7382d831f9e424476118bcd4f58c2c695d79fb572611fe4\"},\"250921-nqf-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":41850,\"amt\":8370,\"nb\":50220,\"tm\":\"2025-09-21 13:07:48\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"7dfee09c273cfce41cfbb7ac854f46c709ae9947ff1afc651c2482661339f0e3\"},\"250921-vyl-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":50220,\"amt\":8370,\"nb\":58590,\"tm\":\"2025-09-21 13:07:49\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6e7d19e5c457694657ca2f71f43e7aacd012f5a423f326b0666c25c07cfabb3d\"}}}',	'2025-09-21 13:07:36',	'2025-09-21 12:07:50',	'2025-09-21 13:07:50'),
(9,	1907267242,	'NZD',	1,	83700,	2,	'{\"aggr_tx\":33,\"aggr_tx_NZD\":9,\"flow\":{\"250921-son-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":66960,\"amt\":8370,\"nb\":75330,\"tm\":\"2025-09-21 13:07:50\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"157d9b884f8ed08272a41cdced40428262a476838a161fd5be6b6de6fa3cdfe0\"},\"250921-prn-1009\":{\"rsn\":\"for the good of mankind\",\"ob\":75330,\"amt\":8370,\"nb\":83700,\"tm\":\"2025-09-21 13:07:52\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"8a9b1cbf26ad555fe23a8d1792c78edc0c6df30815a6ae625e63d9ac510f478b\"}}}',	'2025-09-21 13:07:50',	'2025-09-21 13:07:52',	NULL),
(10,	1907267242,	'NOK',	2,	58590,	7,	'{\"aggr_tx\":40,\"aggr_tx_NOK\":7,\"flow\":{\"250921-nsp-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":8370,\"nb\":8370,\"tm\":\"2025-09-21 13:16:03\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"bc2764b70beafbf22badd76b8e1cd9032b1851a751b96ec719745337f2fc0869\"},\"250921-npi-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":8370,\"amt\":8370,\"nb\":16740,\"tm\":\"2025-09-21 13:16:12\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"9b17071fd48a600cc3a7c3c372acbb8b411c1631c2256518b04c49b3bdb7ed27\"},\"250921-ctn-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":16740,\"amt\":8370,\"nb\":25110,\"tm\":\"2025-09-21 13:16:13\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"dcd94db0e0284e3e14c0dc75b56ed0974017a16c8c265af979dad14c504565b6\"},\"250921-zjt-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":25110,\"amt\":8370,\"nb\":33480,\"tm\":\"2025-09-21 13:16:15\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"3593b723780ddaea1eabd4a921d0377acd49b0f5c8d68c25f55eb511925414c6\"},\"250921-gho-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":33480,\"amt\":8370,\"nb\":41850,\"tm\":\"2025-09-21 13:16:16\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"ae89d43cd0a6fee26260d9fe5e172ec1a9f8e84bacdaf0fc0b548d35bd02b825\"},\"250921-zlj-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":41850,\"amt\":8370,\"nb\":50220,\"tm\":\"2025-09-21 13:16:17\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"d243851b16757b2ff8f0f3673303b658319cc02adf57a0856de1e4554f709df4\"},\"250921-lrv-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":50220,\"amt\":8370,\"nb\":58590,\"tm\":\"2025-09-21 13:16:59\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"9d59ba1da6af46c1cbb805511fcbff38996ff45490eacd393a0ab8115d523b3a\"}}}',	'2025-09-21 13:16:03',	'2025-09-21 12:18:19',	'2025-09-21 13:18:19'),
(11,	1907267242,	'NOK',	1,	75330,	1,	'{\"aggr_tx\":41,\"aggr_tx_NOK\":8,\"flow\":{\"250921-qjj-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":66960,\"amt\":8370,\"nb\":75330,\"tm\":\"2025-09-21 13:18:19\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"3dce0114526c4b80f8772ce929a83972025de4e1463ba1710accb7921ba5ce2b\"}}}',	'2025-09-21 13:18:19',	'2025-09-21 12:18:19',	NULL),
(12,	1907267242,	'MXN',	2,	58590,	7,	'{\"aggr_tx\":48,\"aggr_tx_MXN\":7,\"flow\":{\"250921-ypz-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":8370,\"nb\":8370,\"tm\":\"2025-09-21 13:31:43\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"1e3f203f49b9cacea367dd8d8eb58eb52c0a79819e8b9c33c966b9f05ddf3611\"},\"250921-ifn-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":8370,\"amt\":8370,\"nb\":16740,\"tm\":\"2025-09-21 13:31:44\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"2ff2ec0b236a5083bb3d1d3dedbab7b569c3c7daf17883a314aee65b499a8459\"},\"250921-mok-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":16740,\"amt\":8370,\"nb\":25110,\"tm\":\"2025-09-21 13:31:45\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"d8c84ac84682e580348ec8b76a3f39e481bb3eb8bcfa9b21788ededcc1159660\"},\"250921-mnn-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":25110,\"amt\":8370,\"nb\":33480,\"tm\":\"2025-09-21 13:31:46\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6a950b66e65cc19a8cc0e12fef1497df1906ac721d62cc133bb4b20780b822dc\"},\"250921-sms-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":33480,\"amt\":8370,\"nb\":41850,\"tm\":\"2025-09-21 13:31:47\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"7ba369ee78d8a8987ed3ddb32a2f6b8543013a58e14ced39734433f9c97b5ec3\"},\"250921-zgr-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":41850,\"amt\":8370,\"nb\":50220,\"tm\":\"2025-09-21 13:31:48\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"5bfd9ce05c4d3c873c9c392883fa1284dba9832d284f5f8771d2993d719b9604\"},\"250921-rjh-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":50220,\"amt\":8370,\"nb\":58590,\"tm\":\"2025-09-21 13:32:33\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6fa79b587b976cc049ee49490da7d4fa65023726bc9a9a645e97582eb45578f5\"}}}',	'2025-09-21 13:31:43',	'2025-09-21 12:33:29',	'2025-09-21 13:33:29'),
(13,	1907267242,	'MXN',	1,	75330,	1,	'{\"aggr_tx\":49,\"aggr_tx_MXN\":8,\"flow\":{\"250921-rjd-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":66960,\"amt\":8370,\"nb\":75330,\"tm\":\"2025-09-21 13:33:29\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"dbb03446f3ea4c37b9652730e311f99f3bc33228d79cfeafed5c157afc004b2c\"}}}',	'2025-09-21 13:33:29',	'2025-09-21 12:33:29',	NULL),
(14,	1907267242,	'INR',	2,	58590,	7,	'{\"aggr_tx\":56,\"aggr_tx_INR\":7,\"flow\":{\"250921-ezr-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":8370,\"nb\":8370,\"tm\":\"2025-09-21 13:42:45\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"b7db8b91cc870ba602631db14946ee18ae8e5a74b58fe79159358db10d61f6d9\"},\"250921-jwc-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":8370,\"amt\":8370,\"nb\":16740,\"tm\":\"2025-09-21 13:42:47\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"009f4f41ca671358b7c6d0ab66078565d6f4b27ca76de1e93777cb940cebc3ab\"},\"250921-uup-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":16740,\"amt\":8370,\"nb\":25110,\"tm\":\"2025-09-21 13:42:48\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"95e1c3eaadfe57459fcf5d0cd0f45e52df7772d5acb909cbfe66de64d3d29ff6\"},\"250921-pkg-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":25110,\"amt\":8370,\"nb\":33480,\"tm\":\"2025-09-21 13:42:49\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"7c562e53404389e5cbbeb325a4da6aedb053d48296a95e0d4251e4466327d875\"},\"250921-nir-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":33480,\"amt\":8370,\"nb\":41850,\"tm\":\"2025-09-21 13:42:50\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"7fb792c02bf188d200035d0e49cfd68165b36795fbc5bf924f6a6464a1128e4c\"},\"250921-bvs-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":41850,\"amt\":8370,\"nb\":50220,\"tm\":\"2025-09-21 13:42:51\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"796206673db8c0598d1bd1da45f4142d6bdea5b39a97af26c45c0e2918b24f1e\"},\"250921-koz-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":50220,\"amt\":8370,\"nb\":58590,\"tm\":\"2025-09-21 13:43:43\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"c9bda282ebc2d63e9e402fccb31dadf64be2de2d33a931388646f56d1056ac76\"}}}',	'2025-09-21 13:42:45',	'2025-09-21 12:45:05',	'2025-09-21 13:45:05'),
(15,	1907267242,	'INR',	1,	75330,	1,	'{\"aggr_tx\":57,\"aggr_tx_INR\":8,\"flow\":{\"250921-dgw-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":66960,\"amt\":8370,\"nb\":75330,\"tm\":\"2025-09-21 13:45:05\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"09b7747830c1b00e92a02ddcda6e7e5145bc281d3a85ad41a2590bc49317e47c\"}}}',	'2025-09-21 13:45:05',	'2025-09-21 12:45:05',	NULL),
(16,	1907267242,	'RUB',	2,	58590,	7,	'{\"aggr_tx\":64,\"aggr_tx_RUB\":7,\"flow\":{\"250921-feu-1001\":{\"rsn\":\"for the good of mankind\",\"ob\":0,\"amt\":8370,\"nb\":8370,\"tm\":\"2025-09-21 13:55:39\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"9ac7cd5808c142bf7642a65e458e6a5a09fb554d86d45d6722a752ac70f40156\"},\"250921-dfy-1002\":{\"rsn\":\"for the good of mankind\",\"ob\":8370,\"amt\":8370,\"nb\":16740,\"tm\":\"2025-09-21 13:55:40\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"c10ce99dd161ec77d1126acee6308cd61736e8470e0acd614ad91f55c46d466d\"},\"250921-tat-1003\":{\"rsn\":\"for the good of mankind\",\"ob\":16740,\"amt\":8370,\"nb\":25110,\"tm\":\"2025-09-21 13:55:41\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"e7017ed66dcbd3665b3c0f2b60625a153cd8b52637b4d69fdbdf2e44e7f07b36\"},\"250921-gpf-1004\":{\"rsn\":\"for the good of mankind\",\"ob\":25110,\"amt\":8370,\"nb\":33480,\"tm\":\"2025-09-21 13:55:42\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"4c338450fe5382bd4b9563ad7521a62fc9e579728b3837bd2b6f8aeab10022d7\"},\"250921-zbe-1005\":{\"rsn\":\"for the good of mankind\",\"ob\":33480,\"amt\":8370,\"nb\":41850,\"tm\":\"2025-09-21 13:55:43\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"2ef313a6d9255e4114461f14838aa6802e3af4ff6d48692b8fefe2b6997a5bea\"},\"250921-zzr-1006\":{\"rsn\":\"for the good of mankind\",\"ob\":41850,\"amt\":8370,\"nb\":50220,\"tm\":\"2025-09-21 13:55:45\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"6d42f2bfdd9af45e04175273dfa5cfbbe3d8a48499376fe8354c9749eec08389\"},\"250921-edl-1007\":{\"rsn\":\"for the good of mankind\",\"ob\":50220,\"amt\":8370,\"nb\":58590,\"tm\":\"2025-09-21 13:56:00\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"46dc39caf1db275f1ac478e901d8e7d2ce146769f65d030144adbabca8450758\"}}}',	'2025-09-21 13:55:39',	'2025-09-21 12:56:11',	'2025-09-21 13:56:11'),
(17,	1907267242,	'RUB',	2,	117180,	7,	'{\"aggr_tx\":71,\"aggr_tx_RUB\":14,\"flow\":{\"250921-gbn-1008\":{\"rsn\":\"for the good of mankind\",\"ob\":58590,\"amt\":8370,\"nb\":66960,\"tm\":\"2025-09-21 13:56:11\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"0f06ad283d892e41b6442869459a74d324f6ad4b4b1842421a987ec25272e0ab\"},\"250921-lna-1009\":{\"rsn\":\"for the good of mankind\",\"ob\":66960,\"amt\":8370,\"nb\":75330,\"tm\":\"2025-09-21 14:09:32\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"5eb85c780889639cb67549bb1934e90fb0320e846dd00f4949d5f07a35342037\"},\"250921-brl-1010\":{\"rsn\":\"for the good of mankind\",\"ob\":75330,\"amt\":8370,\"nb\":83700,\"tm\":\"2025-09-21 14:09:33\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"d9a793baa9baabc6552e97c33af9392145942e511744659037f307053aed7fac\"},\"250921-ubq-1011\":{\"rsn\":\"for the good of mankind\",\"ob\":83700,\"amt\":8370,\"nb\":92070,\"tm\":\"2025-09-21 14:09:34\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"2addc8dab06491c4e081404e8794abfaebf14e8bb836f3bcb9466a89596e1025\"},\"250921-gqs-1012\":{\"rsn\":\"for the good of mankind\",\"ob\":92070,\"amt\":8370,\"nb\":100440,\"tm\":\"2025-09-21 14:09:35\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"26f9b8ffaa3d74ea79bc4f2a57d01be50ef080addc6244787fcfdc3f94f9c990\"},\"250921-dif-1013\":{\"rsn\":\"for the good of mankind\",\"ob\":100440,\"amt\":8370,\"nb\":108810,\"tm\":\"2025-09-21 14:09:36\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"f7f1ca1e3f14664b0966383dc7e888ff0afae471d209716132f8cdabd8ec0f5d\"},\"250921-whu-1014\":{\"rsn\":\"for the good of mankind\",\"ob\":108810,\"amt\":8370,\"nb\":117180,\"tm\":\"2025-09-21 14:09:38\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"80ffd0fad3ce7b48ebbac52a6966aa12ba23d8f7544c8fa752c94f627e32ae51\"}}}',	'2025-09-21 13:56:11',	'2025-09-21 13:11:19',	'2025-09-21 14:11:19'),
(18,	1907267242,	'RUB',	1,	125550,	1,	'{\"aggr_tx\":72,\"aggr_tx_RUB\":15,\"flow\":{\"250921-tgd-1015\":{\"rsn\":\"for the good of mankind\",\"ob\":117180,\"amt\":8370,\"nb\":125550,\"tm\":\"2025-09-21 14:11:19\",\"tpy\":\"credit\",\"reftype\":\"1\",\"refid\":\"888888\",\"tkn\":\"736f991282ac5e8da73f34f4b69e80961b2834294696a800385127e3c24f69ab\"}}}',	'2025-09-21 14:11:19',	'2025-09-21 13:11:19',	NULL),
(19,	1206876655,	'NGN',	1,	32450,	3,	'{\"aggr_tx\":3,\"aggr_tx_NGN\":3,\"flow\":{\"251031-dnq-1001\":{\"rsn\":\"For 9ja\",\"ob\":0,\"amt\":23450,\"nb\":23450,\"tm\":\"2025-10-31 07:37:38\",\"tpy\":\"credit\",\"reftype\":\"jam\",\"refid\":\"321\",\"tkn\":\"cbda2ebed7c079e5c57e81ee543da30f4e5684b17a0e96d2ce6ce5ce426456ff\"},\"251031-fxd-1002\":{\"rsn\":\"For 9ja\",\"ob\":23450,\"amt\":23450,\"nb\":46900,\"tm\":\"2025-10-31 07:38:18\",\"tpy\":\"credit\",\"reftype\":\"jam\",\"refid\":\"321\",\"tkn\":\"7fac5f57bf81a7f02c927dd35beebe199c4a4809c727e33baecc8fdd4a750fd6\"},\"251031-lvr-1003\":{\"rsn\":\"For 9ja\",\"ob\":46900,\"amt\":14450,\"nb\":32450,\"tm\":\"2025-10-31 07:45:54\",\"tpy\":\"debit\",\"reftype\":\"jam\",\"refid\":\"321\",\"tkn\":\"fb4d2aa2f143bc0bc869dd47c37c34903e729924d9222adcd1a15167653c7d15\"}}}',	'2025-10-31 07:37:38',	'2025-10-31 07:45:54',	NULL);

-- 2026-02-01 20:34:14
