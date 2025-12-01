<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php'; // <- unifica sesión con cookie path="/"
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

// Lee usuario/roles desde la sesión unificada
$uid   = current_user_id();
$roles = current_roles();

// Si no hay sesión (y no es admin), responde ceros (mantiene tu contrato actual)
if (!$uid && !in_array('admin', $roles, true)) {
  echo json_encode([
    'encuestas'        => 0,
    'respuestas'       => 0,
    'usuarios_finales' => 0
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

try {
  $pdo = db();

  // Filtro por dueño si NO es admin
  $where = '';
  $params = [];
  if (!in_array('admin', $roles, true)) {
    $where = 'WHERE e.id_usuario = :u';
    $params[':u'] = $uid;
  }

  // Totales
  $q1 = $pdo->prepare("SELECT COUNT(*) c FROM encuestas e $where");
  $q1->execute($params);
  $encuestas = (int)$q1->fetchColumn();

  $q2 = $pdo->prepare("SELECT COUNT(*) c
                       FROM respuestas_encuesta re
                       JOIN encuestas e ON e.id = re.id_encuesta
                       $where");
  $q2->execute($params);
  $respuestas = (int)$q2->fetchColumn();

  $q3 = $pdo->prepare("SELECT COUNT(DISTINCT re.id_usuario_final) c
                       FROM respuestas_encuesta re
                       JOIN encuestas e ON e.id = re.id_encuesta
                       $where");
  $q3->execute($params);
  $usuarios_finales = (int)$q3->fetchColumn();

  echo json_encode([
    'encuestas'        => $encuestas,
    'respuestas'       => $respuestas,
    'usuarios_finales' => $usuarios_finales
  ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false, 'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
