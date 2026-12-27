<?php
// Read-only, public: serves the gallery a page at a time.
require __DIR__ . '/../includes/gallery.php';

header('Content-Type: application/json');

$offset = max(0, (int) ($_GET['offset'] ?? 0));
$view = $_GET['view'] ?? 'all';

try {
    if ($view === 'albums') {
        $limit = 12;
        $items = array_map(fn($a) => [
            'id'    => (int) $a['id'],
            'name'  => $a['name'],
            'date'  => nice_date($a['event_date']),
            'count' => (int) $a['photo_count'],
            'cover' => photo_url((int) $a['id'], $a['cover']),
        ], albums_with_cover($limit + 1, $offset));
    } else {
        $limit = 24;
        $albumId = (int) ($_GET['album'] ?? 0);
        $where = $albumId ? 'WHERE a.id = ?' : '';
        $found = rows(
            "SELECT p.*, a.name, a.event_date FROM photos p JOIN albums a ON a.id = p.album_id $where
             ORDER BY a.event_date DESC, a.id DESC, p.id LIMIT ? OFFSET ?",
            $albumId ? [$albumId, $limit + 1, $offset] : [$limit + 1, $offset]
        );
        $items = array_map(fn($p) => photo_json($p) + [
            'albumId' => (int) $p['album_id'],
            'event'   => $p['name'],
            'date'    => nice_date($p['event_date']),
        ], $found);
    }
    // One extra row was requested only to learn whether there is more.
    $more = count($items) > $limit;
    echo json_encode(['items' => array_slice($items, 0, $limit), 'more' => $more]);
} catch (mysqli_sql_exception $ex) {
    error_log('Gallery: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'The gallery could not be loaded.']);
}
