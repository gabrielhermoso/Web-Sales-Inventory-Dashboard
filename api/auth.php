<?php
require_once __DIR__ . '/bootstrap.php';

function registerUser($conn) {
    $email = input('email');
    $password = input('password');
    $name = input('name');
    if ($name === '' || mb_strlen($name) > 100) {
        respond(['error' => 'Enter a name up to 100 characters.'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        respond(['error' => 'Invalid email address.'], 422);
    }
    if (strlen($password) < 8) {
        respond(['error' => 'Password must be at least 8 characters.'], 422);
    }
    if ($password !== input('confirm')) {
        respond(['error' => 'Passwords do not match.'], 422);
    }

    $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        respond(['error' => 'Email is already registered.'], 409);
    }

    $stmt = $conn->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    respond(['ok' => true], 201);
}

function loginUser($conn) {
    $email = input('email');
    $password = input('password');

    $stmt = $conn->prepare('SELECT id, password FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        respond(['error' => 'Invalid email or password.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    respond(['ok' => true]);
}

// The logged-in user's name, or an empty string
function getUserName($conn) {
    $stmt = $conn->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id'] ?? 0]);
    return $stmt->fetchColumn() ?: '';
}

// GET: am I logged in?  DELETE: logout  POST: login or register
if ($method === 'GET') {
    respond([
        'csrf' => csrfToken(),
        'loggedIn' => !empty($_SESSION['user_id']),
        'name' => getUserName($conn),
    ]);
} elseif ($method === 'DELETE') {
    $_SESSION = [];
    session_destroy();
    respond(['ok' => true]);
} elseif ($method !== 'POST') {
    respond(['error' => 'Method not allowed'], 405);
} elseif (($_GET['action'] ?? '') === 'register') {
    registerUser($conn);
} else {
    loginUser($conn);
}
