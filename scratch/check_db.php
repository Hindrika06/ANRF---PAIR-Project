<?php
require_once __DIR__ . '/../config.php';

echo "=== SHOW TABLES LIKE '%progress%' ===\n";
$tables = $pdo->query("SHOW TABLES LIKE '%progress%'")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);

foreach ($tables as $t) {
    echo "\n=== COLUMNS FOR $t ===\n";
    $cols = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN);
    print_r($cols);
    
    echo "\n=== SAMPLE DATA FROM $t (LIMIT 2) ===\n";
    $rows = $pdo->query("SELECT * FROM `$t` LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
}
