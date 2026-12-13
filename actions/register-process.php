<?php
session_start();

require_once __DIR__ . "/../includes/inv-database.php";

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(405);
    exit("Method not allowed.");
}

$csrfToken = $_POST['csrf_token'] ?? '';

if(
    empty($_SESSION['csrf_token']) ||
    !hash_equals($csrfToken, $_SESSION['csrf_token'])
){
    http_response_code(403);
    exit("Invalid CSRF token");
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirmPassword = $_POST['confirm-password'] ?? '';

if(
    $name === "" ||
    $email === "" ||
    $password === "" ||
    $confirmPassword === ""
){
    exit("All fields are required.");
}

if(mb_strlen($name) > 100){
    exit("Name must not exceed 100 characters.");
}

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    exit("Invalid email address.");
}
if(strlen($email) > 255){
    exit("Email is too long.");
}
if(strlen($password) < 8){
    exit("Password must be at least 8 characters.");
}
if($password !== $confirmPassword){
    exit("Passwords do not match.");
}


$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try{
    $sql = "SELECT id from users WHERE email=?";

    $stmt = $conn->prepare($sql);

    $stmt->execute([$email]);

    if($stmt->fetch()){
        exit("Email is already registered.");
    }

    $sql = "INSERT INTO users (name, email, password) VALUES (?,?,?)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $name,
        $email,
        $hashedPassword
    ]);

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: ../auth.php?registered=success');
    exit;
}catch(PDOException $e){
    $errorInfo = $e->errorInfo ?? [];

    if (
        ($errorInfo[0] ?? '') === '23000' &&
        ($errorInfo[1] ?? 0) == 1062
    ) {
        exit('Email is already registered.');
    }

    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

?>