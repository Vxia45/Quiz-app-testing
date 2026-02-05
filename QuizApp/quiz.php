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

$quiz = new Quiz();

// Функция за форматиране на програмния код във въпросите
function format_question_content($text)
{
    // 1. Обработка на блокове код (```код```) - вече са на нов ред заради <pre>
    $text = preg_replace('/```(.*?)```/s', '<pre><code class="language-php">$1</code></pre>', $text);

    // 2. Обработка на кратък код (`код`)
    // Добавяме стил "display: block", за да отиде на нов ред, или го обграждаме в <div>
    $text = preg_replace('/`(.*?)`/s', '<div class="inline-code-block"><code>$1</code></div>', $text);
    return $text;
}

// Handle account deletion
if (isset($_POST['delete_account'])) {
    $user->delete();
    session_destroy();
    header("Location: index.php?msg=account_deleted");
    exit;
}

// Show categories if no category selected
if (!isset($_GET['category_id'])) {
    $categories = $quiz->getCategories();
?>
    <!DOCTYPE html>
    <html lang="bg">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Quiz App - Изберете категория</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
        <style>
            /* Подобрения в позиционирането на главния екран */
            .category-list {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 15px;
            }

            @media (max-width: 768px) {
                .category-list {
                    grid-template-columns: 1fr;
                }
            }

            .system-footer {
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #333;
                display: flex;
                flex-direction: column;
                gap: 15px;
            }

            .admin-logout-row {
                display: flex;
                gap: 10px;
            }

            .admin-logout-row a {
                flex: 1;
            }

            .btn-delete {
                background: #c0392b !important;
                opacity: 0.8;
                font-size: 0.9em !important;
            }

            .btn-delete:hover {
                opacity: 1;
            }
        </style>
    </head>

    <body>
        <div class="animated-bg" id="animatedBg"></div>
        <div class="container">
            <h1>Quiz App</h1>
            <h2>Изберете категория</h2>

            <div class="category-list">
                <?php foreach ($categories as $cat): ?>
                    <a href="quiz.php?category_id=<?= $cat['id'] ?>" class="category-item">
                        <?= htmlspecialchars($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="system-footer">
                <div class="admin-logout-row">
                    <?php if ($user->isAdmin()): ?>
                        <a href="admin.php" class="category-item" style="background:#27ae60;">Админ панел</a>
                    <?php endif; ?>

                    <a href="leaderboard.php" class="category-item" style="background: var(--accent);">Класация</a>

                    <a href="logout.php" class="category-item" style="background:#e74c3c;">Изход</a>
                </div>
                <button type="button" onclick="confirmDelete()" class="category-item btn-delete">
                    Изтрий акаунта
                </button>
            </div>

            <form id="deleteForm" method="post" style="display:none;">
                <input type="hidden" name="delete_account" value="1">
            </form>
        </div>

        <script>
            const bg = document.getElementById('animatedBg');
            for (let i = 0; i < 260; i++) {
                const span = document.createElement('span');
                bg.appendChild(span);
            }

            function confirmDelete() {
                if (confirm('Сигурни ли сте, че искате да изтриете акаунта си?')) {
                    document.getElementById('deleteForm').submit();
                }
            }
        </script>
    </body>

    </html>
<?php
    exit;
}

// Quiz logic
$categoryId = (int)$_GET['category_id'];
$category = $quiz->getCategoryById($categoryId);

if (!$category) {
    header("Location: quiz.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_SESSION['quiz_start_time'])) {
    $_SESSION['quiz_start_time'] = time();
}

if (isset($_SESSION['quiz_questions']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $questions = $_SESSION['quiz_questions'];
} else {
    $questions = $quiz->getQuestions($categoryId);
    $_SESSION['quiz_questions'] = $questions;
}

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answers'])) {
    $result = $quiz->submitAnswers(
        $user->getId(),
        $categoryId,
        $questions,
        $_POST['answers'],
        $_SESSION['quiz_start_time'] ?? time()
    );
    unset($_SESSION['quiz_questions']);
    unset($_SESSION['quiz_start_time']);
}

$previousScores = $quiz->getUserScores($user->getId(), $categoryId);
?>
<!DOCTYPE html>
<html lang="bg">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz - <?= htmlspecialchars($category['name']) ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Стилове за визуализация на код */
        pre {
            background: #111;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #444;
            overflow-x: auto;
            margin: 15px 0;
            text-align: left;
        }

        code {
            font-family: 'Consolas', monospace;
            color: #ffb86c;
        }

        .question-text {
            font-size: 1.1em;
            margin-bottom: 20px;
            display: block;
        }

        /* Корекция на навигационните бутони */
        .nav-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }

        #nextBtn {
            background: var(--primary);
            color: #000;
        }

        #prevBtn {
            background: #444;
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="animated-bg" id="animatedBg"></div>
    <div class="container">
        <h2>QUIZ - <?= htmlspecialchars($category['name']) ?></h2>

        <?php if ($result): ?>
            <div class="result">
                Резултат: <?= $result['score'] ?> / <?= $result['total'] ?>
            </div>

            <div class="review-container" style="margin-top: 2rem; text-align: left;">
                <h3 style="text-align: left; border-bottom: 2px solid var(--primary);">Преглед на отговорите:</h3>
                <?php foreach ($result['review'] as $r): ?>
                    <div class="review-question <?= $r['is_correct'] ? 'correct' : 'wrong' ?>"
                        style="padding: 15px; margin-bottom: 15px; border-radius: 4px; border-left: 5px solid <?= $r['is_correct'] ? '#27ae60' : '#e74c3c' ?>; background: rgba(255,255,255,0.05);">

                        <p><strong><?= format_question_content(htmlspecialchars($r['question'])) ?></strong></p>

                        <p>Вашият отговор:
                            <span style="color: <?= $r['is_correct'] ? '#27ae60' : '#e74c3c' ?>; font-weight: bold;">
                                <?= htmlspecialchars($r['user_answer']) ?>
                            </span>
                        </p>

                        <?php if (!$r['is_correct']): ?>
                            <p>Правилен отговор:
                                <span style="color: #27ae60; font-weight: bold;">
                                    <?= htmlspecialchars($r['correct_answer']) ?>
                                </span>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="top-buttons">
                <a href="quiz.php" class="category-item">Категории</a>
                <a href="quiz.php?category_id=<?= $categoryId ?>" class="category-item">Повтори</a>

                <a href="leaderboard.php?category_id=<?= $categoryId ?>" class="category-item" style="background: var(--accent);">Топ за категорията</a>
            </div>
        <?php else: ?>
            <form id="quizForm" method="post">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="quiz-question <?= $i === 0 ? 'active' : '' ?>" data-question="<?= $i ?>">
                        <span class="question-text">
                            <strong><?= ($i + 1) ?>.</strong>
                            <?= format_question_content(htmlspecialchars($q['question_text'])) ?>
                        </span>
                        <?php foreach ($q['answers'] as $j => $a): ?>
                            <label>
                                <input type="radio" name="answers[<?= $i ?>]" value="<?= $j ?>">
                                <?= htmlspecialchars($a['text']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <div class="nav-buttons">
                    <button type="button" id="prevBtn" onclick="navigate(-1)">НАЗАД</button>
                    <button type="button" id="nextBtn" onclick="navigate(1)">НАПРЕД</button>
                    <button type="submit" id="submitBtn" style="display:none; background: #27ae60;">ИЗПРАТИ</button>
                </div>
            </form>
        <?php endif; ?>

        <h3 style="margin-top:40px;">История на резултатите:</h3>
        <table class="results-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--primary); color: #000;">
                    <th style="padding: 10px; text-align: center;">Резултат</th>
                    <th style="padding: 10px; text-align: center;">Време</th>
                    <th style="padding: 10px; text-align: center;">Дата и час</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($previousScores as $row): ?>
                    <tr style="border-bottom: 1px solid #333;">
                        <td style="padding: 10px; text-align: center; font-weight: bold; color: var(--primary);">
                            <?= $row['score'] ?> / <?= $row['total'] ?>
                        </td>
                        <td style="padding: 10px; text-align: center;">
                            <?php
                            $m = floor($row['duration'] / 60);
                            $s = $row['duration'] % 60;
                            // Ако минутите са над 0, ги показваме, иначе само секундите
                            echo ($m > 0 ? $m . "мин. " : "") . $s . "сек.";
                            ?>
                        </td>
                        <td style="padding: 10px; text-align: center;">
                            <?= date('d.m.Y H:i', strtotime($row['quiz_date'])) ?> ч.
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
        const bg = document.getElementById('animatedBg');
        for (let i = 0; i < 260; i++) {
            const span = document.createElement('span');
            bg.appendChild(span);
        }

        let current = 0;
        const total = <?= count($questions ?? []) ?>;

        function navigate(dir) {
            const questions = document.querySelectorAll('.quiz-question');
            questions[current].classList.remove('active');
            current += dir;
            questions[current].classList.add('active');
            updateButtons();
        }

        function updateButtons() {
            document.getElementById('prevBtn').style.visibility = current === 0 ? 'hidden' : 'visible';
            document.getElementById('nextBtn').style.display = current === total - 1 ? 'none' : 'inline-block';
            document.getElementById('submitBtn').style.display = current === total - 1 ? 'inline-block' : 'none';
        }
        updateButtons();

        document.getElementById('quizForm')?.addEventListener('submit', function(e) {
            // Вземаме всички групи въпроси
            const questions = document.querySelectorAll('.quiz-question');

            for (let i = 0; i < questions.length; i++) {
                // Проверяваме дали има избран бутон в текущия въпрос
                const isAnswered = questions[i].querySelector('input[type="radio"]:checked');

                if (!isAnswered) {
                    e.preventDefault(); // Спираме изпращането

                    // Превключваме на пропуснатия въпрос
                    questions[current].classList.remove('active');
                    current = i;
                    questions[current].classList.add('active');

                    updateButtons();
                    alert('Моля, отговорете на въпрос №' + (i + 1));
                    return; // Спираме цикъла при първия пропуск
                }
            }
        });
    </script>
</body>

</html>