<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;
use QuizApp\Quiz;

$quiz = new Quiz();
$user = null;

// Проверяваме дали има логнат потребител, но НЕ пренасочваме към login.php, ако няма
if (isset($_SESSION['user_id'])) {
    $user = new User();
    $user->loadById($_SESSION['user_id']);
}

// Филтриране по категория
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$categoryName = "Обща класация";

if ($categoryId) {
    $cat = $quiz->getCategoryById($categoryId);
    if ($cat) {
        $categoryName = "Класация: " . htmlspecialchars($cat['name']);
    }
}

$leaderboardData = $quiz->getLeaderboard($categoryId);
?>

<!DOCTYPE html>
<html lang="bg">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Класация - <?= $categoryName ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <div class="animated-bg">
        <?php for ($i = 0; $i < 260; $i++) echo "<span></span>"; ?>
    </div>

    <div class="container">
        <h1><?= $categoryName ?></h1>

        <table class="results-table">
            <thead>
                <tr>
                    <th>№</th>
                    <th>Потребител</th>
                    <th>Точки</th>
                    <th>Успех (%)</th>
                    <th>Изиграни</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($leaderboardData)): ?>
                    <tr>
                        <td colspan="5" class="text-center">Все още няма записани резултати.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($leaderboardData as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= $row['total_points'] ?></td>
                            <td><?= number_format($row['average_success'], 2) ?>%</td>
                            <td><?= $row['quizzes_played'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="nav-buttons mt-4">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="quiz.php" class="btn" style="background: #555; color: #fff; text-align: center; display: block;">Към категориите</a>
            <?php else: ?>
                <a href="index.html" class="btn" style="background: #555; color: #fff; text-align: center; display: block;">Към началната страница</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>