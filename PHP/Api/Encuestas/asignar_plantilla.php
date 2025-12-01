<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$uid   = current_user_id();
$roles = current_roles(); // e.g. ['admin'] o ['gerente']

if (!$uid) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'No autenticado']);
  exit;
}

try {
  $pdo = db();
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Input JSON o POST
  $raw = file_get_contents('php://input');
  $in  = json_decode($raw, true);
  if (!is_array($in) || empty($in)) $in = $_POST;

  $id_encuesta  = (int)($in['id_encuesta']  ?? 0);
  $id_plantilla = (int)($in['id_plantilla'] ?? 0);

  if ($id_encuesta <= 0 || $id_plantilla <= 0) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Parámetros inválidos (IDs requeridos)']);
    exit;
  }

  // 1) Verifica existencia de encuesta
  $qE = $pdo->prepare("SELECT id, id_usuario FROM encuestas WHERE id = :id LIMIT 1");
  $qE->execute([':id'=>$id_encuesta]);
  $enc = $qE->fetch(PDO::FETCH_ASSOC);
  if (!$enc) {
    http_response_code(404);
    echo json_encode(['ok'=>false,'error'=>'Encuesta no encontrada']);
    exit;
  }

  // 2) Verifica existencia de plantilla
  $qP = $pdo->prepare("SELECT id, estado FROM plantillas WHERE id = :id LIMIT 1");
  $qP->execute([':id'=>$id_plantilla]);
  $pla = $qP->fetch(PDO::FETCH_ASSOC);
  if (!$pla) {
    http_response_code(404);
    echo json_encode(['ok'=>false,'error'=>'Plantilla no encontrada']);
    exit;
  }

  // 3) Si es gerente, sólo puede modificar sus encuestas
  $isAdmin = in_array('admin', $roles, true) || in_array('administrador', $roles, true);
  $isGer   = in_array('gerente', $roles, true);
  if ($isGer && !$isAdmin) {
    if ((int)$enc['id_usuario'] !== (int)$uid) {
      http_response_code(403);
      echo json_encode(['ok'=>false,'error'=>'No autorizado']);
      exit;
    }
  }

  // 4) Asignar
  $u = $pdo->prepare("UPDATE encuestas SET id_plantilla = :p WHERE id = :e");
  $u->execute([':p'=>$id_plantilla, ':e'=>$id_encuesta]);

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
