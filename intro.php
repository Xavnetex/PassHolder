<?php
if(!isset($firstVisit)) exit;
$chapters=[
    ['Giriş','Her şey sıradan','bir girişle başladı.','Deniz parolasını yazdı. Tarayıcı, hesabını açık tutmak için bir oturum çerezi sakladı.'],
    ['Çalınan oturum','Deniz burada.','Peki, bu kim?','Deniz’in oturum çerezi çalındı. Tanımadığı biri hesabına erişti.'],
    ['Hesap kurtarma','Önce hesabını','geri aldı.','Deniz, kullandığı hizmetin kurtarma adımlarını izledi. Açık oturumları kapattı ve parolasını değiştirdi.'],
    ['Kişisel kasa','Bir parola,','tek bir hesap.','Deniz artık her hesabı için PassHolder’da ayrı bir parola üretiyor. Birini değiştirmesi gerektiğinde diğerleri aynı kalıyor.'],
    ['Şifreleme','Kasada ne var?','Şifreli kayıtlar.','PassHolder kayıtlı parolaları AES-256-GCM ile şifreler. Kasaya giriş parolanı ise tek yönlü bir özet olarak saklar.'],
    ['Gizlilik','Senin kasan,','senin ekranın.','Deniz parolalarını kendi kasasında görebilir. Yönetim panelinde üye ve kayıt sayıları görünür, parolalar görünmez.']
];
$next=$user?'vault':'login';
$cta=$user?'Kasaya dön':'Giriş yap';
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#050814">
<title>Neden PassHolder? · PassHolder</title>
<link rel="icon" href="assets/mark.svg">
<link rel="stylesheet" href="assets/intro.css?v=<?=filemtime(__DIR__.'/assets/intro.css')?>">
<script src="assets/intro.js?v=<?=filemtime(__DIR__.'/assets/intro.js')?>" defer></script>
</head>
<body>
<header><?php brand()?><a class="skip" href="index.php?page=<?=$next?>">Tanıtımı geç <?=icon('arrow')?></a></header>
<main>
<section id="film" aria-label="Deniz’in hikâyesi">
    <div class="stage">
        <div class="copy">
            <div class="tag"><i></i> NEDEN PASSHOLDER?</div>
            <div id="story" aria-live="polite" aria-atomic="true">
            <?php foreach($chapters as $i=>[$name,$line,$accent,$body]):?>
                <div class="scene" <?=$i?'hidden':''?>><h1><?=e($line)?><br><em><?=e($accent)?></em></h1><p><?=e($body)?></p></div>
            <?php endforeach?>
            </div>
            <div class="links">
                <a class="primary" href="index.php?page=<?=$user?'vault':'register'?>"><?=$user?'Kasaya dön':'Hesap oluştur'?> <?=icon('arrow')?></a>
                <?php if(!$user):?><a href="index.php?page=login">Giriş yap</a><?php else:?><a href="#details">Ayrıntılar</a><?php endif?>
            </div>
        </div>
        <div class="screen" aria-hidden="true"><?php require __DIR__.'/story-art.php';?></div>
    </div>
    <div class="player" role="group" aria-label="Tanıtım kontrolleri">
        <button id="play" aria-label="Duraklat" title="Duraklat"><span id="glyph">Ⅱ</span></button>
        <div class="tracks">
        <?php foreach($chapters as $i=>$chapter):?>
            <button class="track" title="<?=e($chapter[0])?>" aria-label="<?=($i+1).'. '.e($chapter[0])?>"><span><i></i></span></button>
        <?php endforeach?>
        </div>
        <span id="time">0:00 / 0:36</span>
        <button id="replay" title="Baştan oynat" aria-label="Baştan oynat"><?=icon('refresh')?></button>
    </div>
    <a class="down" href="#details">Güvenlik ayrıntıları <?=icon('arrow')?></a>
</section>
<section id="details">
    <div class="tag">PASSHOLDER NASIL ÇALIŞIR?</div>
    <h2>Kasanın içinde neler oluyor?</h2>
    <div class="features">
        <article><?=icon('generator')?><h3>Her hesap için ayrı parola</h3><p>Tarayıcında 16–64 karakterli parolalar üret. Uzunluğu ve karakter türlerini seç. Dilersen kaydetmeden kopyala.</p></article>
        <article><?=icon('lock')?><h3>İki farklı koruma</h3><p>Giriş parolan için tek yönlü bir özet tutulur. Tekrar görmen gereken uygulama parolaları ise AES-256-GCM ile şifrelenir.</p></article>
        <article><?=icon('admin')?><h3>Yönetici ne görebilir?</h3><p>Panelde üyeler, istatistikler ve giriş olayları yer alır. Kasa parolaları listelenmez. Şifreleme anahtarı sunucudadır. Sunucuya tam erişimi olan biri kayıtları çözebilir.</p></article>
    </div>
    <aside><?=icon('brand')?><div><h3>Oturum güvenliği ayrı bir konudur</h3><p>PassHolder başka sitelerde çalınmış oturumları kapatamaz. Kendi oturumunda ise 5 dakika boyunca sunucuda işlem yapılmadığında tekrar giriş ister. Güvenlik ekranından diğer cihazlardaki oturumlarını kapatabilirsin.</p></div></aside>
    <div class="links"><a class="primary" href="index.php?page=<?=$next?>"><?=$cta?> <?=icon('arrow')?></a><a id="again" href="#film">Tanıtımı tekrar izle</a></div>
</section>
</main>
</body></html>
