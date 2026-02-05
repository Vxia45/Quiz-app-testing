<?php
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;

$error = '';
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
            header("Location: login.php?msg=password_reset");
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
    <title>Нова парола - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
</head>

<body class="auth-page">
    <div class="animated-bg" id="animatedBg"></div>
    <div class="container">
        <div class="content">
            <h2>Нова парола</h2>
            <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <form method="post" class="form">
                <div class="form-group">
                    <input type="password" id="password" name="password" minlength="6" required autofocus>
                    <label for="password">Нова парола</label>
                </div>
                <div class="form-group">
                    <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
                    <label for="confirm_password">Потвърдете паролата</label>
                </div>
                <div class="form-group">
                    <input type="submit" value="Запази">
                </div>
            </form>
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