<?php

    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
    session_start();
    require_once __DIR__ . '/../includes/inv-database.php';

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        http_response_code(405);
        exit("Method not allowed");
    }

    if(
        !isset($_SESSION['csrf_token'], $_POST['csrf_token']) ||
        !hash_equals($_POST['csrf_token'], $_SESSION['csrf_token'])
    ){
        http_response_code(403);
        exit('Invalid csrf token');
    }

    $productName = trim($_POST['productname'] ?? '');
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock'] ?? '';

    $userID = $_SESSION['user_id'];

    if($productName === '' || $price === '' || $stock === ''){
        http_response_code(400);
        exit("All fields are required");
    }

    if(!is_numeric($price)|| (float)$price < 0){
        http_response_code(400);
        exit("Invalid price");
    }

    $stock = filter_var($stock, FILTER_VALIDATE_INT);
    
    if($stock === false || $stock < 0){
        http_response_code(400);
        exit("Invalid stock quantity");
    }

    try{
        $stmt = $conn->prepare('
            INSERT INTO products (productName, price, stock, user_id)
            VALUES (?, ?, ?, ?)
        ');

        $stmt->execute([$productName, $price, $stock, $userID]);

        header('Location: ../index.php');
        exit;
    }catch(PDOException $e){
        error_log($e->getMessage());
        http_response_code(500);
        exit("Unable to add product");
    }


?>