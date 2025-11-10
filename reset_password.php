<?php
require 'db.php';

// Initialize variables to avoid warnings
$error = '';
$success = '';
$user = null;

// Check for token in URL
if (isset($_GET['token'])) {
    $token = trim($_GET['token']); // Trim any whitespace/newlines

    // Validate token in database (must exist and not be expired)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

        // Handle password form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'];
            $confirm = $_POST['confirm_password'];

            if (strlen($password) < 6) {
                $error = "Паролата трябва да е поне 6 символа.";
            } elseif ($password !== $confirm) {
                $error = "Паролите не съвпадат!";
            } else {
                // ✅ Check if password is too common
                $commonFile = __DIR__ . '/passes.txt';
                if (file_exists($commonFile)) {
                    $commonPasswords = file($commonFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                    if (in_array($password, $commonPasswords)) {
                        $error = "Често срещана парола! Изберете по-сигурна.";
                    }
                }

                // ✅ Proceed only if no error
                if (empty($error)) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $update = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
                    $update->execute([$new_hash, $user['id']]);
                    header("Location: login.php");
                    exit;
                }
            }
        }
    } else {
        $error = "Невалиден или изтекъл линк.";
    }
} else {
    $error = "Липсва токен.";
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Нова парола</title>
    <link rel="stylesheet" href="/quiz_app/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
</head>
<body class="verify-page">
<div class="container">
    <h2>Нова парола</h2>

    <?php if (!empty($error)): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="message success"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($user): ?>
        <form method="post">
            <input type="password" name="password" required placeholder="Нова парола (мин. 6 символа)"><br>
            <input type="password" name="confirm_password" required placeholder="Потвърдете паролата"><br>
            <button type="submit" class="submit-btn">Запази</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
