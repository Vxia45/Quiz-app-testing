<?php
require 'db.php';
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

// Initialize variables to prevent warnings
$error = '';
$success = '';

// Load environment variables safely
try {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} catch (Exception $e) {
    exit("<div class='message error'>Грешка при зареждане на конфигурацията: " . htmlspecialchars($e->getMessage()) . "</div>");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Невалиден имейл адрес!";
    } else {
        // Check if the user exists by email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate secure token and expiration time
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 7200); // 24 hours

            // Save the reset token and expiration to DB
            $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
            $update->execute([$token, $expires, $email]);

            // Build reset link
            $reset_link = rtrim($_ENV['APP_URL'], '/') . "/reset_password.php?token=" . urlencode($token);

            // --- Build the email body ---
            $subject = "🔐 Възстановяване на паролата в Quiz App";
            $body = <<<HTML
            <table align="center" width="600" cellpadding="0" cellspacing="0" 
                   style="background-color:#fff9c4; border:1px solid #ccc; border-radius:10px; font-family:Arial,sans-serif; color:#333333;">
              <tr>
                <td align="center" style="padding:20px; font-size:16px; line-height:1.5;">
                  Здравейте, <b>{$user['course_number']}</b>!<br><br>
                  Получихме заявка за възстановяване на паролата ви.<br>
                  Кликнете на линка по-долу, за да създадете нова парола:<br><br>
                  <a href="$reset_link" 
                     style="background-color:#4caf50;color:white;padding:10px 20px;border-radius:6px;text-decoration:none;display:inline-block;">
                     Смени паролата
                  </a><br><br>
                  <small>Линкът е валиден 1 час. Ако не сте заявили това, просто игнорирайте имейла.</small><br><br>
                  <img src="https://raw.githubusercontent.com/PetarK20/logo/main/logo_crp.png" alt="Лого" 
                       style="max-width:150px; height:auto; display:block; margin:20px auto 15px auto;">
                  <div style="font-size:12px; color:#777;">&copy; 2025 Quiz App. Всички права запазени.</div>
                </td>
              </tr>
            </table>
            HTML;

            // --- Send the email ---
            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = $_ENV['MAIL_HOST'];
                $mail->SMTPAuth   = true;
                $mail->Username   = $_ENV['MAIL_USERNAME'];
                $mail->Password   = $_ENV['MAIL_PASSWORD'];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = $_ENV['MAIL_PORT'];
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom($_ENV['MAIL_FROM'], $_ENV['MAIL_FROM_NAME']);
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = $body;

                $mail->send();
                $success = "✅ Изпратен е имейл с инструкции за промяна на паролата.";
            } catch (Exception $e) {
                $error = "Имейлът не може да бъде изпратен: " . htmlspecialchars($mail->ErrorInfo);
            }
        } else {
            $error = "Няма потребител с този имейл.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Забравена парола</title>
    <link rel="stylesheet" href="/quiz_app/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
</head>
<body class="verify-page">
<div class="container">
    <h2>Забравена парола</h2>

    <?php if (!empty($error)): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post">
        Имейл адрес:<br>
        <input type="email" name="email" required placeholder="Въведете имейла си"><br>
        <button type="submit" class="submit-btn">Изпрати линк за промяна</button>
    </form>

    <p><a href="login.php">⬅ Назад към входа</a></p>
</div>
</body>
</html>
