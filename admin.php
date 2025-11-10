<?php
session_start();
require 'db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$is_admin = $stmt->fetchColumn();

if (!$is_admin) {
    header("Location: quiz.php");
    exit;
}

// Handle deletion
if (isset($_GET['delete_category'])) {
    $id = (int)$_GET['delete_category'];
    $pdo->prepare("DELETE FROM questions WHERE category_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    header("Location: admin.php?msg=deleted");
    exit;
}

if (isset($_GET['delete_question'])) {
    $id = (int)$_GET['delete_question'];
    $pdo->prepare("DELETE FROM questions WHERE id = ?")->execute([$id]);
    header("Location: admin.php?msg=deleted");
    exit;
}

// Add new category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['category_name']);
    if ($name !== '') {
        $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
    }
}

// Add new question
if (isset($_POST['add_question'])) {
    $category_id = (int)$_POST['category_id'];
    $question_text = trim($_POST['question_text']);
    $answers = [$_POST['answer_0'], $_POST['answer_1'], $_POST['answer_2']];
    $correct_answer = (int)$_POST['correct_answer'];

    $stmt = $pdo->prepare("
        INSERT INTO questions (category_id, question_text, answer_0, answer_1, answer_2, correct_answer)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$category_id, $question_text, $answers[0], $answers[1], $answers[2], $correct_answer]);
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <title>Админ панел - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
</head>

<body>
    <div class="container">
        <h1>Админ панел</h1>

        <div class="top-buttons">
            <a href="quiz.php" class="category-item" style="background:#7f8c8d;">⬅ Назад</a>
            <a href="logout.php" class="category-item" style="background:#e74c3c;">Изход</a>
        </div>

        <h2>Добавяне на категория</h2>
        <form method="post" class="admin-form">
            <input type="text" name="category_name" placeholder="Име на категория" required>
            <button type="submit" name="add_category">Добави категория</button>
        </form>

        <h2>Списък с категории</h2>
        <table class="results-table">
            <thead>
                <tr><th>ID</th><th>Име</th><th>Действие</th></tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= $cat['id'] ?></td>
                    <td><?= htmlspecialchars($cat['name']) ?></td>
                    <td>
                        <a href="admin.php?category=<?= $cat['id'] ?>" class="action-btn view">Виж въпроси</a>
                        <a href="admin.php?delete_category=<?= $cat['id'] ?>" class="action-btn delete" onclick="return confirm('Изтриване на категорията?')">Изтрий</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (isset($_GET['category'])): 
            $cat_id = (int)$_GET['category'];
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE category_id = ?");
            $stmt->execute([$cat_id]);
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <h2>Въпроси за категория ID <?= $cat_id ?></h2>

        <h3>Добавяне на въпрос</h3>
        <form method="post" class="add-question-form">
        <input type="hidden" name="category_id" value="<?= $cat_id ?>">

        <textarea name="question_text" placeholder="Въпрос" required style="margin-bottom: 20px;"></textarea>
        <input type="text" name="answer_0" placeholder="Отговор 1" required>
        <input type="text" name="answer_1" placeholder="Отговор 2" required>
        <input type="text" name="answer_2" placeholder="Отговор 3" required>

        <label for="correct_answer">Правилен отговор:</label>
        <select name="correct_answer" id="correct_answer" required>
            <option value="0">1</option>
            <option value="1">2</option>
            <option value="2">3</option>
        </select>

        <button type="submit" name="add_question" style="margin-top: 7px;">Добави въпрос</button>
        </form>


        <table class="results-table">
            <thead><tr><th>ID</th><th>Въпрос</th><th>Действие</th></tr></thead>
            <tbody>
            <?php foreach ($questions as $q): ?>
                <tr>
                    <td><?= $q['id'] ?></td>
                    <td><?= htmlspecialchars($q['question_text']) ?></td>
                    <td><a href="admin.php?delete_question=<?= $q['id'] ?>" class="action-btn delete" onclick="return confirm('Изтриване на въпроса?')">Изтрий</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
