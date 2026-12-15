<?php
declare(strict_types=1);
ini_set('display_errors','0');
ini_set('log_errors','1');
set_exception_handler(function(Throwable $error): void {
    error_log('PassHolder: request failed');
    http_response_code(500);
    exit('Request failed. Check the database schema and configuration.');
});
const IDLE_LIMIT = 300;
const SESSION_LIMIT = 14400;
const CONFIRM_LIMIT = 120;
$https=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
header_remove('X-Powered-By');
header('Cache-Control: private, no-store, max-age=0');
header('X-Frame-Options: DENY');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; object-src 'none'; frame-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
if (!is_file(__DIR__.'/config.php')) { http_response_code(503); exit('Follow the installation steps in the README.'); }
$c=require __DIR__.'/config.php';
if (PHP_SAPI!=='cli') {
    $local=in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)
        && preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/iD',$_SERVER['HTTP_HOST']??'');
    if (!$local && (!$https || ($c['local_only']??true))) {
        http_response_code(403);
        exit('This connection is not allowed.');
    }
}
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
ini_set('session.use_trans_sid','0');
ini_set('session.cache_limiter','');
ini_set('session.gc_maxlifetime',(string)IDLE_LIMIT);
if(!empty($c['session_dir'])){
    $sessionDir=realpath($c['session_dir']);
    if(!$sessionDir || !is_dir($sessionDir) || !is_writable($sessionDir)
        || session_save_path($sessionDir)===false){
        http_response_code(503);
        exit('Private session storage is unavailable.');
    }
    ini_set('session.gc_probability','1');
    ini_set('session.gc_divisor','50');
}
session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>'Strict','path'=>'/']);
session_name('PASSHOLDERSESSID');
if(PHP_SAPI!=='cli' && !session_start()) { http_response_code(503); exit('Could not start a session.'); }
if(trim($c['db_user']??'')==='' || strcasecmp(trim($c['db_user']),'root')===0 || ($c['db_password']??'')===''){
    http_response_code(503);
    exit('Configure an application database account with a password.');
}
try {
    $db=new PDO($c['dsn'],$c['db_user'],$c['db_password'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES=>false,
        (PHP_VERSION_ID>=80400 ? Pdo\Mysql::ATTR_MULTI_STATEMENTS : PDO::MYSQL_ATTR_MULTI_STATEMENTS)=>false,
        (PHP_VERSION_ID>=80400 ? Pdo\Mysql::ATTR_LOCAL_INFILE : PDO::MYSQL_ATTR_LOCAL_INFILE)=>false
    ]);
} catch(Throwable $e){http_response_code(503);exit('Could not connect to the database.');}
$db->exec("SET time_zone = '+00:00'");
function q(string $sql,array $args=[]): PDOStatement {global $db; $s=$db->prepare($sql);$s->execute($args);return $s;}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function p(string $k):string{return is_string($_POST[$k]??null)?$_POST[$k]:'';}
function fail(string $m):never{throw new DomainException($m);}
function rate(string $action,string $key,int $max,int $minutes):void{
 global $db; $bucket=hash('sha256',$action.'|'.$key); $lock='sh:'.substr($bucket,0,60);
 if ((int)q('SELECT GET_LOCK(?, 3)',[$lock])->fetchColumn()!==1) fail('Try again.');
 try { $n=q('SELECT COUNT(*) FROM attempts WHERE bucket=? AND created_at >= UTC_TIMESTAMP() - INTERVAL '.$minutes.' MINUTE',[$bucket])->fetchColumn(); if($n >= $max)fail('Too many attempts. Try again later.');q('INSERT INTO attempts(bucket) VALUES(?)',[$bucket]); } finally {q('SELECT RELEASE_LOCK(?)',[$lock]);}
}
function passwordInput(): string {
    $pw=p('password');
    if(!mb_check_encoding($pw,'UTF-8') || mb_strlen($pw,'UTF-8')<16 || strlen($pw)>72 || str_contains($pw,"\0"))
        fail('Use at least 16 characters and no more than 72 bytes.');
    return $pw;
}
