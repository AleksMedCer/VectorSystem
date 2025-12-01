<?php
declare(strict_types=1);

/*
 * VectorSystem · status.php
 * - Muestra estado de sesión, base de datos y endpoints críticos
 * - Incluye Plantillas/listar.php y Encuestas/listar.php
 */
header('Content-Type: application/json; charset=utf-8');

$BASE_DIR = __DIR__;

function ok(bool $b){ return $b ? 'ok' : 'fail'; }

function http_head_code(string $url): array {
  // Usa get_headers para leer código HTTP
  $out = ['url'=>$url,'exists'=>false,'code'=>0,'status'=>null,'ok'=>false];
  try {
    $h = @get_headers($url, 1);
    if (!$h || !is_array($h)) return $out;
    $statusLine = is_array($h[0] ?? null) ? ($h[0][0] ?? '') : ($h[0] ?? '');
    if (preg_match('#HTTP/\d\.\d\s+(\d+)\s+(.*)$#i', $statusLine, $m)) {
      $out['code']   = (int)$m[1];
      $out['status'] = trim($m[2]);
      $out['ok']     = ($out['code']>=200 && $out['code']<300);
      $out['exists'] = true;
    }
  } catch (Throwable $e) { /* ignore */ }
  return $out;
}

function file_ok(string $path): bool {
  return file_exists($path) && is_file($path);
}

/* ==== 1) DB ==== */
require_once $BASE_DIR . '/db.php';
$db_ok = true; $db_err = null; $counts = [];
try {
  $pdo = db();
  foreach ([
    'usuarios','roles','usuarios_roles','encuestas',
    'plantillas','plantilla_preguntas','plantilla_opciones',
    'respuestas_encuesta','respuestas_detalle','usuarios_finales'
  ] as $t) {
    try {
      $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    } catch (Throwable $e) {
      $counts[$t] = -1;
    }
  }
} catch (Throwable $e) {
  $db_ok  = false;
  $db_err = $e->getMessage();
}

/* ==== 2) Sesión / whoami ==== */
@session_start();
$who = null;
$session_ok = false;
try {
  $whoami_path = $BASE_DIR . '/Auth/whoami.php';
  $session_ok  = isset($_SESSION) && is_array($_SESSION);
  // No invocamos el PHP: leemos directamente de la sesión
  $u = $_SESSION['user'] ?? ($_SESSION['usuario'] ?? null);
  if ($u) {
    $roles = $u['roles'] ?? [];
    if (is_string($roles)) $roles = [$roles];
    $roles = array_map('strtolower', $roles);
    $who = ['user_id'=>$u['id'] ?? null, 'roles'=>$roles];
  }
} catch (Throwable $e) {
  $session_ok = false;
}



/* ==== 3) Archivos críticos ==== */
$files = [
  ['group'=>'Auth',       'path'=>'Auth/login.php'],
  ['group'=>'Auth',       'path'=>'Auth/logout.php'],
  ['group'=>'Auth',       'path'=>'Auth/whoami.php'],
  ['group'=>'Encuestas',  'path'=>'Encuestas/crear_con_preguntas.php'],
  ['group'=>'Encuestas',  'path'=>'Encuestas/listar.php'],        // <— NUEVO
  ['group'=>'Encuestas',  'path'=>'Encuestas/eliminar.php'],
  ['group'=>'Encuestas',  'path'=>'Encuestas/publicar.php'],
  ['group'=>'Plantillas', 'path'=>'Plantillas/listar.php'],       // <— NUEVO
  ['group'=>'Reportes',   'path'=>'Reportes/resumen_totales.php'],
  ['group'=>'Reportes',   'path'=>'Reportes/graficas_basicas.php'],
  ['group'=>'Reportes',   'path'=>'Reportes/totales.php'],
  ['group'=>'Dashboard',  'path'=>'Dashboard/ultimos_10_respondientes.php'],
  ['group'=>'Gerente',    'path'=>'Gerente/listar_vigentes_propias.php'],
  ['group'=>'Gerente',    'path'=>'Gerente/resumen_propios.php'],
  ['group'=>'Gerente',    'path'=>'Gerente/graficas_propias.php'],
  ['group'=>'Gerente',    'path'=>'Gerente/ultimos_10_propios.php'],
  ['group'=>'Admin',      'path'=>'Admin/usuarios_listar.php'],
  ['group'=>'Admin',      'path'=>'Admin/usuarios_crear.php'],
  ['group'=>'Admin',      'path'=>'Admin/usuarios_asignar_rol.php'],
  ['group'=>'Admin',      'path'=>'Admin/usuarios_eliminar.php'],
  ['group'=>'Public',     'path'=>'../public/encuesta.php'],
  ['group'=>'Plantillas','path'=>'Plantillas/listar.php'],
  ['group'=>'Encuestas','path'=>'Encuestas/asignar_plantilla.php'],
  ['group'=>'Encuestas','path'=>'Encuestas/quitar_plantilla.php'],
];

$base_http = (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'])
  ? ( (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on') ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . '/VectorSystem/PHP/Api'
  : 'http://localhost/VectorSystem/PHP/Api';

$files_out = [];
foreach ($files as $f) {
  $abs = $BASE_DIR . '/' . $f['path'];
  $exists = file_ok($abs);
  $entry = [
    'group'  => $f['group'],
    'path'   => $f['path'],
    'exists' => $exists,
  ];
  // Sólo chequeo HTTP para rutas bajo Api (no ../public)
  if (strpos($f['path'], '../') === false) {
    $url = $base_http . '/' . str_replace('\\','/',$f['path']);
    $h   = http_head_code($url);
    $entry['url']    = $h['url'];
    $entry['code']   = $h['code'];
    $entry['status'] = $h['status'];
    $entry['ok']     = $h['ok'];
  } else {
    // público
    $pub = str_replace('/PHP/Api', '/public', $base_http);
    $url = $pub . '/encuesta.php';
    $h   = http_head_code($url);
    $entry['url']    = $h['url'];
    $entry['code']   = $h['code'];
    $entry['status'] = $h['status'];
    $entry['ok']     = $h['ok'];
  }
  $files_out[] = $entry;
}

/* ==== 4) Salida ==== */
echo json_encode([
  'ok'       => true,
  'time_ms'  => round( (microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000, 1 ),
  'server'   => [
    'php_version' => PHP_VERSION,
    'api_url'     => $base_http,
    'public_url'  => str_replace('/PHP/Api','/public',$base_http),
  ],
  'session'  => [
    'ok'  => $session_ok,
    'who' => $who,
  ],
  'database' => [
    'ok'    => $db_ok,
    'error' => $db_err,
    'counts'=> $counts,
  ],
  'files'    => $files_out,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
