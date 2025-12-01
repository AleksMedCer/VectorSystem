<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

function respond(array $data, int $code = 200): void {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

$uid   = current_user_id();
$roles = array_map('strtolower', current_roles());

if (!$uid || (!in_array('admin',$roles,true) && !in_array('gerente',$roles,true))) {
  respond(['ok'=>false,'error'=>'No autenticado o sin permiso'], 401);
}

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
  $params = [];
  $where  = '';
  // Admin ve todas; Gerente solo las suyas
  if (!in_array('admin', $roles, true)) {
    $where = 'WHERE e.id_usuario = :u';
    $params[':u'] = $uid;
  }

  $sql = "SELECT
            e.id,
            e.titulo,
            e.descripcion,
            e.inicia_en,
            e.termina_en,
            e.estado,
            e.token_publico,
            e.id_usuario,
            e.id_plantilla
          FROM encuestas e
          $where
          ORDER BY COALESCE(e.inicia_en,'1970-01-01') DESC, e.id DESC";

  $st = $pdo->prepare($sql);
  $st->execute($params);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC);

  // Normalización ligera para el frontend actual
  $out = [];
  foreach ($rows as $r) {
    $out[] = [
      'id'            => (int)$r['id'],
      'titulo'        => (string)$r['titulo'],
      'descripcion'   => $r['descripcion'],
      'inicia_en'     => $r['inicia_en'],
      'termina_en'    => $r['termina_en'],
      'estado'        => (string)$r['estado'],
      'token_publico' => $r['token_publico'] ?: null,
      'id_usuario'    => (int)$r['id_usuario'],
      'id_plantilla'  => $r['id_plantilla'] ? (int)$r['id_plantilla'] : null,
    ];
  }

  respond($out);
} catch (Throwable $e) {
  respond(['ok'=>false,'error'=>$e->getMessage()], 500);
}
