<?php
require __DIR__.'/bootstrap.php';
require __DIR__.'/actions.php';
require __DIR__.'/ui.php';
require __DIR__.'/vault.php';
require __DIR__.'/factor.php';

$_SESSION['csrf']??=bin2hex(random_bytes(32));
$user=null;
if(isset($_SESSION['uid'])){
    $user=q('SELECT id,email,role,session_version,verified_at,created_at FROM users WHERE id=?',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC);
    $presentation=$user && !empty($_SESSION['presentation']) && presentationMode($user);
    if(!$user || (empty($_SESSION['mfa']) && !$presentation) || $user['session_version']!=$_SESSION['version'] ||
        time()-($_SESSION['last']??0)>=IDLE_LIMIT || time()-($_SESSION['started']??0)>=SESSION_LIMIT){
        $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'flash'=>'Your session expired. Sign in again.'];
        session_regenerate_id(true);
        $user=null;
    } else {
        $_SESSION['last']=time();
        header('X-Session-TTL: '.min(IDLE_LIMIT,$_SESSION['started']+SESSION_LIMIT-time()));
    }
}

if(isset($_SESSION['pending']) && $_SESSION['pending']['expires']<=time()){
    unset($_SESSION['pending']);
    $_SESSION['flash']='Verification expired. Please sign in again.';
}
$msg=$_SESSION['flash']??'';
unset($_SESSION['flash']);
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $json=($_SERVER['HTTP_ACCEPT']??'')==='application/json';
    if($json && !$user){http_response_code(401);exit;}
    try { handlePost(); }
    catch(DomainException $ex){ $error=$ex->getMessage(); }
    catch(Throwable $ex){ error_log('PassHolder: operation failed'); $error='Could not complete the request. Try again.'; }
    if($json){
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error'=>$error]);
        exit;
    }
}

$public=['login'=>'Sign in','register'=>'Create account','forgot'=>'Forgot password','reset'=>'Reset password'];
if(isset($_SESSION['pending'])) $public['factor']=isset($_SESSION['pending']['seed'])?'Set up your authenticator':'Verify your identity';
$nav=['vault'=>'My passwords','home'=>'Overview','trash'=>'Trash','generator'=>'Password generator','hash'=>'File hashing','compare'=>'Compare hashes','archive'=>'Hash archive','account'=>'My account','security'=>'Security'];
if(($user['role']??'')==='admin') $nav['admin']='Admin';
$pages=$user ? $nav+['welcome'=>'Welcome','verify'=>'Email verification'] : $public;
$page=$_GET['page']??'';
if($page==='intro') $pages['intro']='Why PassHolder?';
if(!is_string($page) || !isset($pages[$page])) $page=array_key_first($pages);
$title=$pages[$page];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#090806">
<script src="assets/theme.js?v=<?=filemtime(__DIR__.'/assets/theme.js')?>"></script>
<title><?=e($title)?> · PassHolder</title>
<link rel="icon" href="assets/gold.svg">
<?php foreach(['style','midnight','welcome','studio','gold'] as $css):?>
<link rel="stylesheet" href="assets/<?=$css?>.css?v=<?=filemtime(__DIR__."/assets/$css.css")?>">
<?php endforeach; foreach(['app','session','vault'] as $js):?>
<script src="assets/<?=$js?>.js?v=<?=filemtime(__DIR__."/assets/$js.js")?>" defer></script>
<?php endforeach?>
<?php if($page==='factor' && isset($_SESSION['pending']['seed'])):?><script src="assets/qrcode.js" defer></script><?php endif?>
<?php if(!$user || $page==='intro'):?>
<script defer src="assets/signin.js?v=<?=filemtime(__DIR__.'/assets/signin.js')?>"></script>
<script type="module" src="assets/film.js?v=<?=filemtime(__DIR__.'/assets/film.js')?>"></script>
<?php endif?>
</head>
<body <?php if($user):?>data-ttl="<?=min(IDLE_LIMIT,$_SESSION['started']+SESSION_LIMIT-time())?>"<?php endif?>>
<?php if(!$user || $page==='intro'): require __DIR__.'/auth.php'; else: ?>
<dialog id="confirm-access" class="panel" aria-labelledby="access-title">
<h2 id="access-title">Confirm your identity</h2>
<p id="access-reason"></p>
<form method="dialog">
<label>PassHolder password<input type="password" autocomplete="current-password" required maxlength="72" autofocus></label>
<small role="alert"></small>
<div class="row"><button type="button" class="quiet">Cancel</button><button type="submit">Verify</button></div>
</form></dialog>
<div class="shell">
<aside>
<?php brand()?>
<button class="tool" id="menu" aria-label="Menu" aria-expanded="false" aria-controls="navigation"><?=icon('menu')?></button>
<nav id="navigation">
<?php foreach($nav as $slug=>$name): ?>
<?php if(isset(['vault'=>1,'generator'=>1,'account'=>1][$slug])):?><small><?=match($slug){'vault'=>'VAULT','generator'=>'TOOLS','account'=>'ACCOUNT'}?></small><?php endif?>
<a href="?page=<?=$slug?>" <?=$page===$slug?'aria-current="page"':''?>><?=icon($slug)?><?=$name?></a>
<?php endforeach?>
</nav>
<div class="profile">
<a href="?page=account"><span class="avatar"><?=e(strtoupper($user['email'][0]))?></span><div><b><?=e(explode('@',$user['email'])[0])?></b><small><?=$user['role']==='admin'?'Administrator':'Personal account'?></small></div></a>
<?php form('logout')?><button class="tool" title="Sign out"><?=icon('exit')?></button></form>
</div>
</aside>
<div class="workspace">
<header>
<?php if($page==='vault'):?>
<label class="field"><?=icon('search')?><input type="search" id="vault-search" placeholder="Search vault" aria-label="Search vault"><kbd>Ctrl K</kbd></label>
<?php else:?><a href="?page=vault"><?=icon('vault')?> My vault</a><span> /　<?=e($title)?></span><?php endif?>
<?php theme(); form('logout')?><button class="quiet" title="Sign out"><?=icon('lock')?> <span>Lock vault</span></button></form>
</header>
<main>
<?php notices(); if(!in_array($page,['welcome','vault','generator'],true)):?><h1><?=e($title)?></h1><?php endif;
require __DIR__.'/workspace.php';?>
</main>
</div>
</div>
<?php endif?>
<div id="toast" role="status"></div>
</body></html>
