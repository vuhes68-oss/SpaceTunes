<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$configPath = __DIR__ . '/config.php';

if (!is_file($configPath)) {
    file_put_contents(
        $configPath,
        "<?php\n\$DB_HOST = 'localhost';\n\$DB_NAME = 'spacetunes';\n\$DB_USER = 'root';\n\$DB_PASS = '';\n\$ADMIN_PASSWORD = 'admin123';\n"
    );
    echo '<p>Создан config.php с реквизитами по умолчанию (root без пароля, база spacetunes, пароль админки admin123).</p>';
}

require $configPath;

function step(string $msg, string $status = 'ok'): void {
    $icon  = $status === 'ok' ? '✔' : ($status === 'warn' ? '⚠' : '✖');
    $color = $status === 'ok' ? '#4ade80' : ($status === 'warn' ? '#fbbf24' : '#f87171');
    echo '<p style="color:' . $color . ';margin:4px 0;font-size:14px">' . $icon . ' ' . htmlspecialchars($msg) . '</p>';
}

echo '<h2>Установка SpaceTunes</h2>';

// Единственное исключение из правила «одно подключение»: установщик работает
// до создания базы, поэтому подключается без имени базы (помечено комментарием).
try {
    $pdo = new PDO('mysql:host=' . $DB_HOST . ';charset=utf8mb4', $DB_USER, $DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    step('Подключение к MySQL: ok');
} catch (PDOException $e) {
    step('Нет подключения к MySQL: ' . $e->getMessage(), 'fail');
    exit;
}

$safeName = str_replace('`', '', $DB_NAME);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$safeName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$safeName`");
step('База данных «' . $DB_NAME . '»: ok');

// Таблицы
$pdo->exec("CREATE TABLE IF NOT EXISTS artists (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS albums (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    artist_id INT UNSIGNED NULL,
    year INT NULL,
    cover VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS genres (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS tracks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    artist_id INT UNSIGNED NULL,
    album_id INT UNSIGNED NULL,
    genre_id INT UNSIGNED NULL,
    duration VARCHAR(8) NOT NULL DEFAULT '',
    file VARCHAR(255) NOT NULL DEFAULT '',
    cover VARCHAR(255) NOT NULL DEFAULT '',
    downloads INT UNSIGNED NOT NULL DEFAULT 0,
    plays INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

step('Таблицы artists, albums, genres, tracks: ok');

// Колонки — на случай старой базы, повторный запуск безопасен
foreach ([
    ['tracks', 'cover', "VARCHAR(255) NOT NULL DEFAULT ''"],
    ['tracks', 'downloads', 'INT UNSIGNED NOT NULL DEFAULT 0'],
    ['tracks', 'plays', 'INT UNSIGNED NOT NULL DEFAULT 0'],
    ['tracks', 'duration', "VARCHAR(8) NOT NULL DEFAULT ''"],
    ['albums', 'cover', "VARCHAR(255) NOT NULL DEFAULT ''"],
    ['albums', 'year', 'INT NULL'],
    ['artists', 'photo', "VARCHAR(255) NOT NULL DEFAULT ''"],
] as $spec) {
    [$table, $col, $def] = $spec;
    $st = $pdo->prepare('SHOW COLUMNS FROM `' . $table . '` LIKE ?');
    $st->execute([$col]);
    if (!$st->fetch()) {
        $pdo->exec('ALTER TABLE `' . $table . '` ADD `' . $col . '` ' . $def);
        step('Колонка ' . $table . '.' . $col . ' добавлена');
    } else {
        step('Колонка ' . $table . '.' . $col . ' уже есть', 'ok');
    }
}

// Чистка висячих ссылок перед внешними ключами
$pdo->exec('UPDATE tracks t LEFT JOIN artists a ON a.id = t.artist_id SET t.artist_id = NULL WHERE t.artist_id IS NOT NULL AND a.id IS NULL');
$pdo->exec('UPDATE tracks t LEFT JOIN albums al ON al.id = t.album_id SET t.album_id = NULL WHERE t.album_id IS NOT NULL AND al.id IS NULL');
$pdo->exec('UPDATE tracks t LEFT JOIN genres g ON g.id = t.genre_id SET t.genre_id = NULL WHERE t.genre_id IS NOT NULL AND g.id IS NULL');
$pdo->exec('UPDATE albums al LEFT JOIN artists a ON a.id = al.artist_id SET al.artist_id = NULL WHERE al.artist_id IS NOT NULL AND a.id IS NULL');
step('Висячие ссылки проверены и очищены: ok');

// Внешние ключи ON DELETE SET NULL — под логику удаления из админки
$fks = [
    ['tracks', 'artist_id', 'artists', 'fk_tracks_artist'],
    ['tracks', 'album_id', 'albums', 'fk_tracks_album'],
    ['tracks', 'genre_id', 'genres', 'fk_tracks_genre'],
    ['albums', 'artist_id', 'artists', 'fk_albums_artist'],
];
foreach ($fks as $spec) {
    [$table, $col, $ref, $name] = $spec;
    $found = false;
    foreach ($pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetchAll() as $row) {
        if (strpos($row['Create Table'], $name) !== false) { $found = true; break; }
    }
    if ($found) { step('Внешний ключ ' . $name . ' уже есть', 'ok'); continue; }
    try {
        $pdo->exec('ALTER TABLE `' . $table . '` ADD CONSTRAINT `' . $name . '` FOREIGN KEY (`' . $col . '`) REFERENCES `' . $ref . '`(id) ON DELETE SET NULL');
        step('Внешний ключ ' . $name . ': ok');
    } catch (PDOException $e) {
        step('Внешний ключ ' . $name . ' не создан: ' . $e->getMessage(), 'warn');
    }
}

// Уникальные индексы — только если нет дубликатов в данных
$uniques = [
    ['artists', 'name', 'uq_artists_name'],
    ['albums', 'title', 'uq_albums_title'],
    ['genres', 'name', 'uq_genres_name'],
];
foreach ($uniques as $spec) {
    [$table, $col, $idx] = $spec;
    $exists = false;
    foreach ($pdo->query('SHOW INDEX FROM `' . $table . '`')->fetchAll() as $r) {
        if ($r['Key_name'] === $idx) { $exists = true; break; }
    }
    if ($exists) { step('Уникальный индекс ' . $idx . ' уже есть', 'ok'); continue; }
    $dup = $pdo->query("SELECT `$col` FROM `$table` GROUP BY `$col` HAVING COUNT(*) > 1 LIMIT 1")->fetch();
    if ($dup) {
        step('В ' . $table . ' есть дубликаты по ' . $col . ' — индекс ' . $idx . ' не добавлен. Уберите дубликаты и запустите установщик снова.', 'warn');
        continue;
    }
    try {
        $pdo->exec("ALTER TABLE `$table` ADD UNIQUE KEY `$idx` (`$col`)");
        step('Уникальный индекс ' . $idx . ': ok');
    } catch (PDOException $e) {
        step('Индекс ' . $idx . ' не создан: ' . $e->getMessage(), 'warn');
    }
}

// Папки
foreach (['uploads', 'img', 'img/covers'] as $dir) {
    if (!is_dir(__DIR__ . '/' . $dir)) {
        @mkdir(__DIR__ . '/' . $dir, 0777, true);
        step('Папка /' . $dir . ' создана');
    } else {
        step('Папка /' . $dir . ' на месте', 'ok');
    }
}
if (!is_file(__DIR__ . '/img/nocover.png')) {
    step('Файл img/nocover.png отсутствует — скопируйте его из архива', 'warn');
} else {
    step('Заглушка обложки img/nocover.png: ok');
}

// Демо-данные — только в пустые таблицы
if ((int)$pdo->query('SELECT COUNT(*) FROM tracks')->fetchColumn() === 0) {
    if ((int)$pdo->query('SELECT COUNT(*) FROM artists')->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO artists (name) VALUES ('abvizo-heder'), ('Майнер 3'), ('Студент')");
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM genres')->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO genres (name) VALUES ('Hip-Hop'), ('Electronic'), ('Популярные')");
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM albums')->fetchColumn() === 0) {
        $aid = (int)$pdo->query("SELECT id FROM artists WHERE name = 'abvizo-heder'")->fetchColumn();
        $pdo->exec('INSERT INTO albums (title, artist_id, year) VALUES (\'phpSound\', ' . ($aid ?: 'NULL') . ', 2024)');
    }

    $aid1 = (int)$pdo->query("SELECT id FROM artists WHERE name = 'abvizo-heder'")->fetchColumn();
    $aid2 = (int)$pdo->query("SELECT id FROM artists WHERE name = 'Майнер 3'")->fetchColumn();
    $aid3 = (int)$pdo->query("SELECT id FROM artists WHERE name = 'Студент'")->fetchColumn();
    $albumId = (int)$pdo->query("SELECT id FROM albums WHERE title = 'phpSound'")->fetchColumn();
    $gid1 = (int)$pdo->query("SELECT id FROM genres WHERE name = 'Hip-Hop'")->fetchColumn();
    $gid2 = (int)$pdo->query("SELECT id FROM genres WHERE name = 'Electronic'")->fetchColumn();

    $st = $pdo->prepare('INSERT INTO tracks (title, artist_id, album_id, genre_id, duration, plays, downloads) VALUES (?,?,?,?,?,?,?)');
    $st->execute(['songs-ii', $aid1 ?: null, $albumId ?: null, $gid1 ?: null, '2:47', 2, 1]);
    $st->execute(['Майнер 3', $aid2 ?: null, null, $gid2 ?: null, '3:12', 2, 1]);
    $st->execute(['Студент', $aid3 ?: null, null, null, '', 1, 0]);
    step('Демо-данные добавлены (3 трека): ok');
} else {
    step('В базе уже есть треки — демо-данные не добавлялись', 'ok');
}

echo '<h3>Готово!</h3>';
echo '<p>Админка: <a href="/admin/">/admin/</a> — пароль по умолчанию <b>admin123</b> (смените в разделе «Пароль»).</p>';
echo '<p style="color:#fbbf24"><b>Важно:</b> теперь удалите файл install.php с сервера — он не должен оставаться доступным.</p>';
echo '<p><a href="/index.php">На главную</a></p>';
