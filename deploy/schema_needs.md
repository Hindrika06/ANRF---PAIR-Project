# Schema Needs for `deploy/merged/` (Read-Only Audit vs Original `schema.sql`)

This document compares every database table and column queried or mutated across the **26 merged files** in `deploy/merged/` against the baseline definitions in `schema.sql` (lines 1–1077). No migrations were executed by this audit.

## 1. Summary Table

| Table / Column | In `schema.sql`? | Files in `deploy/merged/` That Query/Mutate It | Behaviour If Missing |
| --- | --- | --- | --- |
| `announcements.sort_order` | No | `whatsnew.php`, `admin/announcements_management.php` | **Handled by safe fallback** on reads; **explicit user error (HTTP 400)** on drag-reorder |
| `announcements.is_active` | **Yes** (`schema.sql` line 86; listed here in case live/legacy DB predates it) | `whatsnew.php`, `admin/announcements_management.php` | **Silently ignored** in `whatsnew.php` (no DB headlines rendered); **error** in `admin/announcements_management.php` (CRUD/filter/toggle fail) |
| `gallery_albums.cover_photo_id` | No | `admin/gallery_albums_management.php` | **Handled by safe fallback** for album list/upload/delete; **explicit error** on "Set as cover" |
| `users.is_active` | No | `admin/auth_check.php`, `admin/manage_admins.php` | **Handled by safe fallback** (`spoke_login_state.php` still enforces suspend/activate) |
| `users.last_login` | No | `admin/manage_admins.php` | **Handled by safe fallback** (`Last Login` renders `Never`) |
| `team.approval_status` | No | `admin/team_management.php` | **Handled by safe fallback** (`INSERT`/`UPDATE` omit column; `approval_requests` still receives spoke submissions) |
| `pages_audit_log` (table) | No | `admin/includes/audit_log.php` (called by `announcements_management.php`, `banner_management.php`, `event_calendar.php`, `gallery.php`, `gallery_albums_management.php`, `team_management.php`) | **Silently ignored** (caught in `logPagesAudit()`, logged to PHP `error_log`; primary CRUD still succeeds) |
| `events` (table + columns) | No | `whatsnew.php`, `admin/event_calendar.php`, `admin/announcements_management.php` | **Silently ignored** in `whatsnew.php` & `announcements_management.php`; **error** in `admin/event_calendar.php` |
| `events.start_date` (fallback) | No (`events` uses `event_date`) | `admin/announcements_management.php` (L303–309) | **Handled by safe fallback**: queries `events.event_date` first, falling back to `events.start_date` only if needed |
| `{prefix}_gallery_events` (`cuk_`, `kannur_`, `mgu_`, `ou_`, `svu_`, `uoh_`, `yvu_gallery_events`) (7 tables) | No | `admin/gallery.php` | **Error** (`PDOException` caught, friendly error shown, list renders empty) |

---

## 2. Detailed Breakdown by Object

### 2.1 `announcements.sort_order`
- **Status in `schema.sql`:** Absent (`announcements` in `schema.sql` only defines `id`, `title`, `link`, `is_active`, `created_at`, `updated_at`).
- **Files & Usage:**
  - `deploy/merged/whatsnew.php` (L11): `SELECT title, link FROM announcements WHERE is_active = 1 ORDER BY sort_order ASC, id DESC`
  - `deploy/merged/admin/announcements_management.php`:
    - L64: `$pdo->query("SHOW COLUMNS FROM announcements LIKE 'sort_order'")` (`$hasSortOrder`)
    - L72–76 & L90: `action = 'reorder'` executes `UPDATE announcements SET sort_order = :ord WHERE id = :id`
    - L280 & L297: orders pagination list and live ticker preview by `sort_order ASC, id DESC` when `$hasSortOrder` is `true`
- **Behaviour if missing:**
  - `whatsnew.php` catches `PDOException $eCol` (L12–13) and executes the fallback query `ORDER BY id DESC` — **handled by safe fallback**.
  - `admin/announcements_management.php` falls back to `ORDER BY id DESC` for the table and live preview (L280, L297) — **handled by safe fallback**. Reorder POST (`action=reorder`, L72–75) returns HTTP `400` JSON: `{"ok":false,"message":"Ticker ordering requires the sort_order database column migration."}` — **controlled error**.

### 2.2 `announcements.is_active`
- **Status in `schema.sql`:** **Present** in `schema.sql` (`is_active TINYINT(1) DEFAULT 1`), verified here in case a target database was provisioned from an older dump.
- **Files & Usage:**
  - `deploy/merged/whatsnew.php` (L11, L13): filters `WHERE is_active = 1`
  - `deploy/merged/admin/announcements_management.php`: toggle handler `SELECT is_active` / `UPDATE ... SET is_active` (L116, L122), delete audit read (L149), edit/add (L201, L211, L230), status filter `WHERE is_active = :active` (L263), live preview `WHERE is_active = 1` (L298).
