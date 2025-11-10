<?php
require 'db.php';
// --- Скрипт за извличане на въпроси от Open Trivia DB и добавянето им в локалната база данни ---

// ---НЕ ИЗПОЛЗВАЙ ---
// --- Open Trivia DB mapping (твоите категории => API numeric ID) ---
//                  ---TEСТОВО ---
//                  ---TEСТОВО ---
//                  ---TEСТОВО ---
//                  ---TEСТОВО ---
//                  ---TEСТОВО ---
//                  ---TEСТОВО ---




$categoryMapping = [
    'PHP' => 18,        // Example: 18 = Computers
    'Python' => 18,
    'C++' => 18,
    'Java' => 18,
    'JavaScript' => 18,
    'C' => 18,
    'Go' => 18,
    'Swift' => 18,
    'Rust' => 18,
];

// --- Вземаме категориите от базата ---
$categories = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$selectedCategory = null;
$selectedDifficulty = null;
$selectedType = null;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedCategory = $_POST['category'];
    $selectedDifficulty = $_POST['difficulty'];
    $selectedType = $_POST['type'];

    $validDifficulties = ['easy','medium','hard'];
    $validTypes = ['multiple','boolean'];

    if (!in_array($selectedDifficulty, $validDifficulties)) die("Невалидна трудност!");
    if (!in_array($selectedType, $validTypes)) die("Невалиден тип на въпрос!");

    // --- API category ID от mapping ---
    $catName = '';
    foreach ($categories as $c) {
        if ($c['id'] == $selectedCategory) $catName = $c['name'];
    }
    if (!isset($categoryMapping[$catName])) die("Няма mapping за избраната категория!");

    $apiCategoryId = $categoryMapping[$catName];

    $apiUrl = "https://opentdb.com/api.php?" . http_build_query([
        'amount' => 10,
        'category' => $apiCategoryId,
        'difficulty' => $selectedDifficulty,
        'type' => $selectedType
    ]);

    // --- cURL заявка ---
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, "MyQuizApp/1.0");
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode != 200 || !$response) {
        $message = "❌ Грешка при извличане на въпроси (HTTP $httpCode)";
    } else {
        $data = json_decode($response, true);
        if (!isset($data['results']) || empty($data['results'])) {
            $message = "❌ Няма въпроси за избраните параметри";
        } else {
            $addedCount = 0;
            $insertStmt = $pdo->prepare("INSERT INTO questions
                (category_id, question_text, answer_0, answer_1, answer_2, correct_answer)
                VALUES (?, ?, ?, ?, ?, ?)");
            $checkStmt = $pdo->prepare("SELECT id FROM questions WHERE question_text = ? AND category_id = ? LIMIT 1");

            foreach ($data['results'] as $item) {
                $questionText = html_entity_decode($item['question'], ENT_QUOTES | ENT_HTML5);
                $correct = html_entity_decode($item['correct_answer'], ENT_QUOTES | ENT_HTML5);
                $incorrects = array_map(function($ans){
                    return html_entity_decode($ans, ENT_QUOTES | ENT_HTML5);
                }, $item['incorrect_answers']);

                // Вземаме точно 3 отговора
                if ($selectedType == 'multiple') {
                    shuffle($incorrects);
                    $chosenIncorrects = array_slice($incorrects, 0, 2);
                    $answers = array_merge([$correct], $chosenIncorrects);
                    shuffle($answers);
                } else { // boolean
                    $answers = [$correct, $incorrects[0], ''];
                    shuffle($answers);
                }

                $correctIndex = array_search($correct, $answers, true);
                if ($correctIndex === false) $correctIndex = 0;

                // Проверка за дубликат
                $checkStmt->execute([$questionText, $selectedCategory]);
                if ($checkStmt->rowCount() > 0) continue;

                $insertStmt->execute([
                    $selectedCategory,
                    $questionText,
                    $answers[0],
                    $answers[1],
                    $answers[2],
                    $correctIndex
                ]);
                $addedCount++;
            }

            $message = "✅ Добавени $addedCount въпроса за категория: $catName";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
<meta charset="UTF-8">
<title>Добавяне на въпроси по категория</title>
</head>
<body>
<h2>Добавяне на въпроси от Open Trivia DB</h2>

<form method="post">
    Категория:
    <select name="category" required>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($selectedCategory==$cat['id'])?'selected':'' ?>>
                <?= htmlspecialchars($cat['name']) ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    Трудност:
    <select name="difficulty" required>
        <?php foreach (['easy','medium','hard'] as $diff): ?>
            <option value="<?= $diff ?>" <?= ($selectedDifficulty==$diff)?'selected':'' ?>>
                <?= ucfirst($diff) ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    Тип на въпрос:
    <select name="type" required>
        <?php foreach (['multiple','boolean'] as $type): ?>
            <option value="<?= $type ?>" <?= ($selectedType==$type)?'selected':'' ?>>
                <?= ucfirst($type) ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    <button type="submit">Добави въпросите</button>
</form>

<?php if($message): ?>
    <p><?= $message ?></p>
<?php endif; ?>
</body>
</html>
