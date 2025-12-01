<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth/session_boot.php';
vs_session_boot();
require_once __DIR__ . '/../db.php';

if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode([]); exit;
}
$uid = (int)$_SESSION['user_id'];

$pdo = db();
$sql = "
  SELECT
    e.id,
    e.titulo,
    e.inicia_en,
    e.termina_en,
    COALESCE(e.token_publico, e.token, e.hash, e.slug) AS token_publico
  FROM encuestas e
  WHERE e.id_usuario = ?
    AND (e.inicia_en IS NULL OR e.inicia_en <= NOW())
    AND (e.termina_en IS NULL OR e.termina_en >= NOW())
  ORDER BY COALESCE(e.termina_en, '9999-12-31') ASC, e.titulo ASC
";
$st = $pdo->prepare($sql);
$st->execute([$uid]);
echo json_encode($st->fetchAll(PDO::FETCH_ASSOC) ?: [], JSON_UNESCAPED_UNICODE);
