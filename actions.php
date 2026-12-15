<?php
require_once __DIR__.'/mail.php';

function go(string $page, string $message=''): never {
    $_SESSION['flash']=$message;
    header("Location: index.php?page=$page", true, 303);
    exit;
}

function recordEvent(string $kind): void {
    q('INSERT INTO events(kind) VALUES (?)',[$kind]);
}

function encodeSecret(string $value): string {
    return password_hash($value, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}

function validCode(string $hash): bool {
    $code=strtoupper(trim(p('code')));
    return preg_match('/^[A-F0-9]{16}$/D',$code) && password_verify($code,$hash);
}

function requestCode(string $email,bool $verify): void {
    global $user;
    if(!mailReady()) fail('E-posta gönderimi için Gmail SMTP ayarları eksik.');
    rate('send-minute',$email,1,1);
    rate('send-quarter',$email,3,15);
    $code=strtoupper(bin2hex(random_bytes(8)));
    $hash=encodeSecret($code);
    // Doğrulama kodu sadece bu oturumda kullanılabilir.
    if($verify){
        if(!sendCode($email,$code,true)) fail('Kod gönderilemedi. Gmail ayarlarını kontrol edin.');
        $_SESSION['verify']=[$user['id'],$hash,time()+600];
        go('verify','Doğrulama kodunu e-posta adresinize gönderdik.');
    }

    $id=q('SELECT id FROM users WHERE email=?',[$email])->fetchColumn();
    if($id){
        q('UPDATE users SET reset_hash=?,reset_until=UTC_TIMESTAMP()+INTERVAL 10 MINUTE WHERE id=?',[$hash,$id]);
        if(!sendCode($email,$code,false)){
            q('UPDATE users SET reset_hash=NULL,reset_until=NULL WHERE id=? AND reset_hash=?',[$id,$hash]);
        }
    }
    $_SESSION['reset_email']=$email;
    go('reset','Adres kayıtlıysa ve gönderim başarılıysa kod birkaç dakika içinde ulaşır.');
}

function handlePost(): void {
    global $user;
    if(!hash_equals($_SESSION['csrf'],p('csrf'))) fail('Sayfayı yenileyip tekrar deneyin.');
    $action=p('action');
    $ip=$_SERVER['REMOTE_ADDR']??'local';
    if(in_array($action,['login','register','forgot','reset'],true)){
        if($user) fail('Önce çıkış yapın.');
        $email=strtolower(trim(p('email')));
        rate($action.'-ip',$ip,$action==='forgot'?5:20,15);
        if(strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) fail('Geçerli bir e-posta adresi girin.');
        rate($action.'-email',$email,8,15);
        switch($action){
            case 'register':
                $hash=encodeSecret(passwordInput());
                try {
                    q('INSERT INTO users(email,password_hash) VALUES(?,?)',[$email,$hash]);
                } catch(PDOException $ex) {
                    if($ex->getCode()!=='23000') throw $ex;
                }
                go('login','Kayıt talebi alındı. Giriş yapıp Hesabım sayfasından adresinizi doğrulayabilirsiniz.');
            case 'login':
                $row=q('SELECT id,password_hash,session_version FROM users WHERE email=?',[$email])->fetch();
                $pw=p('password');
                $hash=$row['password_hash']??encodeSecret(bin2hex(random_bytes(24)));
                if(strlen($pw)>72 || str_contains($pw,"\0") || !password_verify($pw,$hash) || !$row){
                    recordEvent('login_failed');
                    fail('E-posta veya parola yanlış.');
                }
                session_regenerate_id(true);
                $_SESSION=['uid'=>$row['id'],'version'=>$row['session_version'],'last'=>time(),'csrf'=>bin2hex(random_bytes(32))];
                recordEvent('login');
                go('welcome');
            case 'forgot':
                requestCode($email,false);
                return;
            case 'reset':
                $pw=passwordInput();
                $row=q('SELECT id,reset_hash FROM users WHERE email=? AND reset_until>UTC_TIMESTAMP()',[$email])->fetch();
                if(!$row || !validCode($row['reset_hash']??'')) fail('Kod geçersiz veya süresi dolmuş.');
                // Tek güncelleme kodu tüketir ve önceki oturumları sonlandırır.
                $result=q('UPDATE users SET password_hash=?,reset_hash=NULL,reset_until=NULL,
                    verified_at=COALESCE(verified_at,UTC_TIMESTAMP()),session_version=session_version+1
                    WHERE id=? AND reset_hash=? AND reset_until>UTC_TIMESTAMP()',
                    [encodeSecret($pw),$row['id'],$row['reset_hash']]);
                if(!$result->rowCount()) fail('Kod geçersiz.');
                unset($_SESSION['reset_email']);
                recordEvent('reset');
                go('login','Parolanız değiştirildi. Yeni parolanızla giriş yapın.');
        }
    }
    if(!$user) go('login','Tekrar giriş yapın.');
    $uid=$user['id'];
    switch($action){
        case 'logout':
            $_SESSION=[];
            setcookie(session_name(),'',time()-3600,'/');
            session_destroy();
            header('Location: index.php?page=login',true,303);
            exit;
        case 'send':
            if($user['verified_at']) go('account');
            rate('verify-ip',$ip,8,15);
            requestCode($user['email'],true);
            return;
        case 'verify':
            rate('verify',$user['email'],6,15);
            [$owner,$hash,$expiry]=$_SESSION['verify']??[null,'',0];
            if($owner!==$uid || $expiry<=time() || !validCode($hash)) fail('Kod geçersiz veya süresi dolmuş.');
            q('UPDATE users SET verified_at=UTC_TIMESTAMP() WHERE id=?',[$uid]);
            unset($_SESSION['verify']);
            recordEvent('verified');
            go('account','E-posta adresiniz doğrulandı.');
        case 'change':
            rate('change',(string)$uid,6,15);
            $old=q('SELECT password_hash FROM users WHERE id=?',[$uid])->fetchColumn();
            if(strlen(p('current'))>72 || !password_verify(p('current'),$old)) fail('Mevcut parola yanlış.');
            $s=q('UPDATE users SET password_hash=?,session_version=session_version+1,reset_hash=NULL,reset_until=NULL
                WHERE id=? AND session_version=?',[encodeSecret(passwordInput()),$uid,$user['session_version']]);
            if(!$s->rowCount()) fail('Tekrar giriş yapın.');
            $_SESSION['version']++;
            session_regenerate_id(true);
            recordEvent('change');
            go('security','Parolanız güncellendi. Diğer oturumlar sonlandırıldı.');
        case 'edit':
        case 'add':
            $label=trim(p('label'));
            if($label==='' || strlen($label)>120) fail('Başlık 1–120 bayt olmalıdır.');
            if($action==='add'){
                $name=trim(p('filename'));
                $digest=strtolower(p('digest'));
                if($name==='' || strlen($name)>255 || !preg_match('/^[a-f0-9]+$/D',$digest)
                    || !in_array(strlen($digest),[64,96,128],true)) fail('Dosya veya hash geçersiz.');
                q('INSERT INTO hashes(user_id,label,filename,digest) VALUES(?,?,?,?)',[$uid,$label,$name,$digest]);
            } else {
                $id=filter_var(p('id'),FILTER_VALIDATE_INT);
                if(!$id || !q('SELECT id FROM hashes WHERE id=? AND user_id=?',[$id,$uid])->fetchColumn()) fail('Kayıt bulunamadı.');
                q('UPDATE hashes SET label=? WHERE id=? AND user_id=?',[$label,$id,$uid]);
            }
            go('archive','Kayıt kaydedildi.');
        case 'delete':
            $id=filter_var(p('id'),FILTER_VALIDATE_INT);
            if(!$id || !q('DELETE FROM hashes WHERE id=? AND user_id=?',[$id,$uid])->rowCount()) fail('Kayıt bulunamadı.');
            go('archive','Kayıt silindi.');
        default: fail('Geçersiz işlem.');
    }
}
