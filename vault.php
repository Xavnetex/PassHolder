<?php
declare(strict_types=1);

const SERVICES = [
    'instagram'=>'Instagram',
    'google'=>'Google',
    'spotify'=>'Spotify',
    'github'=>'GitHub',
    'netflix'=>'Netflix',
    'discord'=>'Discord',
    'linkedin'=>'LinkedIn',
    'x'=>'X',
    'gmail'=>'Gmail',
    'facebook'=>'Facebook',
    'apple'=>'Apple',
    'microsoft'=>'Microsoft',
    'youtube'=>'YouTube',
    'steam'=>'Steam',
    'tiktok'=>'TikTok',
    'amazon'=>'Amazon',
    'whatsapp'=>'WhatsApp',
    'telegram'=>'Telegram',
    'twitch'=>'Twitch',
    'pinterest'=>'Pinterest',
    'reddit'=>'Reddit',
    'snapchat'=>'Snapchat',
    'figma'=>'Figma',
    'notion'=>'Notion',
    'dropbox'=>'Dropbox',
    'slack'=>'Slack',
    'playstation'=>'PlayStation',
    'epicgames'=>'Epic Games',
    'riotgames'=>'Riot Games',
    'openai'=>'ChatGPT',
    'canva'=>'Canva',
    'adobe'=>'Adobe',
    'paypal'=>'PayPal',
    'protonmail'=>'Proton Mail',
    'microsoftoutlook'=>'Outlook',
    'gitlab'=>'GitLab',
    'airbnb'=>'Airbnb',
    'uber'=>'Uber',
    'roblox'=>'Roblox',
    'threads'=>'Threads',
    'mastodon'=>'Mastodon',
    'signal'=>'Signal',
    'patreon'=>'Patreon',
    'medium'=>'Medium',
    'soundcloud'=>'SoundCloud',
    'duolingo'=>'Duolingo',
    'udemy'=>'Udemy',
    'zoom'=>'Zoom',
    'trello'=>'Trello',
    'binance'=>'Binance',
    'ebay'=>'eBay',
    'etsy'=>'Etsy',
    'kick'=>'Kick',
    'bitbucket'=>'Bitbucket',
    'bluesky'=>'Bluesky',
];

function vaultKey(): string {
    global $c;
    $key=$c['vault_key']??'';
    if(!preg_match('/^[a-f0-9]{64}$/iD',$key)) fail('Vault key is not configured.');
    return hex2bin($key);
}

function sealItem(int $uid,string $service,string $account,string $value): string {
    $iv=random_bytes(12);
    $data=openssl_encrypt($value,'aes-256-gcm',vaultKey(),OPENSSL_RAW_DATA,$iv,$tag,
        json_encode([$uid,$service,$account],JSON_THROW_ON_ERROR));
    if($data===false) fail('Could not encrypt this password.');
    return $iv.$tag.$data;
}

function openItem(int $uid,array $row): string {
    $blob=$row['secret'];
    $value=openssl_decrypt(substr($blob,28),'aes-256-gcm',vaultKey(),OPENSSL_RAW_DATA,
        substr($blob,0,12),substr($blob,12,16),
        json_encode([$uid,$row['service'],$row['account']],JSON_THROW_ON_ERROR));
    if($value===false) fail('Could not open this entry.');
    return $value;
}

function vaultAction(string $action,int $uid): never {
    if($action==='vault_open'){
        if(time()-($_SESSION['confirmed']??0)>=CONFIRM_LIMIT){
            if(p('current')===''){http_response_code(428);exit;}
            verifyCurrentPassword($uid);
            $_SESSION['confirmed']=time();
        }
        rate('vault-open',(string)$uid,30,1);
    }
    if($action==='vault_purge') verifyCurrentPassword($uid);
    $id=(int)p('id');
    if($id || $action!=='vault_save'){
        $row=q('SELECT * FROM vault_items WHERE id=? AND user_id=?',[$id,$uid])->fetch();
        if(!$row || (bool)$row['deleted_at']!==in_array($action,['vault_restore','vault_purge'],true))
            fail('Entry not found.');
    }
    switch($action){
        case 'vault_open':
            $value=openItem($uid,$row);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($value,JSON_THROW_ON_ERROR);
            exit;
        case 'vault_star':
            q('UPDATE vault_items SET favorite=NOT favorite WHERE id=? AND user_id=?',[$id,$uid]);
            if(p('format')==='json'){
                header('Content-Type: application/json');
                echo json_encode((bool)q('SELECT favorite FROM vault_items WHERE id=? AND user_id=?',[$id,$uid])->fetchColumn());
                exit;
            }
            go('vault');
        case 'vault_delete':
            q('UPDATE vault_items SET deleted_at=UTC_TIMESTAMP() WHERE id=? AND user_id=?',[$id,$uid]);
            go('vault','Entry moved to Trash. You can restore it there.');
        case 'vault_restore':
            q('UPDATE vault_items SET deleted_at=NULL WHERE id=? AND user_id=?',[$id,$uid]);
            go('vault','Entry restored.');
        case 'vault_purge':
            q('DELETE FROM vault_items WHERE id=? AND user_id=? AND deleted_at IS NOT NULL',[$id,$uid]);
            go('trash','Entry permanently deleted.');
        case 'vault_save':
            $service=trim(p('service'));
            $account=trim(p('account'));
            $value=p('secret');
            $folder=trim(p('folder'));
            if(mb_strlen($folder)>40) fail('Folder names can contain up to 40 characters.');
            if($service==='' || $account==='' || mb_strlen($service)>80 || mb_strlen($account)>160)
                fail('Check the app name and username.');
            if($value==='' && $id) $value=openItem($uid,$row);
            if($value==='' || strlen($value)>1024) fail('Check the password.');
            $blob=sealItem($uid,$service,$account,$value);
            if($id) q('UPDATE vault_items SET service=?,account=?,secret=?,folder=?,updated_at=UTC_TIMESTAMP() WHERE id=? AND user_id=? AND deleted_at IS NULL',
                [$service,$account,$blob,$folder,$id,$uid]);
            else q('INSERT INTO vault_items(service,account,secret,user_id,folder,updated_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',
                [$service,$account,$blob,$uid,$folder]);
            go('vault','Password saved to your vault.');
        default: fail('Invalid action.');
    }
}

