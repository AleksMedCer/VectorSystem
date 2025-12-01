<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$uid   = current_user_id();
$roles = current_roles();

try {
    if (!$uid && !in_array('admin', $roles, true)) {
        echo json_encode([], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }

    $pdo = db();

    $params = [];
    $where  = "WHERE 1=1";

    if (!in_array('admin', $roles, true)) {
        $where .= " AND e.id_usuario = :u";
        $params[':u'] = $uid;
    } else {
        if ($uid) { $where .= " AND e.id_usuario = :u"; $params[':u'] = $uid; }
    }

    $sql = "
        SELECT
            re.enviada_en,
            e.titulo,
            uf.nombre,
            uf.apellido,
            uf.celular,
            uf.correo
        FROM respuestas_encuesta re
        JOIN encuestas e ON e.id = re.id_encuesta
        LEFT JOIN usuarios_finales uf ON uf.id = re.id_usuario_final
        $where
        ORDER BY re.enviada_en DESC
        LIMIT 10
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);

    $out = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $out[] = [
            'enviada_en' => $row['enviada_en'] ?? '',
            'titulo'     => $row['titulo'] ?? '',
            'nombre'     => $row['nombre'] ?? '',
            'apellido'   => $row['apellido'] ?? '',
            'celular'    => $row['celular'] ?? '',
            'correo'     => $row['correo'] ?? '',
        ];
    }

    echo json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
