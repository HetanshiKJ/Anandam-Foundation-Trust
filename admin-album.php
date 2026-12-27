<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/gallery.php';
require_admin_page();

$id = (int) ($_GET['id'] ?? 0);
$album = row('SELECT * FROM albums WHERE id = ?', [$id]);
if (!$album) {
    header('Location: admin-dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>Edit album</title>
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/admin-gallery.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
</head>
<body class="admin" data-album="<?= $id ?>">
    <div class="admin-wrap">
        <div class="admin-top">
            <a href="admin-dashboard.php"><i class="ri-arrow-left-line"></i> Dashboard</a>
            <div>
                <a href="album.php?id=<?= $id ?>" target="_blank" rel="noopener">View public page</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>

        <section class="panel">
            <h2>Event details</h2>
            <form id="edit-album">
                <div class="fields">
                    <label>Event name *<input name="name" maxlength="150" required value="<?= e($album['name']) ?>"></label>
                    <label>Event date *<input type="date" name="event_date" required value="<?= e($album['event_date']) ?>"></label>
                    <label class="wide">Description *<textarea name="description" rows="3" maxlength="5000" required><?= e($album['description']) ?></textarea></label>
                    <label class="wide">Venue (optional)<input name="venue" maxlength="200" value="<?= e($album['venue']) ?>"></label>
                </div>
                <p class="form-message" role="status"></p>
                <button type="submit" class="primary">Save changes</button>
                <button type="button" id="delete-album" class="danger">Delete album</button>
            </form>
        </section>

        <section class="panel">
            <h2>Add more photos</h2>
            <form id="add-photos">
                <div id="picker" data-label="Photos"></div>
                <p class="form-message" role="alert"></p>
                <button type="submit" class="primary">Upload photos</button>
            </form>
        </section>

        <section class="panel">
            <h2>Photos</h2>
            <div class="toolbar">
                <label class="check"><input type="checkbox" id="select-all"> Select all</label>
                <button type="button" id="delete-selected" class="danger" disabled>Delete selected</button>
                <button type="button" id="refresh" hidden>Show newly uploaded photos</button>
            </div>
            <ul id="photo-list" class="photo-list">
                <?php
                $photos = rows('SELECT * FROM photos WHERE album_id = ? ORDER BY id', [$id]);
                $cover = in_array($album['cover_photo_id'], array_column($photos, 'id')) ? $album['cover_photo_id'] : ($photos[0]['id'] ?? 0);
                foreach ($photos as $p): ?>
                    <li data-id="<?= (int) $p['id'] ?>" <?= $p['id'] == $cover ? 'class="is-cover"' : '' ?>>
                        <label class="pick">
                            <input type="checkbox" aria-label="Select photo">
                            <img src="<?= e(photo_url($id, $p['thumb_name'])) ?>" alt="" loading="lazy">
                        </label>
                        <span class="cover-badge">Cover</span>
                        <?php if ($p['over_target']): ?>
                            <span class="flag" title="Kept at higher quality so it stays clear"><?= (int) round($p['size_bytes'] / 1024) ?> KB, over 100 KB</span>
                        <?php endif; ?>
                        <input class="caption" maxlength="300" placeholder="Add a caption" aria-label="Caption" value="<?= e($p['caption']) ?>">
                        <div class="actions">
                            <button type="button" data-act="caption">Save caption</button>
                            <button type="button" data-act="cover">Set cover</button>
                            <button type="button" data-act="delete" class="danger">Delete</button>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p id="no-photos" class="muted" <?= $photos ? 'hidden' : '' ?>>No photos in this album yet.</p>
        </section>
    </div>
    <script type="module" src="js/gallery/admin-album.js"></script>
</body>
</html>
