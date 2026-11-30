<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';

$id = (int)($_GET['id'] ?? 0);
require_once __DIR__ . '/includes/header.php';

$album = null; $tracks = [];
if (isset($pdo) && $pdo) {
    try {
        $st = $pdo->prepare('SELECT al.*, a.name AS artist_name
            FROM albums al
            LEFT JOIN artists a ON a.id = al.artist_id
            WHERE al.id = ?');
        $st->execute([$id]);
        $album = $st->fetch();
        if ($album) {
            $st2 = $pdo->prepare('SELECT t.*, g.name AS genre_name
                FROM tracks t
                LEFT JOIN genres g ON g.id = t.genre_id
                WHERE t.album_id = ? ORDER BY t.id');
            $st2->execute([$id]);
            $tracks = $st2->fetchAll();
        }
    } catch (PDOException $e) { $album = null; }
}
?>
<?php if (!$album): ?>
<h1>Альбом не найден</h1>
<p><a href="/albums.php">← Ко всем альбомам</a></p>
<?php else: ?>
<div class="entity-head">
    <img src="<?= cover_url($album['cover']) ?>" width="120" height="120" alt="">
    <div>
        <h1><?= htmlspecialchars($album['title']) ?></h1>
        <p class="muted">
            <?php if (!empty($album['artist_id'])): ?>
                <a href="/artist.php?id=<?= (int)$album['artist_id'] ?>"><?= htmlspecialchars($album['artist_name'] ?? '') ?></a> ·
            <?php endif; ?>
            <?= $album['year'] ? (int)$album['year'] . ' · ' : '' ?>Треков: <?= count($tracks) ?>
        </p>
    </div>
</div>
<table class="track-table">
    <tr><th>Обложка</th><th>Название</th><th>Жанр</th><th>Длит.</th><th>♪ / ↓</th><th></th></tr>
    <?php foreach ($tracks as $t): ?>
    <tr>
        <td><img src="<?= cover_url($t['cover']) ?>" width="40" height="40" alt=""></td>
        <td><a href="/track.php?id=<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a></td>
        <td><?= htmlspecialchars($t['genre_name'] ?? '—') ?></td>
        <td><?= $t['duration'] ? htmlspecialchars($t['duration']) : '—' ?></td>
        <td><?= (int)$t['plays'] ?> / <?= (int)$t['downloads'] ?></td>
        <td><?php if (audio_url($t['file'])): ?><a class="btn-download" href="/download.php?id=<?= (int)$t['id'] ?>">Скачать</a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
