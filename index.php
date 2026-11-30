<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/covers.php';
require_once __DIR__ . '/includes/header.php';
?>

<h1>SpaceTunes</h1>

<?php if (!isset($pdo) || $pdo === null): ?>
    <p class="msg">База данных не подключена. Откройте <a href="/install.php">/install.php</a> и завершите установку.</p>
<?php else:
$fresh = []; $total = 0; $pages = 1; $page = 1;
try {
    $perPage = 10;
    $total  = (int)$pdo->query('SELECT COUNT(*) FROM tracks')->fetchColumn();
    $pages  = max(1, (int)ceil($total / $perPage));
    $page   = max(1, min($pages, (int)($_GET['page'] ?? 1)));
    $offset = ($page - 1) * $perPage;

    $st = $pdo->prepare('SELECT t.*, a.name AS artist_name
        FROM tracks t
        LEFT JOIN artists a ON a.id = t.artist_id
        ORDER BY t.id DESC
        LIMIT ? OFFSET ?');
    $st->bindValue(1, $perPage, PDO::PARAM_INT);
    $st->bindValue(2, $offset, PDO::PARAM_INT);
    $st->execute();
    $fresh = $st->fetchAll();
} catch (PDOException $e) {
    echo '<p class="msg">Таблицы не найдены. Откройте <a href="/install.php">/install.php</a> — установщик создаст базу и демо-данные.</p>';
}
?>
<h2>Свежие треки <small><?= (int)$total ?> всего</small></h2>

<div class="track-grid">
<?php foreach ($fresh as $t): ?>
    <div class="track-card">
        <a href="/track.php?id=<?= (int)$t['id'] ?>"><img src="<?= cover_url($t['cover']) ?>" width="72" height="72" alt=""></a>
        <div class="track-info">
            <a class="track-title" href="/track.php?id=<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a>
            <span class="track-artist">
                <?php if (!empty($t['artist_id'])): ?>
                    <a href="/artist.php?id=<?= (int)$t['artist_id'] ?>"><?= htmlspecialchars($t['artist_name'] ?? '') ?></a>
                <?php else: ?>—<?php endif; ?>
            </span>
            <span class="track-meta">♪ <?= (int)$t['plays'] ?> · ↓ <?= (int)$t['downloads'] ?></span>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/pagination.php'; render_pagination($page, $pages); ?>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
