<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/includes/db.php';

$id = (int)($_POST['id'] ?? 0);
if ($id && isset($pdo) && $pdo) {
    try {
        $pdo->prepare('UPDATE tracks SET plays = plays + 1 WHERE id = ?')->execute([$id]);
    } catch (PDOException $e) { /* счётчик не критичен */ }
}
header('Content-Type: application/json; charset=utf-8');
echo '{"ok":true}';
