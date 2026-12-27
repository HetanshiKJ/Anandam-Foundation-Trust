<?php
// Every change to the gallery goes through this file. Admin session + CSRF token required.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/gallery.php';

const MAX_PHOTO_BYTES = 1572864; // 1.5 MB: compressed photos are normally under 100 KB
const MAX_THUMB_BYTES = 307200;

header('Content-Type: application/json');
header('Cache-Control: no-store');

function reply(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail(string $message, int $code = 422): never
{
    reply(['error' => $message], $code);
}

if (admin_status() !== 'ok') {
    fail('Your session has ended. Please log in again.', 401);
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'token') {
    reply(['token' => csrf_token()]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}
if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    fail('Security token expired. Reload the page.', 403);
}
session_write_close(); // lets several uploads run at the same time

function text_field(string $name, int $max, bool $required = true): ?string
{
    $value = $_POST[$name] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if ($value === '') {
        if ($required) fail(ucfirst(str_replace('_', ' ', $name)) . ' is required.');
        return null;
    }
    if (mb_strlen($value) > $max) fail(ucfirst($name) . " must be $max characters or fewer.");
    return $value;
}

function album_fields(): array
{
    $date = text_field('event_date', 10);
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) fail('Enter a valid event date.');
    return [text_field('name', 150), $date, text_field('description', 5000), text_field('venue', 200, false)];
}

function int_field(string $name): int
{
    $id = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) fail('Invalid request.');
    return $id;
}

function token_field(): string
{
    $token = $_POST['token'] ?? '';
    if (!is_string($token) || !preg_match('/^[0-9a-f-]{36}$/', $token)) fail('Invalid upload token.');
    return $token;
}

function require_album(int $id): void
{
    if (!row('SELECT id FROM albums WHERE id = ?', [$id])) fail('This album no longer exists.', 404);
}

