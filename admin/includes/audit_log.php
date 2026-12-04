<?php
/**
 * admin/includes/audit_log.php
 * Audit logging and safe edit-field preservation helpers for Pages admin modules.
 */

if (!function_exists('getAuditActorName')) {
    function getAuditActorName(): string
    {
        if (!empty($_SESSION['username'])) {
            return (string)$_SESSION['username'];
        }
        if (!empty($_SESSION['user'])) {
            return (string)$_SESSION['user'];
        }
        return 'unknown';
    }
}

if (!function_exists('logPagesAudit')) {
    /**
     * Inserts an audit row into pages_audit_log (never throws to break caller flow).
     */
    function logPagesAudit(
        PDO $pdo,
        string $tableName,
        int $recordId,
        string $fieldName,
        ?string $oldValue,
        ?string $newValue,
        ?string $changedBy = null
    ): void {
        try {
            $actor = $changedBy ?? getAuditActorName();
            $stmt = $pdo->prepare("
                INSERT INTO `pages_audit_log` (`table_name`, `record_id`, `field_name`, `old_value`, `new_value`, `changed_by`)
                VALUES (:tbl, :rid, :fld, :old_val, :new_val, :actor)
            ");
            $stmt->execute([
                ':tbl'     => $tableName,
                ':rid'     => $recordId,
                ':fld'     => $fieldName,
                ':old_val' => $oldValue,
                ':new_val' => $newValue,
                ':actor'   => $actor,
            ]);
        } catch (Throwable $e) {
            error_log('[ANRF-PAIR][pages_audit_log] ' . $e->getMessage());
        }
    }
}

if (!function_exists('logPagesFieldChanges')) {
    /**
     * Compares tracked fields between old DB row and new values, logging any changes.
     */
    function logPagesFieldChanges(
        PDO $pdo,
        string $tableName,
        int $recordId,
        array $oldRow,
        array $newValues,
        array $fields,
        ?string $changedBy = null
    ): void {
        foreach ($fields as $field) {
            $oldStr = array_key_exists($field, $oldRow) && $oldRow[$field] !== null ? (string)$oldRow[$field] : null;
            $newStr = array_key_exists($field, $newValues) && $newValues[$field] !== null ? (string)$newValues[$field] : null;
            if ($oldStr !== $newStr) {
                logPagesAudit($pdo, $tableName, $recordId, $field, $oldStr, $newStr, $changedBy);
            }
        }
    }
}

if (!function_exists('resolveEditFieldFromPost')) {
    /**
     * On EDIT, returns trimmed POST field value if present and non-empty; otherwise preserves existing DB value.
     */
    function resolveEditFieldFromPost(array $post, string $key, ?string $existingValue): ?string
    {
        if (array_key_exists($key, $post)) {
            $val = trim((string)$post[$key]);
            if ($val !== '') {
                return $val;
            }
        }
        return $existingValue;
    }
}
