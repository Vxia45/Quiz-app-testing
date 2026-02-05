<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

use QuizApp\User;
use QuizApp\Quiz;
use QuizApp\Database;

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
$db = Database::getInstance();

/**
 * Функция за форматиране на съдържанието (код блокове)
 */
function format_question_content($text)
{
    // 1. Обработка на блокове код (```код```)
    $text = preg_replace('/```(.*?)```/s', '<pre><code class="language-php">$1</code></pre>', $text);
    // 2. Обработка на кратък код (`код`)
    $text = preg_replace('/`(.*?)`/s', '<div class="inline-code-block"><code>$1</code></div>', $text);
    return $text;
}

/**
 * Експорт на резултатите в CSV формат
 */
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=results_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    // Добавяне на BOM за коректно разчитане на кирилица в Excel
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, ['Курс Номер', 'Имейл', 'Категория', 'Резултат', 'Общо', 'Време (сек)', 'Дата']);

    $query = "SELECT u.username, u.email, c.name as category_name, qr.score, qr.total, qr.duration, qr.created_at 
              FROM quiz_results qr 
                    JOIN users u ON qr.user_id = u.id 
                    JOIN categories c ON qr.category_id = c.id 
                    ORDER BY qr.created_at DESC";
    $rows = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// Миграция и обработка на заявки (Съкратено за яснота)
if (isset($_POST['save_question'])) {
    $answers = array_values(array_filter($_POST['answers'], fn($v) => trim($v) !== ''));
    $correct = (int)$_POST['correct_answer'];
    $catId = (int)$_POST['category_id'];
    if (!empty($_POST['question_id'])) {
        $quiz->updateQuestion((int)$_POST['question_id'], trim($_POST['question_text']), $answers, $correct);
    } else {
        $quiz->addQuestion($catId, trim($_POST['question_text']), $answers, $correct);
    }
    header("Location: admin.php?category=$catId");
    exit;
}

if (isset($_POST['add_category'])) {
    $quiz->addCategory(trim($_POST['category_name']));
    header("Location: admin.php");
    exit;
}

if (isset($_GET['toggle_admin'])) {
    $targetUserId = (int)$_GET['toggle_admin'];

    // Предотвратяваме админа да премахне собствените си права
    if ($targetUserId !== (int)$_SESSION['user_id']) {
        $stmt = $db->prepare("UPDATE users SET is_admin = 1 - is_admin WHERE id = ?");
        $stmt->execute([$targetUserId]);
        header("Location: admin.php?view_users=1&msg=admin_updated");
        exit;
    }
}

// Зареждане на данни
$categories = $quiz->getCategories();
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : null;
$questions = $selectedCategory ? $quiz->getQuestionsByCategory($selectedCategory) : [];
$editQ = isset($_GET['edit']) ? $quiz->getQuestionById((int)$_GET['edit']) : null;
$viewUsers = isset($_GET['view_users']);

function getAnswersArray($q)
{
    if (!empty($q['answers'])) return json_decode($q['answers'], true);
    return [$q['answer_0'] ?? '', $q['answer_1'] ?? '', $q['answer_2'] ?? ''];
}
?>    
<!DOCTYPE html>
<html lang="bg">

<head>
    <meta charset="UTF-8">
    <title>Админ Панел</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_crp1.png">
    <style>
        .admin-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            border-bottom: 1px solid #333;
            padding-bottom: 15px;
        }

        .nav-btn {
            text-decoration: none;
            color: #ccc;
            padding: 8px 16px;
            border-radius: 4px;
            border: 1px solid #444;
            font-size: 14px;
        }

        .nav-btn.active {
            background: var(--primary);
            color: #000;
            border-color: var(--primary);
            font-weight: bold;
        }

        .admin-grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }

        .inline-code-block {
            background: #000;
            padding: 5px 10px;
            border-radius: 4px;
            border-left: 3px solid var(--primary);
            margin: 10px 0;
            font-family: monospace;
        }

        pre {
            background: #000;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-size: 13px;
            border: 1px solid #333;
        }

        .answer-field {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }

        .correct-indicator {
            color: var(--success);
            font-weight: bold;
            margin-left: 8px;
        }
    </style>
</head>

