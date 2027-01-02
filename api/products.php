<?php
require_once __DIR__ . '/bootstrap.php';

// Only logged-in users can use this file
if (empty($_SESSION['user_id'])) {
    respond(['error' => 'Please log in'], 401);
}

$userID = $_SESSION['user_id'];
$id = (int) ($_GET['id'] ?? 0);

// ---------- Build the WHERE part of the list query ----------
function buildFilter($userID) {
    $where = 'WHERE p.is_archived = 0 AND p.user_id = ?';
    $values = [$userID];

    $filter = $_GET['filter'] ?? '';
    if ($filter === 'low_stock_product') {
        $where .= ' AND stock > 0 AND stock <= 5';
    } elseif ($filter === 'in_stock') {
        $where .= ' AND stock > 5';
    } elseif ($filter === 'out_of_stock') {
        $where .= ' AND stock = 0';
    }

    $search = trim($_GET['search'] ?? '');
    if ($search !== '') {
        $where .= ' AND productName LIKE ?';
        $values[] = "%$search%";
    }

    return [$where, $values];
}

// ---------- The numbers on the three cards ----------
function getStats($conn, $userID) {
    $stmt = $conn->prepare(
        'SELECT COUNT(*) AS total_products,
                COALESCE(SUM(stock), 0) AS total_stocks,
                COUNT(CASE WHEN stock <= 5 THEN 1 END) AS low_stocks,
                COALESCE(SUM(price * stock), 0) AS total_value
         FROM products
         WHERE is_archived = 0 AND user_id = ?'
    );
    $stmt->execute([$userID]);
    return $stmt->fetch();
}

// ---------- GET: list products, 10 per page ----------
function listProducts($conn, $userID) {
    [$where, $values] = buildFilter($userID);
    $perPage = 10;

    $stmt = $conn->prepare("SELECT COUNT(*) FROM products p $where");
    $stmt->execute($values);
    $totalPages = max(1, (int) ceil($stmt->fetchColumn() / $perPage));

    $page = (int) ($_GET['page'] ?? 1);
    $page = min(max(1, $page), $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $conn->prepare(
        "SELECT p.id, p.productName, p.price, p.stock, p.category_id, c.category_name
         FROM products p
         LEFT JOIN categories c 
         ON p.category_id = c.id
         $where
         ORDER BY id DESC
         LIMIT $perPage OFFSET $offset"
    );
    $stmt->execute($values);

    respond([
        'products' => $stmt->fetchAll(),
        'stats' => getStats($conn, $userID),
        'page' => $page,
        'totalPages' => $totalPages,
    ]);
}

// ---------- Read the form data and check it ----------
function getValidProduct() {
    $name = input('productname');
    $price = input('price');
    $stock = filter_var(input('stock'), FILTER_VALIDATE_INT);
    $categoryID = input('category_id') ?: null;

    if ($name === '') {
        respond(['error' => 'Product name is required.'], 422);
    }
    if (!is_numeric($price) || $price < 1) {
        respond(['error' => 'Invalid price.'], 422);
    }
    if ($stock === false || $stock < 0) {
        respond(['error' => 'Invalid stock.'], 422);
    }

    return [$name, $price, $stock,$categoryID];
}

// Stop if another product already has this name
function checkDuplicateName($conn, $userID, $name, $ignoreID) {
    $stmt = $conn->prepare(
        'SELECT id FROM products
         WHERE LOWER(productName) = LOWER(?) AND user_id = ? AND id <> ?'
    );
    $stmt->execute([$name, $userID, $ignoreID]);

    if ($stmt->fetch()) {
        respond(['error' => 'Product name already exists.'], 409);
    }
}

// ---------- POST: add ----------
function addProduct($conn, $userID) {
    [$name, $price, $stock, $categoryID] = getValidProduct();
    checkDuplicateName($conn, $userID, $name, 0);

    $stmt = $conn->prepare(
        'INSERT INTO products (productName, price, stock, category_id, user_id) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $price, $stock, $categoryID ,$userID]);
    respond(['ok' => true], 201);
}

// ---------- PUT: edit ----------
function updateProduct($conn, $userID, $id) {
    [$name, $price, $stock, $categoryID] = getValidProduct();
    checkDuplicateName($conn, $userID, $name, $id);

    $stmt = $conn->prepare(
        'UPDATE products SET productName = ?, price = ?, stock = ?, category_id = ? 
         WHERE id = ? AND user_id = ? AND is_archived = 0'
    );
    $stmt->execute([$name, $price, $stock, $categoryID, $id, $userID]);
    respond(['ok' => true]);
}

// ---------- DELETE: hide (archive) ----------
function archiveProduct($conn, $userID, $id) {
    $stmt = $conn->prepare(
        'UPDATE products SET is_archived = 1
         WHERE id = ? AND user_id = ? AND is_archived = 0'
    );
    $stmt->execute([$id, $userID]);

    if ($stmt->rowCount() === 0) {
        respond(['error' => 'Product not found.'], 404);
    }
    respond(['ok' => true]);
}

// ---------- Pick the function for this request ----------
switch ($method) {
    case 'GET':
        listProducts($conn, $userID);
        break;
    case 'POST':
        addProduct($conn, $userID);
        break;
    case 'PUT':
        updateProduct($conn, $userID, $id);
        break;
    case 'DELETE':
        archiveProduct($conn, $userID, $id);
        break;
    default:
        respond(['error' => 'Method not allowed'], 405);
}
