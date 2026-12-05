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

4. **Legacy Gallery Import — Import `/gallery/*` folders into `gallery_albums` and `gallery_photos`:**
   ```bash
   php migrations/20261205_import_legacy_gallery.php
   ```
   Idempotently imports the 3 legacy gallery folders (`album_date = NULL`, `institute_prefix = 'all'`). Skips existing albums and photos on re-runs.

5. **Legacy Banner Import — Import historical homepage poster(s) into `homepage_banners`:**
   ```bash
   php migrations/20261205_import_legacy_banners.php
   ```
   Idempotently imports `uploads/slider/poster_saral_ai_workshop.jpeg` (`"Saral AI Workshop"`, `status = 'Active'`, no dates, `institute_prefix = 'all'`).

6. **Default Homepage Banner Import — Register `assets/img/anrf-group-banner.jpg` in `homepage_banners` (run last, after the other imports):**
   ```bash
   php migrations/20261206_import_default_banner.php
   ```
   Idempotently inserts `"Default Group Photo"` (`image_path = 'assets/img/anrf-group-banner.jpg'`, `status = 'Active'`, `institute_prefix = 'all'`, no start/end dates, `display_order = 0`) if not already present.

*(Note: `phase0` must run before `phase2` because `users.last_login` is added `AFTER is_active`, and `phase2` must run before `import_legacy_gallery` because that import reads `gallery_albums.cover_photo_id`. `phase2` checks table existence before every `ALTER`, so if `announcements` is missing, `phase2` skips it cleanly and `phase3` creates it with `sort_order` included.)*