- **Behaviour if missing:**
  - `whatsnew.php`: Both L11 and its fallback L13 filter on `is_active = 1`; the outer `try/catch (Throwable $e)` (L21–23) **silently ignores** the error, omitting all `announcements` rows from the ticker.
  - `admin/announcements_management.php`: **Error** — no `SHOW COLUMNS` guard exists for `is_active`. List fetch (L273/L281 when filtered), status toggle, add, edit, and delete throw `PDOException` (shown to the admin via `logAndFriendlyDbError()`, L135/170/241/290), and the live preview fetch silently logs to `error_log` (L300).

### 2.3 `gallery_albums.cover_photo_id`
- **Status in `schema.sql`:** Absent (`gallery_albums` in `schema.sql` has `id`, `album_name`, `album_date`, `description`, `institute_prefix`, `created_at`, `updated_at`).
- **Files & Usage:**
  - `deploy/merged/admin/gallery_albums_management.php`:
    - L29: `SHOW COLUMNS FROM gallery_albums LIKE 'cover_photo_id'` (`$hasCoverCol`)
    - L187, L197–198, L237, L255–256: clears `cover_photo_id = NULL` before deleting a cover photo
    - L288–304: `action = 'set_cover'` updates `cover_photo_id`
    - L436–440, L482, L503–507: auto-sets first uploaded photo as `cover_photo_id`
    - L584–595: `COALESCE((SELECT cp.photo_path FROM gallery_photos cp WHERE cp.id = a.cover_photo_id LIMIT 1), ...)`
  - (`gallery-1.php` selects `*` from `gallery_albums` and does not read `cover_photo_id`.)
- **Behaviour if missing:**
  - **Handled by safe fallback** for album browsing, creating, uploading, and deleting: `$hasCoverCol` becomes `false`, thumbnail resolution falls back to the latest photo (`ORDER BY fp.id DESC LIMIT 1`, L589), and `cover_photo_id` reads/updates are skipped.
  - Explicit **user error** if clicking "Set as cover" (`action=set_cover`, L288–289): aborts safely without running invalid SQL and sets `$error = 'Album cover selection requires the cover_photo_id column migration.'` (note: in the photo card HTML at L800, `$isCover` is `false`, so "Set as cover" buttons remain clickable and display that error if submitted).

### 2.4 `users.is_active`
- **Status in `schema.sql`:** Absent (`users` in `schema.sql` has `id`, `username`, `password`, `institute_prefix`, `role`, `created_at`).
- **Files & Usage:**
  - `deploy/merged/admin/auth_check.php` (L43, L47): `SELECT * FROM users WHERE username = ? LIMIT 1`; checks `if (isset($userRow['is_active']) && (int)$userRow['is_active'] === 0)`
  - `deploy/merged/admin/manage_admins.php`: `SHOW COLUMNS FROM users LIKE 'is_active'` (L22), toggle `UPDATE users SET is_active = ?` (L118–120), `INSERT` with `is_active` (L203–206), status filter (L241–243), `SELECT` (L261), UI render (L361).
- **Behaviour if missing:**
  - **Handled by safe fallback** in both files: `auth_check.php` uses `isset($userRow['is_active'])` (`false` when absent) and still enforces session suspension via `spokeLoginState()` (`admin/includes/spoke_login_state.php`, L74–80); `manage_admins.php` sets `$hasIsActiveCol = false`, omits `is_active` from SQL `SELECT`/`INSERT`/`UPDATE`/`WHERE`, and still stores/reads active state via `spokeLoginStates()`.

### 2.5 `users.last_login`
- **Status in `schema.sql`:** Absent.
- **Files & Usage:**
  - `deploy/merged/admin/manage_admins.php`: `SHOW COLUMNS FROM users LIKE 'last_login'` (L23), conditionally selects `last_login` (L262), formats timestamp or `'Never'` (L399).
  - *(Note: `login.php` is not part of the 26 merged files; it remains the live version.)*
- **Behaviour if missing:**
  - **Handled by safe fallback** — `$hasLastLoginCol = false`, `last_login` is excluded from the `SELECT` column list (L262), and the "Last Login" column displays `'Never'` (L399).

### 2.6 `team.approval_status`
- **Status in `schema.sql`:** Absent (`team` in `schema.sql` defines `status`, not `approval_status`).
- **Files & Usage:**
  - `deploy/merged/admin/team_management.php`: `SHOW COLUMNS FROM team LIKE 'approval_status'` (L42–43), conditionally appends `approval_status = :approval_status` on `UPDATE` (L244–247) and `INSERT` (L291–295).
- **Behaviour if missing:**
  - **Handled by safe fallback** — `$hasTeamApprovalCol = false`; `INSERT`/`UPDATE` omit `approval_status` cleanly, while spoke approval workflow entries continue to be recorded in `approval_requests` via `submitKpiApprovalRequest()` (L265, L301).

