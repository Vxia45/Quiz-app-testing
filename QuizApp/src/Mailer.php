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
        <table align="center" width="600" cellpadding="0" cellspacing="0" 
               style="background-color:#222; border:1px solid #ff5100; border-radius:10px; font-family:'Segoe UI',Arial,sans-serif; color:#ffffff;">
          <tr>
            <td align="center" style="padding:40px 20px; font-size:16px; line-height:1.8;">
              <h2 style="color:#ff5100; font-size:28px; margin:0 0 20px 0; text-transform:uppercase; letter-spacing:1px;">
                ✉️ Потвърждение на регистрация
              </h2>
              
              <p style="color:#aaa; margin:20px 0;">
                Здравейте!<br><br>
                Благодарим, че се регистрирахте в Quiz App.<br>
                За да активирате акаунта си, моля кликнете на бутона по-долу:
              </p>
              
              <a href="$link" 
                 style="display:inline-block; background-color:#ff5100; color:#000; padding:15px 40px; 
                        border-radius:4px; text-decoration:none; font-weight:700; font-size:18px; 
                        margin:30px 0; text-transform:uppercase; letter-spacing:1px; 
                        box-shadow: 0 4px 12px rgba(255, 81, 0, 0.3);">
                 Потвърди регистрацията
              </a>
              
              <p style="color:#666; font-size:13px; margin:20px 0;">
                Ако бутонът не работи, копирайте и поставете този линк във вашия браузър:<br>
                <a href="$link" style="color:#ff5100; word-break:break-all; text-decoration:none;">$link</a>
              </p>
              
              <hr style="border:none; border-top:1px solid #333; margin:30px 0;">
              
              <img src="https://raw.githubusercontent.com/PetarK20/logo/main/logo_crp.png" alt="Logo" 
                   style="max-width:150px; height:auto; display:block; margin:20px auto;">
              
              <div style="font-size:12px; color:#666; margin-top:20px;">
                &copy; 2025 Quiz App. Всички права запазени.
              </div>
              
              <div style="font-size:11px; color:#555; margin-top:15px;">
                Ако не сте заявили тази регистрация, моля игнорирайте този имейл.
              </div>
            </td>
          </tr>
        </table>
        HTML;
    }
    
    private function getPasswordResetTemplate(string $link, string $courseNumber): string {
        return <<<HTML
        <table align="center" width="600" cellpadding="0" cellspacing="0" 
               style="background-color:#222; border:1px solid #ff5100; border-radius:10px; font-family:'Segoe UI',Arial,sans-serif; color:#ffffff;">
          <tr>
            <td align="center" style="padding:40px 20px; font-size:16px; line-height:1.8;">
              <h2 style="color:#ff5100; font-size:28px; margin:0 0 20px 0; text-transform:uppercase; letter-spacing:1px;">
                🔐 Възстановяване на паролата
              </h2>
              
              <p style="color:#aaa; margin:20px 0;">
                Здравейте, <strong style="color:#ff5100;">$courseNumber</strong>!<br><br>
                Получихме заявка за възстановяване на паролата ви в Quiz App.<br>
                За да създадете нова парола, моля кликнете на бутона по-долу:
              </p>
              
              <a href="$link" 
                 style="display:inline-block; background-color:#ff5100; color:#000; padding:15px 40px; 
                        border-radius:4px; text-decoration:none; font-weight:700; font-size:18px; 
                        margin:30px 0; text-transform:uppercase; letter-spacing:1px; 
                        box-shadow: 0 4px 12px rgba(255, 81, 0, 0.3);">
                 Смени паролата
              </a>
              
              <p style="color:#666; font-size:13px; margin:20px 0;">
                Ако бутонът не работи, копирайте и поставете този линк във вашия браузър:<br>
                <a href="$link" style="color:#ff5100; word-break:break-all; text-decoration:none;">$link</a>
              </p>
              
              <hr style="border:none; border-top:1px solid #333; margin:30px 0;">
              
              <img src="https://raw.githubusercontent.com/PetarK20/logo/main/logo_crp.png" alt="Logo" 
                   style="max-width:150px; height:auto; display:block; margin:20px auto;">
              
              <div style="font-size:12px; color:#666; margin-top:20px;">
                &copy; 2025 Quiz App. Всички права запазени.
              </div>
              
              <div style="font-size:11px; color:#555; margin-top:15px;">
                Линкът е валиден 1 час. Ако не сте заявили това, моля игнорирайте този имейл.
              </div>
            </td>
          </tr>
        </table>
        HTML;
    }
}