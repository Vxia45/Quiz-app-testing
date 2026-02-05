<?php
require __DIR__ . '/vendor/autoload.php';

use QuizApp\Database;

// Google Gemini API Configuration (FREE!)
define('GEMINI_API_KEY', 'AIzaSyAu7VquF78rpFmrMvAwUEFaE5CxYcagtpo'); // Get from: https://aistudio.google.com/app/apikey

$pdo = Database::getInstance();
$categories = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$selectedCategory = null;
$difficulty = 'средна';
$questionCount = 10;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedCategory = $_POST['category'];
    $difficulty = $_POST['difficulty'];
    $questionCount = (int)$_POST['question_count'];

    // Get category name
    $catName = '';
    foreach ($categories as $c) {
        if ($c['id'] == $selectedCategory) {
            $catName = $c['name'];
            break;
        }
    }

    // Generate questions using Gemini
    $prompt = "Генерирай точно {$questionCount} въпроса за викторина на тема '{$catName}' на български език с трудност '{$difficulty}'. 

ВАЖНО: Отговори САМО с валиден JSON масив. Не добавяй никакъв друг текст, обяснения или markdown форматиране.

Формат:
[
  {
    \"question\": \"Въпрос текст?\",
    \"answers\": [\"Отговор 1\", \"Отговор 2\", \"Отговор 3\"],
    \"correct\": 0
  }
]

Правила:
- Точно {$questionCount} въпроса
- Всеки въпрос с точно 3 отговора
- correct е индекс на правилния отговор (0, 1 или 2)
- Само валиден JSON, без други текстове
- Започни с '[' и завърши с ']'";

    $response = callGemini($prompt);
    
    if ($response['success']) {
        $questions = $response['data'];
        $addedCount = 0;
        
        $insertStmt = $pdo->prepare("INSERT INTO questions
            (category_id, question_text, answer_0, answer_1, answer_2, correct_answer)
            VALUES (?, ?, ?, ?, ?, ?)");
        
        $checkStmt = $pdo->prepare("SELECT id FROM questions WHERE question_text = ? AND category_id = ? LIMIT 1");

        foreach ($questions as $q) {
            // Validate question structure
            if (!isset($q['question']) || !isset($q['answers']) || !isset($q['correct'])) {
                continue;
            }
            
            if (count($q['answers']) !== 3) {
                continue;
            }

            // Check for duplicate
            $checkStmt->execute([$q['question'], $selectedCategory]);
            if ($checkStmt->rowCount() > 0) continue;

            $insertStmt->execute([
                $selectedCategory,
                $q['question'],
                $q['answers'][0],
                $q['answers'][1],
                $q['answers'][2],
                (int)$q['correct']
            ]);
            $addedCount++;
        }

        $message = "✅ Успешно добавени {$addedCount} въпроса за категория: {$catName}";
    } else {
        $message = "❌ Грешка: " . $response['error'];
    }
}

function callGemini($prompt) {
    $apiKey = GEMINI_API_KEY;
    
    // Check if API key is set
    if ($apiKey === 'your-gemini-api-key-here' || empty($apiKey)) {
        return ['success' => false, 'error' => 'Моля добавете вашия Gemini API ключ в началото на файла!'];
    }
    
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 4096
        ]
    ];
    
    // Use file_get_contents instead of cURL (works better on some servers)
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode($data),
            'timeout' => 60,
            'ignore_errors' => true
        ]
    ];
    
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    // Check for connection errors
    if ($response === false) {
        $error = error_get_last();
        return ['success' => false, 'error' => 'Грешка при свързване с API: ' . ($error['message'] ?? 'Непозната грешка')];
    }
    
    // Parse response
    $result = json_decode($response, true);
    
    // Check for API errors
    if (isset($result['error'])) {
        return ['success' => false, 'error' => 'API грешка: ' . $result['error']['message']];
    }
    
    if (!isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        return ['success' => false, 'error' => 'Невалиден отговор от API: ' . print_r($result, true)];
    }
    
    $content = $result['candidates'][0]['content']['parts'][0]['text'];
    
    // Clean up markdown and extra text
    $content = preg_replace('/```json\s*|\s*```/', '', $content);
    $content = trim($content);
    
    // Extract JSON array if there's extra text
    if (preg_match('/\[.*\]/s', $content, $matches)) {
        $content = $matches[0];
    }
    
    $questions = json_decode($content, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'success' => false, 
            'error' => 'Грешка при парсиране на JSON: ' . json_last_error_msg() . "\n\nОтговор: " . substr($content, 0, 500)
        ];
    }
    
    if (!is_array($questions)) {
        return ['success' => false, 'error' => 'Отговорът не е масив'];
    }
    
    return ['success' => true, 'data' => $questions];
}
?>

