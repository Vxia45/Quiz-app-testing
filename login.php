<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_number = $_POST['course_number'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE course_number = ?");
    $stmt->execute([$course_number]);
    $user = $stmt->fetch();

    if ($user && $user['is_verified'] && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        header("Location: quiz.php");
        exit;
    } else {
        $error = "Грешен курс номер или парола!";
    }
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <link rel="stylesheet" href="/quiz_app/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
    


</head>
<body class="login-page">
<div class="container">
<h2>Вход</h2>
<?php if (isset($error)) echo "<div class='message error'>$error</div>"; ?>
<form method="post">
    Курс номер: <input type="text" name="course_number" required><br>
    Парола: <input type="password" name="password" required><br>
    <button type="submit" class="submit-btn">Вход</button>
</form>
<p>Нямате акаунт? <a href="index.php">Регистрация</a></p>
<p><a href="forgot_password.php">Забравена парола?</a></p>

</div>
</body>
</html>
