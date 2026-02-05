<?php
/**
 * Create Default Admin User
 * Run this script once in your browser, then delete it for security
 * URL: http://localhost/QuizApp/create_admin.php
 */

require __DIR__ . '/vendor/autoload.php';

use QuizApp\Database;

// Configuration - CHANGE THESE VALUES
$adminEmail = 'admin@example.com';
$adminCourseNumber = '99999';
$adminPassword = 'admin123'; // Change this!

echo "<h1>Create Admin User</h1>";
echo "<pre>";

try {
    $pdo = Database::getInstance();
    
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR course_number = ?");
    $stmt->execute([$adminEmail, $adminCourseNumber]);
    
    if ($stmt->rowCount() > 0) {
        echo "❌ Admin user already exists with this email or course number!\n\n";
        echo "Existing user found. If you want to update:\n";
        echo "1. Delete the existing user from database\n";
        echo "2. Or change the email/course_number in this script\n";
        exit;
    }
    
    // Hash password
    $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    
    // Insert admin user
    $stmt = $pdo->prepare("
        INSERT INTO users (email, course_number, password_hash, is_verified, is_admin, verification_token)
        VALUES (?, ?, ?, 1, 1, NULL)
    ");
    
    $stmt->execute([$adminEmail, $adminCourseNumber, $passwordHash]);
    
    echo "✅ Admin user created successfully!\n\n";
    echo "=== LOGIN CREDENTIALS ===\n";
    echo "Email: $adminEmail\n";
    echo "Course Number: $adminCourseNumber\n";
    echo "Password: $adminPassword\n\n";
    echo "=== IMPORTANT ===\n";
    echo "1. Login at: http://localhost/QuizApp/login.php\n";
    echo "2. Change the password immediately after login\n";
    echo "3. DELETE this create_admin.php file for security!\n\n";
    echo "=== SECURITY WARNING ===\n";
    echo "⚠️ DO NOT leave this file on your server!\n";
    echo "⚠️ Anyone with access can create admin accounts!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\nTroubleshooting:\n";
    echo "1. Make sure database connection works\n";
    echo "2. Check if users table exists\n";
    echo "3. Verify .env file has correct database credentials\n";
}

echo "</pre>";
?>

<style>
    body {
        font-family: monospace;
        padding: 20px;
        background: #f5f5f5;
    }
    h1 {
        color: #333;
    }
    pre {
        background: white;
        padding: 20px;
        border-radius: 5px;
        border-left: 4px solid #3498db;
    }
</style>