### 2.7 `pages_audit_log` (Entire Table)
- **Status in `schema.sql`:** Absent.
- **Columns written:** `table_name`, `record_id`, `field_name`, `old_value`, `new_value`, `changed_by` (`id` and `changed_at` defaulted in migration).
- **Files & Usage:**
  - `deploy/merged/admin/includes/audit_log.php` (L35–46): `INSERT INTO pages_audit_log ...` inside `logPagesAudit()` / `logPagesFieldChanges()`.
  - Invoked on mutations in: `admin/announcements_management.php`, `admin/banner_management.php`, `admin/event_calendar.php`, `admin/gallery.php`, `admin/gallery_albums_management.php`, `admin/team_management.php`.
- **Behaviour if missing:**
  - **Silently ignored** — wrapped in `try { ... } catch (Throwable $e) { error_log('[ANRF-PAIR][pages_audit_log] ' . $e->getMessage()); }` (`audit_log.php` L33–49). Parent admin edits/deletes continue to succeed without throwing an error to the UI.

### 2.8 `events` (Entire Table + `event_date` / `start_date` Fallback)
- **Status in `schema.sql`:** Absent (exists on live/restored DB, where its date columns are `event_date` and `end_date`).
- **Files & Columns Referenced:**
  - `deploy/merged/whatsnew.php` (L27): reads `id, title, event_date, end_time, venue, publish_status`
  - `deploy/merged/admin/event_calendar.php` (L46, L50, L98, L106, L138, L242–290, L316–326, L423–451): reads/writes `id, title, description, university_id, event_date, end_date, start_time, end_time, venue, event_type, image, qr_code_image, visibility, status, publish_status, coordinator, resource_person, organizer, chief_patron, patrons, convener, organising_committee, registration_guidelines, training_schedule, created_by`
  - `deploy/merged/admin/announcements_management.php` (L302–310, L522–526): queries `SELECT id, title, event_date FROM events ORDER BY event_date DESC, id DESC LIMIT 100`, falling back to `SELECT id, title, start_date AS event_date FROM events ORDER BY start_date DESC, id DESC LIMIT 100`
- **Behaviour if missing:**
  - If `events` table is missing:
    - `whatsnew.php`: **Silently ignored** (L35–37 `catch (Throwable $e)`); no upcoming event items appear in the ticker.
    - `admin/event_calendar.php`: **Error** — `PDOException` displays friendly error banner and empty event table/zero KPI counts.
    - `admin/announcements_management.php`: **Silently ignored** (L308–310 `catch (PDOException $eFallback)`); logs `ticker_events_fetch` and renders `-- Select an event --` only.
  - If `events` has `event_date` (live/restored schema): `admin/announcements_management.php` populates the "Choose Event" dropdown cleanly; if an alternate schema uses `start_date`, the fallback query handles it cleanly.

### 2.9 `{prefix}_gallery_events` Tables (7 Institute Tables)
- **Status in `schema.sql`:** Absent (`cuk_gallery_events`, `kannur_gallery_events`, `mgu_gallery_events`, `ou_gallery_events`, `svu_gallery_events`, `uoh_gallery_events`, `yvu_gallery_events`).
- **Files & Columns Referenced:**
  - `deploy/merged/admin/gallery.php` (L54–60, L112, L137–164, L198, L206): reads/writes `id, event_name, coordinator_name, event_date, photos_drive_link, category, description, created_at`.
- **Behaviour if missing:**
  - **Error** — `PDOException` is caught (`L76`, `L177`, `L209`) and displays a friendly DB error banner; event link listing remains empty (`$allEvents = []`).

---

## 3. Files Audited With No Schema Additions Beyond `schema.sql`

- `deploy/merged/index.php` and `deploy/merged/admin/banner_management.php`: query `homepage_banners` (`id, title, short_description, target_url, start_datetime, end_datetime, institute_prefix, image_path, caption, display_order, status, created_at, updated_at`), all present in `schema.sql`.
- `deploy/merged/gallery-1.php`: queries `gallery_albums` (`id, album_name, album_date, description, institute_prefix`) and `gallery_photos` (`id, album_id, photo_path, caption`), all present in `schema.sql`.
- `deploy/merged/admin/approvals.php` and `deploy/merged/admin/sidebar.php`: query `approval_requests`, all columns present in `schema.sql`.
- No direct SQL queries in: `admin/header.php`, `admin/footer.php`, `admin/institute_banner.php`, `admin/role_access.php`, `admin/includes/delete_modal.php`, `admin/includes/empty_state.php`, `admin/includes/list_toolbar.php`, `admin/includes/view_modal.php`, `admin/css/pages.css`, `admin/js/pages.js`, `assets/css/custom.css`, `uploads/.htaccess`.
