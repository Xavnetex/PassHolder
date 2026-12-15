<?php
function icon(string $key): string {
    $shapes=[
        'trash'=>'M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7',
        'folder'=>'M3 6q0-2 2-2h5l2 3h7q2 0 2 2v9q0 2-2 2H5q-2 0-2-2Z',
        'list'=>'M3 5h1m4 0h13M3 12h1m4 0h13M3 19h1m4 0h13',
        'admin'=>'M15 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M3 21a8 7 0 0 1 16 0M18 5q6 3 0 7m2 3 2 4',
        'menu'=>'M3 6h18M3 12h18M3 18h18',
        'restore'=>'M3 4v6h6M3 10a9 9 0 1 1 2 8M12 7v5l3 2',
        'vault'=>'M5 3h14q2 0 2 2v14q0 2-2 2H5q-2 0-2-2V5q0-2 2-2 M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M12 8V6m0 10v2M8 12H6m10 0h2',
        'star'=>'m12 2 3 6.5 7 1-5 5 1.2 7L12 18l-6.2 3.5L7 14.5l-5-5 7-1Z',
        'plus'=>'M5 12h14M12 5v14',
        'search'=>'M18 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M16 16l6 6',
        'edit'=>'M4 16 16 4l4 4L8 20l-5 1Z M13 7l4 4',
        'close'=>'m6 6 12 12M6 18 18 6',
        'brand'=>'M12 2 3 6v6q0 6 9 10 9-4 9-10V6Z M12 10v5 M12 9a1 1 0 1 1 0 2 1 1 0 1 1 0-2',
        'mail'=>'M2 5h20v14H2z M2 6l10 7L22 6',
        'lock'=>'M5 10h14v11H5z M8 10V7a4 4 0 1 1 8 0v3 M12 15v2',
        'eye'=>'M2 12q10-16 20 0-10 16-20 0 M15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        'arrow'=>'M4 12h16m-6-6 6 6-6 6',
        'theme'=>'M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1 1m12 12 1 1M5 19l1-1M18 6l1-1',
        'moon'=>'M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z',
        'home'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'hash'=>'M10 3 6 21M18 3l-4 18M3 9h18M3 15h18',
        'archive'=>'M3 4h18v5H3zM5 9v11h14V9M10 13h4',
        'generator'=>'M14 9a6 6 0 1 1-5-6 6 6 0 0 1 5 6ZM13 13l8 8m-4-4 3-3',
        'account'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0',
        'exit'=>'M10 4H4v16h6M9 12h12m-5-5 5 5-5 5',
        'upload'=>'M12 16V3M6 9l6-6 6 6M4 16v5h16v-5',
        'copy'=>'M9 9h12v12H9zM5 15H3V3h12v2',
        'compare'=>'M3 7h17l-4-4M21 17H4l4 4',
        'refresh'=>'M20 10a8 8 0 1 0-1 7M20 4v6h-6'
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'.($shapes[$key]??$shapes['brand']).'"/></svg>';
}
function form(string $action): void { ?>
    <form method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="<?=$action?>">
<?php }
function passwordField(string $label='Password',bool $new=false,string $name='password'): void { ?>
    <div class="pw">
    <label for="<?=$name?>"><?=$label?></label>
    <div class="field"><?=icon('lock')?><input id="<?=$name?>" name="<?=$name?>" type="password" <?=$new?'minlength="16"':''?> required autocomplete="<?=$new?'new-password':'current-password'?>" placeholder="<?=$new?'At least 16 characters':'Enter your password'?>"><button type="button" class="eye" aria-label="Show password"><?=icon('eye')?></button></div>
    <?php if($new):?><meter min="0" max="5" value="0"></meter><small class="strength"></small>
    <div class="row"><button class="text generate" type="button"><?=icon('refresh')?> Generate password</button><button class="text copy" type="button"><?=icon('copy')?> Copy</button></div><?php endif?>
    </div>
<?php }
function codeField(): void { ?>
    <label>One-time code<input name="code" required maxlength="16" minlength="16" autocomplete="one-time-code" placeholder="16-character code"></label>
<?php }
function submit(string $title):void { ?><button><?=$title?> <?=icon('arrow')?></button></form><?php }
function brand():void { ?><a class="brand" href="index.php"><img src="assets/gold.svg" width="42" height="42" alt="">PassHolder</a><?php }
function theme():void { ?><button class="theme" type="button" title="Switch theme" aria-label="Switch theme"><?=icon('theme').icon('moon')?></button><?php }
function notices():void { global $msg,$error;
    if($msg) echo '<p class="notice" role="status">'.e($msg).'</p>';
    if($error) echo '<p class="error" role="alert">'.e($error).'</p>';
}
