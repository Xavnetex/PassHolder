<?php
if(empty($user)) exit;
$uid=$user['id'];
$verified=$user['verified_at']?'Verified':'Unverified';
if(in_array($page,['home','welcome','account'],true)){
    $total=q('SELECT COUNT(*) FROM hashes WHERE user_id=?',[$uid])->fetchColumn();
}
switch($page):
case 'welcome': ?>
<section class="welcome panel">
<?=icon('brand')?>
<h1>Welcome, <?=e(explode('@',$user['email'])[0])?>!</h1>
<p>Generate passwords and verify file integrity in your browser.</p>
<div class="cards"><article><strong>24 characters</strong>Password generator</article><article><strong><?=$total?> entries</strong>Personal hash archive</article><article><strong><?=$verified?></strong>Email address</article></div>
<a class="primary" href="?page=home">Open dashboard <?=icon('arrow')?></a>
</section>
<?php break;
case 'home':
$stats=q('SELECT COUNT(*) AS n, COALESCE(SUM(favorite),0) AS stars, COUNT(DISTINCT NULLIF(folder,?)) AS folders FROM vault_items WHERE user_id=? AND deleted_at IS NULL',['',$uid])->fetch(); ?>
<p><?=e($user['email'])?> · Email status / <?=$verified?></p>
<div class="cards">
<?php foreach(['vault'=>$stats['n'].' passwords','generator'=>'16–64 characters','archive'=>"$total entries"] as $slug=>$metric):?>
<a class="panel" href="?page=<?=$slug?>"><?=icon($slug)?><strong><?=$metric?></strong><?=$nav[$slug]?> <?=icon('arrow')?></a>
<?php endforeach?>
</div>
<section class="panel">
<div class="row"><h2>My vault</h2><a href="?page=vault">Open passwords <?=icon('arrow')?></a></div>
<p><?=$stats['stars']?> favorites · <?=$stats['folders']?> folders</p>
<?php foreach(q("SELECT folder,COUNT(*) AS n FROM vault_items WHERE user_id=? AND deleted_at IS NULL GROUP BY folder ORDER BY n DESC",[$uid]) as $group):?>
<article class="row"><b><?=icon('folder')?> <?=e($group['folder']===''?'Unfiled':$group['folder'])?></b><span class="badge"><?=$group['n']?> entries</span></article>
<?php endforeach?>
</section>
<section class="panel">
<div class="row"><h2>Recent files</h2><a href="?page=archive">View all</a></div>
<?php $latest=q('SELECT label,filename,created_at FROM hashes WHERE user_id=? ORDER BY id DESC LIMIT 5',[$uid])->fetchAll();
if(!$latest):?><p>No entries yet. <a href="?page=hash">Select your first file</a></p><?php endif;
foreach($latest as $item):?><article class="row"><b><?=e($item['label'])?></b> <?=e($item['filename'])?> <small><?=e($item['created_at'])?> UTC</small></article><?php endforeach?>
</section>
<?php break;
case 'trash':
    renderTrash((int)$uid);
    break;
case 'vault':
case 'generator':
    renderVault((int)$uid,$page==='generator');?>
