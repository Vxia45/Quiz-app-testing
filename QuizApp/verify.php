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
        header("Location: login.php?msg=verified");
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
    <title>Потвърждение - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
</head>

<body class="auth-page">
    <div class="animated-bg" id="animatedBg"></div>
    <div class="container">
        <div class="content">
            <h2>Задайте парола</h2>
            <?php if ($error): ?>
                <div class="message error"><?= htmlspecialchars($error) ?></div>
            <?php else: ?>
                <form method="post" class="form">
                    <div class="form-group">
                        <input type="password" id="password" name="password" minlength="6" required autofocus>
                        <label for="password">Парола (минимум 6 символа)</label>
                    </div>
                    <div class="form-group">
                        <input type="submit" value="Запази парола">
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <script>
        const bg = document.getElementById('animatedBg');
        for (let i = 0; i < 260; i++) {
            bg.appendChild(document.createElement('span'));
        }
    </script>
</body>

</html>