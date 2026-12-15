<?php if(!isset($page)) exit; ?>
<main class="entrance">
<section class="access">
<header><?php brand(); theme()?></header>
<div class="box">
<?php if($page==='intro'):?>
<div class="eyebrow">OUR APPROACH</div>
<h1>Why PassHolder?</h1>
<p>Generate a different password for every account. Keep them together in a vault protected by two-step verification.</p>
<p>Saved passwords use AES-256-GCM encryption. Administrators see activity and counts, never passwords in the dashboard. The server holds the encryption key.</p>
<a class="primary" href="?page=<?=$user?'vault':'login'?>"><?=$user?'Back to vault':'Sign in'?> <?=icon('arrow')?></a>
<?php elseif($page==='factor'):
    $pending=$_SESSION['pending'];
    $setup=isset($pending['seed']);?>
<div class="eyebrow">STEP 02 / 02</div>
<h1><?=$title?></h1>
<?php notices();?>
<?php if($setup):
    $key=base32Seed($pending['seed']);
    $uri='otpauth://totp/PassHolder:'.rawurlencode($pending['email']).'?secret='.$key.'&issuer=PassHolder&algorithm=SHA1&digits=6&period=30';?>
<p>Set up your authenticator in private. Stop sharing your screen before revealing the QR and recovery codes.</p>
<details class="private-setup">
<summary>Show setup and recovery codes</summary>
<p>Scan the QR code in your authenticator app. Store all six recovery codes offline. Each can be used once to pair a replacement device.</p>
<div class="pair">
<canvas id="qr" data-uri="<?=e($uri)?>" aria-label="Authenticator setup QR code"></canvas>
<div><b>Recovery codes</b><div class="codes"><?php foreach($pending['codes'] as $backup):?><span><?=e($backup)?></span><?php endforeach?></div></div>
</div>
<details><summary>Enter a setup key manually</summary><code><?=e($key)?></code></details>
</details>
<?php else:?>
<p>Enter the six-digit code from your authenticator app for <?=e($pending['email'])?>.</p>
<?php endif?>
<?php form('factor')?>
<?php if($setup):?><label class="saved"><input type="checkbox" name="saved" value="yes" required>I saved my recovery codes.</label><?php endif?>
<label><span id="code-label">Authenticator code</span><input id="otp" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" pattern="[0-9]{6}" maxlength="6" required></label>
<?php if(!$setup):?><button class="text" id="recover" type="button">Use a recovery code</button><?php endif?>
<?php submit('Verify and unlock'); form('cancel')?><button class="text cancel" data-expires="<?=$pending['expires']?>">Back to sign in</button></form>
<?php else:?>
<div class="eyebrow"><?=match($page){'login'=>'PRIVATE ACCESS','register'=>'NEW MEMBERSHIP',default=>'ACCOUNT RECOVERY'}?></div>
<h1><?=match($page){'login'=>'Welcome back','register'=>'Create your vault',default=>$title}?></h1>
<p><?=match($page){
'login'=>'Sign in to your personal vault.',
'register'=>'Pair an authenticator app when you first sign in.',
'forgot'=>'Enter your email to request a reset code.',
'reset'=>'Your email code is valid for 10 minutes.'
}?></p>
<?php notices(); form($page)?>
<label>Email address<span class="field"><?=icon('mail')?><input type="email" name="email" placeholder="you@example.com" autocomplete="username" required value="<?=e($page==='reset'?($_SESSION['reset_email']??''):p('email'))?>"></span></label>
<?php if($page==='reset') codeField();
if($page!=='forgot') passwordField($page==='reset'?'New password':'Password',$page!=='login');
if($page==='login'):?><a class="forgot" href="?page=forgot">Forgot password?</a><?php endif;
submit(match($page){'login'=>'Continue','forgot'=>'Send code',default=>$title});?>
<?php if($page==='login'):?><p class="center">New to PassHolder? <a href="?page=register">Create an account</a></p>
<?php else: ?><p class="center"><a href="?page=login">Back to sign in</a><?php if($page==='forgot'):?> · <a href="?page=reset">I have a code</a><?php elseif($page==='reset'):?> · <a href="?page=forgot">Request a new code</a><?php endif?></p><?php endif?>
<?php endif?>
</div>
<footer><?=icon('lock')?> <?=presentationMode()?'Local demo mode · Selected accounts use password only':'Two-step verification required'?></footer>
</section>
<section class="cinema" aria-label="Why PassHolder?">
<div class="film-title"><span>WHY PASSHOLDER?</span><button class="tool" id="motion" type="button" aria-label="Pause animation">Ⅱ</button></div>
<div class="movie">
<img class="poster" src="assets/gold.svg" alt="">
<canvas id="movie" aria-label="A black-gloved hand tries to turn the gold dial of a vault surrounded by diamonds and gold. The vault stays locked."></canvas>
</div>
<div class="caption">
<div class="film-message" id="caption">One unique password for every account</div>
<blockquote>The only thing more important than earning something is <em>not losing what you’ve earned.</em></blockquote>
<div class="progress" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
</div>
</section>
</main>
