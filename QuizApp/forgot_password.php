<?php
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;
use QuizApp\Mailer;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = new User();
    $result = $user->requestPasswordReset(trim($_POST['email']));
    
    if ($result['success']) {
        $mailer = new Mailer();
        if ($mailer->sendPasswordResetEmail($result['user']['email'], $result['token'], $result['user']['course_number'])) {
            $success = "✅ Изпратен е имейл с инструкции за промяна на паролата.";
        } else {
            $error = "Грешка при изпращане на имейл. Моля, опитайте отново.";
        }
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
    <title>Забравена парола - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
</head>
<body class="verify-page">
<div class="container">
    <h2>Забравена парола</h2>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post">
        <label for="email" class="sr-only">Имейл адрес</label>
        <input type="email" id="email" name="email" 
               placeholder="Въведете имейла си" required autofocus>
        
        <button type="submit" class="btn">Изпрати линк за промяна</button>
    </form>

    <p class="text-center mt-3">
        <a href="login.php">⬅ Назад към входа</a>
    </p>
</div>
</body>
</html>