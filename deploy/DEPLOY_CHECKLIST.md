# Deployment Checklist — `pages-ux-fixes`

> **Safety Rules**
> - Deploy from branch `pages-ux-fixes` only. Do **not** merge/push to `main` or `master` before sign-off.
> - **Never overwrite** production `config.php`, `admin/config/db.php`, `credentials.json`, `admin/includes/*_data.php`, or live `uploads/` media assets.

---

## 0. Compare With Live Copy First (Before Overwriting)

Download and diff these 6 files against the live production copy first so no teammate commits (`origin/main`) or live hotfixes are clobbered:
1. `admin/approvals.php` — check if live already has newer `?q=` search bar or Progress Reports rejection rules.
2. `whatsnew.php` — check if live carries teammate changes from `origin/main` (if so, merge them while keeping `ORDER BY sort_order ASC, id DESC` with fallback).
3. `index.php` — check if live has homepage banner/slider edits or custom announcement blocks.
4. `login.php` — check live proxy SSL (`HTTP_X_FORWARDED_PROTO`), `spoke_login_state.php`, and form labels.
5. `events_helper.php` — verify live event calendar helper parity.
6. `assets/css/custom.css` — verify no live-only CSS tweaks exist outside `#homepage-slider`.

---

## 1. Pre-Deployment Backup Steps (Mandatory)

1. **Back up the production MySQL/MariaDB database:**
   ```bash
   mysqldump -h <db_host> -u <db_user> -p --single-transaction --routines --triggers <db_name> > backup_anrf_pre_pages_ux_$(date +%Y%m%d_%H%M%S).sql
   ```
   Verify the backup file is non-empty (`ls -lh backup_anrf_*.sql`).

2. **Back up the existing production web files being replaced:**
   Archive the current live files (at minimum: `index.php`, `login.php`, `whatsnew.php`, `events_helper.php`, `gallery-1.php`, `assets/css/custom.css`, `admin/auth_check.php`, `admin/header.php`, `admin/footer.php`, `admin/sidebar.php`, `admin/approvals.php`, `admin/gallery*.php`, `admin/event_calendar.php`, `admin/banner_management.php`, `admin/announcements_management.php`, `admin/team_management.php`, `admin/manage_admins.php`, and `admin/includes/`):
   ```bash
   tar -czf backup_web_pre_pages_ux_$(date +%Y%m%d_%H%M%S).tar.gz \
     index.php login.php whatsnew.php events_helper.php gallery-1.php \
     assets/css/custom.css admin/
   ```
   *(Do **not** delete existing `admin/includes/*_data.php` or `config.php`.)*

---

## 2. File Classification (`git diff --name-only origin/master...HEAD`)

### A. Must Upload (`deploy/pages-ux-fixes.zip`)
- **Public / Root & Assets:**
  - `index.php` *(homepage slider query, eager slide decode, scoped JS)*
  - `login.php` *(proxy HTTPS check, `spoke_login_state` + `is_active` guard, `last_login` update)*
  - `whatsnew.php` *(`ORDER BY sort_order ASC, id DESC` with automatic fallback if `sort_order` column is absent)*
  - `events_helper.php`
  - `gallery-1.php`
  - `assets/css/custom.css` *(uniform slider height + `object-fit: contain` for tall posters on `#011c38`)*
  - `uploads/.htaccess` *(disables script execution inside `uploads/`)*
- **Admin Core, Shared Assets & Includes:**
  - `admin/auth_check.php` *(proxy HTTPS check, `spoke_login_state` + `kpi_permissions` + `isUohKpiSpoke()`)*
  - `admin/header.php` *(sapphire/slate/info token overrides removing DLabnav pink/purple, notification inbox CSS)*
  - `admin/footer.php` *(Pages delete modal & `pages.js`, plus spoke KPI permission controls)*
  - `admin/sidebar.php` *(uniform `Pages` group order + `Manage Spoke Admins` + Hub `KPIs` / Spoke role visibility)*
  - `admin/css/pages.css`
  - `admin/js/pages.js`
  - `admin/includes/csrf.php`
  - `admin/includes/delete_modal.php`
  - `admin/includes/empty_state.php`
  - `admin/includes/flash.php`
  - `admin/includes/kpi_permissions.php`
  - `admin/includes/list_toolbar.php`
  - `admin/includes/spoke_login_state.php`
  - `admin/includes/upload_helper.php`
  - `admin/includes/view_modal.php`
