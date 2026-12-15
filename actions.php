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

function verifyCurrentPassword(int $uid): void {
    rate('confirm-user',(string)$uid,8,15);
    $pw=p('current');
    $hash=q('SELECT password_hash FROM users WHERE id=?',[$uid])->fetchColumn();
    if(!$hash || $pw==='' || strlen($pw)>72 || str_contains($pw,"\0") || !password_verify($pw,$hash))
        fail('Incorrect sign-in password.');
}

function validCode(string $hash): bool {
    $code=strtoupper(trim(p('code')));
    return preg_match('/^[A-F0-9]{16}$/D',$code) && password_verify($code,$hash);
}

function requestCode(string $email,bool $verify): void {
    global $user;
    if(!mailReady()) fail('Email delivery is not configured.');
    rate('send-minute',$email,1,1);
    rate('send-quarter',$email,3,15);
    $code=strtoupper(bin2hex(random_bytes(8)));
    $hash=encodeSecret($code);
    // Verification codes are bound to this session.
    if($verify){
        if(!sendCode($email,$code,true)) fail('Could not send the code. Check the email settings.');
        $_SESSION['verify']=[$user['id'],$hash,time()+600];
        go('verify','Check your email for a verification code.');
    }

    $id=q('SELECT id FROM users WHERE email=?',[$email])->fetchColumn();
    if($id){
        q('UPDATE users SET reset_hash=?,reset_until=UTC_TIMESTAMP()+INTERVAL 10 MINUTE WHERE id=?',[$hash,$id]);
        if(!sendCode($email,$code,false)){
            q('UPDATE users SET reset_hash=NULL,reset_until=NULL WHERE id=? AND reset_hash=?',[$id,$hash]);
        }
    }
    $_SESSION['reset_email']=$email;
    go('reset','If this email is registered, a code should arrive shortly.');
}

