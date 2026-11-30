<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Жанры</h1>
<?php if (!isset($pdo) || $pdo === null): ?>
<p class="msg">База данных не подключена. Откройте <a href="/install.php">/install.php</a>.</p>
<?php else:
$rows = [];
try {
    $rows = $pdo->query('SELECT g.*, COUNT(t.id) AS tracks_count
        FROM genres g
        LEFT JOIN tracks t ON t.genre_id = g.id
        GROUP BY g.id
        ORDER BY g.name')->fetchAll();
} catch (PDOException $e) {
    echo '<p class="msg">Таблицы не найдены. Откройте <a href="/install.php">/install.php</a>.</p>';
}
?>
<table class="track-table">
    <tr><th>Название</th><th>Треков</th></tr>
    <?php foreach ($rows as $g): ?>
    <tr>
        <td><a href="/tracks.php?genre=<?= (int)$g['id'] ?>"><?= htmlspecialchars($g['name']) ?></a></td>
        <td><?= (int)$g['tracks_count'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
