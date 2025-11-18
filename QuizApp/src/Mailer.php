<?php
namespace QuizApp;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    private PHPMailer $mail;
    
    public function __construct() {
        $this->mail = new PHPMailer(true);
        $this->configure();
    }
    
    private function configure(): void {
        $this->mail->isSMTP();
        $this->mail->Host       = $_ENV['MAIL_HOST'];
        $this->mail->SMTPAuth   = true;
        $this->mail->Username   = $_ENV['MAIL_USERNAME'];
        $this->mail->Password   = $_ENV['MAIL_PASSWORD'];
        $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mail->Port       = $_ENV['MAIL_PORT'];
        $this->mail->CharSet    = 'UTF-8';
        $this->mail->setFrom($_ENV['MAIL_FROM'], $_ENV['MAIL_FROM_NAME']);
    }
    
    public function sendVerificationEmail(string $email, string $token): bool {
        try {
            $verifyLink = rtrim($_ENV['APP_URL'], '/') . "/verify.php?token=" . urlencode($token);
            
            $this->mail->addAddress($email);
            $this->mail->isHTML(true);
            $this->mail->Subject = 'Потвърждение на регистрация';
            $this->mail->Body = $this->getVerificationTemplate($verifyLink);
            
            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email error: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    public function sendPasswordResetEmail(string $email, string $token, string $courseNumber): bool {
        try {
            $resetLink = rtrim($_ENV['APP_URL'], '/') . "/reset_password.php?token=" . urlencode($token);
            
            $this->mail->addAddress($email);
            $this->mail->isHTML(true);
            $this->mail->Subject = '🔐 Възстановяване на паролата в Quiz App';
            $this->mail->Body = $this->getPasswordResetTemplate($resetLink, $courseNumber);
            
            return $this->mail->send();
        } catch (Exception $e) {
            error_log("Email error: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    private function getVerificationTemplate(string $link): string {
        return <<<HTML
        <table align="center" width="600" cellpadding="0" cellspacing="0" style="background-color:#fff9c4; border:1px solid #ccc; border-radius:10px; font-family:Arial,sans-serif; color:#333333;">
        <tr>
            <td align="center" style="padding:20px; font-size:16px; line-height:1.5;">
            Здравейте!<br><br>
            Моля, потвърдете регистрацията си, като кликнете на следния линк:<br>
            <a href="$link" style="color:#4caf50; word-break:break-all;">$link</a><br><br>
            Благодарим!<br><br>
            <img src="https://raw.githubusercontent.com/PetarK20/logo/main/logo_crp.png" alt="Лого" style="max-width:150px; height:auto; display:block; margin:0 auto 15px auto;">
            <div style="font-size:12px; color:#777777;">&copy; 2025 QA(PAP). Всички права запазени.</div>
            </td>
        </tr>
        </table>
        HTML;
    }
    
    private function getPasswordResetTemplate(string $link, string $courseNumber): string {
        return <<<HTML
        <table align="center" width="600" cellpadding="0" cellspacing="0" 
               style="background-color:#fff9c4; border:1px solid #ccc; border-radius:10px; font-family:Arial,sans-serif; color:#333333;">
          <tr>
            <td align="center" style="padding:20px; font-size:16px; line-height:1.5;">
              Здравейте, <b>$courseNumber</b>!<br><br>
              Получихме заявка за възстановяване на паролата ви.<br>
              Кликнете на линка по-долу, за да създадете нова парола:<br><br>
              <a href="$link" 
                 style="background-color:#4caf50;color:white;padding:10px 20px;border-radius:6px;text-decoration:none;display:inline-block;">
                 Смени паролата
              </a><br><br>
              <small>Линкът е валиден 1 час. Ако не сте заявили това, просто игнорирайте имейла.</small><br><br>
              <img src="https://raw.githubusercontent.com/PetarK20/logo/main/logo_crp.png" alt="Лого" 
                   style="max-width:150px; height:auto; display:block; margin:20px auto 15px auto;">
              <div style="font-size:12px; color:#777;">&copy; 2025 Quiz App. Всички права запазени.</div>
            </td>
          </tr>
        </table>
        HTML;
    }
}