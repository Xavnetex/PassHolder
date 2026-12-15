<?php
use PHPMailer\PHPMailer\PHPMailer;

function mailReady(): bool {
    global $c;
    return is_file(__DIR__.'/vendor/autoload.php')
        && filter_var(trim($c['smtp_user'] ?? ''), FILTER_VALIDATE_EMAIL)
        && trim($c['smtp_password'] ?? '') !== '';
}

function composeCode(string $email, string $code, bool $verify): PHPMailer {
    global $c;
    require_once __DIR__.'/vendor/autoload.php';
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = trim($c['smtp_user']);
    $mail->Password = preg_replace('/\s+/', '', $c['smtp_password']);
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->Timeout = 12;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($mail->Username, 'PassHolder');
    $mail->addAddress($email);
    $title = $verify ? 'E-posta doğrulama' : 'Parola sıfırlama';
    $mail->Subject = "PassHolder · $title";
    $mail->isHTML(true);
    $mail->Body = "<div style='font:16px Arial;color:#12221e;padding:28px'>
        <strong style='color:#087855'>PassHolder</strong><h2>$title</h2>
        <p>Tek kullanımlık kodunuz 10 dakika geçerlidir.</p>
        <p style='font: bold 20px monospace;letter-spacing:2px'>$code</p>
        <p>Kodu kimseyle paylaşmayın. Bu isteği siz başlatmadıysanız iletiyi yok sayın.</p></div>";
    $mail->AltBody = "$title kodunuz: $code\n10 dakika geçerlidir. Kimseyle paylaşmayın.";
    return $mail;
}

function sendCode(string $email, string $code, bool $verify): bool {
    try {
        return composeCode($email, $code, $verify)->send();
    } catch (Throwable $ex) {
        error_log('PassHolder: SMTP delivery failed');
        recordEvent('smtp_failed');
        return false;
    }
}
