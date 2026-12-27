<?php
// Helpers shared by the gallery pages and APIs.
const GALLERY_DIR = __DIR__ . '/../uploads/gallery';
const GALLERY_URL = 'uploads/gallery';

function db(): mysqli
{
    static $db = null;
    if ($db === null) {
        $db = require __DIR__ . '/../database.php';
        $db->set_charset('utf8mb4');
    }
    return $db;
}

/** Runs a prepared statement; every parameter is bound, never concatenated. */
function run(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params ?: null);
    return $stmt;
}

function rows(string $sql, array $params = []): array
{
    return run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function row(string $sql, array $params = []): ?array
{
    return rows($sql, $params)[0] ?? null;
}

function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function nice_date(string $date): string
{
    return date('j F Y', strtotime($date));
}

function photo_url(int $albumId, string $file): string
{
    return GALLERY_URL . "/$albumId/$file";
}

function photo_json(array $p): array
{
    return [
        'id'      => (int) $p['id'],
        'src'     => photo_url((int) $p['album_id'], $p['filename']),
        'thumb'   => photo_url((int) $p['album_id'], $p['thumb_name']),
        'caption' => $p['caption'] ?? '',
        'width'   => (int) $p['width'],
        'height'  => (int) $p['height'],
    ];
}

/** Albums with photo count and cover (the chosen photo, otherwise the first). Newest event first. */
function albums_with_cover(int $limit, int $offset, bool $includeEmpty = false): array
{
    $having = $includeEmpty ? '' : 'HAVING photo_count > 0';
    return rows(
        "SELECT a.*, COUNT(p.id) AS photo_count,
                COALESCE(MAX(CASE WHEN p.id = a.cover_photo_id THEN p.thumb_name END),
                         (SELECT f.thumb_name FROM photos f WHERE f.album_id = a.id ORDER BY f.id LIMIT 1)) AS cover
         FROM albums a LEFT JOIN photos p ON p.album_id = a.id
         GROUP BY a.id $having
         ORDER BY a.event_date DESC, a.id DESC
         LIMIT ? OFFSET ?",
        [$limit, $offset]
    );
}

/** Removes a photo's files. Returns false if a file is still there afterwards. */
function remove_photo_files(array $photo): bool
{
    $ok = true;
    foreach ([$photo['filename'], $photo['thumb_name']] as $file) {
        $path = GALLERY_DIR . '/' . (int) $photo['album_id'] . '/' . basename($file);
        if (is_file($path) && !@unlink($path)) {
            $ok = false;
        }
    }
    return $ok;
}
