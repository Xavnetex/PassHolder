<?php
declare(strict_types=1);
ini_set('display_errors','0');
ini_set('log_errors','1');
set_exception_handler(function(Throwable $error): void {
    error_log('PassHolder: request failed');
    http_response_code(500);
    exit('İşlem tamamlanamadı. Veritabanı şemasını ve yapılandırmayı kontrol edin.');
});
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Strict']);
session_name('PASSHOLDERSESSID');
session_start();
if (!is_file(__DIR__.'/config.php')) { http_response_code(503); exit('README kurulum adimlarini uygulayin.'); }
$c=require __DIR__.'/config.php';
try {$db=new PDO($c['dsn'],$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);} catch(Throwable $e){http_response_code(503);exit('Veritabani baglantisi kurulamadi.');}
$db->exec("SET time_zone = '+00:00'");
function q(string $sql,array $args=[]): PDOStatement {global $db; $s=$db->prepare($sql);$s->execute($args);return $s;}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function p(string $k):string{return is_string($_POST[$k]??null)?$_POST[$k]:'';}
function fail(string $m):never{throw new DomainException($m);}
function rate(string $action,string $key,int $max,int $minutes):void{
 global $db; $bucket=hash('sha256',$action.'|'.$key); $lock='sh:'.substr($bucket,0,60);
 if ((int)q('SELECT GET_LOCK(?, 3)',[$lock])->fetchColumn()!==1) fail('Tekrar deneyin.');
 try { $n=q('SELECT COUNT(*) FROM attempts WHERE bucket=? AND created_at >= UTC_TIMESTAMP() - INTERVAL '.$minutes.' MINUTE',[$bucket])->fetchColumn(); if($n >= $max)fail('Çok fazla deneme. Daha sonra tekrar deneyin.');q('INSERT INTO attempts(bucket) VALUES(?)',[$bucket]); } finally {q('SELECT RELEASE_LOCK(?)',[$lock]);}
}
function passwordInput():string{$pw=p('password');if(strlen($pw)<16||strlen($pw)>72||str_contains($pw,"\0"))fail('Parola 16–72 bayt olmalıdır.');return $pw;}
