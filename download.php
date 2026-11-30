<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';

$id = (int)($_GET['id'] ?? 0);
$track = null;
if (isset($pdo) && $pdo) {
    try {
        $st = $pdo->prepare('SELECT file, title FROM tracks WHERE id = ?');
        $st->execute([$id]);
        $track = $st->fetch();
    } catch (PDOException $e) { $track = null; }
}

if (!$track || !$track['file'] || !is_file(__DIR__ . '/uploads/' . $track['file'])) {
    http_response_code(404);
    exit('Файл не найден');
}

try {
    $pdo->prepare('UPDATE tracks SET downloads = downloads + 1 WHERE id = ?')->execute([$id]);
} catch (PDOException $e) { /* счётчик не критичен */ }

$ext = pathinfo($track['file'], PATHINFO_EXTENSION) ?: 'mp3';
header('Content-Type: audio/mpeg');
header('Content-Length: ' . filesize(__DIR__ . '/uploads/' . $track['file']));
header('Content-Disposition: attachment; filename="track-' . $id . '.' . $ext . '"');
readfile(__DIR__ . '/uploads/' . $track['file']);
exit;
