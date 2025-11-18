<?php
namespace QuizApp;

use PDO;

class Quiz {
    private PDO $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getCategories(): array {
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name ASC");
        return $stmt->fetchAll();
    }
    
    public function getCategoryById(int $categoryId): ?array {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$categoryId]);
        return $stmt->fetch() ?: null;
    }
    
    public function getQuestions(int $categoryId, int $limit = 10): array {
        $stmt = $this->db->prepare("SELECT * FROM questions WHERE category_id = ? ORDER BY RAND() LIMIT ?");
        $stmt->execute([$categoryId, $limit]);
        $questions = $stmt->fetchAll();
        
        shuffle($questions);
        
        foreach ($questions as &$q) {
            $answerKeys = [0, 1, 2];
            shuffle($answerKeys);
            
            $randomizedAnswers = [];
            foreach ($answerKeys as $newIndex => $originalIndex) {
                $randomizedAnswers[$newIndex] = [
                    'text' => $q["answer_$originalIndex"],
                    'is_correct' => ($originalIndex == $q['correct_answer'])
                ];
            }
            $q['answers'] = $randomizedAnswers;
        }
        unset($q);
        
        return $questions;
    }
    
    public function submitAnswers(int $userId, int $categoryId, array $questions, array $answers, int $startTime): array {
        $score = 0;
        $reviewData = [];
        
        foreach ($questions as $i => $q) {
            $userAnswer = isset($answers[$i]) ? (int)$answers[$i] : null;
            $isCorrect = false;
            $userText = "Няма отговор";
            $correctText = "";
            
            foreach ($q['answers'] as $idx => $a) {
                if ($a['is_correct']) {
                    $correctText = $a['text'];
                }
                if ($userAnswer === $idx) {
                    $userText = $a['text'];
                    if ($a['is_correct']) {
                        $isCorrect = true;
                    }
                }
            }
            
            if ($isCorrect) $score++;
            
            $reviewData[] = [
                'question' => $q['question_text'],
                'user_answer' => $userText,
                'correct_answer' => $correctText,
                'is_correct' => $isCorrect
            ];
        }
        
        $duration = time() - $startTime;
        
        $stmt = $this->db->prepare("
            INSERT INTO scores (user_id, category_id, score, total, quiz_date, duration)
            VALUES (?, ?, ?, ?, NOW(), ?)
        ");
        $stmt->execute([$userId, $categoryId, $score, count($questions), $duration]);
        
        return [
            'score' => $score,
            'total' => count($questions),
            'duration' => $duration,
            'review' => $reviewData
        ];
    }
    
    public function getUserScores(int $userId, int $categoryId): array {
        $stmt = $this->db->prepare("SELECT * FROM scores WHERE user_id = ? AND category_id = ? ORDER BY quiz_date DESC");
        $stmt->execute([$userId, $categoryId]);
        return $stmt->fetchAll();
    }
    
    public function addCategory(string $name): bool {
        if (trim($name) === '') {
            return false;
        }
        
        $stmt = $this->db->prepare("INSERT INTO categories (name) VALUES (?)");
        return $stmt->execute([$name]);
    }
    
    public function deleteCategory(int $categoryId): bool {
        $this->db->prepare("DELETE FROM questions WHERE category_id = ?")->execute([$categoryId]);
        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
        return $stmt->execute([$categoryId]);
    }
    
    public function addQuestion(int $categoryId, string $questionText, array $answers, int $correctAnswer): bool {
        $stmt = $this->db->prepare("
            INSERT INTO questions (category_id, question_text, answer_0, answer_1, answer_2, correct_answer)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $categoryId,
            $questionText,
            $answers[0],
            $answers[1],
            $answers[2],
            $correctAnswer
        ]);
    }
    
    public function deleteQuestion(int $questionId): bool {
        $stmt = $this->db->prepare("DELETE FROM questions WHERE id = ?");
        return $stmt->execute([$questionId]);
    }
    
    public function getQuestionsByCategory(int $categoryId): array {
        $stmt = $this->db->prepare("SELECT * FROM questions WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll();
    }
}