- **Admin Pages Modules (+ Hardened Approvals):**
  - `admin/gallery_albums_management.php`
  - `admin/gallery.php`
  - `admin/event_calendar.php`
  - `admin/banner_management.php`
  - `admin/announcements_management.php`
  - `admin/team_management.php`
  - `admin/manage_admins.php`
  - `admin/approvals.php` *(outside Pages scope; diff against live first if live has newer `?q=` search changes)*
- **Database Migrations (run once, then remove/restrict web access):**
  - `migrations/README.md`
  - `migrations/20261204_phase0_users_is_active.php` / `.sql`
  - `migrations/20261204_phase2_pages_columns.php` / `.sql`
  - `migrations/20261204_phase3_ensure_pages_tables.php` / `.sql`
  - `migrations/20261205_import_legacy_banners.php`
  - `migrations/20261205_import_legacy_gallery.php`

### B. Never Upload
- `config.php`, `admin/config/db.php`, `config.php.backup`, `credentials.json`, `.env`
- `admin/includes/spoke_login_state_data.php`, `admin/includes/kpi_permissions_data.php` *(live runtime state JSON files)*
- `*.bak`, `*.bak_*` (e.g. `index.php.bak_20261019`, `admin/*.bak_*`)
- `assets/img/` *(including `assets/img/anrf-group-banner.jpg` and `assets/img/1.jpg` — live already has `assets/img/anrf-group-banner.jpg` and must not be overwritten)*
- `uploads/` media content (`uploads/slider/*`, `uploads/gallery/*`), deleted QA test posters (`uploads/slider/test_qa_dummy_poster.jpg`, `uploads/slider/test_qa_master_dummy.jpg`) — remove the two `test_qa_*` files from live if present
- Repo / local QA & dev tooling: `.gitignore`, `scripts/check_colors.php`, `check_colors.php`, `scratch/`, `test_db.php`, `test_banner_sizing.html`, `temp_audit_*.html`, `ANRF_PAIR_*.md`

---

## 3. Staged Upload Order & Migration Run Order

If uploading via FTP/SFTP (rather than extracting all at once during a maintenance window), upload in this order so no page tries to `require` a missing helper before it exists on disk:

1. **Shared includes, CSS/JS & upload security guard (upload first):**
   - `admin/includes/csrf.php`, `admin/includes/flash.php`, `admin/includes/list_toolbar.php`, `admin/includes/empty_state.php`, `admin/includes/delete_modal.php`, `admin/includes/upload_helper.php`, `admin/includes/view_modal.php`, `admin/includes/spoke_login_state.php`, `admin/includes/kpi_permissions.php`
   - `admin/css/pages.css`, `admin/js/pages.js`
   - `uploads/.htaccess`
2. **Database migrations (upload, run once, then remove/restrict HTTP access):**
   - Upload `migrations/README.md`, `migrations/*.sql`, `migrations/*.php`, then run from SSH/CLI in `<webroot>` (or execute the `.sql` files in phpMyAdmin if SSH is unavailable; **all migrations are additive and idempotent**):
     ```bash
     php migrations/20261204_phase0_users_is_active.php
     php migrations/20261204_phase3_ensure_pages_tables.php
     php migrations/20261204_phase2_pages_columns.php
     php migrations/20261205_import_legacy_gallery.php
     php migrations/20261205_import_legacy_banners.php
     ```
   - *(Why this exact order: `phase0` adds `users.is_active` before `phase2` adds `last_login AFTER is_active`; `phase3` ensures `homepage_banners` and `announcements` exist before `phase2` checks `announcements.sort_order`; `phase2` adds `gallery_albums.cover_photo_id` before `import_legacy_gallery` reads it; and `import_legacy_banners` runs after `phase3`.)*
   - Verify each script prints `OK` / `ADDED` / `CREATED` / `SKIPPED` cleanly without errors.
   - *(Security)* Delete the runnable `.php` migration scripts from `<webroot>/migrations/` or block HTTP access (`Deny from all` in `migrations/.htaccess`) once done.
