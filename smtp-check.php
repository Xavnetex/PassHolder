<?php
// Gmail oturumunu kontrol eder. Gerçek e-posta göndermez.
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
ini_set('display_errors','0');
require __DIR__.'/mail.php';
$c=require __DIR__.'/config.php';
if(!mailReady()){
    fwrite(STDERR,"PHPMailer kurulumunu ve config.php içindeki smtp_user, smtp_password alanlarını kontrol edin.\n");
    exit(1);
}
try {
    $mail=composeCode(trim($c['smtp_user']),strtoupper(bin2hex(random_bytes(8))),true);
    if(!$mail->smtpConnect()) throw new RuntimeException();
    $mail->smtpClose();
    echo "Gmail STARTTLS bağlantısı ve oturum açma başarılı. İleti gönderilmedi.\n";
} catch(Throwable $ex) {
    fwrite(STDERR,"Gmail bağlantısı kurulamadı. Ağ, sertifika ve uygulama parolasını kontrol edin.\n");
    exit(2);
}
