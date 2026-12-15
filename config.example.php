<?php
// Yalnızca örnek değerler. Özel ayarları config.php dosyasına yazın.
return [
    'local_only'=>true,
    'session_dir'=>'', // Web dizini dışında, yalnızca PHP kullanıcısına açık klasör
    'vault_key'=>'', // 32 rastgele bayt, hex biçiminde
    'dsn'=>'mysql:host=127.0.0.1;dbname=securehash;charset=utf8mb4',
    'db_user'=>'passholder_app',
    'db_password'=>'',
    'smtp_user'=>'',
    'smtp_password'=>'',
];
