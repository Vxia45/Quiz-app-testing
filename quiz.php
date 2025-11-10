<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
// Check if the user is an admin
$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$is_admin = $stmt->fetchColumn();
?>


<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz App</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="logo-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="logo-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="logo-512.png">
</head>
<body>
<div class="container">

<?php
// Ако категория не е избрана, показваме списък с категории
if (!isset($_GET['category_id'])) {

    // Изтриване на акаунт
    if (isset($_POST['delete_account'])) {
        $stmt = $pdo->prepare("DELETE FROM scores WHERE user_id = ?");
        $stmt->execute([$user_id]);

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);

        session_destroy();
        header("Location: index.php?msg=account_deleted");
        exit;
    }

    $stmt = $pdo->query("SELECT * FROM categories");
    ?>
    <h2>Изберете категория</h2>

    <div class="category-list">
        <?php foreach ($stmt->fetchAll() as $cat): ?>
            <a href="quiz.php?category_id=<?= $cat['id'] ?>" class="category-item">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div style="text-align:center;">
        <a href="logout.php" class="category-item" style="background:#c0392b; display:inline-block;">Изход</a>
        <a href="#" id="deleteLink" class="category-item" 
           style="background:#c0392b; display:inline-block; margin-left:15px; margin-top: 15px;">Изтрий акаунта</a>
            <?php if ($is_admin): ?>
    <a href="admin.php" class="category-item" style="background:#27ae60; display:inline-block; margin-right:15px; margin-top: 15px;">Админ панел</a>
<?php endif; ?>

        <form id="deleteForm" method="post" style="display:none;">
            <input type="hidden" name="delete_account" value="1">
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const deleteLink = document.getElementById('deleteLink');
        const deleteForm = document.getElementById('deleteForm');
        deleteLink.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Сигурни ли сте, че искате да изтриете акаунта си? Това действие е необратимо!')) {
                deleteForm.submit();
            }
        });
    });
    </script>

    <?php
    exit;
}

// Ако категория е избрана
$category_id = $_GET['category_id'];

// Настройваме началното време за теста
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_SESSION['quiz_start_time'])) {
    $_SESSION['quiz_start_time'] = time();
}

$stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetchColumn();

