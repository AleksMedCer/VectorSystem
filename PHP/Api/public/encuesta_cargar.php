<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';

try {
    $t = isset($_GET['t']) ? trim((string)$_GET['t']) : '';
    if ($t === '') { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Token faltante']); exit; }

    $pdo = db();

    $stE = $pdo->prepare(
        "SELECT id, titulo, descripcion, estado, id_plantilla, inicia_en, termina_en
           FROM encuestas
          WHERE token_publico = :t
          LIMIT 1"
    );
    $stE->execute([':t'=>$t]);
    $enc = $stE->fetch(PDO::FETCH_ASSOC);
    if (!$enc) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Encuesta no encontrada']); exit; }
    if (($enc['estado'] ?? '') !== 'publicada') { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'No disponible']); exit; }

    $now = new DateTime('now');
    if (!empty($enc['inicia_en'])) {
        $ini = new DateTime((string)$enc['inicia_en']);
        if ($now < $ini) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'No disponible aún']); exit; }
    }
    if (!empty($enc['termina_en'])) {
        $fin = new DateTime((string)$enc['termina_en']);
        if ($now > $fin) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Encuesta finalizada']); exit; }
    }

    $idPlantilla = (int)$enc['id_plantilla'];

    $stP = $pdo->prepare(
        "SELECT id, texto, tipo, metrica, obligatoria
           FROM plantilla_preguntas
          WHERE id_plantilla = :p
          ORDER BY orden, id"
    );
    $stP->execute([':p'=>$idPlantilla]);
    $pregs = $stP->fetchAll(PDO::FETCH_ASSOC);

    $stO = $pdo->prepare(
        "SELECT id, id_pregunta, texto, valor
           FROM plantilla_opciones
          WHERE id_pregunta = :q
          ORDER BY orden, id"
    );

    $outPregs = [];
    foreach ($pregs as $pr) {
        $pid = (int)$pr['id'];
        $item = [
            'id'          => $pid,
            'texto'       => (string)$pr['texto'],
            'tipo'        => (string)$pr['tipo'],      // 'unica' | 'likert' | 'texto'
            'metrica'     => $pr['metrica'] === null ? null : (string)$pr['metrica'], // '1-5' | '0-10' | null
            'obligatoria' => (int)($pr['obligatoria'] ?? 0),
            'opciones'    => []
        ];
        if ($item['tipo'] === 'unica') {
            $stO->execute([':q'=>$pid]);
            $item['opciones'] = array_map(
                fn($r) => ['texto'=>(string)$r['texto'], 'valor'=>(int)$r['valor']],
                $stO->fetchAll(PDO::FETCH_ASSOC)
            );
        }
        $outPregs[] = $item;
    }

    echo json_encode([
        'ok' => true,
        'encuesta'  => [
            'titulo'      => (string)$enc['titulo'],
            'descripcion' => $enc['descripcion'],
        ],
        'preguntas' => $outPregs
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
