<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

try {
    // Solo admin ve el dashboard de admin
    $roles = array_map('strtolower', current_roles());
    if (!in_array('admin', $roles, true)) {
        http_response_code(403);
        echo json_encode(['error' => 'No autorizado'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }

    $pdo = db();

    // Últimos 10 por fecha de envío (sin wrapper {ok:..., items:...}; devolvemos un ARRAY)
    $sql = "
        SELECT
            re.enviada_en                         AS enviada_en,
            e.titulo                               AS titulo,
            COALESCE(uf.nombre,   '')              AS nombre,
            COALESCE(uf.apellido, '')              AS apellido,
            COALESCE(uf.celular,  '')              AS celular,
            COALESCE(uf.correo,   '')              AS correo
        FROM respuestas_encuesta re
        JOIN encuestas e        ON e.id = re.id_encuesta
        LEFT JOIN usuarios_finales uf ON uf.id = re.id_usuario_final
        ORDER BY re.enviada_en DESC
        LIMIT 10
    ";

    $st = $pdo->query($sql);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    // Normalizar formato de fecha (YYYY-MM-DD HH:MM:SS)
    foreach ($rows as &$r) {
        $ts = strtotime((string)$r['enviada_en']);
        if ($ts) {
            $r['enviada_en'] = date('Y-m-d H:i:s', $ts);
        }
    }

    echo json_encode($rows, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
