<?php
declare(strict_types=1);
require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

[$uid, $roles] = require_login();

$in = json_decode(file_get_contents('php://input') ?: '[]', true);
$id = (int)($in['id_encuesta'] ?? 0);
if ($id < 1) { json_out(['ok'=>false,'error'=>'Parámetros inválidos'], 422); exit; }

try {
  $pdo = db();

  if (!in_array('admin', $roles, true)) {
    $own = $pdo->prepare("SELECT COUNT(*) FROM encuestas WHERE id=:id AND id_usuario=:u");
    $own->execute([':id'=>$id, ':u'=>$uid]);
    if ((int)$own->fetchColumn() < 1) { json_out(['ok'=>false,'error'=>'No autorizado'], 403); exit; }
  }

  // Borra encuesta (si tienes FKs con ON DELETE CASCADE funciona; si es RESTRICT, caerá en catch)
  $del = $pdo->prepare("DELETE FROM encuestas WHERE id = :id");
  $del->execute([':id'=>$id]);

  json_out(['ok'=>true,'id'=>$id]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