<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Генериране на въпроси с Gemini AI</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo-32.png">
</head>
<body>
    <div class="animated-bg" id="animatedBg"></div>
    
    <div class="container">
        <h2>🤖 Генериране на въпроси с Google Gemini AI</h2>
        
        <?php if($message): ?>
            <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="admin-form">
            <div class="form-group">
                <label for="category">Категория:</label>
                <select name="category" id="category" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($selectedCategory==$cat['id'])?'selected':'' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="difficulty">Трудност:</label>
                <select name="difficulty" id="difficulty" required>
                    <option value="лесна" <?= ($difficulty=='лесна')?'selected':'' ?>>Лесна</option>
                    <option value="средна" <?= ($difficulty=='средна')?'selected':'' ?>>Средна</option>
                    <option value="трудна" <?= ($difficulty=='трудна')?'selected':'' ?>>Трудна</option>
                </select>
            </div>

            <div class="form-group">
                <label for="question_count">Брой въпроси:</label>
                <input type="number" name="question_count" id="question_count" 
                       min="1" max="20" value="<?= $questionCount ?>" required>
            </div>

            <button type="submit">🚀 Генерирай въпроси</button>
        </form>

        <div class="top-buttons" style="margin-top: 2rem;">
            <a href="admin.php" class="category-item" style="background:#7f8c8d;">⬅ Назад към админ панела</a>
        </div>

        <div style="background:#333; padding:1.5rem; border-radius:4px; margin-top:2rem;">
            <h3 style="color:#ff5100; margin-bottom:1rem;">ℹ️ Инструкции за настройка</h3>
            <ol style="color:#aaa; line-height:1.8;">
                <li><strong>Получете безплатен API ключ:</strong>
                    <ul style="margin-left: 1.5rem; margin-top: 0.5rem;">
                        <li>Отворете: <a href="https://aistudio.google.com/app/apikey" target="_blank" style="color:#ff5100;">aistudio.google.com/app/apikey</a></li>
                        <li>Влезте с Google акаунт</li>
                        <li>Натиснете "Create API Key"</li>
                        <li>Копирайте ключа</li>
                    </ul>
                </li>
                <li style="margin-top: 0.5rem;">Отворете файла <code style="background:#222; padding:0.2rem 0.5rem; border-radius:3px;">fetch_questions_gemini.php</code></li>
                <li>Намерете реда: <code style="background:#222; padding:0.2rem 0.5rem; border-radius:3px;">define('GEMINI_API_KEY', 'your-gemini-api-key-here');</code></li>
                <li>Заменете <code style="background:#222; padding:0.2rem 0.5rem; border-radius:3px;">'your-gemini-api-key-here'</code> с вашия API ключ</li>
                <li>Запазете файла и презаредете тази страница</li>
                <li>Изберете категория, трудност и брой въпроси</li>
                <li>Натиснете "Генерирай въпроси"</li>
            </ol>
            
            <div style="background:#27ae60; color:#fff; padding:1rem; border-radius:4px; margin-top:1rem;">
                <strong>✅ 100% БЕЗПЛАТНО!</strong>
                <ul style="margin-top:0.5rem; margin-left:1.5rem;">
                    <li>Не се изисква кредитна карта</li>
                    <li>15 заявки в минута безплатно</li>
                    <li>1500 заявки на ден безплатно</li>
                    <li>Достатъчно за хиляди въпроси</li>
                </ul>
            </div>
        </div>

        <div style="background:#444; padding:1rem; border-radius:4px; margin-top:1rem; border-left:4px solid #ff5100;">
            <strong style="color:#ff5100;">💡 Съвет:</strong>
            <p style="color:#aaa; margin-top:0.5rem; margin-bottom:0;">
                Ако все още получавате грешка след добавяне на API ключа, уверете се че сте копирали целия ключ без интервали в началото или края.
            </p>
        </div>
    </div>

    <script>
        const bg = document.getElementById('animatedBg');
        for (let i = 0; i < 260; i++) {
            const span = document.createElement('span');
            bg.appendChild(span);
        }
    </script>
</body>
</html>