<?php break;
case 'hash':?>
<section class="panel compact">
<?php form('add')?>
<label id="drop"><?=icon('upload')?>Choose a file or drop it here<small>Up to 50 MB · Files stay in your browser</small><input type="file" id="file"></label>
<label>Algorithm<select id="algorithm"><option>SHA-256</option><option>SHA-384</option><option>SHA-512</option></select></label>
<small id="status" role="status">Waiting for a file</small>
<label>Hash value<textarea readonly rows="3" id="digest" name="digest"></textarea></label>
<input type="hidden" name="filename" id="filename">
<div class="row"><button class="text copy" type="button"><?=icon('copy')?> Copy</button><a href="?page=compare">Compare hashes</a></div>
<label>Entry label<input name="label" id="label" maxlength="120" required></label>
<button id="save" disabled>Save to archive</button></form></section>
<?php break;
case 'compare':?>
<section class="panel compact"><p>Compare the file hash with a value from a trusted source.</p>
<label>Expected hash<textarea id="expected" rows="4"></textarea></label>
<label>Calculated hash<textarea id="actual" rows="4"></textarea></label>
<button id="compare">Compare <?=icon('compare')?></button><output role="status"></output>
</section>
<?php break;
case 'archive':
$rows=q('SELECT id,label,filename,digest,created_at FROM hashes WHERE user_id=? ORDER BY id DESC',[$uid])->fetchAll(PDO::FETCH_ASSOC);?>
<section class="panel">
<div class="row"><input type="search" id="search" aria-label="Search archive" placeholder="File, label or hash"><select id="filter" aria-label="Algorithm"><option value="">All algorithms</option><option>SHA-256</option><option>SHA-384</option><option>SHA-512</option></select></div>
<?php foreach($rows as $r): $algo='SHA-'.(strlen($r['digest'])*4);?>
<article data-algo="<?=$algo?>">
<div class="row"><b><?=e($r['filename'])?></b><small><?=$algo?> · <?=e($r['created_at'])?> UTC</small><button class="text copy"><?=icon('copy')?> Copy</button></div>
<code><?=e($r['digest'])?></code>
<div class="row">
<?php form('edit')?><input type="hidden" name="id" value="<?=$r['id']?>"><input aria-label="Label" name="label" required maxlength="120" value="<?=e($r['label'])?>"><button class="quiet">Update</button></form>
<?php form('delete')?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="danger">Delete</button></form>
</div></article>
<?php endforeach?>
<p id="empty" <?=$rows?'hidden':''?>><?=$rows?'No matches.':'No entries yet.'?></p>
</section>
<?php break;
case 'account':?>
<section class="panel compact">
<h2><?=e($user['email'])?></h2><p>Member since · <?=e($user['created_at'])?> UTC</p><p>Archive · <?=$total?> entries</p>
<p>Email · <?=$verified?></p>
<a href="index.php?page=intro">Why PassHolder? <?=icon('arrow')?></a>
<?php if(!$user['verified_at']):?><a class="primary" href="?page=verify">Verify my email <?=icon('mail')?></a><?php endif?>
</section>
<?php break;
case 'verify':?>
<section class="panel compact">
<p><?=e($user['email'])?> · Enter the code sent to this address within 10 minutes in this browser.</p>
<?php if(!mailReady()):?><p class="error">Email delivery is not configured yet.</p><?php endif?>
<?php form('send')?><button class="quiet" <?=mailReady()?'':'disabled'?>>Send code</button></form>
<?php form('verify'); codeField(); submit('Verify')?>
</section>
<?php break;
case 'security':?>
<section class="panel compact"><h2><?=icon('brand')?> Two-step verification</h2>
<?php if(presentationMode($user)):?>
<p>Two-step verification is temporarily paused for this account in local demo mode.</p>
<?php else:?>
<p>Active on every sign-in. Keep your recovery codes offline. To replace a lost authenticator, use a recovery code after entering your password and pair your new device.</p>
<?php endif?></section>
<section class="panel compact">
<h2><?=icon('lock')?> Session protection</h2>
<p>Your vault locks after 5 minutes without a server request or 4 hours after sign-in. After 2 minutes, viewing or copying a password requires confirmation.</p>
<p>Sign out on other devices while keeping this session active.</p>
<?php form('revoke_sessions')?><label>Sign-in password<input type="password" name="current" autocomplete="current-password" required maxlength="72"></label><?php submit('Sign out other sessions')?>
</section>
<section class="panel compact"><h2>Change password</h2><p>Changing your password ends all other sessions.</p>
<?php form('change'); passwordField('Current password',false,'current'); passwordField('New password',true); submit('Update password')?>
</section>
<?php break;
case 'admin':
if($user['role']!=='admin') exit;
$events=['login'=>'Signed in','login_failed'=>'Failed sign-in','change'=>'Password changed','reset'=>'Password reset','verified'=>'Email verified'];
$events['revoked']='Other sessions signed out';
?>
<div class="cards">
<?php foreach(['Members'=>'SELECT COUNT(*) FROM users','Vault entries'=>'SELECT COUNT(*) FROM vault_items WHERE deleted_at IS NULL','Failed sign-ins (24h)'=>"SELECT COUNT(*) FROM events WHERE kind='login_failed' AND created_at>=UTC_TIMESTAMP()-INTERVAL 1 DAY"] as $label=>$sql):?>
<div class="panel"><span class="badge"><?=e($label)?></span><strong><?=q($sql)->fetchColumn()?></strong></div>
<?php endforeach?>
</div>
<section class="panel"><div class="row"><h2>Members</h2><input type="search" id="members-search" placeholder="Email or role" aria-label="Search members"></div>
<?php foreach(q('SELECT email,role,created_at,verified_at FROM users ORDER BY id DESC') as $row):?>
<article class="row member"><span class="avatar"><?=e(strtoupper($row['email'][0]))?></span>
<div><b><?=e($row['email'])?></b><small>Joined · <?=e(substr($row['created_at'],0,10))?></small></div>
<small><?=$row['verified_at']?'Verified':'Pending verification'?></small>
<span class="badge"><?=$row['role']==='admin'?'Administrator':'Member'?></span></article>
<?php endforeach?><p id="members-empty" hidden>No members found.</p></section>
<section class="panel"><h2>Latest 25 events</h2>
<?php foreach(q('SELECT kind,created_at FROM events ORDER BY id DESC LIMIT 25') as $row):?>
<article class="row"><?=e($events[$row['kind']]??$row['kind'])?> <small><?=e($row['created_at'])?> UTC</small></article>
<?php endforeach?></section>
<?php endswitch?>
