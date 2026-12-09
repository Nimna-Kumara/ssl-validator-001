<?php
require_once __DIR__ . '/core/App.php';

// Refresh button on home.php (AJAX request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refresh') {
    header('Content-Type: application/json');
    try {
        $ok = refresh_records() !== false;
        echo json_encode(['ok' => $ok, 'message' => $ok ? 'Refreshed.' : 'Refresh failed.']);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Normal visit to index.php: refresh, then go to home.php
try {
    refresh_records();
} catch (Throwable $e) {
    error_log('Refresh on load failed: ' . $e->getMessage());   // still continue to home.php
}

header('Location: home.php');
exit;
