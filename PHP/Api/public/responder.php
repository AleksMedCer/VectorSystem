<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';

/** ===== Utilidades de introspección segura ===== */
function hasColumn(PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        "SELECT 1
           FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME   = :t
            AND COLUMN_NAME  = :c
          LIMIT 1"
    );
    $st->execute([':t'=>$table, ':c'=>$column]);
    return (bool)$st->fetchColumn();
}

function pickColumn(PDO $pdo, string $table, array $candidates): ?string {
    foreach ($candidates as $c) {
        if (hasColumn($pdo, $table, $c)) return $c;
    }
    return null;
}

function ensureResponseColumns(PDO $pdo): void {
    // Verificar y crear columnas si no existen según tu estructura actual
    $table = 'respuestas_detalle';
    
    // Columnas que ya existen en tu estructura
    $existingColumns = [
        'respuesta_texto', 'respuesta_numero', 'id_opcion'
    ];
    
    // No necesitamos crear columnas porque ya existen las correctas
}

try {
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = [];

    $token      = trim((string)($in['t'] ?? ''));
    $respuestas = $in['respuestas'] ?? [];
    $usuario    = $in['usuario'] ?? [];

    $nombre   = isset($usuario['nombre'])   ? trim((string)$usuario['nombre'])   : '';
    $apellido = isset($usuario['apellido']) ? trim((string)$usuario['apellido']) : '';
    $celular  = isset($usuario['celular'])  ? trim((string)$usuario['celular'])  : '';
    $correo   = isset($usuario['correo'])   ? trim((string)$usuario['correo'])   : '';

    if ($token === '' || !is_array($respuestas) || !count($respuestas)) {
        http_response_code(400);
        echo json_encode(['ok'=>false,'error'=>'Parámetros inválidos']);
        exit;
    }
    if ($celular === '') {
        http_response_code(422);
        echo json_encode(['ok'=>false,'error'=>'El celular es obligatorio']);
        exit;
    }

    $pdo = db();
    $pdo->beginTransaction();

    // 1) Encuesta por token (debe estar publicada y vigente)
    $stE = $pdo->prepare(
        "SELECT id, id_plantilla, estado, inicia_en, termina_en
           FROM encuestas
          WHERE token_publico = :t
          LIMIT 1"
    );
    $stE->execute([':t'=>$token]);
    $enc = $stE->fetch(PDO::FETCH_ASSOC);
    if (!$enc) { throw new RuntimeException('Encuesta no encontrada'); }
    if (($enc['estado'] ?? '') !== 'publicada') { throw new RuntimeException('Encuesta no publicada'); }

    $now = new DateTime('now');
    if (!empty($enc['inicia_en'])) {
        $ini = new DateTime((string)$enc['inicia_en']);
        if ($now < $ini) throw new RuntimeException('La encuesta aún no inicia');
    }
    if (!empty($enc['termina_en'])) {
        $fin = new DateTime((string)$enc['termina_en']);
        if ($now > $fin) throw new RuntimeException('La encuesta ha finalizado');
    }

    $idEncuesta  = (int)$enc['id'];
    $idPlantilla = (int)$enc['id_plantilla'];

    // 2) Mapa de preguntas
    $stPQ = $pdo->prepare(
        "SELECT id, tipo, metrica, obligatoria
           FROM plantilla_preguntas
          WHERE id_plantilla = :p
          ORDER BY orden, id"
    );
    $stPQ->execute([':p'=>$idPlantilla]);

    $mapQ = []; // id => meta
    foreach ($stPQ->fetchAll(PDO::FETCH_ASSOC) as $q) {
        $mapQ[(int)$q['id']] = [
            'tipo'        => (string)$q['tipo'],                      // 'unica' | 'likert' | 'texto'
            'metrica'     => $q['metrica'] === null ? null : (string)$q['metrica'], // '1-5'|'0-10'|null
            'obligatoria' => (int)($q['obligatoria'] ?? 0)
        ];
    }
    if (!count($mapQ)) throw new RuntimeException('Plantilla sin preguntas');

    // 3) Opciones válidas (solo para tipo 'unica')
    $stOP = $pdo->prepare("SELECT id, valor FROM plantilla_opciones WHERE id_pregunta = :q ORDER BY orden, id");
    $validVals = []; // [id_pregunta] => [valores válidos]
    $opcionesMap = []; // [id_pregunta] => [valor => id_opcion]
    
    foreach ($mapQ as $qid => $meta) {
        if ($meta['tipo'] === 'unica') {
            $stOP->execute([':q'=>$qid]);
            $opciones = $stOP->fetchAll(PDO::FETCH_ASSOC);
            $validVals[$qid] = array_map(
                fn($r) => is_null($r['valor']) ? null : (int)$r['valor'],
                $opciones
            );
            // Mapear valor a id_opcion
            foreach ($opciones as $opcion) {
                $opcionesMap[$qid][(int)$opcion['valor']] = (int)$opcion['id'];
            }
        }
    }

    // 4) Insertar usuario_final (compat con o sin 'apellido')
    $tieneApellido = hasColumn($pdo, 'usuarios_finales', 'apellido');
    if ($tieneApellido) {
        $stUF = $pdo->prepare(
            "INSERT INTO usuarios_finales (nombre, apellido, celular, correo)
             VALUES (:n,:a,:c,:e)"
        );
        $stUF->execute([
            ':n' => ($nombre === '' ? 'Anónimo' : $nombre),
            ':a' => $apellido,
            ':c' => $celular,
            ':e' => ($correo === '') ? null : $correo,
        ]);
    } else {
        $stUF = $pdo->prepare(
            "INSERT INTO usuarios_finales (nombre, celular, correo)
             VALUES (:n,:c,:e)"
        );
        $nombreCompleto = ($nombre === '' && $apellido === '')
            ? 'Anónimo'
            : trim($nombre.' '.$apellido);
        $stUF->execute([
            ':n' => $nombreCompleto,
            ':c' => $celular,
            ':e' => ($correo === '') ? null : $correo,
        ]);
    }
    $idUF = (int)$pdo->lastInsertId();

    // 5) Cabecera respuesta
    $stRE = $pdo->prepare(
        "INSERT INTO respuestas_encuesta (id_encuesta, id_usuario_final, enviada_en)
         VALUES (:e,:u,NOW())"
    );
    $stRE->execute([':e'=>$idEncuesta, ':u'=>$idUF]);
    $idRE = (int)$pdo->lastInsertId();

    // 6) Preparar inserción para respuestas_detalle según TU estructura
    $stDetalle = $pdo->prepare(
        "INSERT INTO respuestas_detalle (id_respuesta, id_pregunta, id_opcion, respuesta_texto, respuesta_numero)
         VALUES (:r, :p, :o, :t, :n)"
    );

    // 7) Insertar detalle con validaciones
    foreach ($respuestas as $ans) {
        $q  = (int)($ans['id_pregunta'] ?? 0);
        $vl = $ans['valor'] ?? null;
        $tx = $ans['texto'] ?? null;

        if ($q <= 0 || !isset($mapQ[$q])) {
            throw new RuntimeException('Pregunta inválida');
        }
        $tipo = $mapQ[$q]['tipo'];

        $idOpcion = null;
        $textoRespuesta = null;
        $numeroRespuesta = null;

        if ($tipo === 'unica') {
            if (!is_numeric($vl)) throw new RuntimeException('Respuesta inválida (opción)');
            $ival = (int)$vl;
            $vals = $validVals[$q] ?? [];
            if (!in_array($ival, $vals, true)) throw new RuntimeException('Opción no permitida');
            
            // Obtener id_opcion si existe
            $idOpcion = $opcionesMap[$q][$ival] ?? null;
            $numeroRespuesta = $ival;

        } elseif ($tipo === 'likert') {
            if (!is_numeric($vl)) throw new RuntimeException('Respuesta inválida (likert)');
            $ival = (int)$vl;
            $met  = $mapQ[$q]['metrica'] ?? '1-5';
            if ($met === '0-10') {
                if ($ival < 0 || $ival > 10) throw new RuntimeException('Fuera de rango (0-10)');
            } else {
                if ($ival < 1 || $ival > 5) throw new RuntimeException('Fuera de rango (1-5)');
            }
            $numeroRespuesta = $ival;

        } else { // 'texto'
            $s = is_string($tx) ? trim($tx) : '';
            if ($s === '') throw new RuntimeException('Respuesta de texto vacía');
            $textoRespuesta = $s;
        }

        // Insertar en respuestas_detalle
        $stDetalle->execute([
            ':r' => $idRE,
            ':p' => $q,
            ':o' => $idOpcion,
            ':t' => $textoRespuesta,
            ':n' => $numeroRespuesta
        ]);
    }

    $pdo->commit();
    echo json_encode(['ok'=>true]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}