if (isset($_SESSION['quiz_questions']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $questions = $_SESSION['quiz_questions'];
} else {
    // Load questions from database
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE category_id = ? ORDER BY RAND() LIMIT 10");
    $stmt->execute([$category_id]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Shuffle questions
    shuffle($questions);

    // Shuffle answers inside each question
    foreach ($questions as &$q) {
        $answer_keys = [0, 1, 2];
        shuffle($answer_keys);

        $randomized_answers = [];
        foreach ($answer_keys as $new_index => $original_index) {
            $randomized_answers[$new_index] = [
                'text' => $q["answer_$original_index"],
                'is_correct' => ($original_index == $q['correct_answer'])
            ];
        }
        $q['answers'] = $randomized_answers;
    }
    unset($q);

    // ✅ Save randomized structure to session
    $_SESSION['quiz_questions'] = $questions;
}

$review_data = [];

// 🔹 Обработка на резултатите
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answers'])) {
    $answers = $_POST['answers'];
    $score = 0;

    foreach ($questions as $i => $q) {
        $user_answer = isset($answers[$i]) ? (int)$answers[$i] : null;
        $is_correct = false;
        $user_text = "Няма отговор";
        $correct_text = "";

        foreach ($q['answers'] as $idx => $a) {
            if ($a['is_correct']) {
                $correct_text = $a['text'];
            }
            if ($user_answer === $idx) {
                $user_text = $a['text'];
                if ($a['is_correct']) {
                    $is_correct = true;
                }
            }
        }

        if ($is_correct) $score++;

        $review_data[] = [
            'question' => $q['question_text'],
            'user_answer' => $user_text,
            'correct_answer' => $correct_text,
            'is_correct' => $is_correct
        ];
    }

    $duration = 0;
    if (isset($_SESSION['quiz_start_time'])) {
        $end_time = time();
        $duration = $end_time - (int)$_SESSION['quiz_start_time'];
        unset($_SESSION['quiz_start_time']);
    }

    $stmt = $pdo->prepare("
        INSERT INTO scores (user_id, category_id, score, total, quiz_date, duration)
        VALUES (?, ?, ?, ?, NOW(), ?)
    ");
    $stmt->execute([$user_id, $category_id, $score, count($questions), $duration]);
    unset($_SESSION['quiz_questions']);

    $result_msg = "Резултат:  $score / " . count($questions);
}
?>

<h2>Quiz - Категория: <?= htmlspecialchars($category) ?></h2>

<div class="top-buttons">
    <?php if (isset($result_msg)): ?>
        <a href="logout.php" class="category-item">Изход</a>
        <a href="quiz.php" class="category-item">Обратно към категориите</a>
        <a href="quiz.php?category_id=<?= $category_id ?>" class="category-item">Повтори теста</a>
    <?php endif; ?>
</div>

<?php if(isset($result_msg)) echo "<div class='result'>$result_msg</div>"; ?>

<?php if (!isset($result_msg)): ?>
<form id="quizForm" method="post">
    <?php foreach ($questions as $i => $q): ?>
        <div class="quiz-question" id="question-<?= $i ?>">
            <p><b><?= ($i+1) . ". " . htmlspecialchars($q['question_text']) ?></b></p>
            <?php foreach ($q['answers'] as $j => $a): ?>
                <label>
                    <input type="radio" name="answers[<?= $i ?>]" value="<?= $j ?>">
                    <?= htmlspecialchars($a['text']) ?>
                </label><br>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <div class="nav-buttons">
        <button type="button" id="prevBtn">Назад</button>
        <button type="button" id="nextBtn">Напред</button>
        <button type="submit" id="submitBtn" style="display:none;">Изпрати отговорите</button>
    </div>
</form>
<?php endif; ?>

<?php if (!empty($review_data)): ?>
    <h3>Преглед на въпросите:</h3>
    <?php foreach ($review_data as $r): ?>
        <div class="review-question <?= $r['is_correct'] ? 'correct' : 'wrong' ?>">
            <p><strong><?= htmlspecialchars($r['question']) ?></strong></p>
            <p>Ваш отговор: <span class="<?= $r['is_correct'] ? 'correct-answer' : 'user-answer' ?>">
                <?= htmlspecialchars($r['user_answer']) ?></span></p>
            <?php if (!$r['is_correct']): ?>
                <p>Правилен отговор: <span class="correct-answer"><?= htmlspecialchars($r['correct_answer']) ?></span></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<h3>Предишни резултати за <?= htmlspecialchars($category) ?>:</h3>
<?php
$stmt = $pdo->prepare("SELECT * FROM scores WHERE user_id = ? AND category_id = ? ORDER BY quiz_date DESC");
$stmt->execute([$user_id, $category_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($results)):
?>
<table class='results-table'>
    <tr><th>Резултат</th><th>Общо</th><th>Време</th><th>Дата</th></tr>
    <?php foreach ($results as $row):
        $duration = (int)($row['duration'] ?? 0);
        $minutes = floor($duration / 60);
        $seconds = $duration % 60;
        $time_str = sprintf("%d мин %02d сек", $minutes, $seconds);
    ?>
    <tr>
        <td><?= htmlspecialchars($row['score']) ?></td>
        <td><?= htmlspecialchars($row['total']) ?></td>
        <td><?= $time_str ?></td>
        <td><?= htmlspecialchars($row['quiz_date']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php else: ?>
<p>Все още нямате резултати в тази категория.</p>
<?php endif; ?>
</div>

<script>
let current = 0;
const questions = document.querySelectorAll(".quiz-question");
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const submitBtn = document.getElementById('submitBtn');

function showQuestion(index) {
    questions.forEach((q,i)=> q.classList.toggle('active', i===index));
    prevBtn.style.display = index===0 ? 'none' : 'inline-block';
    nextBtn.style.display = index===questions.length-1 ? 'none' : 'inline-block';
    submitBtn.style.display = index===questions.length-1 ? 'inline-block' : 'none';
}


prevBtn.addEventListener('click', ()=>{ current--; showQuestion(current); });
nextBtn.addEventListener('click', ()=>{ current++; showQuestion(current); });
showQuestion(current);


document.getElementById("quizForm")?.addEventListener("submit", (e) => {
    const allQuestions = document.querySelectorAll(".quiz-question");
    let firstUnanswered = null;
    allQuestions.forEach((q, i) => {
        const radios = q.querySelectorAll("input[type='radio']");
        const answered = Array.from(radios).some(r => r.checked);
        if (!answered) {
            q.classList.add("unanswered");
            if (firstUnanswered === null) firstUnanswered = i;
        } else {
            q.classList.remove("unanswered");
        }
    });
    if (firstUnanswered !== null) {
        e.preventDefault();
        current = firstUnanswered;
        showQuestion(current);
        alert("Моля, отговорете на всички въпроси! Пропуснат въпрос № " + (firstUnanswered+1));
        return false;
    }
});
</script>
</body>
</html>
