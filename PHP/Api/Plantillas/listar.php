<?php
declare(strict_types=1);
require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

[$uid, $roles] = require_login();

try {
  $pdo = db();
  $sql = "SELECT p.id, p.nombre AS titulo, p.nombre, p.descripcion, p.estado,
                 p.creado_el, p.actualizado_el,
                 (SELECT COUNT(*) FROM plantilla_preguntas x WHERE x.id_plantilla=p.id) AS total_preguntas
          FROM plantillas p
          WHERE p.estado IN ('activa','inactiva')
          ORDER BY p.id DESC";
  $st = $pdo->query($sql);
  $rows = $st->fetchAll();
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($rows, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