<body>
    <div class="animated-bg" id="animatedBg"></div>
    <div class="container" style="max-width: 1200px;">

        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="margin:0;">Админ Панел</h1>
            <a href="logout.php" class="action-btn delete">Изход</a>
        </header>

        <div class="admin-nav">
            <a href="admin.php" class="nav-btn <?= !$viewUsers ? 'active' : '' ?>">Въпроси</a>
            <a href="admin.php?view_users=1" class="nav-btn <?= $viewUsers ? 'active' : '' ?>">Потребители</a>
            <a href="admin.php?export=csv" class="nav-btn">Експорт (CSV)</a>
            <a href="quiz.php" class="nav-btn" style="margin-left:auto;">Към тестовете</a>
        </div>

        <?php if ($viewUsers): ?>
            <div class="card" style="background: var(--card-darker); padding: 25px; border-radius: 12px;">
                <h3 style="margin-bottom: 20px;">Управление на потребители</h3>

                <table class="results-table" style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
                    <thead>
                        <tr style="background: var(--primary); color: #000;">
                            <th style="padding: 12px; text-align: center;">Потребител</th>
                            <th style="padding: 12px; text-align: left;">Имейл</th>
                            <th style="padding: 12px; text-align: center;">Роля</th>
                            <th style="padding: 12px; text-align: center;">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Избираме и is_admin
                        $uStmt = $db->query("SELECT id, username, email, is_admin FROM users ORDER BY username ASC");
                        while ($u = $uStmt->fetch()): ?>
                            <tr style="border-bottom: 1px solid #333;">
                                <td style="padding: 12px; text-align: center; font-weight: bold;">
                                    <?= htmlspecialchars($u['username']) ?>
                                </td>
                                <td style="padding: 12px;"><?= htmlspecialchars($u['email']) ?></td>

                                <td style="padding: 12px; text-align: center;">
                                    <?php if ($u['is_admin']): ?>
                                        <span style="background: var(--primary); color: #000; padding: 2px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">Админ</span>
                                    <?php else: ?>
                                        <span style="color: #888; font-size: 0.8rem;">Потребител</span>
                                    <?php endif; ?>
                                </td>

                                <td style="padding: 12px; text-align: center;">
                                    <a href="admin.php?view_users=1&user_id=<?= $u['id'] ?>" class="action-btn view">Резултати</a>

                                    <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                        <a href="admin.php?toggle_admin=<?= $u['id'] ?>"
                                            class="action-btn"
                                            style="background: <?= $u['is_admin'] ? '#e74c3c' : '#27ae60' ?>; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 0.8rem;"
                                            onclick="return confirm('Сигурни ли сте, че искате да промените правата на този потребител?')">
                                            <?= $u['is_admin'] ? 'Премахни Админ' : 'Направи Админ' ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <?php if (isset($_GET['user_id'])):
                    $selectedId = (int)$_GET['user_id'];

                    $userMeta = $db->prepare("SELECT username FROM users WHERE id = ?");
                    $userMeta->execute([$selectedId]);
                    $currentUser = $userMeta->fetch();

                    $stmt = $db->prepare("SELECT score, total, duration, created_at as quiz_date FROM quiz_results WHERE user_id = ? ORDER BY created_at DESC");
                    $stmt->execute([$selectedId]);
                    $previousScores = $stmt->fetchAll();
                ?>
                    <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #333;">
                        <h5 style="font-size: 1.2rem; margin-bottom: 20px; color: var(--text);">
                            Потребител: <?= htmlspecialchars($currentUser['username'] ?? 'Неизвестен') ?>
                        </h5>

                        <table class="results-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="background: var(--primary); color: #000;">
                                    <th style="padding: 10px; text-align: center;">Резултат</th>
                                    <th style="padding: 10px; text-align: center;">Време</th>
                                    <th style="padding: 10px; text-align: center;">Дата и час</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($previousScores)): ?>
                                    <tr>
                                        <td colspan="3" style="padding: 20px; text-align: center; color: #666;">Няма налични резултати.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($previousScores as $row): ?>
                                        <tr style="border-bottom: 1px solid #333;">
                                            <td style="padding: 10px; text-align: center; font-weight: bold; color: var(--primary);">
                                                <?= $row['score'] ?> / <?= $row['total'] ?>
                                            </td>
                                            <td style="padding: 10px; text-align: center;">
                                                <?php
                                                $m = floor($row['duration'] / 60);
                                                $s = $row['duration'] % 60;
                                                echo ($m > 0 ? $m . "мин. " : "") . $s . "сек.";
                                                ?>
                                            </td>
                                            <td style="padding: 10px; text-align: center;">
                                                <?= date('d.m.Y H:i', strtotime($row['quiz_date'])) ?> ч.
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

    </div>