/** True when the file is a WebP with no EXIF or XMP block (which could hold GPS location). */
function webp_is_clean(string $data): bool
{
    if (substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') return false;
    for ($pos = 12; $pos + 8 <= strlen($data);) {
        $chunk = substr($data, $pos, 4);
        if ($chunk === 'EXIF' || $chunk === 'XMP ') return false;
        $size = unpack('V', substr($data, $pos + 4, 4))[1];
        $pos += 8 + $size + ($size & 1);
    }
    return true;
}

/** Checks one uploaded image on the server and returns [temp path, width, height, bytes]. */
function check_image(string $field, int $maxBytes, int $maxEdge): array
{
    $file = $_FILES[$field] ?? null;
    if (!$file || !is_string($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        fail('The file did not arrive. Try again.');
    }
    $bytes = filesize($file['tmp_name']);
    if ($bytes > $maxBytes) fail('The file is too large.', 413);

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $size = @getimagesize($file['tmp_name']);
    if ($mime !== 'image/webp' || !$size || !webp_is_clean(file_get_contents($file['tmp_name']))) {
        fail('Only compressed WebP images without metadata are accepted.', 415);
    }
    if ($size[0] < 1 || $size[1] < 1 || max($size[0], $size[1]) > $maxEdge) fail('Image dimensions are not allowed.');

    return [$file['tmp_name'], $size[0], $size[1], $bytes];
}

/** Deletes files first, then rows, so no file is ever left without a record. */
function delete_photos(array $photos): void
{
    foreach ($photos as $photo) {
        if (!remove_photo_files($photo)) fail('A file could not be deleted. Check folder permissions.', 500);
        run('DELETE FROM photos WHERE id = ?', [$photo['id']]);
        run('UPDATE albums SET cover_photo_id = NULL WHERE cover_photo_id = ?', [$photo['id']]);
    }
}

try {
    switch ($_POST['action'] ?? '') {
        case 'create_album':
            run('INSERT INTO albums (name, event_date, description, venue) VALUES (?, ?, ?, ?)', album_fields());
            reply(['id' => db()->insert_id]);

        case 'update_album':
            $id = int_field('album_id');
            require_album($id);
            run('UPDATE albums SET name = ?, event_date = ?, description = ?, venue = ? WHERE id = ?', [...album_fields(), $id]);
            reply(['ok' => true]);

        case 'add_photo':
            $albumId = int_field('album_id');
            $token = token_field();
            require_album($albumId);
            // A retry of an upload that already succeeded must not create a second copy.
            if (row('SELECT id FROM photos WHERE upload_token = ?', [$token])) reply(['ok' => true]);

            [$tmp, $width, $height, $bytes] = check_image('photo', MAX_PHOTO_BYTES, 1600);
            [$thumbTmp] = check_image('thumb', MAX_THUMB_BYTES, 600);

            $dir = GALLERY_DIR . "/$albumId";
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                fail('The upload folder is not writable.', 500);
            }
            $base = bin2hex(random_bytes(16));
            $photo = ['album_id' => $albumId, 'filename' => "$base.webp", 'thumb_name' => "{$base}_t.webp"];
            if (!move_uploaded_file($tmp, "$dir/{$photo['filename']}") || !move_uploaded_file($thumbTmp, "$dir/{$photo['thumb_name']}")) {
                remove_photo_files($photo);
                fail('The photo could not be saved.', 500);
            }
            try {
                run(
                    'INSERT INTO photos (album_id, filename, thumb_name, width, height, size_bytes, over_target, upload_token)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$albumId, $photo['filename'], $photo['thumb_name'], $width, $height, $bytes, (int) ($bytes > 102400), $token]
                );
            } catch (mysqli_sql_exception $ex) {
                remove_photo_files($photo);
                throw $ex;
            }
            // The admin may have pressed Cancel while this file was on its way.
            if (row('SELECT 1 FROM cancelled_uploads WHERE upload_token = ?', [$token])) {
                delete_photos(rows('SELECT * FROM photos WHERE upload_token = ?', [$token]));
            }
            reply(['ok' => true]);

        case 'cancel_upload':
            $token = token_field();
            run('INSERT IGNORE INTO cancelled_uploads (upload_token) VALUES (?)', [$token]);
            delete_photos(rows('SELECT * FROM photos WHERE upload_token = ?', [$token]));
            run('DELETE FROM cancelled_uploads WHERE created_at < NOW() - INTERVAL 1 DAY');
            reply(['ok' => true]);

        case 'update_caption':
            $id = int_field('photo_id');
            run('UPDATE photos SET caption = ? WHERE id = ?', [text_field('caption', 300, false), $id]);
            reply(['ok' => true]);

        case 'set_cover':
            $albumId = int_field('album_id');
            $photoId = int_field('photo_id');
            if (!row('SELECT id FROM photos WHERE id = ? AND album_id = ?', [$photoId, $albumId])) {
                fail('Photo not found.', 404);
            }
            run('UPDATE albums SET cover_photo_id = ? WHERE id = ?', [$photoId, $albumId]);
            reply(['ok' => true]);

        case 'delete_photos':
            $albumId = int_field('album_id');
            $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn($i) => $i > 0));
            if (!$ids || count($ids) > 500) fail('Select between 1 and 500 photos.');
            $marks = implode(',', array_fill(0, count($ids), '?'));
            delete_photos(rows("SELECT * FROM photos WHERE album_id = ? AND id IN ($marks)", [$albumId, ...$ids]));
            reply(['ok' => true]);

        case 'delete_album':
            $id = int_field('album_id');
            require_album($id);
            delete_photos(rows('SELECT * FROM photos WHERE album_id = ?', [$id]));
            run('DELETE FROM albums WHERE id = ?', [$id]);
            @rmdir(GALLERY_DIR . "/$id");
            reply(['ok' => true]);

        default:
            fail('Unknown action.', 400);
    }
} catch (mysqli_sql_exception $ex) {
    error_log('Gallery: ' . $ex->getMessage());
    fail('Database error. Has sql/gallery.sql been imported?', 500);
}
