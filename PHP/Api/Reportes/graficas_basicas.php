<?php
declare(strict_types=1);
require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

[$uid, $roles] = require_login();

try {
  $pdo = db();

  // Rango últimos 7 días (incluye hoy)
  $p = [':dini' => date('Y-m-d', strtotime('-6 days 00:00:00')),
        ':dfin' => date('Y-m-d', strtotime('today'))];

  $w = '';
  if (!in_array('admin',$roles,true)) {
    $w = 'AND e.id_usuario = :u';
    $p[':u'] = $uid;
  }

  $sql = "SELECT DATE(re.enviada_en) AS dia, COUNT(*) AS total
          FROM respuestas_encuesta re
          JOIN encuestas e ON e.id = re.id_encuesta
          WHERE re.enviada_en >= CONCAT(:dini, ' 00:00:00')
            AND re.enviada_en <  CONCAT(DATE_ADD(:dfin, INTERVAL 1 DAY), ' 00:00:00')
            $w
          GROUP BY DATE(re.enviada_en)";
  $st = $pdo->prepare($sql);
  $st->execute($p);
  $rows = $st->fetchAll(PDO::FETCH_KEY_PAIR); // [dia => total]

  // Arma 7 días en orden cronológico
  $labels = []; $values = [];
  for ($i=6; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = $d;
    $values[] = isset($rows[$d]) ? (int)$rows[$d] : 0;
  }

  json_out(['labels'=>$labels,'values'=>$values]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
