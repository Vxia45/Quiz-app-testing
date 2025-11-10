<?php
require 'db.php';

if (!isset($_GET['token'])) {
    die("Липсва токен!");
}

$token = $_GET['token'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE verification_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    die("Невалиден токен!");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'];

    if (strlen($password) < 6) {
        echo "<script>alert('Паролата трябва да е поне 6 символа!'); window.history.back();</script>";
        exit;
    }

    $commonFile = __DIR__ . '/passes.txt';
    if (file_exists($commonFile)) {
        $commonPasswords = file($commonFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (in_array($password, $commonPasswords)) {
            echo "<script>alert('Често срещана парола! Изберете по-сигурна.'); window.history.back();</script>";
            exit;
        }
    }



    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, is_verified = 1, verification_token = NULL WHERE id = ?");
    $stmt->execute([$hash, $user['id']]);

    // Пренасочване към вход след успешна регистрация
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Потвърждение</title>
    <link rel="stylesheet" href="/quiz_app/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">

    
</head>
<body class="verify-page">
<div class="container">
<h2>Задайте парола</h2>
<form method="post">
    Парола: <input type="password" name="password" required><br>
    <button type="submit" class="submit-btn">Запази парола</button>
</form>
</div>
</body>
</html>