function appLogo(string $service): string {
    foreach(SERVICES as $slug=>$name){
        if(strcasecmp($name,$service)===0) return '<img alt="" src="assets/apps/'.$slug.'.svg">';
    }
    return icon('lock');
}

function folderNames(int $uid): array {
    $custom=q("SELECT DISTINCT folder FROM vault_items WHERE user_id=? AND deleted_at IS NULL AND folder<>'' ORDER BY folder",[$uid])->fetchAll(PDO::FETCH_COLUMN);
    return array_unique(array_merge(['Personal','Work','Social','Communication','Entertainment','Shopping','Finance','Gaming'],$custom));
}

function itemEditor(bool $generator,array $folders): void {
    form('vault_save'); ?>
    <input type="hidden" name="id" value="0">
    <div class="service-fields">
    <label>Application
        <span class="field"><span class="logo preview"><?=icon('lock')?></span>
        <input name="service" list="services" required maxlength="80" placeholder="Select or enter a name" autocomplete="off"></span>
    </label>
    <datalist id="services"><?php foreach(SERVICES as $slug=>$name):?>
        <option value="<?=e($name)?>" data-logo="<?=$slug?>"></option>
    <?php endforeach?></datalist>
    <div class="shortcuts"><?php foreach(array_slice(SERVICES,0,8) as $name):?>
        <button class="logo" type="button" title="<?=$name?>" aria-label="<?=$name?>"><?=appLogo($name)?></button>
    <?php endforeach?></div>
    <label>Username or email<input name="account" required maxlength="160" placeholder="you@example.com" autocomplete="off"></label>
    <label>Folder <input name="folder" list="folders" maxlength="40" placeholder="Select or create a folder" autocomplete="off"></label>
    <datalist id="folders"><?php foreach($folders as $folder):?><option value="<?=e($folder)?>"></option><?php endforeach?></datalist>
    </div>
    <div class="pw" <?=$generator?'id="generator"':''?>>
        <label for="secret"><?=$generator?'Generated password':'Password'?></label>
        <div class="field"><?=icon('lock')?><input type="password" name="secret" id="secret" required maxlength="256" autocomplete="new-password" placeholder="Enter or generate a password">
        <button class="eye" type="button" aria-label="Show password"><?=icon('eye')?></button></div>
        <meter min="0" max="5" value="0"></meter><small class="strength"></small>
        <div class="row"><button class="text generate" type="button"><?=icon('refresh')?> <?=$generator?'Regenerate':'Generate password'?></button>
        <button class="text copy" type="button"><?=icon('copy')?> Copy</button></div>
        <?php if($generator):?>
        <label class="length">Length <output id="size">24</output>
        <input type="range" min="16" max="64" value="24" id="length"></label>
        <div class="options"><?php foreach(['Uppercase','Lowercase','Numbers','Symbols'] as $text):?>
            <label><input type="checkbox" checked><?=$text?></label>
        <?php endforeach?></div>
        <?php endif?>
    </div>
    <button>Save to vault <?=icon('arrow')?></button></form>
<?php }

function renderTrash(int $uid): void {
    $rows=q('SELECT id,service,account,deleted_at FROM vault_items WHERE user_id=? AND deleted_at IS NOT NULL ORDER BY deleted_at DESC',[$uid])->fetchAll();
    ?>
    <section class="panel">
    <h2><?=count($rows)?> entries</h2><p>You can restore these entries until you permanently delete them.</p>
    <?php foreach($rows as $row):?>
    <article class="row trash-item">
        <span class="logo"><?=appLogo($row['service'])?></span>
        <div><b><?=e($row['service'])?></b><small><?=e($row['account'])?> · <?=e($row['deleted_at'])?> UTC</small></div>
        <?php form('vault_restore')?><input type="hidden" name="id" value="<?=$row['id']?>"><button class="quiet"><?=icon('restore')?> Restore</button></form>
        <?php form('vault_purge')?><input type="hidden" name="id" value="<?=$row['id']?>"><button class="danger">Delete permanently</button></form>
    </article>
    <?php endforeach?>
    <a class="back" href="?page=vault">Back to vault <?=icon('arrow')?></a>
    </section>
<?php }

