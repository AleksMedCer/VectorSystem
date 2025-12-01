<?php
declare(strict_types=1);
require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

[$uid, $roles] = require_login();

try {
  $pdo = db();

  $p = [':u'=>$uid];
  $sql = "SELECT e.id, e.titulo, e.inicia_en, e.termina_en
          FROM encuestas e
          WHERE e.id_usuario = :u
            AND (e.inicia_en IS NULL OR e.inicia_en <= NOW())
            AND (e.termina_en IS NULL OR e.termina_en >= NOW())
          ORDER BY COALESCE(e.termina_en, '9999-12-31') ASC, e.titulo ASC";
  $st = $pdo->prepare($sql);
  $st->execute($p);
  $rows = $st->fetchAll();

  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($rows, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
