-- =============================================================================
-- restore/fix_local_visibility.sql
-- Restores legacy visibility for gallery_albums (125, 126, 127) and
-- homepage_banners (334). Do NOT run automatically without review.
-- =============================================================================

-- Before values
SELECT id, album_name, institute_prefix
FROM `gallery_albums`
WHERE id IN (125, 126, 127)
ORDER BY id;

SELECT id, title, institute_prefix, status, image_path
FROM `homepage_banners`
WHERE id = 334;

-- Restore visibility
UPDATE `gallery_albums`
SET `institute_prefix` = 'all'
WHERE id IN (125, 126, 127);

UPDATE `homepage_banners`
SET `status` = 'Active'
WHERE id = 334;

-- After values
SELECT id, album_name, institute_prefix
FROM `gallery_albums`
WHERE id IN (125, 126, 127)
ORDER BY id;

SELECT id, title, institute_prefix, status, image_path
FROM `homepage_banners`
WHERE id = 334;
