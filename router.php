<?php
// PHP yerel sunucusunda yalnızca giriş noktası ve statik arayüz dosyaları sunulur.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = explode('?',$_SERVER['REQUEST_URI'],2)[0];
if ($path === '/' || $path === '/index.php') {
    require __DIR__.'/index.php';
    exit;
}
if (is_string($path) && preg_match('~^/assets/(?:apps/|fonts/)?[A-Za-z0-9_-]+\.(?:svg|woff2|js|css)$~D', $path)
    && is_file(__DIR__.$path)) {
    header('X-Content-Type-Options: nosniff');
    header('Cross-Origin-Resource-Policy: same-origin');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    $type=match(pathinfo($path,PATHINFO_EXTENSION)){
        'js'=>'application/javascript; charset=utf-8',
        'css'=>'text/css; charset=utf-8',
        'svg'=>'image/svg+xml',
        'woff2'=>'font/woff2'
    };
    header('Content-Type: '.$type);
    readfile(__DIR__.$path);
    exit;
}
http_response_code(404);
exit;
