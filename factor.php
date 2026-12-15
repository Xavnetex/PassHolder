<?php
declare(strict_types=1);

function presentationMode(?array $account=null): bool {
    global $local,$c;
    if(PHP_SAPI!=='cli-server' || empty($local) || !($c['local_only']??true)) return false;
    $file=__DIR__.'/.env.presentation';
    if(!is_readable($file)) return false;
    $mode=json_decode((string)file_get_contents($file),true);
    if(!is_int($mode['until']??null) || time()>=$mode['until']) return false;
    if($account===null) return true;
    $ids=match($account['role']){
        'admin'=>$mode['admins']??[],
        'user'=>$mode['users']??[],
        default=>[]
    };
    return is_array($ids) && in_array((int)$account['id'],$ids,true);
}

function setupFactor(array $pending): array {
    $pending['seed']=random_bytes(20);
    $pending['codes']=[];
    for($i=0;$i<6;$i++){
        $pending['codes'][]=implode('-',str_split(strtoupper(bin2hex(random_bytes(10))),5));
    }
    return $pending;
}

function startFactor(array $row,string $email): never {
    $factor=q('SELECT user_id FROM login_factors WHERE user_id=?',[$row['id']])->fetchColumn();
    $pending=['id'=>(int)$row['id'],'email'=>$email,'version'=>(int)$row['session_version'],'expires'=>time()+300];
    if(!$factor) $pending=setupFactor($pending);
    if(!session_regenerate_id(true)) fail('Please sign in again.');
    $_SESSION=['pending'=>$pending,'csrf'=>bin2hex(random_bytes(32))];
    go('factor');
}

function base32Seed(string $seed): string {
    $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits='';
    foreach(str_split($seed) as $byte) $bits.=sprintf('%08b',ord($byte));
    $out='';
    foreach(str_split($bits,5) as $group) $out.=$alphabet[bindec(str_pad($group,5,'0'))];
    return $out;
}

// RFC 6238, 30-second steps, six decimal digits.
function factorCode(string $seed,int $step): string {
    $digest=hash_hmac('sha1',pack('J',$step),$seed,true);
    $offset=ord($digest[19]) & 15;
    $n=unpack('N',substr($digest,$offset,4))[1] & 0x7fffffff;
    return sprintf('%06d',$n%1000000);
}

function factorSeedKey(int $uid): string {
    return hash_hkdf('sha256',vaultKey(),32,'PassHolder/2FA/v1/'.$uid);
}

function sealFactor(int $uid,string $seed): string {
    $iv=random_bytes(12);
    $data=openssl_encrypt($seed,'aes-256-gcm',factorSeedKey($uid),OPENSSL_RAW_DATA,$iv,$tag,(string)$uid);
    if($data===false) fail('Could not save the authenticator.');
    return $iv.$tag.$data;
}

function unsealFactor(int $uid,string $data): string {
    if(strlen($data)!==48) fail('Authenticator unavailable.');
    $seed=openssl_decrypt(substr($data,28),'aes-256-gcm',factorSeedKey($uid),OPENSSL_RAW_DATA,
        substr($data,0,12),substr($data,12,16),(string)$uid);
    if($seed===false) fail('Authenticator unavailable.');
    return $seed;
}

function finishFactor(): never {
    global $db;
    $pending=$_SESSION['pending']??null;
    if(!$pending || $pending['expires']<=time()){
        unset($_SESSION['pending']);
        go('login','Verification expired. Please sign in again.');
    }
    $uid=$pending['id'];
    rate('factor-user',(string)$uid,8,10);
    rate('factor-ip',$_SERVER['REMOTE_ADDR']??'local',30,10);
    $code=strtoupper(trim(p('code')));
    $db->beginTransaction();
    try {
        $version=q('SELECT session_version FROM users WHERE id=? FOR UPDATE',[$uid])->fetchColumn();
        if($version===false || (int)$version!==$pending['version']) fail('Your account changed. Please sign in again.');
        $row=q('SELECT * FROM login_factors WHERE user_id=? FOR UPDATE',[$uid])->fetch(PDO::FETCH_ASSOC);
        $setup=isset($pending['seed']);
        if((bool)$row!==(!$setup || isset($pending['replace']))) fail('Please sign in again.');
        if(!$setup && preg_match('/^[0-9A-F]{5}(-[0-9A-F]{5}){3}$/D',$code)){
            $hashes=json_decode($row['recovery_hashes'],true,8,JSON_THROW_ON_ERROR);
            $index=array_search(hash('sha256',$code),$hashes,true);
            if($index===false) fail('Invalid recovery code.');
            unset($hashes[$index]);
            q('UPDATE login_factors SET recovery_hashes=? WHERE user_id=?',[json_encode(array_values($hashes)),$uid]);
            $pending['replace']=true;
            $pending['expires']=time()+300;
            $pending=setupFactor($pending);
            $db->commit();
            $_SESSION['pending']=$pending;
            go('factor','Recovery code accepted. Pair a new device to continue.');
        }
        $seed=$setup?$pending['seed']:unsealFactor($uid,$row['sealed_seed']);
        $step=intdiv(time(),30);
        $match=null;
        foreach([$step,$step-1,$step+1] as $candidate){
            if(hash_equals(factorCode($seed,$candidate),$code)) { $match=$candidate; break; }
        }
        if($match===null || (!$setup && $match<=(int)$row['last_step']))
            fail('Use a fresh six-digit code from your authenticator.');
        if($setup){
            if(p('saved')!=='yes') fail('Save your recovery codes before continuing.');
            $hashes=array_map(fn($value)=>hash('sha256',$value),$pending['codes']);
            $values=[sealFactor($uid,$seed),$match,json_encode($hashes),$uid];
            if(!$row) q('INSERT INTO login_factors(sealed_seed,last_step,recovery_hashes,user_id) VALUES(?,?,?,?)',$values);
            else q('UPDATE login_factors SET sealed_seed=?,last_step=?,recovery_hashes=? WHERE user_id=?',$values);
            q('UPDATE users SET session_version=session_version+1 WHERE id=?',[$uid]);
            $version++;
        } else {
            q('UPDATE login_factors SET last_step=? WHERE user_id=?',[$match,$uid]);
        }
        recordEvent('login');
        $db->commit();
    } catch(Throwable $error) {
        if($db->inTransaction()) $db->rollBack();
        throw $error;
    }
    completeSignIn($uid,(int)$version,true);
}

function completeSignIn(int $uid,int $version,bool $mfa): never {
    if(!session_regenerate_id(true)) fail('Please sign in again.');
    $_SESSION=['uid'=>$uid,'version'=>$version,'mfa'=>$mfa,'presentation'=>!$mfa,'last'=>time(),
        'started'=>time(),'confirmed'=>time(),'csrf'=>bin2hex(random_bytes(32))];
    go('vault');
}
