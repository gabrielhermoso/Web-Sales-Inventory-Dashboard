<?php
session_start();

require_once __DIR__ . "/../includes/inv-database.php";
require_once __DIR__ . "/../includes/flash.php";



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

$_SESSION['old_input'] = [
    'name' => $_POST['name'] ?? '',
    'email' => $_POST['email'] ?? ''
];
$oldInput = $_SESSION['old_input'] ?? [];

if(
    $name === "" ||
    $email === "" ||
    $password === "" ||
    $confirmPassword === ""
){
    setFlash("error", "All fields are required");
    header("Location: ../register.php");
    exit;
}

if(mb_strlen($name) > 100){
    setFlash("error", "Name must not exceed 100 characters.");
    header("Location: ../register.php");
    exit;
}

if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    setFlash("error", "Invalid email address.");
    header("Location: ../register.php");
    exit;
}
if(strlen($email) > 255){
    setFlash("error", "Email is too long.");
    header("Location: ../register.php");
    exit;
}
if(strlen($password) < 8){
    setFlash("error", "Password must be at least 8 characters.");
    header("Location: ../register.php");
    exit;
}
if($password !== $confirmPassword){
    setFlash("error", "Passwords do not match.");
    header("Location: ../register.php");
    exit;
}


$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try{
    $sql = "SELECT id from users WHERE email=?";

    $stmt = $conn->prepare($sql);

    $stmt->execute([$email]);

    if($stmt->fetch()){
        setFlash("error", "Email is already register.");
        unset($oldInput['email']);
        header("Location: ../register.php");
        exit;
    }

    $sql = "INSERT INTO users (name, email, password) VALUES (?,?,?)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $name,
        $email,
        $hashedPassword
    ]);

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: ../login.php?registered=success');
    exit;
}catch(PDOException $e){
    $errorInfo = $e->errorInfo ?? [];

    if (
        ($errorInfo[0] ?? '') === '23000' &&
        ($errorInfo[1] ?? 0) == 1062
    ) {
        setFlash("error", "Passwords do not match.");
        header("Location: ../register.php");
        exit;
    }

    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

?>