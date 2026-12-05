<?php
    session_start();

    if(empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class ="login-form">
        <h2>Login</h2>
        <form id="loginForm" action="actions/register-process.php" method="POST">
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

            <a href="">Don't have an account?</a>
            
            <button id="loginButton" type="submit">Login</button>
        </form>

    </div>
    <div class ="registration-form">
        <h2>Create Account</h2>

        <form id="registrationForm" action="actions/register-process.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >
            <div class="input-box">
                <input
                    type="text"
                    name="name"
                    id="name"
                    maxlength="100"
                    placeholder=" "
                    required
                >
                <label for="name">Full name</label>
            </div>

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

            <div class="input-box">
                <input
                    type="password"
                    name="confirm-password"
                    id="confirmPassword"
                    maxlength="255"
                    placeholder=" "
                    required
                >
                <label for="confirm-password">Confirm Password</label>
            </div>
            
            <a href="">Already have an account?</a>
            
            <button id="createButton" type="submit">Create</button>

        </form>
    </div>
    
</body>
</html>