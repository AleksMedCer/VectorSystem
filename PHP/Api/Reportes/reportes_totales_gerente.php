<?php
// VectorSystem/php/api/reportes/reportes_totales_gerente.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/../_lib/session_user.php';

try{
  $pdo = vs_pdo();
  $uid = vs_current_user_id($pdo);
  if (!$uid) { echo json_encode(['encuestas'=>0,'respuestas'=>0]); exit; }

  $ownerCol = vs_owner_column($pdo);
  if (!$ownerCol) { echo json_encode(['encuestas'=>0,'respuestas'=>0]); exit; }

  // totales solo del gerente
  $encuestas = (int)$pdo->prepare("SELECT COUNT(*) FROM encuestas WHERE `$ownerCol`=:uid")
                        ->execute([':uid'=>$uid]) ?: 0;
  $st = $pdo->prepare("SELECT COUNT(*) FROM respuestas_encuesta r INNER JOIN encuestas e ON e.id=r.id_encuesta WHERE e.`$ownerCol`=:uid");
  $st->execute([':uid'=>$uid]);
  $respuestas = (int)$st->fetchColumn();

  echo json_encode(['encuestas'=>$encuestas,'respuestas'=>$respuestas], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}catch(\Throwable $e){
  echo json_encode(['encuestas'=>0,'respuestas'=>0]);
}
