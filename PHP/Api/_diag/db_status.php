<?php
// VectorSystem/php/api/_diag/db_status.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
session_start();

/** Localizador robusto de db.php */
function find_dbphp(): ?string {
    $c = [];

    // Rutas relativas típicas desde este archivo
    $c[] = __DIR__ . '/../../app/db.php';
    $c[] = __DIR__ . '/../../db.php';
    $c[] = __DIR__ . '/../db.php';
    $c[] = __DIR__ . '/../api/db.php';
    $c[] = __DIR__ . '/../Api/db.php';       // <-- tu caso
    $c[] = __DIR__ . '/../../../php/app/db.php';
    $c[] = __DIR__ . '/../../../php/api/db.php';
    $c[] = __DIR__ . '/../../../PHP/Api/db.php'; // <-- tu caso

    // Con DOCUMENT_ROOT (cuando existe)
    if (!empty($_SERVER['DOCUMENT_ROOT'])) {
        $root = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
        $c[] = $root . '/VectorSystem/PHP/Api/db.php'; // <-- tu caso exacto
        $c[] = $root . '/VectorSystem/php/api/db.php';
        $c[] = $root . '/VectorSystem/php/app/db.php';
        $c[] = $root . '/VectorSystem/PHP/db.php';
        $c[] = $root . '/VectorSystem/php/db.php';
    }

    foreach ($c as $p) if (is_file($p)) return $p;

    // Búsqueda ascendente
    $dir = __DIR__;
    for ($i=0; $i<6; $i++) {
        foreach ([
            $dir.'/db.php',
            $dir.'/php/db.php', $dir.'/PHP/db.php',
            $dir.'/php/api/db.php', $dir.'/PHP/Api/db.php',
            $dir.'/php/app/db.php', $dir.'/PHP/App/db.php'
        ] as $p) if (is_file($p)) return $p;
        $dir = dirname($dir);
    }
    return null;
}

$path = find_dbphp();
if (!$path) { echo json_encode(['ok'=>false,'error'=>'No se encontró db.php']); exit; }
require_once $path;

try {
    $pdo = db();
    $db  = $pdo->query('SELECT DATABASE()')->fetchColumn();

    $tables = [];
    $rs = $pdo->query("SHOW TABLES");
    while ($row = $rs->fetch(PDO::FETCH_NUM)) {
        $t = $row[0];
        $c = 0;
        try { $c = (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn(); } catch (\Throwable $e) {}
        $tables[] = ['tabla'=>$t,'filas'=>$c];
    }

    echo json_encode(['ok'=>true,'database'=>$db,'tablas'=>$tables], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (\Throwable $e) {
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
