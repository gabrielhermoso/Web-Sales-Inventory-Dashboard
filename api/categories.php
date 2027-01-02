<?php 
require_once __DIR__ . '/bootstrap.php';

if(empty($_SESSION['user_id'])){
    respond(['error' => 'please log in'], 401);
}

$userID = $_SESSION['user_id'];

if($method === 'GET'){
    $stmt = $conn->prepare(
        'SELECT id, category_name
        FROM categories 
        WHERE user_id = ?
        ORDER BY created_at DESC'
    );

    $stmt->execute([$userID]);

    respond(['categories' => $stmt->fetchAll()]);
}

respond(['error' => 'Method not allowed'], 405);
?>