<?php
require_once __DIR__ . "/includes/session.php";

require_once __DIR__ . '/includes/flash.php';

$flash = getFlash();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Account</title>
    <link rel="stylesheet" href="css/auth.css">
    <link rel="stylesheet" href="css/flash.css">
</head>
<body>
    <div class ="login-form">
        <h2>Login</h2>
        <?php if ($flash): ?>
            <div class="alert <?= htmlspecialchars($flash['type']) ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>
        <form id="loginForm" action="actions/login-process.php" method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >
           

            <div class="input-box">
                <input
                    type="email"
                    name="email"
                    id="email"
                    maxlength="255"
                    placeholder=" "
                    required
                >
                <label for="email">Email</label>
            </div>

            

            <div class="input-box">
                <input
                    type="password"
                    name="password"
                    id="password"
                    maxlength="255"
                    placeholder=" "
                    required
                >
                <label for="password">Password</label>
            </div>

            <a  href="register.php">Don't have an account?</a>
            
            <button id="loginButton" type="submit">Login</button>
        </form>

    </div>
   
    
    <script src="js/register.js"></script>
</body>
</html>