<?php
require __DIR__ . '/includes/gallery.php';

$id = (int) ($_GET['id'] ?? 0);
$album = null;
$error = false;
try {
    $album = row('SELECT a.*, (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id) AS photo_count FROM albums a WHERE a.id = ?', [$id]);
} catch (mysqli_sql_exception $ex) {
    error_log('Gallery: ' . $ex->getMessage());
    $error = true;
}
if (!$album) http_response_code($error ? 500 : 404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($album['name'] ?? 'Album') ?> | Anandam Foundation Trust</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/gallery.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
</head>
<body>
    <?php include 'components/header.html'; ?>
    <main class="gallery-page">
        <div class="gallery-wrap">
            <a class="back-link" href="gallery.php?view=albums"><i class="ri-arrow-left-line"></i> All albums</a>
            <?php if ($album): ?>
                <h1 class="gallery-title"><?= e($album['name']) ?></h1>
                <p class="event-meta">
                    <span><i class="ri-calendar-line"></i> <?= e(nice_date($album['event_date'])) ?></span>
                    <?php if ($album['venue']): ?><span><i class="ri-map-pin-line"></i> <?= e($album['venue']) ?></span><?php endif; ?>
                    <span><i class="ri-image-line"></i> <?= (int) $album['photo_count'] ?> <?= $album['photo_count'] == 1 ? 'photo' : 'photos' ?></span>
                </p>
                <p class="event-description"><?= nl2br(e($album['description'])) ?></p>
                <div id="gallery" data-view="album" data-album="<?= $id ?>"></div>
            <?php else: ?>
                <p class="state"><?= $error ? 'This album could not be loaded. Please try again later.' : 'This album does not exist.' ?></p>
            <?php endif; ?>
        </div>
    </main>
    <?php include 'components/footer.html'; ?>
    <script src="js/gallery/nav.js"></script>
    <script type="module" src="js/gallery/public.js"></script>
</body>
</html>