function renderVault(int $uid,bool $generator): void {
    $folders=folderNames($uid);
    if($generator){ ?>
        <h1>Password generator</h1>
        <section class="panel compact editor"><p>Generated in your browser. You can copy the password without adding account details.</p>
        <?php itemEditor(true,$folders);?></section>
    <?php return; }
    $items=q('SELECT id,service,account,favorite,folder,updated_at FROM vault_items WHERE user_id=? AND deleted_at IS NULL ORDER BY favorite DESC,id DESC',[$uid])->fetchAll(PDO::FETCH_ASSOC);
    $used=array_unique(array_filter(array_column($items,'folder'),'strlen'));
    natcasesort($used);
    ?>
    <section class="vault-head">
        <div><small><?=icon('lock')?> PRIVATE VAULT</small><h1>My passwords</h1>
        <p><b><?=count($items)?></b> entries <i></i> <b id="favorite-count"><?=array_sum(array_column($items,'favorite'))?></b> favorites <i></i> <b><?=count($used)?></b> folders</p>
        <button id="new-item"><?=icon('plus')?> Add password</button>
        <a href="?page=generator"><?=icon('generator')?> Generate password</a></div>
        <img src="assets/gold.svg" class="hero-safe" alt="">
    </section>
    <div class="tools">
        <div class="tabs"><button aria-pressed="true" id="all-items">All</button><button aria-pressed="false" id="stars"><?=icon('star')?> Favorites</button></div>
        <div class="filters">
        <select id="folder-filter" aria-label="Filter by folder"><option value="">All folders</option>
        <option value="-">Unfiled</option>
        <?php foreach($used as $folder):?><option value="+<?=e($folder)?>"><?=e($folder)?></option><?php endforeach?></select>
        <select id="order" aria-label="Sort by"><option value="pinned">Favorites first</option><option value="recent">Last updated</option><option value="name">A → Z</option><option value="old">Oldest first</option></select>
        <div class="tabs mode"><button id="grid" title="Grid view" aria-pressed="true"><?=icon('home')?></button><button id="list" title="List view" aria-pressed="false"><?=icon('list')?></button></div>
        </div>
    </div>
    <div class="entries">
    <?php foreach($items as $item):
        $name=e($item['service']); $star=(bool)$item['favorite'];?>
        <article class="entry" data-id="<?=$item['id']?>" data-star="<?=(int)$star?>" data-folder="<?=e($item['folder'])?>" data-date="<?=e($item['updated_at']??'')?>">
            <div class="identity"><span class="logo"><?=appLogo($item['service'])?></span>
                <div><h2><?=$name?></h2><button class="tool account-copy" title="Copy username"><small><?=e($item['account'])?></small><?=icon('copy')?></button></div>
                <?php form('vault_star')?><input type="hidden" name="id" value="<?=$item['id']?>">
                <button class="tool star" aria-pressed="<?=$star?'true':'false'?>" title="<?=$star?'Remove from favorites':'Add to favorites'?>"><?=icon('star')?></button></form>
            </div>
            <div class="masked"><output>••••••••••••</output>
            <button class="tool reveal" title="Show password"><?=icon('eye')?></button>
            <button class="tool duplicate" title="Copy password"><?=icon('copy')?></button></div>
            <div class="bottom"><small><?=icon('folder')?> <?=e($item['folder']===''?'Unfiled':$item['folder'])?></small>
            <button class="tool edit" title="Edit"><?=icon('edit')?></button>
            <?php form('vault_delete')?><input type="hidden" name="id" value="<?=$item['id']?>"><button class="tool remove" title="Move to trash"><?=icon('trash')?></button></form></div>
        </article>
    <?php endforeach?>
    </div>
    <section class="empty panel" <?=count($items)?'hidden':''?>>
        <?php if(!$items):?><div class="samples"><?php foreach(array_slice(SERVICES,0,5) as $name):?><button class="logo" title="<?=$name?>" aria-label="<?=$name?> add"><?=appLogo($name)?></button><?php endforeach?></div>
        <h2>Add your first account</h2><p>Choose an app or type the name of another service.</p>
        <button class="quiet" id="start"><?=icon('plus')?> New entry</button>
        <?php else:?><h2>No matching entries</h2><p>Try another app, username or folder.</p><button id="reset-filters" class="quiet">Clear filters</button><?php endif?>
    </section>
    <dialog class="editor" aria-labelledby="editor-title">
        <div class="row"><h2 id="editor-title">Add password</h2><button type="button" class="tool" id="close-editor" aria-label="Close"><?=icon('close')?></button></div>
        <?php itemEditor(false,$folders);?>
    </dialog>
<?php }
