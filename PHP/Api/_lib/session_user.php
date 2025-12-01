<?php
// VectorSystem/php/api/_lib/session_user.php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

/** localizar db.php (tu conexión general en PHP/Api/db.php) */
function _vs_find_db(): ?string {
  $c = [
    __DIR__.'/../../../PHP/Api/db.php',   // <-- tu ruta real
    __DIR__.'/../../app/db.php',
    __DIR__.'/../../db.php',
    __DIR__.'/../db.php',
  ];
  if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $root = rtrim($_SERVER['DOCUMENT_ROOT'],'/\\');
    $c[] = $root.'/VectorSystem/PHP/Api/db.php';
  }
  foreach ($c as $p) if (is_file($p)) return $p;
  return null;
}
$__db = _vs_find_db();
if (!$__db) { http_response_code(500); die('db.php no encontrado'); }
require_once $__db;

/** Retorna PDO desde tu db.php */
function vs_pdo(): PDO { return db(); }

/** Intenta obtener el id del usuario actual desde la sesión o BD */
function vs_current_user_id(PDO $pdo): ?int {
  // Opciones comunes en tu app
  $cand = [
    $_SESSION['usuario']['id']      ?? null,
    $_SESSION['id_usuario']         ?? null,
    $_SESSION['uid']                ?? null,
    $_SESSION['user_id']            ?? null,
  ];
  foreach ($cand as $v) {
    if (is_numeric($v) && (int)$v>0) return (int)$v;
  }
  // fallback: si tenemos el "usuario" (username) en sesión, buscamos su id
  $username = $_SESSION['usuario']['usuario'] ?? null;
  if ($username) {
    try {
      $st = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
      $st->execute([$username]);
      $id = (int)($st->fetchColumn() ?: 0);
      return $id > 0 ? $id : null;
    } catch (\Throwable $e) {}
  }
  return null;
}

/** Detecta la columna "propietario" en encuestas */
function vs_owner_column(PDO $pdo): ?string {
  $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
  $q  = $pdo->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=?');
  $q->execute([$db,'encuestas']);
  $cols = array_map('strtolower', array_column($q->fetchAll(PDO::FETCH_ASSOC),'COLUMN_NAME'));

  foreach (['creado_por','id_creador','autor_id','usuario_id','id_usuario','propietario_id','owner_id','creado_por_id'] as $c) {
    if (in_array(strtolower($c), $cols, true)) return $c;
  }
  return null; // si no existe no podemos filtrar por dueño
}

/** Detecta columna de fecha en respuestas_encuesta */
function vs_respuesta_fecha_col(PDO $pdo): ?string {
  $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
  $q  = $pdo->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=?');
  $q->execute([$db,'respuestas_encuesta']);
  $cols = array_map('strtolower', array_column($q->fetchAll(PDO::FETCH_ASSOC),'COLUMN_NAME'));
  if (in_array('creado_el',  $cols,true)) return 'creado_el';
  if (in_array('enviada_en', $cols,true)) return 'enviada_en';
  return null;
}
