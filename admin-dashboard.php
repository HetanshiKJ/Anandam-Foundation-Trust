<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/gallery.php';
require_admin_page();

$user = row('SELECT * FROM admins WHERE id = ?', [$_SESSION['user_id']]);
if (!$user) {
    header('Location: logout.php');
    exit;
}

$albums = [];
$error = '';
try {
    $albums = albums_with_cover(500, 0, true);
} catch (mysqli_sql_exception $ex) {
    error_log('Gallery: ' . $ex->getMessage());
    $error = 'Albums could not be loaded. Import sql/gallery.sql into your database.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>Dashboard</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/admin-gallery.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
</head>
<body class="admin">
    <div class="admin-wrap">
        <div class="admin-top">
            <h1>Hello, <?= e($user['name']) ?></h1>
            <div>
                <a href="gallery.php" target="_blank" rel="noopener">View gallery</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>

        <section class="panel">
            <h2>Add Event Album</h2>
            <form id="create-album" novalidate>
                <div class="fields">
                    <label>Event name *<input name="name" maxlength="150" required></label>
                    <label>Event date *<input type="date" name="event_date" required></label>
                    <label class="wide">Description *<textarea name="description" rows="3" maxlength="5000" required></textarea></label>
                    <label class="wide">Venue (optional)<input name="venue" maxlength="200"></label>
                </div>
                <div id="picker" data-label="Photos *"></div>
                <p class="form-message" role="alert"></p>
                <button type="submit" class="primary">Create album and upload</button>
            </form>
        </section>

        <section class="panel">
            <h2>Albums</h2>
            <?php if ($error): ?>
                <p class="form-message"><?= e($error) ?></p>
            <?php endif; ?>
            <p id="no-albums" class="muted" <?= $albums || $error ? 'hidden' : '' ?>>No albums yet.</p>
            <ul id="album-list" class="album-list">
                <?php foreach ($albums as $a): ?>
                    <li data-id="<?= (int) $a['id'] ?>">
                        <a href="admin-album.php?id=<?= (int) $a['id'] ?>">
                            <?php if ($a['cover']): ?>
                                <img src="<?= e(photo_url((int) $a['id'], $a['cover'])) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="no-cover"><i class="ri-image-line"></i></span>
                            <?php endif; ?>
                            <span class="album-name"><?= e($a['name']) ?></span>
                            <span class="muted"><?= e(nice_date($a['event_date'])) ?> · <span class="count"><?= (int) $a['photo_count'] ?></span> photos</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
    <script type="module" src="js/gallery/admin-dashboard.js"></script>
</body>
</html>
