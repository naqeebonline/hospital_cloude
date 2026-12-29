-- =============================================================================
-- Inventory Audit Module (auditable pharmacy inventory value)
-- Run this SQL on hospital AND pharmacy copy databases.
-- Does NOT change existing tables or live stock logic.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `inventory_audit_snapshots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `audit_id` BIGINT UNSIGNED NOT NULL,
  `audit_no` VARCHAR(50) NULL,
  `store_id` BIGINT UNSIGNED NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `system_qty_before` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'System qty before approve',
  `phy_qty` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Physical / pharmacy qty after approve',
  `qty_diff` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'phy - system',
  `unit_cost` DECIMAL(14,4) NOT NULL DEFAULT 0.0000 COMMENT 'Weighted avg UnitPrice',
  `value_before` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `value_after` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `value_diff` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  `alert_flag` TINYINT NOT NULL DEFAULT 0 COMMENT '1 = unexpected increase',
  `alert_note` VARCHAR(255) NULL,
  `approved_at` DATETIME NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_audit_product` (`audit_id`, `product_id`),
  KEY `idx_audit_id` (`audit_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_store_id` (`store_id`),
  KEY `idx_approved_at` (`approved_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `inventory_audit_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `audit_id` BIGINT UNSIGNED NOT NULL,
  `from_audit_id` BIGINT UNSIGNED NULL COMMENT 'Previous audit for period compare',
  `store_id` BIGINT UNSIGNED NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `alert_type` VARCHAR(40) NOT NULL COMMENT 'unexpected_increase | unexplained_gain | large_shortage | value_spike',
  `severity` VARCHAR(20) NOT NULL DEFAULT 'warning' COMMENT 'info | warning | critical',
  `qty_expected` DECIMAL(14,2) NULL,
  `qty_actual` DECIMAL(14,2) NULL,
  `qty_gap` DECIMAL(14,2) NULL,
  `value_gap` DECIMAL(16,2) NULL,
  `message` VARCHAR(500) NOT NULL,
  `is_acknowledged` TINYINT NOT NULL DEFAULT 0,
  `acknowledged_by` BIGINT UNSIGNED NULL,
  `acknowledged_at` DATETIME NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_alert_audit` (`audit_id`),
  KEY `idx_alert_product` (`product_id`),
  KEY `idx_alert_open` (`is_acknowledged`, `severity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: add menu row manually in your menus table pointing to:
--   inventory-audit
-- Route name: inventory_audit.index
-- Allowed roles: Pharmacy User, Super Admin, District Super Admin
