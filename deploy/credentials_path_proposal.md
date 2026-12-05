# Proposed Credentials Path Configuration (`admin/get_sheet_data.php`)

> **Merge Scope Note:** `admin/get_sheet_data.php` is **not** in the 26-file `deploy/merged/` scope (the live copy is kept untouched during this merge). Zero files inside `deploy/merged/` read `credentials.json`. Therefore, this proposal is documented here without modifying live or merged PHP files.
> **Key Hygiene:** Contains zero key material, real passwords, or hostnames.

## Current Code (`admin/get_sheet_data.php`, live & repo identical)
- Line `9`: hard-codes `$client->setAuthConfig(__DIR__ . '/../credentials.json');` inside the web root (`credentials.json` directly under public webroot).
- Lines `38–45`: catches `Exception` and prints `$e->getMessage()`, `$e->getFile()`, and `$e->getLine()` directly to the HTTP response.

## Proposed Setting & Outside-Webroot Default

1. **In `config.php` (or server environment / Apache `SetEnv`):**
   Define one setting (`GOOGLE_CREDENTIALS_PATH` constant and/or `GOOGLE_APPLICATION_CREDENTIALS` environment variable), defaulting outside the public web root (`dirname(__DIR__) . '/private/anrf-google-credentials.json'`, i.e., one directory above the site document root).

```diff
--- a/config.php
+++ b/config.php
@@ -1,4 +1,11 @@
 <?php
+// Google Service Account JSON path (must live OUTSIDE public web root).
+// Override via server env var GOOGLE_APPLICATION_CREDENTIALS or edit constant here.
+if (!defined('GOOGLE_CREDENTIALS_PATH')) {
+    $envCredPath = getenv('GOOGLE_APPLICATION_CREDENTIALS');
+    define('GOOGLE_CREDENTIALS_PATH', ($envCredPath !== false && trim($envCredPath) !== '')
+        ? trim($envCredPath)
+        : dirname(__DIR__) . '/private/anrf-google-credentials.json');
+}
```

2. **In `admin/get_sheet_data.php`:**
   Load `config.php`, resolve the single setting (`GOOGLE_APPLICATION_CREDENTIALS` env var -> `GOOGLE_CREDENTIALS_PATH` constant -> outside-webroot default `dirname(__DIR__, 2) . '/private/anrf-google-credentials.json'`), validate existence/readability before calling `setAuthConfig()`, and return a clear non-leaking error when missing.

```diff
--- a/admin/get_sheet_data.php
+++ b/admin/get_sheet_data.php
@@ -1,12 +1,28 @@
 <?php
 require_once 'auth_check.php';
+require_once __DIR__ . '/../config.php';
 
 require_once __DIR__ . '/../vendor/autoload.php';
 
+$credentialsPath = getenv('GOOGLE_APPLICATION_CREDENTIALS');
+if ($credentialsPath === false || trim((string)$credentialsPath) === '') {
+    $credentialsPath = defined('GOOGLE_CREDENTIALS_PATH')
+        ? GOOGLE_CREDENTIALS_PATH
+        : dirname(__DIR__, 2) . '/private/anrf-google-credentials.json';
+}
+
+if (!is_string($credentialsPath) || $credentialsPath === '' || !is_file($credentialsPath) || !is_readable($credentialsPath)) {
+    error_log('[ANRF-PAIR][Sheets] Missing or unreadable Google service account credentials file.');
+    http_response_code(500);
+    header('Content-Type: application/json; charset=UTF-8');
+    echo json_encode(['error' => 'Google Sheets integration is not configured (credentials file missing or unreadable outside web root).']);
+    exit;
+}
+
 // Google Client Configuration
 $client = new Google\Client();
 $client->setApplicationName('ANRF Sheets');
-$client->setAuthConfig(__DIR__ . '/../credentials.json');
+$client->setAuthConfig($credentialsPath);
 $client->setScopes([
     Google\Service\Sheets::SPREADSHEETS_READONLY
 ]);
@@ -36,10 +52,8 @@
     echo json_encode($values);
 
 } catch (Exception $e) {
-    header('Content-Type: text/plain');
-
-    echo "ERROR\n";
-    echo "Message: " . $e->getMessage() . "\n";
-    echo "File: " . $e->getFile() . "\n";
-    echo "Line: " . $e->getLine() . "\n";
+    error_log('[ANRF-PAIR][Sheets] ' . $e->getMessage());
+    http_response_code(500);
+    header('Content-Type: application/json; charset=UTF-8');
+    echo json_encode(['error' => 'Failed to load Google Sheets data. Check server error logs.']);
 }
```

## Notes
- Keeping `anrf-google-credentials.json` inside `dirname(<webroot>) . '/private/'` ensures Apache/Nginx can never serve it over HTTP even if `.htaccess` is disabled or misconfigured.
- Keep `credentials.json` out of the web root on live once the new key is placed in the outside-webroot path (or after updating `admin/get_sheet_data.php` and `config.php`).