<?php else: ?>

    <div class="admin-grid">
        <aside>
            <form method="post" style="margin-bottom: 20px;">
                <input type="text" name="category_name" placeholder="Нова категория" required>
                <button type="submit" name="add_category" style="width: 100%; margin-top: 5px;">Добави</button>
            </form>
            <div class="category-list">
                <?php foreach ($categories as $cat): ?>
                    <a href="admin.php?category=<?= $cat['id'] ?>" class="category-item <?= $selectedCategory == $cat['id'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <main class="card" style="background: var(--card-darker); padding: 25px;">
            <?php if ($selectedCategory): ?>
                <h3><?= $editQ ? 'Редактиране' : 'Нов въпрос' ?></h3>
                <form method="post" id="qForm" style="margin-bottom: 40px;">
                    <input type="hidden" name="category_id" value="<?= $selectedCategory ?>">
                    <?php if ($editQ): ?><input type="hidden" name="question_id" value="<?= $editQ['id'] ?>"><?php endif; ?>

                    <label>Текст на въпроса: <br><i style="font-size: small; color: var(--text-light);">*** използвайте ``` за блок или ` за кратък код</i></label>
                    <textarea name="question_text" required style="width:100%; height:80px; margin: 10px 0;"><?= $editQ ? htmlspecialchars($editQ['question_text']) : '' ?></textarea>

                    <div id="answersContainer">
                        <?php
                        $ans = $editQ ? getAnswersArray($editQ) : ['', '', ''];
                        foreach ($ans as $i => $v): ?>
                            <div class="answer-field">
                                <input type="radio" name="correct_answer" value="<?= $i ?>" <?= ($editQ && $editQ['correct_answer'] == $i) ? 'checked' : ($i == 0 ? 'checked' : '') ?>>
                                <input type="text" name="answers[]" value="<?= htmlspecialchars($v) ?>" required style="margin:0; flex:1;">
                                <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; color:var(--error); cursor:pointer;">Изтрий</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" onclick="addAnswerRow()" class="nav-btn" style="display:block; width:100%; margin: 15px 0;">+ Добави отговор</button>
                    <button type="submit" name="save_question" class="action-btn view" style="width:100%; padding: 12px;">Запази промените</button>
                </form>

                <hr style="border:0; border-top:1px solid #333; margin: 30px 0;">

                <?php foreach ($questions as $q):
                    $qAns = getAnswersArray($q);
                ?>
                    <div style="background: rgba(255,255,255,0.02); padding: 15px; border-radius: 6px; margin-bottom: 20px; border-left: 3px solid #333;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div style="flex:1;"><?= format_question_content(htmlspecialchars($q['question_text'])) ?></div>
                            <div style="margin-left: 15px;">
                                <a href="admin.php?category=<?= $selectedCategory ?>&edit=<?= $q['id'] ?>" class="action-btn view" style="font-size:12px;">Редактирай</a>
                                <a href="admin.php?delete_question=<?= $q['id'] ?>&cat_id=<?= $selectedCategory ?>" class="action-btn delete" style="font-size:12px;" onclick="return confirm('Изтриване?')">Изтрий</a>
                            </div>
                        </div>
                        <div style="margin-top:10px; font-size:14px; padding-left: 20px;">
                            <?php foreach ($qAns as $idx => $txt): ?>
                                <div style="margin-bottom:4px; color: <?= $q['correct_answer'] == $idx ? 'var(--success)' : '#999' ?>;">
                                    - <?= htmlspecialchars($txt) ?> <?php if ($q['correct_answer'] == $idx) echo '<span class="correct-indicator">✓</span>'; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; color:#555; padding: 50px;">Изберете категория за управление на въпросите.</p>
            <?php endif; ?>
        </main>
    </div>
<?php endif; ?>
</div>

<script>
    function addAnswerRow() {
        const container = document.getElementById('answersContainer');
        const index = container.children.length;
        const div = document.createElement('div');
        div.className = 'answer-field';
        div.innerHTML = `
        <input type="radio" name="correct_answer" value="${index}">
        <input type="text" name="answers[]" required style="margin:0; flex:1;">
        <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; color:var(--error); cursor:pointer;">Изтрий</button>
    `;
        container.appendChild(div);
    }

    const bg = document.getElementById('animatedBg');
    for (let i = 0; i < 260; i++) {
        const span = document.createElement('span');
        bg.appendChild(span);
    }
</script>
</body>

</html>