<?php
// VectorSystem/php/api/_diag/db_status.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
session_start();

/** cargar db.php */
$loaded = false;
foreach ([
    __DIR__ . '/../../app/db.php',
    __DIR__ . '/../../db.php',
    __DIR__ . '/../db.php',
    __DIR__ . '/../../../php/app/db.php',
] as $p) {
    if (is_file($p)) { require_once $p; $loaded = true; break; }
}
if (!$loaded) { echo json_encode(['ok'=>false,'error'=>'No se encontró db.php']); exit; }

try {
    $pdo = db();
    $db  = $pdo->query('SELECT DATABASE()')->fetchColumn();

    // Listado de tablas y conteos
    $tables = [];
    $rs = $pdo->query("SHOW TABLES");
    while ($row = $rs->fetch(PDO::FETCH_NUM)) {
        $t = $row[0];
        $c = 0;
        try { $c = (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn(); } catch (\Throwable $e) {}
        $tables[] = ['tabla'=>$t,'filas'=>$c];
    }

    echo json_encode([
        'ok'=>true,
        'database'=>$db,
        'tablas'=>$tables
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (\Throwable $e) {
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
