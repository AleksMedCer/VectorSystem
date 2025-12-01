<?php
// VectorSystem/php/api/dashboard/ultimos_10_respondientes_gerente.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/../_lib/session_user.php';

try {
  $pdo = vs_pdo();
  $uid = vs_current_user_id($pdo);
  if (!$uid) { echo json_encode([]); exit; }

  $ownerCol = vs_owner_column($pdo);
  $fechaCol = vs_respuesta_fecha_col($pdo);
  if (!$ownerCol || !$fechaCol) { echo json_encode([]); exit; }

  // ¿existe usuarios_finales?
  $db = $pdo->query('SELECT DATABASE()')->fetchColumn();
  $hasUF = (bool)$pdo->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='{$db}' AND TABLE_NAME='usuarios_finales'")->fetchColumn();

  if ($hasUF) {
    $sql = "SELECT r.`$fechaCol` AS enviada_en,
                   e.titulo      AS titulo,
                   uf.nombre     AS nombre,
                   uf.apellido   AS apellido,
                   uf.celular    AS celular,
                   uf.correo     AS correo
            FROM respuestas_encuesta r
            INNER JOIN encuestas e        ON e.id = r.id_encuesta
            LEFT  JOIN usuarios_finales uf ON uf.id = r.id_usuario_final
            WHERE e.`$ownerCol` = :uid
            ORDER BY r.`$fechaCol` DESC
            LIMIT 10";
    $st=$pdo->prepare($sql);
    $st->execute([':uid'=>$uid]);
    $rows=$st->fetchAll(PDO::FETCH_ASSOC);
  } else {
    $sql = "SELECT r.`$fechaCol` AS enviada_en,
                   e.titulo      AS titulo
            FROM respuestas_encuesta r
            INNER JOIN encuestas e ON e.id = r.id_encuesta
            WHERE e.`$ownerCol` = :uid
            ORDER BY r.`$fechaCol` DESC
            LIMIT 10";
    $st=$pdo->prepare($sql);
    $st->execute([':uid'=>$uid]);
    $tmp=$st->fetchAll(PDO::FETCH_ASSOC);
    $rows=[];
    foreach($tmp as $r){
      $rows[] = [
        'enviada_en'=>$r['enviada_en']??null,
        'titulo'=>$r['titulo']??null,
        'nombre'=>null,'apellido'=>null,'celular'=>null,'correo'=>null
      ];
    }
  }

  echo json_encode($rows, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (\Throwable $e) {
  echo json_encode([]);
}
