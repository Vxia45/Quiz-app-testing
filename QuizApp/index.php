<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;
use QuizApp\Mailer;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = new User();
    $result = $user->register(trim($_POST['email']), trim($_POST['course_number']));
    
    if ($result['success']) {
        $mailer = new Mailer();
        if ($mailer->sendVerificationEmail($result['email'], $result['token'])) {
            $success = "Регистрацията е успешна! Проверете имейла си за потвърждение.";
        } else {
            $error = "Грешка при изпращане на имейл. Моля, опитайте отново.";
        }
    } else {
        $error = $result['message'];
    }
}

$showSuccessMessage = isset($_GET['msg']) && $_GET['msg'] === 'account_deleted';
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
</head>
<body class="register-page">
<div class="container">
    <h2>Регистрация</h2>

    <?php if ($showSuccessMessage): ?>
        <div class="message success">Акаунтът беше успешно изтрит.</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post">
        <label for="email" class="sr-only">Имейл</label>
        <input type="email" id="email" name="email" placeholder="Имейл адрес" required>
        
        <label for="course_number" class="sr-only">Курс номер</label>
        <input type="text" id="course_number" name="course_number" 
               pattern="\d{1,5}" title="Максимум 5 цифри" 
               placeholder="Курс номер (до 5 цифри)" required>
        
        <button type="submit" class="btn">Регистрация</button>
    </form>
    
    <p class="text-center mt-3">
        Вече имате акаунт? <a href="login.php">Вход</a>
    </p>
</div>
</body>
</html>