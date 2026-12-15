<?php
require __DIR__.'/bootstrap.php';
require __DIR__.'/actions.php';
require __DIR__.'/ui.php';

$_SESSION['csrf']??=bin2hex(random_bytes(32));
$user=null;
if(isset($_SESSION['uid'])){
    $user=q('SELECT id,email,role,session_version,verified_at,created_at FROM users WHERE id=?',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC);
    if(!$user || $user['session_version']!=$_SESSION['version'] || time()-$_SESSION['last']>1800){
        $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'flash'=>'Oturum sona erdi. Tekrar giriş yapın.'];
        session_regenerate_id(true);
        $user=null;
    } else $_SESSION['last']=time();
}

$msg=$_SESSION['flash']??'';
unset($_SESSION['flash']);
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try { handlePost(); }
    catch(DomainException $ex){ $error=$ex->getMessage(); }
    catch(Throwable $ex){ error_log('PassHolder: operation failed'); $error='İşlem tamamlanamadı. Tekrar deneyin.'; }
}

$public=['login'=>'Giriş yap','register'=>'Hesap oluştur','forgot'=>'Parolamı unuttum','reset'=>'Parolayı sıfırla'];
$nav=['home'=>'Genel bakış','generator'=>'Parola üretici','hash'=>'Dosya hashleme','compare'=>'Hash karşılaştır','archive'=>'Hash arşivi','account'=>'Hesabım','security'=>'Güvenlik'];
if(($user['role']??'')==='admin') $nav['admin']='Yönetim';
$pages=$user ? $nav+['welcome'=>'Hoş geldin','verify'=>'E-posta doğrulama'] : $public;
$page=$_GET['page']??'';
if(!is_string($page) || !isset($pages[$page])) $page=array_key_first($pages);
$title=$pages[$page];
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> · PassHolder</title>
<link rel="stylesheet" href="assets/style.css?v=3">
<link rel="stylesheet" href="assets/welcome.css?v=3">
<script src="assets/app.js?v=3" defer></script>
</head>
<body>
<?php if(!$user): require __DIR__.'/auth.php'; else: ?>
<div class="shell">
<aside>
<?php brand()?>
<nav>
<?php foreach($nav as $slug=>$name): ?>
<?php if($slug==='account'):?><small>AYARLAR</small><?php endif?>
<a href="?page=<?=$slug?>" <?=$page===$slug?'aria-current="page"':''?>><?=icon($slug)?><?=$name?></a>
<?php endforeach?>
</nav>
<?php form('logout')?><button class="quiet"><?=icon('exit')?> Çıkış yap</button></form>
</aside>
<div class="workspace">
<header><span>Çalışma alanı　 /　 <?=e($title)?></span><?php theme()?><a class="avatar" href="?page=account"><?=e(strtoupper($user['email'][0]))?></a></header>
<main>
<?php notices(); if($page!=='welcome'):?><h1><?=e($title)?></h1><?php endif;
require __DIR__.'/workspace.php';?>
</main>
</div>
</div>
<?php endif?>
<div id="toast" role="status"></div>
</body></html>
