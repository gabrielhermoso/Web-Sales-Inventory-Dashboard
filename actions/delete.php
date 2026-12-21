<?php

session_start();

require_once __DIR__ . '/../includes/inv-database.php';


if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    exit;
}

if(
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
){
    exit;
}

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = $_SESSION['user_id'];

$id = $_POST['id'] ?? null;

$id = filter_var($id, FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    exit;
}


try{
    $stmt = $conn->prepare('
        UPDATE products 
        SET is_archived = 1 
        WHERE id = ? 
        AND is_archived = 0 
        AND user_id = ?
    ');

    $stmt->execute([$id, $userID]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit('Product not found or already archived.');
    }

    header('Location: ../index.php');
    exit;
}catch(PDOException $e){
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to archive product");
}


?>