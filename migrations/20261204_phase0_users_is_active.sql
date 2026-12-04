-- Additive backward-compatible migration for Phase 0: user suspension support
-- Safe to run on MySQL 5.7+ / MariaDB 10.4+

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`;
