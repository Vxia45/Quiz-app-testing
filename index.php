<?php
require 'db.php';
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

// Зареждаме .env
try {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
} catch (Exception $e) {
    exit("<div class='message error'>Грешка при зареждане на конфигурацията: " . htmlspecialchars($e->getMessage()) . "</div>");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $course_number = trim($_POST['course_number']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "<script>alert('Невалиден имейл адрес!'); window.history.back();</script>";
    exit;
    }

    if (!preg_match('/^\d{1,5}$/', $course_number)) {
        echo "<script>alert('Курс номерът трябва да е число с максимум 5 цифри!'); window.history.back();</script>";
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR course_number = ? LIMIT 1");
    $stmt->execute([$email, $course_number]);
    if ($stmt->rowCount() > 0) {
        echo "<script>alert('Имейл или курс номер вече съществува!'); window.history.back();</script>";
        exit;
    }

    $verification_token = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare("INSERT INTO users (email, course_number, verification_token) VALUES (?, ?, ?)");
    $stmt->execute([$email, $course_number, $verification_token]);

    $verify_link = $_ENV['APP_URL'] . "/verify.php?token=$verification_token";

    // PHPMailer
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $_ENV['MAIL_HOST'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $_ENV['MAIL_USERNAME'];
        $mail->Password   = $_ENV['MAIL_PASSWORD'];
        $mail->SMTPSecure = 'tls';
        $mail->Port       = $_ENV['MAIL_PORT'];

        $mail->CharSet = 'UTF-8';
    
        $mail->setFrom($_ENV['MAIL_FROM'], $_ENV['MAIL_FROM_NAME']);
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Потвърждение на регистрация';
        $mail->Body = <<<HTML
        <table align="center" width="600" cellpadding="0" cellspacing="0" style="background-color:#fff9c4; border:1px solid #ccc; border-radius:10px; font-family:Arial,sans-serif; color:#333333;">
        <tr>
            <td align="center" style="padding:20px; font-size:16px; line-height:1.5;">
            Здравейте!<br><br>
            Моля, потвърдете регистрацията си, като кликнете на следния линк:<br>
            <a href="$verify_link" style="color:#4caf50; word-break:break-all;">$verify_link</a><br><br>
            Благодарим!<br><br>
            <img src="https://raw.githubusercontent.com/PetarK20/logo/main/logo_crp.png" alt="Лого" style="max-width:150px; height:auto; display:block; margin:0 auto 15px auto;">
            <div style="font-size:12px; color:#777777;">&copy; 2025 QA(PAP). Всички права запазени.</div>
            </td>
        </tr>
        </table>
        HTML;





        $mail->send();
        $success = "Регистрацията е успешна! Проверете имейла си за потвърждение.";

    } catch (Exception $e) {
        echo "<div class='message error'>Грешка при изпращане на имейл: " . htmlspecialchars($mail->ErrorInfo) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="/quiz_app/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
</head>
<body class="register-page">
<div class="container">
        
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'account_deleted'): ?>
    <div class="message success">Акаунтът беше успешно изтрит.</div>

    <script>
        // Immediately clear ?msg=account_deleted from URL
        const url = new URL(window.location.href);
        url.searchParams.delete('msg');
        window.history.replaceState({}, document.title, url.pathname);
    </script>
<?php endif; ?>


<?php if (!empty($success)): ?>
    <div class="message success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?> 

    <h2>Регистрация</h2>

    <form method="post">
        Имейл: <input type="email" name="email" required><br>
        Курс номер: <input type="text" name="course_number" pattern="\d{1,5}" title="Максимум 5 цифри" required><br>
        <button type="submit" class="submit-btn">Регистрация</button>
    </form>
    <p>Вече имате акаунт? <a href="login.php">Вход</a></p>
</div>
</body>
</html>
