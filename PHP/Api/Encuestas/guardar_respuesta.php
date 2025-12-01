<?php
require __DIR__ . '/../db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error'=>'Método no permitido'], 405); exit; }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) $data = [];

    $id_encuesta = (int)($data['id_encuesta'] ?? 0);
    $canal       = $data['canal'] ?? 'enlace';
    $respuestas  = $data['respuestas'] ?? [];
    $cliente     = $data['cliente'] ?? null; // { nombre, apellido, celular, correo? }

    if ($id_encuesta <= 0) { json_out(['error'=>'id_encuesta inválido'], 422); exit; }
    if (!is_array($respuestas) || empty($respuestas)) { json_out(['error'=>'No hay respuestas'], 422); exit; }
    if (!is_array($cliente) || empty(trim($cliente['nombre'] ?? '')) || empty(trim($cliente['apellido'] ?? '')) || empty(trim($cliente['celular'] ?? ''))) {
        json_out(['error'=>'Datos del usuario final incompletos: nombre, apellido y celular son obligatorios'], 422); exit;
    }

    $pdo = db();
    $pdo->beginTransaction();

    // 1) upsert de usuarios_finales por celular (o por correo si viene sin celular, no recomendado)
    $celular = trim($cliente['celular']);
    $correo  = trim((string)($cliente['correo'] ?? ''));

    // busca por celular
    $sel = $pdo->prepare("SELECT id FROM usuarios_finales WHERE celular = ? LIMIT 1");
    $sel->execute([$celular]);
    $id_usuario_final = (int)($sel->fetchColumn() ?: 0);

    if ($id_usuario_final === 0) {
        // intenta por correo si viene
        if ($correo !== '') {
            $sel2 = $pdo->prepare("SELECT id FROM usuarios_finales WHERE correo = ? LIMIT 1");
            $sel2->execute([$correo]);
            $id_usuario_final = (int)($sel2->fetchColumn() ?: 0);
        }
    }

    if ($id_usuario_final === 0) {
        // crea
        $insUF = $pdo->prepare("INSERT INTO usuarios_finales (nombre, apellido, celular, correo, creado_el, actualizado_el) VALUES (?,?,?,?,NOW(),NOW())");
        $insUF->execute([trim($cliente['nombre']), trim($cliente['apellido']), $celular, ($correo !== '' ? $correo : null)]);
        $id_usuario_final = (int)$pdo->lastInsertId();
    } else {
        // actualiza datos por si cambiaron (opcional)
        $updUF = $pdo->prepare("UPDATE usuarios_finales SET nombre=?, apellido=?, correo=?, actualizado_el=NOW() WHERE id=?");
        $updUF->execute([trim($cliente['nombre']), trim($cliente['apellido']), ($correo !== '' ? $correo : null), $id_usuario_final]);
    }

    // 2) cabecera de respuesta
    $sqlResp = "INSERT INTO respuestas_encuesta
                (id_encuesta, id_invitacion, id_usuario, id_usuario_final, canal, ip_cliente, agente_usuario, locale, enviada_en, meta, created_at, updated_at)
                VALUES (:encuesta, NULL, NULL, :iduf, :canal, :ip, :ua, :loc, NOW(), NULL, NOW(), NOW())";
    $stm = $pdo->prepare($sqlResp);
    $stm->execute([
        ':encuesta'=>$id_encuesta,
        ':iduf'=>$id_usuario_final,
        ':canal'=>$canal,
        ':ip'=>($_SERVER['REMOTE_ADDR'] ?? null),
        ':ua'=>substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ':loc'=>'es_MX'
    ]);
    $id_respuesta = (int)$pdo->lastInsertId();

    // 3) detalles
    $sqlDet = "INSERT INTO respuestas_detalle
               (id_respuesta, id_pregunta, id_opcion, respuesta_texto, respuesta_numero, peso, respuesta_json, created_at, updated_at)
               VALUES (:resp, :preg, :op, :txt, :num, NULL, NULL, NOW(), NOW())";
    $ins = $pdo->prepare($sqlDet);

    foreach ($respuestas as $r) {
        $id_preg = (int)($r['id_pregunta'] ?? 0);
        if ($id_preg <= 0) continue;

        if (isset($r['id_opcion'])) {
            $ins->execute([':resp'=>$id_respuesta, ':preg'=>$id_preg, ':op'=>(int)$r['id_opcion'], ':txt'=>null, ':num'=>null]);
        } elseif (isset($r['ids_opcion']) && is_array($r['ids_opcion'])) {
            foreach ($r['ids_opcion'] as $op) {
                $ins->execute([':resp'=>$id_respuesta, ':preg'=>$id_preg, ':op'=>(int)$op, ':txt'=>null, ':num'=>null]);
            }
        } elseif (isset($r['numero'])) {
            $ins->execute([':resp'=>$id_respuesta, ':preg'=>$id_preg, ':op'=>null, ':txt'=>null, ':num'=>(float)$r['numero']]);
        } elseif (isset($r['texto'])) {
            $ins->execute([':resp'=>$id_respuesta, ':preg'=>$id_preg, ':op'=>null, ':txt'=>(string)$r['texto'], ':num'=>null]);
        }
    }

    $pdo->commit();
    json_out(['ok'=>true,'id_respuesta'=>$id_respuesta,'id_usuario_final'=>$id_usuario_final], 201);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_out(['error'=>$e->getMessage()], 500);
}
