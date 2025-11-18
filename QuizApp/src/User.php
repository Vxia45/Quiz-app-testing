<?php
namespace QuizApp;

use PDO;

class User {
    private PDO $db;
    private ?int $id = null;
    private ?string $email = null;
    private ?string $courseNumber = null;
    private bool $isAdmin = false;
    private bool $isVerified = false;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function register(string $email, string $courseNumber): array {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Невалиден имейл адрес!'];
        }
        
        if (!preg_match('/^\d{1,5}$/', $courseNumber)) {
            return ['success' => false, 'message' => 'Курс номерът трябва да е число с максимум 5 цифри!'];
        }
        
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? OR course_number = ? LIMIT 1");
        $stmt->execute([$email, $courseNumber]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Имейл или курс номер вече съществува!'];
        }
        
        $verificationToken = bin2hex(random_bytes(16));
        $stmt = $this->db->prepare("INSERT INTO users (email, course_number, verification_token) VALUES (?, ?, ?)");
        $stmt->execute([$email, $courseNumber, $verificationToken]);
        
        return ['success' => true, 'token' => $verificationToken, 'email' => $email, 'course_number' => $courseNumber];
    }
    
    public function login(string $courseNumber, string $password): bool {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE course_number = ?");
        $stmt->execute([$courseNumber]);
        $user = $stmt->fetch();
        
        if ($user && $user['is_verified'] && password_verify($password, $user['password_hash'])) {
            $this->loadUserData($user);
            $_SESSION['user_id'] = $this->id;
            return true;
        }
        
        return false;
    }
    
    public function loadById(int $userId): bool {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            $this->loadUserData($user);
            return true;
        }
        
        return false;
    }
    
    private function loadUserData(array $userData): void {
        $this->id = (int)$userData['id'];
        $this->email = $userData['email'];
        $this->courseNumber = $userData['course_number'];
        $this->isAdmin = (bool)$userData['is_admin'];
        $this->isVerified = (bool)$userData['is_verified'];
    }
    
    public function verify(string $token, string $password): array {
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Паролата трябва да е поне 6 символа!'];
        }
        
        if ($this->isCommonPassword($password)) {
            return ['success' => false, 'message' => 'Често срещана парола! Изберете по-сигурна.'];
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE verification_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Невалиден токен!'];
        }
        
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ?, is_verified = 1, verification_token = NULL WHERE id = ?");
        $stmt->execute([$hash, $user['id']]);
        
        return ['success' => true];
    }
    
    public function requestPasswordReset(string $email): array {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Невалиден имейл адрес!'];
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Няма потребител с този имейл.'];
        }
        
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 7200);
        
        $update = $this->db->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
        $update->execute([$token, $expires, $email]);
        
        return ['success' => true, 'token' => $token, 'user' => $user];
    }
    
    public function resetPassword(string $token, string $password): array {
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Паролата трябва да е поне 6 символа.'];
        }
        
        if ($this->isCommonPassword($password)) {
            return ['success' => false, 'message' => 'Често срещана парола! Изберете по-сигурна.'];
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Невалиден или изтекъл линк.'];
        }
        
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = $this->db->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $update->execute([$newHash, $user['id']]);
        
        return ['success' => true];
    }
    
    public function delete(): bool {
        if ($this->id === null) {
            return false;
        }
        
        $stmt = $this->db->prepare("DELETE FROM scores WHERE user_id = ?");
        $stmt->execute([$this->id]);
        
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$this->id]);
        
        return true;
    }
    
    private function isCommonPassword(string $password): bool {
        $commonFile = __DIR__ . '/passes.txt';
        if (file_exists($commonFile)) {
            $commonPasswords = file($commonFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            return in_array($password, $commonPasswords);
        }
        return false;
    }
    
    public function getId(): ?int {
        return $this->id;
    }
    
    public function getEmail(): ?string {
        return $this->email;
    }
    
    public function getCourseNumber(): ?string {
        return $this->courseNumber;
    }
    
    public function isAdmin(): bool {
        return $this->isAdmin;
    }
    
    public function isVerified(): bool {
        return $this->isVerified;
    }
}