3. **Admin layout & Pages modules:**
   - `admin/header.php`, `admin/footer.php`, `admin/sidebar.php`
   - `admin/gallery_albums_management.php`, `admin/gallery.php`, `admin/event_calendar.php`, `admin/banner_management.php`, `admin/announcements_management.php`, `admin/team_management.php`, `admin/manage_admins.php`
4. **Public website files (after comparing with live copy):**
   - `assets/css/custom.css`, `events_helper.php`, `gallery-1.php`, `whatsnew.php`, `index.php`
5. **Auth gate & approvals last (after shared helpers like `spoke_login_state.php` and `kpi_permissions.php` are in place):**
   - `admin/auth_check.php`, `login.php`, `admin/approvals.php` *(only after comparing with live copy)*

Ensure permissions are `644` for files, `755` for directories, and `admin/includes/*_data.php` remain writable by PHP.

---

## 4. Post-Deployment Smoke Tests

- **Public Website (`1366px` & `375px`, 0 console errors):**
  - Visit `/`: confirm preloader clears, What's New ticker scrolls, and homepage slider uses uniform height (`object-fit: contain` on `#011c38`); if 2+ active banners exist, confirm auto-rotation and Prev/Next arrows work.
  - Visit `/gallery-1.php`: confirm historical and DB gallery albums load with photos and Drive Event Links.
- **Authentication & Role Isolation:**
  - Log in via `/login.php` as **Hub Admin**: verify sidebar shows `Dashboard`, `Approvals`, `KPIs`, `Pages` (`Collaborations`, `Research & Infrastructure`, `Gallery Albums`, `Drive Event Links`, `Event Calendar`, `Homepage Banners`, `Scrolling Ticker`, `Team Management`), and `Manage Spoke Admins` (separate item below `Pages`).
  - Log in as a **Spoke Admin**: verify `Pages` and `Manage Spoke Admins` are **not** shown, and only permitted KPI controls work.
- **All 7 Pages Modules (0 PHP errors, 0 console errors, no pink/purple/lavender UI elements):**
  - Open `gallery_albums_management.php`, `gallery.php`, `event_calendar.php`, `banner_management.php`, `announcements_management.php`, `team_management.php`, `manage_admins.php`.
  - Verify `Homepage Banners` shows `Expired on <date>` badges and clicking **Reuse** opens `#slideModal` with cleared schedule dates and `Status = Active`.
  - Test creating/editing/deleting a harmless test record (and clean it up afterwards) to confirm CSRF and file uploads work.

---

## 5. Rollback Steps

1. **Restore web files** from the pre-deploy archive created in Step 1:
   ```bash
   tar -xzf backup_web_pre_pages_ux_<timestamp>.tar.gz -C <webroot>
   ```
   Remove newly added files (`admin/css/pages.css`, `admin/js/pages.js`, `admin/includes/{csrf,delete_modal,empty_state,flash,list_toolbar,upload_helper}.php`) if you need an exact clean revert.
2. **Database:** Because all migrations in Step 3 are **additive and backward-compatible** (no tables or columns dropped/renamed), rolled-back code continues functioning without restoring the database. Only restore `backup_anrf_pre_pages_ux_<timestamp>.sql` if you must discard post-deploy data changes:
   ```bash
   mysql -h <db_host> -u <db_user> -p <db_name> < backup_anrf_pre_pages_ux_<timestamp>.sql
   ```
