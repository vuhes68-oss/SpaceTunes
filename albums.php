<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Альбомы</h1>
<?php if (!isset($pdo) || $pdo === null): ?>
<p class="msg">База данных не подключена. Откройте <a href="/install.php">/install.php</a>.</p>
<?php else:
$rows = [];
try {
    $rows = $pdo->query('SELECT al.*, a.name AS artist_name
        FROM albums al
        LEFT JOIN artists a ON a.id = al.artist_id
        ORDER BY al.id DESC')->fetchAll();
} catch (PDOException $e) {
    echo '<p class="msg">Таблицы не найдены. Откройте <a href="/install.php">/install.php</a>.</p>';
}
?>
<div class="track-grid">
<?php foreach ($rows as $r): ?>
    <div class="track-card">
        <a href="/album.php?id=<?= (int)$r['id'] ?>"><img src="<?= cover_url($r['cover']) ?>" width="72" height="72" alt=""></a>
        <div class="track-info">
            <a class="track-title" href="/album.php?id=<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['title']) ?></a>
            <span class="track-artist"><?= htmlspecialchars($r['artist_name'] ?? '—') ?><?= $r['year'] ? ' · ' . (int)$r['year'] : '' ?></span>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
