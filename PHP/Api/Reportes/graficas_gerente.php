<?php
// VectorSystem/php/api/reportes/graficas_gerente.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/../_lib/session_user.php';

try {
  $pdo = vs_pdo();
  $uid = vs_current_user_id($pdo);
  if (!$uid) { echo json_encode(['labels'=>[], 'values'=>[]]); exit; }

  $ownerCol = vs_owner_column($pdo);
  $fechaCol = vs_respuesta_fecha_col($pdo);
  // preparar labels siempre
  $labels=[]; $map=[];
  $tz  = new DateTimeZone(date_default_timezone_get());
  $hoy = new DateTime('today',$tz);
  for($i=6;$i>=0;$i--){ $d=(clone $hoy)->modify("-$i day")->format('Y-m-d'); $labels[]=$d; $map[$d]=0; }

  if (!$ownerCol || !$fechaCol) { echo json_encode(['labels'=>$labels,'values'=>array_values($map)]); exit; }

  $desde=$labels[0]; $hasta=end($labels);
  $sql = "SELECT DATE(r.`$fechaCol`) AS d, COUNT(*) AS c
          FROM respuestas_encuesta r
          INNER JOIN encuestas e ON e.id = r.id_encuesta
          WHERE e.`$ownerCol` = :uid
            AND DATE(r.`$fechaCol`) BETWEEN :desde AND :hasta
          GROUP BY DATE(r.`$fechaCol`)
          ORDER BY d";
  $st=$pdo->prepare($sql);
  $st->execute([':uid'=>$uid, ':desde'=>$desde, ':hasta'=>$hasta]);
  foreach($st->fetchAll(PDO::FETCH_ASSOC) as $row){
    $d=$row['d']; $c=(int)$row['c']; if (isset($map[$d])) $map[$d]=$c;
  }
  echo json_encode(['labels'=>$labels,'values'=>array_values($map)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (\Throwable $e) {
  echo json_encode(['labels'=>[], 'values'=>[]]);
}
