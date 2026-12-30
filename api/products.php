<?php
require_once __DIR__ . '/bootstrap.php';

if (empty($_SESSION['user_id'])) respond(['error' => 'Please log in'], 401);
$userID = $_SESSION['user_id'];
$id = (int) ($_GET['id'] ?? 0);

if ($method === 'GET') {
    $where = 'WHERE is_archived = 0 AND user_id = ?';
    $params = [$userID];

    $filters = [
        'low_stock_product' => ' AND stock > 0 AND stock <= 5',
        'in_stock'          => ' AND stock > 5',
        'out_of_stock'      => ' AND stock = 0',
    ];
    $where .= $filters[$_GET['filter'] ?? ''] ?? '';

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $where .= ' AND productName LIKE ?';
        $params[] = "%$search%";
    }

    $stmt = $conn->prepare("SELECT COUNT(*) FROM products $where");
    $stmt->execute($params);
    $limit = 10;
    $totalPages = max(1, (int) ceil($stmt->fetchColumn() / $limit));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
    $offset = ($page - 1) * $limit;

    $stmt = $conn->prepare("SELECT id, productName, price, stock FROM products $where ORDER BY id DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    $stats = $conn->prepare('SELECT COUNT(*) AS total_products, COALESCE(SUM(stock), 0) AS total_stocks,
        COUNT(CASE WHEN stock <= 5 THEN 1 END) AS low_stocks FROM products WHERE is_archived = 0 AND user_id = ?');
    $stats->execute([$userID]);

    respond(['products' => $products, 'stats' => $stats->fetch(), 'page' => $page, 'totalPages' => $totalPages]);
}

if ($method === 'DELETE') {          // archive
    $stmt = $conn->prepare('UPDATE products SET is_archived = 1 WHERE id = ? AND user_id = ? AND is_archived = 0');
    $stmt->execute([$id, $userID]);
    $stmt->rowCount() ? respond(['ok' => true]) : respond(['error' => 'Product not found.'], 404);
}

if ($method !== 'POST' && $method !== 'PUT') respond(['error' => 'Method not allowed'], 405);

$name = input('productname');
$price = input('price');
$stock = filter_var(input('stock'), FILTER_VALIDATE_INT);

if ($name === '') respond(['error' => 'Product name is required.'], 422);
if (!is_numeric($price) || $price < 1) respond(['error' => 'Invalid price.'], 422);
if ($stock === false || $stock < 0) respond(['error' => 'Invalid stock.'], 422);

// $id is 0 when adding, so this works for both add and edit
$stmt = $conn->prepare('SELECT id FROM products WHERE LOWER(productName) = LOWER(?) AND user_id = ? AND id <> ?');
$stmt->execute([$name, $userID, $method === 'PUT' ? $id : 0]);
if ($stmt->fetch()) respond(['error' => 'Product name already exists.'], 409);

if ($method === 'POST') {
    $stmt = $conn->prepare('INSERT INTO products (productName, price, stock, user_id) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $price, $stock, $userID]);
    respond(['ok' => true], 201);
}

$stmt = $conn->prepare('UPDATE products SET productName = ?, price = ?, stock = ? WHERE id = ? AND user_id = ? AND is_archived = 0');
$stmt->execute([$name, $price, $stock, $id, $userID]);
respond(['ok' => true]);
