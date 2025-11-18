<?php
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;

$error = '';
$token = $_GET['token'] ?? '';

if (!$token) {
    $error = "Липсва токен!";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $user = new User();
    $result = $user->verify($token, $_POST['password']);
    
    if ($result['success']) {
        header("Location: login.php");
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Потвърждение - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
</head>
<body class="verify-page">
<div class="container">
    <h2>Задайте парола</h2>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php else: ?>
        <form method="post">
            <label for="password" class="sr-only">Парола</label>
            <input type="password" id="password" name="password" 
                   placeholder="Парола (минимум 6 символа)" 
                   minlength="6" required autofocus>
            
            <button type="submit" class="btn">Запази парола</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>