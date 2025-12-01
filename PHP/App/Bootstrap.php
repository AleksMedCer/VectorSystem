<?php
require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/session_boot.php';

spl_autoload_register(function(string $class){
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $rel = str_replace('\\','/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/' . $rel . '.php';
    if (is_file($file)) require_once $file;
});

if (!function_exists('ahora')) {
    function ahora(): DateTimeImmutable {
      // Si no está definida la constante APP_TZ, usamos UTC por defecto para evitar warnings
      $tz = defined('APP_TZ') ? APP_TZ : 'UTC';
      return new DateTimeImmutable('now', new DateTimeZone($tz));
    }
}
