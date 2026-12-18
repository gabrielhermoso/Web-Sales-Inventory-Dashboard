<?php
    require_once __DIR__ . "/../includes/session.php";
    require_once __DIR__ . '/../includes/flash.php';

    require_once __DIR__ . "/../includes/inv-database.php";

   

    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        http_response_code(405);
        exit("Method not allowed.");
    }

    

    $csrfToken = $_POST['csrf_token'] ?? '';

    if(
        empty($_SESSION['csrf_token']) || 
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ){
        http_response_code(403);

        setFlash("error", "Invalid csrf token.");
        header("Location: ../login.php");
        exit;

    }

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        setFlash('error', 'Email and password are required.');
        header('Location: ../login.php');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setFlash('error', 'Invalid email or password.');
        header('Location: ../login.php');
        exit;
    }

    try{
        $sql = "SELECT id, name, email, password
            FROM users
            WHERE email = ?
            LIMIT 1";

        $stmt = $conn->prepare($sql);

        $stmt->execute([$email]);

        $user = $stmt->fetch();

        if(!$user || !password_verify($password, $user['password'])){
            setFlash('error', 'Invalid email or password.');

            header('Location: ../login.php');
            exit;
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];

        // GENERATE NEW CSRF TOKEN
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        setFlash('sucesss', 'Login Successfully.');
        header('Location: ../index.php');
        exit;

    }catch(PDOException $e) {

        error_log($e->getMessage());

        http_response_code(500);
        exit('Something went wrong. Please try again.');

    }

    

?>