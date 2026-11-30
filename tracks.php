<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';

$where  = '';
$params = [];
$extra  = [];
if (!empty($_GET['genre']))  { $where .= ' AND t.genre_id = ?';  $params[] = (int)$_GET['genre'];  $extra['genre'] = (int)$_GET['genre']; }
if (!empty($_GET['artist'])) { $where .= ' AND t.artist_id = ?'; $params[] = (int)$_GET['artist']; $extra['artist'] = (int)$_GET['artist']; }
if (!empty($_GET['album']))  { $where .= ' AND t.album_id = ?';  $params[] = (int)$_GET['album'];  $extra['album'] = (int)$_GET['album']; }

require_once __DIR__ . '/includes/header.php';
?>
<h1>Треки</h1>
<?php if (!isset($pdo) || $pdo === null): ?>
<p class="msg">База данных не подключена. Откройте <a href="/install.php">/install.php</a>.</p>
<?php else:
$rows = []; $total = 0; $pages = 1; $page = 1;
try {
    $stC = $pdo->prepare('SELECT COUNT(*) FROM tracks t WHERE 1' . $where);
    $stC->execute($params);
    $total = (int)$stC->fetchColumn();

    $perPage = 10;
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = max(1, min($pages, (int)($_GET['page'] ?? 1)));
    $offset = ($page - 1) * $perPage;

    $sql = 'SELECT t.*, a.name AS artist_name, al.title AS album_title, g.name AS genre_name
        FROM tracks t
        LEFT JOIN artists a ON a.id = t.artist_id
        LEFT JOIN albums al ON al.id = t.album_id
        LEFT JOIN genres g ON g.id = t.genre_id
        WHERE 1' . $where . '
        ORDER BY t.id DESC
        LIMIT ? OFFSET ?';
    $st = $pdo->prepare($sql);
    $i = 1;
    foreach ($params as $p) { $st->bindValue($i++, $p, PDO::PARAM_INT); }
    $st->bindValue($i++, $perPage, PDO::PARAM_INT);
    $st->bindValue($i, $offset, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll();
} catch (PDOException $e) {
    echo '<p class="msg">Таблицы не найдены. Откройте <a href="/install.php">/install.php</a>.</p>';
}
?>
<table class="track-table">
    <tr><th>Обложка</th><th>Название</th><th>Исполнитель</th><th>Альбом</th><th>Жанр</th><th>Длит.</th><th>♪ / ↓</th><th></th></tr>
    <?php foreach ($rows as $t): ?>
    <tr>
        <td><img src="<?= cover_url($t['cover']) ?>" width="40" height="40" alt=""></td>
        <td><a href="/track.php?id=<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a></td>
        <td><?php if (!empty($t['artist_id'])): ?><a href="/artist.php?id=<?= (int)$t['artist_id'] ?>"><?= htmlspecialchars($t['artist_name'] ?? '') ?></a><?php else: ?>—<?php endif; ?></td>
        <td><?php if (!empty($t['album_id'])): ?><a href="/album.php?id=<?= (int)$t['album_id'] ?>"><?= htmlspecialchars($t['album_title'] ?? '') ?></a><?php else: ?>—<?php endif; ?></td>
        <td><?= htmlspecialchars($t['genre_name'] ?? '—') ?></td>
        <td><?= $t['duration'] ? htmlspecialchars($t['duration']) : '—' ?></td>
        <td><?= (int)$t['plays'] ?> / <?= (int)$t['downloads'] ?></td>
        <td><?php if (audio_url($t['file'])): ?><a class="btn-download" href="/download.php?id=<?= (int)$t['id'] ?>"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
  <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
  <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
</svg></a><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<?php require_once __DIR__ . '/includes/pagination.php'; render_pagination($page, $pages, $extra); ?>

<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
