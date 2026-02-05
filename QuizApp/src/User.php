<?php

namespace QuizApp;

use PDO;

class User
{
    private PDO $db;
    private ?int $id = null;
    private ?string $email = null;
    private ?string $username = null; // Променено от courseNumber
    private bool $isAdmin = false;
    private bool $isVerified = false;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Регистрация с потребителско име
     */
    public function register(string $email, string $username): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Невалиден имейл адрес!'];
        }

        // Валидация: букви, цифри и долна черта (3-20 символа)
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            return ['success' => false, 'message' => 'Потребителското име трябва да съдържа само букви, цифри или "_" и да е между 3 и 20 символа!'];
        }

        // Проверка дали имейлът или потребителското име вече съществуват
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
        $stmt->execute([$email, $username]);

        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Имейл или потребителско име вече съществува!'];
        }

        $verificationToken = bin2hex(random_bytes(16));
        $verificationExpires = date('Y-m-d H:i:s', time() + 3600); // 1 час валидност

        $stmt = $this->db->prepare("INSERT INTO users (email, username, verification_token, verification_expires) VALUES (?, ?, ?, ?)");
        $stmt->execute([$email, $username, $verificationToken, $verificationExpires]);

        return [
            'success' => true, 
            'token' => $verificationToken, 
            'email' => $email, 
            'username' => $username
        ];
    }

    /**
     * Вход чрез потребителско име или имейл
     */
    public function login(string $loginIdentifier, string $password): bool
    {
        // Проверяваме и за двете полета за по-добро потребителско преживяване
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$loginIdentifier, $loginIdentifier]);
        $user = $stmt->fetch();

        if ($user && $user['is_verified'] && password_verify($password, $user['password_hash'])) {
            $this->loadUserData($user);
            $_SESSION['user_id'] = $this->id;
            return true;
        }

        return false;
    }

    public function loadById(int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user) {
            $this->loadUserData($user);
            return true;
        }

        return false;
    }

    private function loadUserData(array $userData): void
    {
        $this->id = (int)$userData['id'];
        $this->email = $userData['email'];
        $this->username = $userData['username'];
        $this->isAdmin = (bool)$userData['is_admin'];
        $this->isVerified = (bool)$userData['is_verified'];
    }

    public function verify(string $token, string $password): array
    {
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

        if (isset($user['verification_expires']) && strtotime($user['verification_expires']) < time()) {
            $deleteStmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $deleteStmt->execute([$user['id']]);
            return ['success' => false, 'message' => 'Токенът е изтекъл! Моля, регистрирайте се отново.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ?, is_verified = 1, verification_token = NULL, verification_expires = NULL WHERE id = ?");
        $stmt->execute([$hash, $user['id']]);

        return ['success' => true];
    }

    public function requestPasswordReset(string $email): array
    {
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
        $expires = date('Y-m-d H:i:s', time() + 3600);

        $update = $this->db->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
        $update->execute([$token, $expires, $email]);

        return ['success' => true, 'token' => $token, 'user' => $user];
    }

    public function resetPassword(string $token, string $password): array
    {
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

    public function delete(): bool
    {
        if ($this->id === null) {
            return false;
        }

        // Изтриваме резултатите на потребителя първо
        $stmt = $this->db->prepare("DELETE FROM quiz_results WHERE user_id = ?");
        $stmt->execute([$this->id]);

        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$this->id]);

        return true;
    }

    private function isCommonPassword(string $password): bool
    {
        $commonFile = __DIR__ . '/../passes.txt';
        if (file_exists($commonFile)) {
            $commonPasswords = file($commonFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            return in_array($password, $commonPasswords);
        }
        return false;
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): ?string { return $this->email; }
    public function getUsername(): ?string { return $this->username; }
    public function isAdmin(): bool { return $this->isAdmin; }
    public function isVerified(): bool { return $this->isVerified; }
}