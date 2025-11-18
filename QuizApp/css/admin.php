<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;
use QuizApp\Quiz;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user = new User();
$user->loadById($_SESSION['user_id']);

if (!$user->isAdmin()) {
    header("Location: quiz.php");
    exit;
}

$quiz = new Quiz();

// Handle deletions
if (isset($_GET['delete_category'])) {
    $quiz->deleteCategory((int)$_GET['delete_category']);
    header("Location: admin.php?msg=deleted");
    exit;
}

if (isset($_GET['delete_question'])) {
    $quiz->deleteQuestion((int)$_GET['delete_question']);
    header("Location: admin.php?msg=deleted");
    exit;
}

// Add category
if (isset($_POST['add_category'])) {
    $quiz->addCategory(trim($_POST['category_name']));
    header("Location: admin.php?msg=category_added");
    exit;
}

// Add question
if (isset($_POST['add_question'])) {
    $answers = [
        $_POST['answer_0'],
        $_POST['answer_1'],
        $_POST['answer_2']
    ];
    
    $quiz->addQuestion(
        (int)$_POST['category_id'],
        trim($_POST['question_text']),
        $answers,
        (int)$_POST['correct_answer']
    );
    
    header("Location: admin.php?category=" . $_POST['category_id'] . "&msg=question_added");
    exit;
}

$categories = $quiz->getCategories();
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : null;
$questions = $selectedCategory ? $quiz->getQuestionsByCategory($selectedCategory) : [];
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ панел - Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
</head>
<body>
<div class="container">
    <h1>Админ панел</h1>

    <div class="top-buttons">
        <a href="quiz.php" class="category-item" style="background:#7f8c8d;">⬅ Назад</a>
        <a href="logout.php" class="category-item" style="background:#e74c3c;">Изход</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="message success">
            <?php
            switch ($_GET['msg']) {
                case 'deleted': echo 'Успешно изтрито!'; break;
                case 'category_added': echo 'Категорията е добавена!'; break;
                case 'question_added': echo 'Въпросът е добавен!'; break;
            }
            ?>
        </div>
    <?php endif; ?>

    <h2>Добавяне на категория</h2>
    <form method="post" class="admin-form">
        <input type="text" name="category_name" placeholder="Име на категория" required>
        <button type="submit" name="add_category">Добави категория</button>
    </form>

    <h2>Списък с категории</h2>
    <table class="results-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Име</th>
                <th>Действие</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= $cat['id'] ?></td>
                <td><?= htmlspecialchars($cat['name']) ?></td>
                <td>
                    <a href="admin.php?category=<?= $cat['id'] ?>" class="action-btn view">Виж въпроси</a>
                    <a href="admin.php?delete_category=<?= $cat['id'] ?>" 
                       class="action-btn delete" 
                       onclick="return confirm('Изтриване на категорията?')">Изтрий</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($selectedCategory): ?>
        <h2>Въпроси за категория ID <?= $selectedCategory ?></h2>

        <h3>Добавяне на въпрос</h3>
        <form method="post" class="add-question-form">
            <input type="hidden" name="category_id" value="<?= $selectedCategory ?>">

            <label for="question_text">Въпрос:</label>
            <textarea id="question_text" name="question_text" placeholder="Въпрос" required></textarea>

            <label for="answer_0">Отговор 1:</label>
            <input type="text" id="answer_0" name="answer_0" placeholder="Отговор 1" required>

            <label for="answer_1">Отговор 2:</label>
            <input type="text" id="answer_1" name="answer_1" placeholder="Отговор 2" required>

            <label for="answer_2">Отговор 3:</label>
            <input type="text" id="answer_2" name="answer_2" placeholder="Отговор 3" required>

            <label for="correct_answer">Правилен отговор:</label>
            <select name="correct_answer" id="correct_answer" required>
                <option value="0">Отговор 1</option>
                <option value="1">Отговор 2</option>
                <option value="2">Отговор 3</option>
            </select>

            <button type="submit" name="add_question">Добави въпрос</button>
        </form>

        <h3>Списък с въпроси</h3>
        <table class="results-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Въпрос</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $q): ?>
                <tr>
                    <td><?= $q['id'] ?></td>
                    <td><?= htmlspecialchars($q['question_text']) ?></td>
                    <td>
                        <a href="admin.php?delete_question=<?= $q['id'] ?>" 
                           class="action-btn delete" 
                           onclick="return confirm('Изтриване на въпроса?')">Изтрий</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>