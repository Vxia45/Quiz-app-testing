<?php

namespace QuizApp;

use PDO;
use PDOException;

class Quiz
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->ensureTablesExist();
    }

    private function ensureTablesExist()
    {
        try {
            // Check if quiz_results table exists, if not create it
            $stmt = $this->db->query("SHOW TABLES LIKE 'quiz_results'");
            if ($stmt->rowCount() === 0) {
                $this->db->exec("
                    CREATE TABLE `quiz_results` (
                      `id` int(11) NOT NULL AUTO_INCREMENT,
                      `user_id` int(11) NOT NULL,
                      `category_id` int(11) NOT NULL,
                      `score` int(11) NOT NULL,
                      `total` int(11) NOT NULL,
                      `duration` int(11) DEFAULT NULL,
                      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                      PRIMARY KEY (`id`),
                      KEY `user_id` (`user_id`),
                      KEY `category_id` (`category_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }
        } catch (PDOException $e) {
            // Table creation failed, but continue
            error_log("Quiz table creation error: " . $e->getMessage());
        }
    }

    public function getCategories()
    {
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function hasAnswersColumn()
    {
        static $hasColumn = null;
        if ($hasColumn === null) {
            $stmt = $this->db->query("SHOW COLUMNS FROM questions LIKE 'answers'");
            $hasColumn = $stmt->rowCount() > 0;
        }
        return $hasColumn;
    }

    public function getQuestions($categoryId)
    {
        $stmt = $this->db->prepare("SELECT * FROM questions WHERE category_id = ? ORDER BY RAND() LIMIT 15");
        $stmt->execute([$categoryId]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($questions as &$q) {
            // Handle both old and new database structures
            if ($this->hasAnswersColumn() && isset($q['answers']) && !empty($q['answers'])) {
                $answers = json_decode($q['answers'], true);
            } else {
                $answers = [
                    $q['answer_0'] ?? '',
                    $q['answer_1'] ?? '',
                    $q['answer_2'] ?? ''
                ];
            }

            $shuffled = [];
            foreach ($answers as $i => $text) {
                $shuffled[] = ['text' => $text, 'original_index' => $i];
            }
            shuffle($shuffled);
            $q['answers'] = $shuffled;
        }

        return $questions;
    }

    public function getQuestionsByCategory($categoryId)
    {
        $stmt = $this->db->prepare("SELECT * FROM questions WHERE category_id = ? ORDER BY id");
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getQuestionById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function submitAnswers($userId, $categoryId, $questions, $userAnswers, $startTime)
    {
        $score = 0;
        $review = [];

        foreach ($questions as $i => $q) {
            $userAnswerIndex = (int)$userAnswers[$i];
            $userAnswerOriginalIndex = $q['answers'][$userAnswerIndex]['original_index'];
            $correctAnswerIndex = (int)$q['correct_answer'];
            $isCorrect = ($userAnswerOriginalIndex === $correctAnswerIndex);

            if ($isCorrect) $score++;

            // Get the actual answer text
            $userAnswerText = $q['answers'][$userAnswerIndex]['text'];
            $correctAnswerText = '';
            foreach ($q['answers'] as $a) {
                if ($a['original_index'] === $correctAnswerIndex) {
                    $correctAnswerText = $a['text'];
                    break;
                }
            }

            $review[] = [
                'question' => $q['question_text'],
                'user_answer' => $userAnswerText,
                'correct_answer' => $correctAnswerText,
                'is_correct' => $isCorrect
            ];
        }

        $duration = time() - $startTime;

        try {
            $stmt = $this->db->prepare("
                INSERT INTO quiz_results (user_id, category_id, score, total, duration)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $categoryId, $score, count($questions), $duration]);
        } catch (PDOException $e) {
            error_log("Failed to save quiz results: " . $e->getMessage());
        }

        return [
            'score' => $score,
            'total' => count($questions),
            'review' => $review
        ];
    }

    public function getUserScores($userId, $categoryId)
    {
        try {
            $stmt = $this->db->prepare("
                SELECT score, total, duration, DATE_FORMAT(created_at, '%d.%m.%Y %H:%i') as quiz_date
                FROM quiz_results
                WHERE user_id = ? AND category_id = ?
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $stmt->execute([$userId, $categoryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Failed to get user scores: " . $e->getMessage());
            return [];
        }
    }

    public function addCategory($name)
    {
        $stmt = $this->db->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
    }

    public function deleteCategory($id)
    {
        $this->db->prepare("DELETE FROM questions WHERE category_id = ?")->execute([$id]);
        $this->db->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    }

    public function addQuestion($categoryId, $questionText, $answers, $correctAnswer)
    {
        // Подготвяме индивидуалните отговори, за да няма празни променливи
        $a0 = $answers[0] ?? '';
        $a1 = $answers[1] ?? '';
        $a2 = $answers[2] ?? '';

        $stmt = $this->db->prepare("
        INSERT INTO questions (category_id, question_text, answers, answer_0, answer_1, answer_2, correct_answer)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

        $stmt->execute([
            $categoryId,
            $questionText,
            json_encode($answers, JSON_UNESCAPED_UNICODE), // JSON версия
            $a0, // Текст за answer_0
            $a1, // Текст за answer_1
            $a2, // Текст за answer_2
            $correctAnswer
        ]);
    }

    public function updateQuestion($id, $questionText, $answers, $correctAnswer)
    {
        // Подготвяме индивидуалните текстове за отговорите, за да няма празни полета
        $a0 = $answers[0] ?? '';
        $a1 = $answers[1] ?? '';
        $a2 = $answers[2] ?? '';

        // Обновяваме всички колони едновременно
        $stmt = $this->db->prepare("
        UPDATE questions 
        SET question_text = ?, 
            answers = ?, 
            answer_0 = ?, 
            answer_1 = ?, 
            answer_2 = ?, 
            correct_answer = ? 
        WHERE id = ?
    ");

        $stmt->execute([
            $questionText,
            json_encode($answers, JSON_UNESCAPED_UNICODE), // JSON версия с поддръжка на кирилица
            $a0,
            $a1,
            $a2,
            $correctAnswer,
            $id
        ]);
    }

    public function deleteQuestion($id)
    {
        $stmt = $this->db->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function getLeaderboard($categoryId = null)
    {
        $sql = "SELECT u.username, 
                   SUM(qr.score) as total_points, 
                   (SUM(qr.score) / SUM(qr.total) * 100) as average_success,
                   COUNT(qr.id) as quizzes_played
            FROM users u
            JOIN quiz_results qr ON u.id = qr.user_id";

        if ($categoryId) {
            $sql .= " WHERE qr.category_id = :catId";
        }

        $sql .= " GROUP BY u.id ORDER BY average_success DESC LIMIT 10";

        $stmt = $this->db->prepare($sql);
        if ($categoryId) {
            $stmt->bindValue(':catId', $categoryId, \PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getGlobalStats()
    {
        $stmt = $this->db->query("SELECT AVG((score / total) * 100) as global_avg FROM quiz_results");
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }
    
}
