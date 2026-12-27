<?php

    
    require_once __DIR__ . '/../includes/session.php';
    require_once __DIR__ . '/../includes/inv-database.php';
    require_once __DIR__ . '/../includes/flash.php';

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        http_response_code(405);
        setFlash("error", "Method not allowed");
        header("Location: ../index.php");
        exit;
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
        setFlash("error", "All fields are required!");
        $_SESSION['open_modal'] = true;
        header('Location: ../index.php');
        exit;
        
    }

    if(!is_numeric($price)|| (float)$price < 1){
        http_response_code(400);
        setFlash("error", "Invalid price!");
        $_SESSION['open_modal'] = true;
        header('Location: ../index.php');
        exit;
    }

    $stock = filter_var($stock, FILTER_VALIDATE_INT);
    
    if($stock === false || $stock < 0){
        http_response_code(400);
        setFlash("error", "Invalid stock quantity!");
        $_SESSION['open_modal'] = true;
        header('Location: ../index.php');
        exit;
    }

    $lowerProductName = strtolower($productName);
    $checkStmt = $conn->prepare("SELECT id FROM products WHERE LOWER(productName) = ? AND user_id=?");
    $checkStmt->execute([$lowerProductName, $userID]);
    if($checkStmt->fetch()){
        http_response_code(400);
        
        setFlash("error", "Productname already exist!");
        $_SESSION['open_modal'] = true;
        header("Location: ../index.php");
        exit;
    }else{
        try{
            $stmt = $conn->prepare('
                INSERT INTO products (productName, price, stock, user_id)
                VALUES (?, ?, ?, ?)
            ');

            $stmt->execute([$productName, $price, $stock, $userID]);
            http_response_code(201);
            setFlash("success", "Product added successfully!");
            $_SESSION['open_modal'] = true;
            header('Location: ../index.php');
            exit;
        }catch(PDOException $e){
            error_log($e->getMessage());
            http_response_code(500);
            setFlash("error", "Unable to add product!");
            $_SESSION['open_modal'] = true;
            header('Location: ../index.php');
            exit;
        }

    }

    

?>