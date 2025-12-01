<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$uid   = current_user_id();
$roles = current_roles();

try {
    $pdo = db();

    // Si no es admin y no hay sesión, regresar ceros (no romper UI)
    if (!in_array('admin', $roles, true) && !$uid) {
        json_out([
            'encuestas'        => 0,
            'respuestas'       => 0,
            'usuarios_finales' => 0
        ]);
        exit;
    }

    $params = [];
    $filter = '';

    if (!in_array('admin', $roles, true)) {
        $filter           = 'WHERE e.id_usuario = :u';
        $params[':u']     = $uid;
    }

    // Total encuestas (filtradas si aplica)
    $q1 = $pdo->prepare("SELECT COUNT(*) FROM encuestas e $filter");
    $q1->execute($params);
    $encuestas = (int) $q1->fetchColumn();

    // Total respuestas (filtradas si aplica, vía JOIN con encuestas)
    $q2 = $pdo->prepare("
        SELECT COUNT(*) 
        FROM respuestas_encuesta re 
        JOIN encuestas e ON e.id = re.id_encuesta
        $filter
    ");
    $q2->execute($params);
    $respuestas = (int) $q2->fetchColumn();

    // Usuarios finales únicos (filtradas si aplica)
    $q3 = $pdo->prepare("
        SELECT COUNT(DISTINCT re.id_usuario_final)
        FROM respuestas_encuesta re
        JOIN encuestas e ON e.id = re.id_encuesta
        $filter
    ");
    $q3->execute($params);
    $usuarios_finales = (int) $q3->fetchColumn();

    json_out([
        'encuestas'        => $encuestas,
        'respuestas'       => $respuestas,
        'usuarios_finales' => $usuarios_finales,
    ]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
