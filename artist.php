<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';

$id = (int)($_GET['id'] ?? 0);
require_once __DIR__ . '/includes/header.php';

$artist = null; $tracks = []; $albums = [];
if (isset($pdo) && $pdo) {
    try {
        $st = $pdo->prepare('SELECT * FROM artists WHERE id = ?');
        $st->execute([$id]);
        $artist = $st->fetch();
        if ($artist) {
            $st2 = $pdo->prepare('SELECT t.*, g.name AS genre_name, al.title AS album_title
                FROM tracks t
                LEFT JOIN genres g ON g.id = t.genre_id
                LEFT JOIN albums al ON al.id = t.album_id
                WHERE t.artist_id = ? ORDER BY t.id DESC');
            $st2->execute([$id]);
            $tracks = $st2->fetchAll();
            $st3 = $pdo->prepare('SELECT * FROM albums WHERE artist_id = ? ORDER BY id DESC');
            $st3->execute([$id]);
            $albums = $st3->fetchAll();
        }
    } catch (PDOException $e) { $artist = null; }
}
?>
<?php if (!$artist): ?>
<h1>Исполнитель не найден</h1>
<p><a href="/artists.php">← Ко всем исполнителям</a></p>
<?php else: ?>
<div class="entity-head">
    <img src="<?= cover_url($artist['photo']) ?>" width="120" height="120" style="border-radius:50%" alt="">
    <div>
        <h1><?= htmlspecialchars($artist['name']) ?></h1>
        <p class="muted">Треков: <?= count($tracks) ?> · Альбомов: <?= count($albums) ?></p>
    </div>
</div>
<?php if ($albums): ?>
<h2>Альбомы</h2>
<div class="track-grid">
<?php foreach ($albums as $a): ?>
    <div class="track-card">
        <a href="/album.php?id=<?= (int)$a['id'] ?>"><img src="<?= cover_url($a['cover']) ?>" width="72" height="72" alt=""></a>
        <div class="track-info">
            <a class="track-title" href="/album.php?id=<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['title']) ?></a>
            <span class="track-meta"><?= $a['year'] ? (int)$a['year'] : '—' ?></span>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<h2>Треки</h2>
<table class="track-table">
    <tr><th>Обложка</th><th>Название</th><th>Альбом</th><th>Жанр</th><th>Длит.</th><th>♪ / ↓</th><th></th></tr>
    <?php foreach ($tracks as $t): ?>
    <tr>
        <td><img src="<?= cover_url($t['cover']) ?>" width="40" height="40" alt=""></td>
        <td><a href="/track.php?id=<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a></td>
        <td><?= htmlspecialchars($t['album_title'] ?? '—') ?></td>
        <td><?= htmlspecialchars($t['genre_name'] ?? '—') ?></td>
        <td><?= $t['duration'] ? htmlspecialchars($t['duration']) : '—' ?></td>
        <td><?= (int)$t['plays'] ?> / <?= (int)$t['downloads'] ?></td>
        <td><?php if (audio_url($t['file'])): ?><a class="btn-download" href="/download.php?id=<?= (int)$t['id'] ?>">Скачать</a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
