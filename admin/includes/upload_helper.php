<?php
/**
 * admin/includes/upload_helper.php
 * Strict server-side image upload validation:
 * - Size limit
 * - Extension whitelist
 * - finfo MIME inspection
 * - getimagesize() readability check
 * - Cryptographically random filename
 */

if (!function_exists('validateAndSaveImageUpload')) {
    function validateAndSaveImageUpload(
        array $file,
        string $destDir,
        string $relPrefix,
        int $maxBytes = 5242880,
        array $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif']
    ): array {
        $origName = (string)($file['name'] ?? 'file');
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($err !== UPLOAD_ERR_OK) {
            switch ($err) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errMsg = 'exceeds max upload size';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $errMsg = 'partially uploaded';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $errMsg = 'no file uploaded';
                    break;
                default:
                    $errMsg = 'upload error';
                    break;
            }
            return ['ok' => false, 'reason' => $errMsg, 'name' => $origName];
        }

        $size = (int)($file['size'] ?? 0);
        $maxMb = round($maxBytes / (1024 * 1024), 1);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'reason' => "over {$maxMb} MB", 'name' => $origName];
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            return ['ok' => false, 'reason' => 'unsupported file type', 'name' => $origName];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            return ['ok' => false, 'reason' => 'missing temporary upload file', 'name' => $origName];
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string)finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
            }
        } elseif (function_exists('mime_content_type')) {
            $mime = (string)mime_content_type($tmpPath);
        }

        $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
        if ($mime !== '' && !in_array(strtolower($mime), $allowedMimes, true)) {
            return ['ok' => false, 'reason' => 'not an image', 'name' => $origName];
        }

        $imgInfo = @getimagesize($tmpPath);
        if (!$imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['ok' => false, 'reason' => 'not a valid image', 'name' => $origName];
        }

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destFull = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $randomName;
        if (!@move_uploaded_file($tmpPath, $destFull)) {
            return ['ok' => false, 'reason' => 'failed to save file', 'name' => $origName];
        }

        return [
            'ok' => true,
            'path' => rtrim($relPrefix, '/') . '/' . $randomName,
            'full_path' => $destFull,
            'mime' => $mime,
            'width' => (int)$imgInfo[0],
            'height' => (int)$imgInfo[1],
            'name' => $origName,
        ];
    }
}
