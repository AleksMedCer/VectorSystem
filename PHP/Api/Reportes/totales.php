<?php
// C:\xampp\htdocs\VectorSystem\php\api\reportes\totales.php

// Habilitar todos los errores
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../../debug.log');

// Función de log personalizada
function debug_log($message) {
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message\n";
    file_put_contents(__DIR__ . '/../../debug.log', $log_message, FILE_APPEND | LOCK_EX);
    error_log($message);
}

debug_log("=== INICIANDO REPORTES TOTALES ===");

try {
    // Incluir archivos con las rutas correctas
    debug_log("Incluyendo archivos de sesión...");
    
    $sessionFile = __DIR__ . '/../_session.php';
    $dbFile = __DIR__ . '/../db.php';
    
    require_once $sessionFile;
    require_once $dbFile;
    
    debug_log("Archivos incluidos correctamente");

    header('Content-Type: application/json; charset=utf-8');

    // Verificar autenticación
    debug_log("Verificando autenticación...");
    [$uid, $roles] = require_login();
    debug_log("Usuario autenticado - ID: $uid, Roles: " . implode(',', $roles));
    
    if (!in_array('admin', $roles, true) && !in_array('gerente', $roles, true)) {
        debug_log("ERROR: Usuario sin permisos adecuados");
        json_out(['ok'=>false,'error'=>'Sin permisos'], 403); 
        exit;
    }

    $idSel = isset($_GET['id_encuesta']) ? (int)$_GET['id_encuesta'] : 0;
    debug_log("ID Encuesta solicitada: $idSel");

    $pdo = db();
    debug_log("Conexión a BD establecida");

    // 1) Listado de encuestas con total_respuestas
    debug_log("Consultando encuestas...");
    $sqlEnc = "SELECT e.id, e.titulo, e.estado, e.inicia_en, e.termina_en, e.id_plantilla,
                      COUNT(re.id) AS total_respuestas
               FROM encuestas e
               LEFT JOIN respuestas_encuesta re ON re.id_encuesta = e.id";
    
    // Filtro por usuario si no es admin
    $params = [];
    if (!in_array('admin', $roles, true)) {
        $sqlEnc .= " WHERE e.id_usuario = :uid";
        $params[':uid'] = $uid;
        debug_log("Aplicando filtro para usuario no admin: $uid");
    }
    
    $sqlEnc .= " GROUP BY e.id, e.titulo, e.estado, e.inicia_en, e.termina_en, e.id_plantilla
                 ORDER BY e.id DESC";
    
    debug_log("SQL Encuestas: $sqlEnc");
    $stEnc = $pdo->prepare($sqlEnc);
    $stEnc->execute($params);
    $encuestas = $stEnc->fetchAll();

    debug_log("Encuestas encontradas: " . count($encuestas));
    foreach ($encuestas as $i => $enc) {
        debug_log("Encuesta $i: ID={$enc['id']}, Título={$enc['titulo']}, Respuestas={$enc['total_respuestas']}, Plantilla={$enc['id_plantilla']}");
    }

    if (empty($encuestas)) {
        debug_log("No hay encuestas, retornando vacío");
        json_out([
            'ok' => true,
            'encuestas' => [],
            'seleccionado' => null,
            'preguntas' => []
        ]); 
        exit;
    }

    // Si no viene seleccionada, usa la primera (más reciente)
    if ($idSel <= 0) {
        $idSel = (int)$encuestas[0]['id'];
        debug_log("Usando primera encuesta por defecto: $idSel");
    }

    // 2) Traer plantilla de la seleccionada
    debug_log("Buscando encuesta seleccionada ID: $idSel");
    $q = $pdo->prepare("SELECT id, id_plantilla FROM encuestas WHERE id = ? LIMIT 1");
    $q->execute([$idSel]);
    $encSel = $q->fetch();
    
    if (!$encSel) {
        debug_log("ERROR: Encuesta seleccionada no encontrada");
        json_out([
            'ok' => true,
            'encuestas' => $encuestas,
            'seleccionado' => null,
            'preguntas' => []
        ]); 
        exit;
    }

    debug_log("Encuesta encontrada: ID={$encSel['id']}, ID_Plantilla={$encSel['id_plantilla']}");
    $idPlantilla = (int)$encSel['id_plantilla'];
    debug_log("ID Plantilla a usar: $idPlantilla");

    // 3) Obtener preguntas de la plantilla
    debug_log("Buscando preguntas de la plantilla...");
    $pregs = $pdo->prepare("SELECT id, tipo, texto, obligatoria, metrica, `orden`
                            FROM plantilla_preguntas
                            WHERE id_plantilla = ?
                            ORDER BY `orden`, id");
    $pregs->execute([$idPlantilla]);
    $preguntas = $pregs->fetchAll();

    debug_log("Preguntas encontradas en plantilla: " . count($preguntas));
    foreach ($preguntas as $i => $preg) {
        debug_log("Pregunta $i: ID={$preg['id']}, Tipo={$preg['tipo']}, Texto=" . substr($preg['texto'], 0, 30) . "...");
    }

    $salidaPregs = [];

    // Preparar consultas para estadísticas
    $qTotalPregunta = $pdo->prepare("
        SELECT COUNT(rd.id) AS c
        FROM respuestas_detalle rd
        JOIN respuestas_encuesta re ON re.id = rd.id_respuesta
        WHERE re.id_encuesta = ? AND rd.id_pregunta = ?
    ");

    // Consulta corregida para distribución likert
    $qLikert = $pdo->prepare("
        SELECT rd.respuesta_numero AS num, COUNT(*) AS c
        FROM respuestas_detalle rd
        JOIN respuestas_encuesta re ON re.id = rd.id_respuesta
        WHERE re.id_encuesta = ? AND rd.id_pregunta = ? AND rd.respuesta_numero IS NOT NULL
        GROUP BY rd.respuesta_numero
        ORDER BY rd.respuesta_numero
    ");

    $qProm = $pdo->prepare("
        SELECT AVG(rd.respuesta_numero) AS prom
        FROM respuestas_detalle rd
        JOIN respuestas_encuesta re ON re.id = rd.id_respuesta
        WHERE re.id_encuesta = ? AND rd.id_pregunta = ? AND rd.respuesta_numero IS NOT NULL
    ");

    foreach ($preguntas as $p) {
        $idp = (int)$p['id'];
        debug_log("Procesando pregunta ID: $idp");
        
        // Total respuestas para esta pregunta
        $qTotalPregunta->execute([$idSel, $idp]);
        $total = (int)$qTotalPregunta->fetchColumn();
        debug_log("Pregunta $idp - Total respuestas: $total");

        $preguntaData = [
            'id'       => $idp,
            'texto'    => $p['texto'],
            'tipo'     => $p['tipo'],
            'metrica'  => $p['metrica'],
            'total'    => $total,
            'promedio' => null,
            'dist'     => [],
            'text_only'=> 0
        ];

        // Procesar distribución según el tipo de pregunta
        if ($total > 0) {
            if ($p['tipo'] === 'likert') {
                // Distribución para likert (1-5)
                $qLikert->execute([$idSel, $idp]);
                $distribucion = $qLikert->fetchAll();
                
                $map = [];
                foreach ($distribucion as $r) {
                    $map[(int)$r['num']] = (int)$r['c'];
                }
                
                // Crear distribución completa del 1 al 5
                for ($i = 1; $i <= 5; $i++) {
                    $preguntaData['dist'][] = [
                        'label' => (string)$i,
                        'value' => $map[$i] ?? 0
                    ];
                }
                
                // Calcular promedio
                $qProm->execute([$idSel, $idp]);
                $avg = $qProm->fetchColumn();
                if ($avg !== null && $avg !== false) {
                    $preguntaData['promedio'] = (float)$avg;
                }
                
                debug_log("Distribución Likert para pregunta $idp: " . json_encode($preguntaData['dist']));
                debug_log("Promedio pregunta $idp: " . ($preguntaData['promedio'] ?? 'null'));
                
            } elseif ($p['tipo'] === 'unica' || $p['tipo'] === 'multiple') {
                // Para opciones únicas/múltiples
                $qOpciones = $pdo->prepare("
                    SELECT po.texto, COUNT(rd.id) as conteo
                    FROM plantilla_opciones po
                    LEFT JOIN respuestas_detalle rd ON rd.id_opcion = po.id 
                        AND rd.id_pregunta = ? 
                        AND rd.id_respuesta IN (SELECT id FROM respuestas_encuesta WHERE id_encuesta = ?)
                    WHERE po.id_pregunta = ?
                    GROUP BY po.id, po.texto
                    ORDER BY po.orden
                ");
                $qOpciones->execute([$idp, $idSel, $idp]);
                $opciones = $qOpciones->fetchAll();
                
                foreach ($opciones as $opcion) {
                    $preguntaData['dist'][] = [
                        'label' => $opcion['texto'],
                        'value' => (int)$opcion['conteo']
                    ];
                }
            }
        } else {
            // Si no hay respuestas, crear distribución vacía para likert
            if ($p['tipo'] === 'likert') {
                for ($i = 1; $i <= 5; $i++) {
                    $preguntaData['dist'][] = [
                        'label' => (string)$i,
                        'value' => 0
                    ];
                }
            }
        }

        $salidaPregs[] = $preguntaData;
        debug_log("Pregunta $idp procesada correctamente");
    }

    $resultado = [
        'ok' => true,
        'encuestas' => $encuestas,
        'seleccionado' => $idSel,
        'preguntas' => $salidaPregs
    ];

    // 4) Agregado: distribución por hora (0-23) de envíos para la encuesta seleccionada
    try {
        $qHour = $pdo->prepare("SELECT HOUR(enviada_en) AS h, COUNT(*) AS c FROM respuestas_encuesta WHERE id_encuesta = ? GROUP BY h ORDER BY h");
        $qHour->execute([$idSel]);
        $hourRows = $qHour->fetchAll(PDO::FETCH_ASSOC);
        $byHour = array_fill(0, 24, 0);
        foreach ($hourRows as $hr) {
            $h = isset($hr['h']) ? (int)$hr['h'] : 0;
            $byHour[$h] = (int)$hr['c'];
        }
        $resultado['by_hour'] = $byHour;
    } catch (\Throwable $e) {
        debug_log('Warning: no pudo calcular distribución por hora: ' . $e->getMessage());
        $resultado['by_hour'] = array_fill(0,24,0);
    }

    debug_log("=== RESULTADO FINAL ===");
    debug_log("Encuestas: " . count($encuestas));
    debug_log("Preguntas procesadas: " . count($salidaPregs));
    debug_log("Encuesta seleccionada: $idSel");

    json_out($resultado);
    debug_log("Respuesta enviada exitosamente");

} catch (\Throwable $e) {
    debug_log("ERROR CRÍTICO: " . $e->getMessage());
    debug_log("TRACE: " . $e->getTraceAsString());
    
    json_out([
        'ok' => false,
        'error' => 'Error interno del servidor: ' . $e->getMessage()
    ], 500);
}

debug_log("=== FINALIZADO REPORTES TOTALES ===");