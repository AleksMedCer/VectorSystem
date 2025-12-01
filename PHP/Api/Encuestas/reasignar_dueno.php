<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';
session_start();
if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'No autenticado'], JSON_UNESCAPED_UNICODE);
  exit;
}

// verifica rol admin
$roles = $_SESSION['roles'] ?? []; // asegúrate de poblar esto en tu login/whoami
if (!is_array($roles) || !in_array('admin', $roles, true)) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Solo admin puede reasignar'], JSON_UNESCAPED_UNICODE);
  exit;
}

$pdo = db();
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$idEncuesta = (int)($body['id_encuesta'] ?? 0);
$idUsuario  = (int)($body['id_usuario']  ?? 0);

if ($idEncuesta<=0 || $idUsuario<=0) {
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'Parámetros inválidos'], JSON_UNESCAPED_UNICODE);
  exit;
}

try {
  // valida que el usuario exista
  $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE id=?");
  $st->execute([$idUsuario]);
  if ((int)$st->fetchColumn()===0) {
    http_response_code(404);
    echo json_encode(['ok'=>false,'error'=>'Usuario destino no existe'], JSON_UNESCAPED_UNICODE);
    exit;
  }

  // reasigna
  $st = $pdo->prepare("UPDATE encuestas SET id_usuario=?, actualizado_el=NOW() WHERE id=?");
  $st->execute([$idUsuario, $idEncuesta]);

  echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
