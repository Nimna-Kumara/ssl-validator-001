<?php
declare(strict_types=1);

require_once __DIR__ . '/Main.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $app    = new System();                 // use your class name from Main.php
    $method = $_SERVER['REQUEST_METHOD'];

    // GET core/api.php?action=records  -> data for the table in home.php
    if ($method === 'GET' && ($_GET['action'] ?? '') === 'records') {

        header('Content-Type: application/json; charset=utf-8');

        $records = $app->getRecords();

        echo json_encode([
            'success' => true,
            'data' => $records
        ], JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

        // GET core/apiv1.php?action=record&id=18  -> data for domain-card.php
    if ($method === 'GET' && ($_GET['action'] ?? '') === 'record') {

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid id.']);
            exit;
        }

        $data = $app->getDomainData($id);

        if (!$data) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Record not found.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'data'    => $data
        ], JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

    // POST core/api.php  (action=refresh)  -> Refresh button in header.php
    if ($method === 'POST' && ($_POST['action'] ?? '') === 'refresh') {
        $ok = $app->refreshDB() !== false;
        echo json_encode(['ok' => $ok, 'message' => $ok ? 'Refreshed.' : 'Refresh failed.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Unknown action.']);

} catch (\Throwable $e) {
    error_log('Unhandled: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => $e->getMessage(),
        'file'    => $e->getFile(),
        'line'    => $e->getLine()
    ]);
}

?>