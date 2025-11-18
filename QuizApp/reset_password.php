<?php
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;

$error = '';
$success = '';
$token = trim($_GET['token'] ?? '');

if (!$token) {
    $error = "Липсва токен.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if ($password !== $confirm) {
        $error = "Паролите не съвпадат!";
    } else {
        $user = new User();
        $result = $user->resetPassword($token, $password);
        
        if ($result['success']) {
            header("Location: login.php");
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Нова парола - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
</head>
<body class="verify-page">
<div class="container">
    <h2>Нова парола</h2>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!$error || $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
        <form method="post">
            <label for="password" class="sr-only">Нова парола</label>
            <input type="password" id="password" name="password" 
                   placeholder="Нова парола (мин. 6 символа)" 
                   minlength="6" required autofocus>
            
            <label for="confirm_password" class="sr-only">Потвърдете паролата</label>
            <input type="password" id="confirm_password" name="confirm_password" 
                   placeholder="Потвърдете паролата" 
                   minlength="6" required>
            
            <button type="submit" class="btn">Запази</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>