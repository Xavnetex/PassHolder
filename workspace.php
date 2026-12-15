<?php
if(empty($user)) exit;
$uid=$user['id'];
$verified=$user['verified_at']?'Doğrulandı':'Doğrulanmadı';
if(in_array($page,['home','welcome','account'],true)){
    $total=q('SELECT COUNT(*) FROM hashes WHERE user_id=?',[$uid])->fetchColumn();
}
switch($page):
case 'welcome': ?>
<section class="welcome panel">
<?=icon('brand')?>
<h1>Hoş geldin, <?=e(explode('@',$user['email'])[0])?>!</h1>
<p>Güçlü parolalar oluştur ve dosyalarının değişip değişmediğini tarayıcında kontrol et.</p>
<div class="cards"><article><strong>24 karakter</strong>Parola üretici</article><article><strong><?=$total?> kayıt</strong>Kişisel hash arşivin</article><article><strong><?=$verified?></strong>E-posta adresin</article></div>
<a class="primary" href="?page=home">Kontrol paneline geç <?=icon('arrow')?></a>
</section>
<?php break;
case 'home': ?>
<p><?=e($user['email'])?> · E-posta durumu / <?=$verified?></p>
<div class="cards">
<?php foreach(['archive'=>"$total kayıt",'generator'=>'24 karakter','hash'=>'SHA-2'] as $slug=>$metric):?>
<a class="panel" href="?page=<?=$slug?>"><?=icon($slug)?><strong><?=$metric?></strong><?=$nav[$slug]?> <?=icon('arrow')?></a>
<?php endforeach?>
</div>
<section class="panel">
<div class="row"><h2>Son kayıtlar</h2><a href="?page=archive">Tümünü gör</a></div>
<?php $latest=q('SELECT label,filename,created_at FROM hashes WHERE user_id=? ORDER BY id DESC LIMIT 5',[$uid])->fetchAll();
if(!$latest):?><p>Henüz kayıt yok. <a href="?page=hash">İlk dosyanı seç</a></p><?php endif;
foreach($latest as $item):?><article class="row"><b><?=e($item['label'])?></b> <?=e($item['filename'])?> <small><?=e($item['created_at'])?> UTC</small></article><?php endforeach?>
</section>
<?php break;
case 'generator':?>
<section class="panel compact">
<h2>Güçlü parola oluştur</h2><p>24 karakterli parola yalnızca tarayıcında üretilir. Sayfadan ayrılmadan önce güvenli bir yere kaydet.</p>
<div id="generator"><?php passwordField('Üretilen parola',true)?></div>
</section>
<?php break;
case 'hash':?>
<section class="panel compact">
<?php form('add')?>
<label id="drop"><?=icon('upload')?>Dosyayı buraya bırak veya seç<small>En fazla 50 MB · Dosya tarayıcıda kalır</small><input type="file" id="file"></label>
<label>Algoritma<select id="algorithm"><option>SHA-256</option><option>SHA-384</option><option>SHA-512</option></select></label>
<small id="status" role="status">Dosya bekleniyor</small>
<label>Hash değeri<textarea readonly rows="3" id="digest" name="digest"></textarea></label>
<input type="hidden" name="filename" id="filename">
<div class="row"><button class="text copy" type="button"><?=icon('copy')?> Kopyala</button><a href="?page=compare">Hash karşılaştır</a></div>
<label>Kayıt başlığı<input name="label" id="label" maxlength="120" required></label>
<button id="save" disabled>Arşive kaydet</button></form></section>
<?php break;
case 'compare':?>
<section class="panel compact"><p>Dosyanın hash değerini güvenilir bir kaynaktan aldığın değerle karşılaştır.</p>
<label>Beklenen hash<textarea id="expected" rows="4"></textarea></label>
<label>Hesaplanan hash<textarea id="actual" rows="4"></textarea></label>
<button id="compare">Karşılaştır <?=icon('compare')?></button><output role="status"></output>
</section>
<?php break;
case 'archive':
$rows=q('SELECT id,label,filename,digest,created_at FROM hashes WHERE user_id=? ORDER BY id DESC',[$uid])->fetchAll(PDO::FETCH_ASSOC);?>
<section class="panel">
<div class="row"><input type="search" id="search" aria-label="Arşivde ara" placeholder="Dosya, başlık veya hash ara"><select id="filter" aria-label="Algoritma"><option value="">Tüm algoritmalar</option><option>SHA-256</option><option>SHA-384</option><option>SHA-512</option></select></div>
<?php foreach($rows as $r): $algo='SHA-'.(strlen($r['digest'])*4);?>
<article data-algo="<?=$algo?>">
<div class="row"><b><?=e($r['filename'])?></b><small><?=$algo?> · <?=e($r['created_at'])?> UTC</small><button class="text copy"><?=icon('copy')?> Kopyala</button></div>
<code><?=e($r['digest'])?></code>
<div class="row">
<?php form('edit')?><input type="hidden" name="id" value="<?=$r['id']?>"><input aria-label="Başlık" name="label" required maxlength="120" value="<?=e($r['label'])?>"><button class="quiet">Güncelle</button></form>
<?php form('delete')?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="danger">Sil</button></form>
</div></article>
<?php endforeach?>
<p id="empty" <?=$rows?'hidden':''?>><?=$rows?'Eşleşen kayıt yok.':'Henüz kayıt eklenmedi.'?></p>
</section>
<?php break;
case 'account':?>
<section class="panel compact">
<h2><?=e($user['email'])?></h2><p>Üyelik tarihi · <?=e($user['created_at'])?> UTC</p><p>Arşiv · <?=$total?> kayıt</p>
<p>E-posta · <?=$verified?></p>
<?php if(!$user['verified_at']):?><a class="primary" href="?page=verify">E-postamı doğrula <?=icon('mail')?></a><?php endif?>
</section>
<?php break;
case 'verify':?>
<section class="panel compact">
<p><?=e($user['email'])?> adresine gönderilen kodu 10 dakika içinde aynı tarayıcıda gir.</p>
<?php if(!mailReady()):?><p class="error">E-posta servisi henüz yapılandırılmadı.</p><?php endif?>
<?php form('send')?><button class="quiet" <?=mailReady()?'':'disabled'?>>Kod gönder</button></form>
<?php form('verify'); codeField(); submit('Doğrula')?>
</section>
<?php break;
case 'security':?>
<section class="panel compact"><h2>Parolanı değiştir</h2><p>Değişiklikten sonra diğer oturumların kapatılır.</p>
<?php form('change'); passwordField('Mevcut parola',false,'current'); passwordField('Yeni parola',true); submit('Parolayı güncelle')?>
</section>
<?php break;
case 'admin':
if($user['role']!=='admin') exit; ?>
<div class="cards">
<?php foreach(['Kullanıcı'=>'SELECT COUNT(*) FROM users','Hash kaydı'=>'SELECT COUNT(*) FROM hashes','Başarısız giriş (24 sa.)'=>"SELECT COUNT(*) FROM events WHERE kind='login_failed' AND created_at>=UTC_TIMESTAMP()-INTERVAL 1 DAY"] as $label=>$sql):?>
<div class="panel"><strong><?=q($sql)->fetchColumn()?></strong><?=$label?></div>
<?php endforeach?>
</div>
<section class="panel"><h2>Üyeler</h2>
<?php foreach(q('SELECT email,role,created_at,verified_at FROM users ORDER BY id DESC') as $row):?>
<article class="row"><?=e($row['email'])?> · <?=e($row['role'])?> · <?=$row['verified_at']?'Doğrulandı':'Bekliyor'?> <small><?=e($row['created_at'])?> UTC</small></article>
<?php endforeach?></section>
<section class="panel"><h2>Son 25 olay</h2>
<?php foreach(q('SELECT kind,created_at FROM events ORDER BY id DESC LIMIT 25') as $row):?>
<article class="row"><?=e($row['kind'])?> <small><?=e($row['created_at'])?> UTC</small></article>
<?php endforeach?></section>
<?php endswitch?>
