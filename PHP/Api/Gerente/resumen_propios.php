<?php
declare(strict_types=1);
require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

[$uid, $roles] = require_login();

try {
  $pdo = db();

  $enc = $pdo->prepare("SELECT COUNT(*) FROM encuestas WHERE id_usuario=:u");
  $enc->execute([':u'=>$uid]);

  $res = $pdo->prepare("SELECT COUNT(*) FROM respuestas_encuesta re
                        JOIN encuestas e ON e.id = re.id_encuesta
                        WHERE e.id_usuario = :u");
  $res->execute([':u'=>$uid]);

  $uniq = $pdo->prepare("SELECT COUNT(DISTINCT re.id_usuario_final) FROM respuestas_encuesta re
                         JOIN encuestas e ON e.id = re.id_encuesta
                         WHERE e.id_usuario = :u");
  $uniq->execute([':u'=>$uid]);

  json_out([
    'encuestas'        => (int)$enc->fetchColumn(),
    'respuestas'       => (int)$res->fetchColumn(),
    'usuarios_finales' => (int)$uniq->fetchColumn(),
  ]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
