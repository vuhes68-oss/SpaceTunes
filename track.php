<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';

$id = (int)($_GET['id'] ?? 0);
require_once __DIR__ . '/includes/header.php';

$track = null;
if (isset($pdo) && $pdo) {
    try {
        $st = $pdo->prepare('SELECT t.*, a.name AS artist_name, al.title AS album_title, g.name AS genre_name
            FROM tracks t
            LEFT JOIN artists a ON a.id = t.artist_id
            LEFT JOIN albums al ON al.id = t.album_id
            LEFT JOIN genres g ON g.id = t.genre_id
            WHERE t.id = ?');
        $st->execute([$id]);
        $track = $st->fetch();
    } catch (PDOException $e) { $track = null; }
}
?>
<?php if (!$track): ?>
<h1>Трек не найден</h1>
<p><a href="/tracks.php">← Ко всем трекам</a></p>
<?php else: ?>
<h1><?= htmlspecialchars($track['title']) ?></h1>
<div class="track-page">
    <img src="<?= cover_url($track['cover']) ?>" width="180" height="180" alt="">
    <div class="track-page-info">
        <p>Исполнитель:
            <?php if (!empty($track['artist_id'])): ?>
                <a href="/artist.php?id=<?= (int)$track['artist_id'] ?>"><?= htmlspecialchars($track['artist_name'] ?? '') ?></a>
            <?php else: ?>—<?php endif; ?>
        </p>
        <p>Альбом:
            <?php if (!empty($track['album_id'])): ?>
                <a href="/album.php?id=<?= (int)$track['album_id'] ?>"><?= htmlspecialchars($track['album_title'] ?? '') ?></a>
            <?php else: ?>—<?php endif; ?>
        </p>
        <p>Жанр: <?= htmlspecialchars($track['genre_name'] ?? '—') ?></p>
        <p>Длительность: <?= $track['duration'] ? htmlspecialchars($track['duration']) : '—' ?></p>
        <p class="track-meta">Прослушиваний: <?= (int)$track['plays'] ?> · Загрузок: <?= (int)$track['downloads'] ?></p>
        <?php $src = audio_url($track['file']); if ($src): ?>
            <audio controls data-track-id="<?= (int)$track['id'] ?>" src="<?= htmlspecialchars($src) ?>"></audio>
            <p><a class="btn-download" href="/download.php?id=<?= (int)$track['id'] ?>">Скачать <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
  <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
  <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
</svg></a></p>
        <?php else: ?>
            <p class="muted">Аудиофайл не загружен.</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
