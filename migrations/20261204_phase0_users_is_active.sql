-- Additive backward-compatible migration for Phase 0: user suspension support
-- Note: MySQL 5.7/8.0 does not support ADD COLUMN IF NOT EXISTS; use the PHP runner
--       (migrations/20261204_phase0_users_is_active.php) for cross-engine idempotency.

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`;

UPDATE `users` SET `is_active` = 1 WHERE `is_active` IS NULL;

ALTER TABLE `users`
    MODIFY COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1;
