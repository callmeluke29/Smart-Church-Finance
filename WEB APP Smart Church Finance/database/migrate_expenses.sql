-- ============================================================
-- Smart Church Finance - Expenses Migration
-- Run this ONCE on an existing database to add new columns.
-- ============================================================

-- Add receipt_image column to expenses
ALTER TABLE `expenses`
  ADD COLUMN IF NOT EXISTS `receipt_image` varchar(255) DEFAULT NULL AFTER `expense_date`,
  ADD COLUMN IF NOT EXISTS `status` enum('active','archived') NOT NULL DEFAULT 'active' AFTER `receipt_image`,
  ADD COLUMN IF NOT EXISTS `archived_at` datetime DEFAULT NULL AFTER `status`;

-- Ensure funds table has a status column
ALTER TABLE `funds`
  ADD COLUMN IF NOT EXISTS `status` enum('active','inactive') NOT NULL DEFAULT 'active' AFTER `description`;

-- Update install.sql baseline: full expenses table (for fresh installs)
-- (See install.sql — it is updated separately)
