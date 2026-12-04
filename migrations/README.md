# Hub Admin Pages — Database Migrations

> **IMPORTANT — Back up your database before running any migration:**
> ```bash
> mysqldump -u root -p <database_name> > backup_before_pages_migrations_$(date +%Y%m%d_%H%M%S).sql
> ```

All migrations below are **strictly additive and idempotent** (they check table/column existence before running `CREATE`/`ALTER`, and never drop or rename existing tables or columns). Re-running any script is safe.

## Run Order

Execute the PHP migration runners from the repository root in this order:

1. **Phase 0 — User suspension support (`users.is_active`):**
   ```bash
   php migrations/20261204_phase0_users_is_active.php
   ```
   Adds `users.is_active TINYINT(1) NOT NULL DEFAULT 1`, backfills any `NULL` rows to `1`, and enforces `NOT NULL DEFAULT 1`.

2. **Phase 3 — Ensure Pages tables & base columns (`homepage_banners`, `announcements`):**
   ```bash
   php migrations/20261204_phase3_ensure_pages_tables.php
   ```
   Creates `homepage_banners` and `announcements` if missing and ensures all expected columns exist (removes runtime DDL from admin page requests).

3. **Phase 2 — Additive UX feature columns (`announcements.sort_order`, `gallery_albums.cover_photo_id`, `users.last_login`, `team.approval_status`):**
   ```bash
   php migrations/20261204_phase2_pages_columns.php
   ```
   Checks table and column existence individually and prints one status line per check.

*(Running Phase 2 before Phase 3 is also safe: any table not yet present is cleanly skipped by Phase 2 and then created with all columns by Phase 3.)*
