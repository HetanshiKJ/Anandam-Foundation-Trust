<?php
$view = ($_GET['view'] ?? '') === 'albums' ? 'albums' : 'all';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery | Anandam Foundation Trust</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/gallery.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
</head>
<body>
    <?php include 'components/header.html'; ?>
    <main class="gallery-page">
        <div class="gallery-wrap">
            <p class="heading">Gallery</p>
            <h1 class="gallery-title">Moments from our events</h1>

            <div class="view-toggle" role="group" aria-label="Choose a view">
                <a href="gallery.php" <?= $view === 'all' ? 'class="active" aria-current="page"' : '' ?>><i class="ri-grid-line"></i> All Photos</a>
                <a href="gallery.php?view=albums" <?= $view === 'albums' ? 'class="active" aria-current="page"' : '' ?>><i class="ri-folder-image-line"></i> Albums</a>
            </div>

            <div id="gallery" data-view="<?= $view ?>"></div>
            <noscript><p class="state">Please turn on JavaScript to see the photos.</p></noscript>
        </div>
    </main>
    <?php include 'components/footer.html'; ?>
    <script src="js/gallery/nav.js"></script>
    <script type="module" src="js/gallery/public.js"></script>
</body>
</html>
