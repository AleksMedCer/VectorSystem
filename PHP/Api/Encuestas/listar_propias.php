<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

$uid   = current_user_id();
$roles = current_roles();

try {
    // Gerente debe estar autenticado
    if (!$uid && !in_array('admin', $roles, true)) {
        http_response_code(401);
        echo json_encode(['ok'=>false,'error'=>'No autenticado'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }

    $pdo = db();
    $sql = "SELECT e.id, e.titulo, e.inicia_en, e.termina_en, e.token_publico
            FROM encuestas e
            WHERE e.id_usuario = :u
            ORDER BY COALESCE(e.inicia_en,'1970-01-01') DESC, e.id DESC";
    $st  = $pdo->prepare($sql);
    $st->execute([':u'=>$uid]);

    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows ?: [], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