function handlePost(): void {
    global $user;
    if(!hash_equals($_SESSION['csrf'],p('csrf'))) fail('Refresh the page and try again.');
    $action=p('action');
    if(!$user && $action==='factor') finishFactor();
    if(!$user && $action==='cancel'){
        unset($_SESSION['pending']);
        go('login');
    }
    $ip=$_SERVER['REMOTE_ADDR']??'local';
    if(in_array($action,['login','register','forgot','reset'],true)){
        if($user) fail('Sign out first.');
        $email=strtolower(trim(p('email')));
        rate($action.'-ip',$ip,$action==='forgot'?5:20,15);
        if(strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
        rate($action.'-email',$email,8,15);
        switch($action){
            case 'register':
                $hash=encodeSecret(passwordInput());
                try {
                    q('INSERT INTO users(email,password_hash) VALUES(?,?)',[$email,$hash]);
                } catch(PDOException $ex) {
                    if($ex->getCode()!=='23000') throw $ex;
                }
                go('login','Registration received. Sign in to set up your authenticator.');
            case 'login':
                $row=q('SELECT id,role,password_hash,session_version FROM users WHERE email=?',[$email])->fetch();
                $pw=p('password');
                $hash=$row['password_hash']??encodeSecret(bin2hex(random_bytes(24)));
                if(strlen($pw)>72 || str_contains($pw,"\0") || !password_verify($pw,$hash) || !$row){
                    recordEvent('login_failed');
                    fail('Incorrect email or password.');
                }
                if(defined('PASSWORD_ARGON2ID') && password_get_info($hash)['algoName']!=='argon2id'){
                    q('UPDATE users SET password_hash=? WHERE id=? AND password_hash=?',[encodeSecret($pw),$row['id'],$hash]);
                }
                if(presentationMode($row)){
                    recordEvent('login');
                    completeSignIn((int)$row['id'],(int)$row['session_version'],false);
                }
                startFactor($row,$email);
            case 'forgot':
                requestCode($email,false);
                return;
            case 'reset':
                $pw=passwordInput();
                $row=q('SELECT id,reset_hash FROM users WHERE email=? AND reset_until>UTC_TIMESTAMP()',[$email])->fetch();
                if(!$row || !validCode($row['reset_hash']??'')) fail('Invalid or expired code.');
                // Consume the code and revoke old sessions in one update.
                $result=q('UPDATE users SET password_hash=?,reset_hash=NULL,reset_until=NULL,
                    verified_at=COALESCE(verified_at,UTC_TIMESTAMP()),session_version=session_version+1
                    WHERE id=? AND reset_hash=? AND reset_until>UTC_TIMESTAMP()',
                    [encodeSecret($pw),$row['id'],$row['reset_hash']]);
                if(!$result->rowCount()) fail('Invalid code.');
                unset($_SESSION['reset_email']);
                recordEvent('reset');
                go('login','Password updated. Sign in with your new password.');
        }
    }
    if(!$user) go('login','Sign in again.');
    $uid=$user['id'];
    if(str_starts_with($action,'vault_')) vaultAction($action,(int)$uid);
    switch($action){
        case 'revoke_sessions':
            verifyCurrentPassword((int)$uid);
            $updated=q('UPDATE users SET session_version=session_version+1 WHERE id=? AND session_version=?',
                [$uid,$user['session_version']]);
            if(!$updated->rowCount()) fail('Sign in again.');
            $_SESSION['version']++;
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            session_regenerate_id(true);
            recordEvent('revoked');
            go('security','Other sessions signed out.');
        case 'logout':
            $_SESSION=[];
            setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','httponly'=>true,
                'secure'=>session_get_cookie_params()['secure'],'samesite'=>'Strict']);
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
            if($owner!==$uid || $expiry<=time() || !validCode($hash)) fail('Invalid or expired code.');
            q('UPDATE users SET verified_at=UTC_TIMESTAMP() WHERE id=?',[$uid]);
            unset($_SESSION['verify']);
            recordEvent('verified');
            go('account','Email address verified.');
        case 'change':
            verifyCurrentPassword((int)$uid);
            if(hash_equals(p('current'),p('password'))) fail('Choose a different password.');
            $s=q('UPDATE users SET password_hash=?,session_version=session_version+1,reset_hash=NULL,reset_until=NULL
                WHERE id=? AND session_version=?',[encodeSecret(passwordInput()),$uid,$user['session_version']]);
            if(!$s->rowCount()) fail('Sign in again.');
            $_SESSION['version']++;
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            $_SESSION['confirmed']=time();
            session_regenerate_id(true);
            recordEvent('change');
            go('security','Password updated. All other sessions have ended.');
        case 'edit':
        case 'add':
            $label=trim(p('label'));
            if($label==='' || strlen($label)>120) fail('The label must contain 1–120 bytes.');
            if($action==='add'){
                $name=trim(p('filename'));
                $digest=strtolower(p('digest'));
                if($name==='' || strlen($name)>255 || !preg_match('/^[a-f0-9]+$/D',$digest)
                    || !in_array(strlen($digest),[64,96,128],true)) fail('Invalid file or hash.');
                q('INSERT INTO hashes(user_id,label,filename,digest) VALUES(?,?,?,?)',[$uid,$label,$name,$digest]);
            } else {
                $id=filter_var(p('id'),FILTER_VALIDATE_INT);
                if(!$id || !q('SELECT id FROM hashes WHERE id=? AND user_id=?',[$id,$uid])->fetchColumn()) fail('Entry not found.');
                q('UPDATE hashes SET label=? WHERE id=? AND user_id=?',[$label,$id,$uid]);
            }
            go('archive','Entry saved.');
        case 'delete':
            $id=filter_var(p('id'),FILTER_VALIDATE_INT);
            if(!$id || !q('DELETE FROM hashes WHERE id=? AND user_id=?',[$id,$uid])->rowCount()) fail('Entry not found.');
            go('archive','Entry deleted.');
        default: fail('Invalid action.');
    }
}
