-- Migration: Add last_activity to admin_sessions
-- Run this on your production database (phpMyAdmin SQL tab or MySQL client)

ALTER TABLE `admin_sessions` 
  ADD COLUMN `last_activity` DATETIME DEFAULT NULL AFTER `expires_at`;

-- Rollback (if necessary):
-- ALTER TABLE `admin_sessions` DROP COLUMN `last_activity`;
