<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Исполнители</h1>
<?php if (!isset($pdo) || $pdo === null): ?>
<p class="msg">База данных не подключена. Откройте <a href="/install.php">/install.php</a>.</p>
<?php else:
$rows = [];
try {
    $rows = $pdo->query('SELECT ar.*, COUNT(t.id) AS tracks_count
        FROM artists ar
        LEFT JOIN tracks t ON t.artist_id = ar.id
        GROUP BY ar.id
        ORDER BY ar.name')->fetchAll();
} catch (PDOException $e) {
    echo '<p class="msg">Таблицы не найдены. Откройте <a href="/install.php">/install.php</a>.</p>';
}
?>
<div class="track-grid">
<?php foreach ($rows as $a): ?>
    <div class="track-card">
        <a href="/artist.php?id=<?= (int)$a['id'] ?>"><img src="<?= cover_url($a['photo']) ?>" width="64" height="64" style="border-radius:50%" alt=""></a>
        <div class="track-info">
            <a class="track-title" href="/artist.php?id=<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['name']) ?></a>
            <span class="track-meta">Треков: <?= (int)$a['tracks_count'] ?></span>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
