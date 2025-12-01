<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$uid   = current_user_id();
$roles = current_roles();

try {
    if (!$uid && !in_array('admin', $roles, true)) {
        echo json_encode(['labels'=>[],'values'=>[]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }

    $pdo = db();

    // 7 últimos días (hoy y 6 previos)
    $today = new DateTime('today');
    $from  = (clone $today)->modify('-6 days');
    $to    = (clone $today)->modify('+1 day');

    $labels = [];
    $map = [];
    for ($i=6; $i>=0; $i--) {
        $d = (clone $today)->modify("-{$i} days")->format('Y-m-d');
        $labels[] = $d;
        $map[$d] = 0;
    }

    $params = [
        ':from' => $from->format('Y-m-d 00:00:00'),
        ':to'   => $to->format('Y-m-d 00:00:00'),
    ];
    $where = "WHERE re.enviada_en >= :from AND re.enviada_en < :to";

    if (!in_array('admin', $roles, true)) {
        $where .= " AND e.id_usuario = :u";
        $params[':u'] = $uid;
    } else {
        if ($uid) { $where .= " AND e.id_usuario = :u"; $params[':u'] = $uid; }
    }

    $sql = "
        SELECT DATE(re.enviada_en) AS dia, COUNT(*) AS total
        FROM respuestas_encuesta re
        JOIN encuestas e ON e.id = re.id_encuesta
        $where
        GROUP BY DATE(re.enviada_en)
        ORDER BY dia
    ";
    $st = $pdo->prepare($sql);
    $st->execute($params);

    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $d = $r['dia'];
        if (isset($map[$d])) $map[$d] = (int)$r['total'];
    }

    echo json_encode(['labels'=>$labels,'values'=>array_values($map)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
