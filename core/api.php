<?php
declare(strict_types=1);

require_once __DIR__ . '/App.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $action = $_GET['action'] ?? '';

    if ($action === 'records') {
        $app = new App();
        echo json_encode(
            ['ok' => true, 'records' => $app->getRecords()],
            JSON_INVALID_UTF8_SUBSTITUTE
        );
    } else {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Unknown action.']);
    }
} catch (\Throwable $e) {
    error_log('Unhandled: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Internal server error.']);
}


?>