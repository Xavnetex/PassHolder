<?php if(!isset($page)) exit; ?>
<main class="auth">
<section class="visual">
<?php brand()?>
<div class="art" aria-hidden="true"></div>
<div class="slogan">
<h1>Dijital güvenlik,<br><em>senin kontrolünde.</em></h1>
<p>Güçlü parolalar üret, dosyalarının bütünlüğünü doğrula ve hash kayıtlarını tek yerden yönet.</p>
</div>
</section>
<section class="access">
<header><?php brand(); theme()?></header>
<div class="box">
<h2><?=$title?></h2>
<p><?=match($page){
'login'=>'Devam etmek için hesabına giriş yap.',
'register'=>'Kişisel çalışma alanını oluştur.',
'forgot'=>'Sıfırlama kodu almak için kayıtlı adresini gir.',
'reset'=>'E-postana gelen kod 10 dakika geçerlidir.'
}?></p>
<?php notices(); form($page)?>
<label>E-posta adresi<span class="field"><?=icon('mail')?><input type="email" name="email" placeholder="ornek@eposta.com" autocomplete="email" required value="<?=e($page==='reset'?($_SESSION['reset_email']??''):p('email'))?>"></span></label>
<?php if($page==='reset') codeField();
if($page!=='forgot') passwordField($page==='reset'?'Yeni parola':'Parola',$page!=='login');
if($page==='login'):?><a class="forgot" href="?page=forgot">Parolamı unuttum</a><?php endif;
submit($page==='forgot'?'Kod gönder':$title);?>
<?php if($page==='login'):?><div class="or">veya</div><a class="quiet" href="?page=register">Hesap oluştur</a>
<?php else: ?><p class="center"><a href="?page=login">Girişe dön</a><?php if($page==='forgot'):?> · <a href="?page=reset">Kodum var</a><?php elseif($page==='reset'):?> · <a href="?page=forgot">Yeni kod iste</a><?php endif?></p><?php endif?>
</div>
<footer><?=icon('brand')?> PassHolder <span>·</span> Haktan Yürür</footer>
</section>
</main>
