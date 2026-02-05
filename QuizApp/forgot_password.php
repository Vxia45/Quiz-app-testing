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
        if ($mailer->sendPasswordResetEmail($result['user']['email'], $result['token'], $result['user']['username'])) {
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
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="auth-page">
    <div class="animated-bg" id="animatedBg"></div>
    <div class="container">
        <div class="content">
            <h2>Забравена парола</h2>
            <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <form method="post" class="form">
                <div class="form-group">
                    <input type="email" id="email" name="email" required autofocus>
                    <label for="email">Имейл адрес</label>
                </div>
                <div class="form-group">
                    <input type="submit" value="Изпрати линк">
                </div>
            </form>
            <p class="text-center mt-3"><a href="login.php">⬅ Назад към входа</a></p>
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