<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$uid   = current_user_id();
$roles = current_roles();

if (!$uid) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'No autenticado']);
  exit;
}

try {
  $pdo = db();
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $raw = file_get_contents('php://input');
  $in  = json_decode($raw, true);
  if (!is_array($in) || empty($in)) $in = $_POST;

  $id_encuesta = (int)($in['id_encuesta'] ?? 0);
  if ($id_encuesta <= 0) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Parámetros inválidos (id_encuesta requerido)']);
    exit;
  }

  // 1) Encuesta existe
  $qE = $pdo->prepare("SELECT id, id_usuario FROM encuestas WHERE id = :id LIMIT 1");
  $qE->execute([':id'=>$id_encuesta]);
  $enc = $qE->fetch(PDO::FETCH_ASSOC);
  if (!$enc) {
    http_response_code(404);
    echo json_encode(['ok'=>false,'error'=>'Encuesta no encontrada']);
    exit;
  }

  // 2) Autorización (gerente solo propias)
  $isAdmin = in_array('admin', $roles, true) || in_array('administrador', $roles, true);
  $isGer   = in_array('gerente', $roles, true);
  if ($isGer && !$isAdmin) {
    if ((int)$enc['id_usuario'] !== (int)$uid) {
      http_response_code(403);
      echo json_encode(['ok'=>false,'error'=>'No autorizado']);
      exit;
    }
  }

  // 3) Quitar
  $u = $pdo->prepare("UPDATE encuestas SET id_plantilla = NULL WHERE id = :e");
  $u->execute([':e'=>$id_encuesta]);

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
