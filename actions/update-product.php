<?php
    session_start();

    require_once __DIR__ . '/../includes/inv-database.php';

    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        http_response_code(405);
        exit('Method Not Allowed');
    }

    if(
    !isset($_POST['csrf_token'], $_SESSION['csrf_token'] )||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ){
        http_response_code(403);
        exit('Invalid CSRF token');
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

    $productName = $_POST['productname'] ?? null;
    $price = $_POST['price'] ?? null;
    $stock = $_POST['stock'] ?? null;

    if (
        !is_string($productName) ||
        trim($productName) === '' ||
        $price === null || $price === '' ||
        $stock === null || $stock === ''
    ) {
        http_response_code(400);
        exit('All fields are required');
    }
    $productName = trim($productName);


    if (!is_numeric($price) || $price < 0) {
        http_response_code(400);
        exit('Invalid price');
    }

    $stock = filter_var($stock, FILTER_VALIDATE_INT);

    if ($stock === false || $stock < 0) {
        http_response_code(400);
        exit('Invalid stock');
    }

   


    try{
        $stmt = $conn->prepare('
            UPDATE products 
            SET
                productName = ? ,
                price = ?,
                stock =?
            WHERE id=?
            AND user_id = ?
        ');
        $stmt->execute([$productName, $price, $stock, $id, $userID]);
        header('Location: ../index.php');
        exit;
    }catch(PDOException $e){
        error_log($e->getMessage());
        http_response_code(500);
        exit("Unable to update product");
    }

?>