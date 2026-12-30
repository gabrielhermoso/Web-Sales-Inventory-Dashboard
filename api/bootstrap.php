<?php
// Shared setup for every API file
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/inv-database.php';

function respond($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Read the JSON body sent by fetch()
function input($key) {
    static $body = null;
    if ($body === null) {
        $body = json_decode(file_get_contents('php://input'), true) ?: [];
    }
    return is_scalar($body[$key] ?? null) ? trim((string) $body[$key]) : '';
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

$method = $_SERVER['REQUEST_METHOD'];

// Every request that changes data needs the token
if ($method !== 'GET' && !hash_equals(csrfToken(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    respond(['error' => 'Session expired. Refresh the page.'], 403);
}
