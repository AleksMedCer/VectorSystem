<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db.php';
function out(array $d, int $code=200){ http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }

$raw  = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
if (!is_array($body)) out(['ok'=>false,'error'=>'JSON inválido'], 400);

$token      = trim((string)($body['token'] ?? ''));
$respuestas = $body['respuestas'] ?? null;
if ($token === '' || !is_array($respuestas) || !count($respuestas)) out(['ok'=>false,'error'=>'Parámetros inválidos'], 400);

try{
  $pdo = db(); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $st = $pdo->prepare("SELECT id, id_plantilla, estado, inicia_en, termina_en
                       FROM encuestas
                       WHERE token_publico=:t
                       LIMIT 1");
  $st->execute([':t'=>$token]);
  $enc = $st->fetch(PDO::FETCH_ASSOC);
  if (!$enc) out(['ok'=>false,'error'=>'Encuesta no encontrada'], 404);

  if (($enc['estado'] ?? '') !== 'publicada') out(['ok'=>false,'error'=>'Encuesta no disponible'], 403);
  if (!empty($enc['inicia_en']) && strtotime((string)$enc['inicia_en']) > time()) out(['ok'=>false,'error'=>'Aún no inicia'], 403);
  if (!empty($enc['termina_en']) && strtotime((string)$enc['termina_en']) < time()) out(['ok'=>false,'error'=>'Encuesta finalizada'], 403);

  $id_enc = (int)$enc['id'];
  $pid    = (int)$enc['id_plantilla'];
  if ($pid <= 0) out(['ok'=>false,'error'=>'Encuesta sin plantilla'], 409);

  // mapa de preguntas válidas
  $qp = $pdo->prepare("SELECT id, tipo, metrica FROM plantilla_preguntas WHERE id_plantilla=:p");
  $qp->execute([':p'=>$pid]);
  $mapPreg = [];
  while ($row = $qp->fetch(PDO::FETCH_ASSOC)){
    $mapPreg[(int)$row['id']] = [
      'tipo'    => (string)$row['tipo'],   // 'unica' | 'likert' | 'texto'
      'metrica' => $row['metrica'] ?? null
    ];
  }
  if (!$mapPreg) out(['ok'=>false,'error'=>'Plantilla sin preguntas'], 409);

  // valores permitidos para 'unica'
  $opcionesPorPregunta = [];
  $op_st = $pdo->prepare("SELECT valor FROM plantilla_opciones WHERE id_pregunta=:q");
  foreach ($mapPreg as $pid_q => $info){
    if ($info['tipo'] === 'unica'){
      $op_st->execute([':q'=>$pid_q]);
      $vals = [];
      while ($op = $op_st->fetch(PDO::FETCH_ASSOC)){
        $vals[] = is_null($op['valor']) ? null : (float)$op['valor'];
      }
      $opcionesPorPregunta[$pid_q] = $vals;
    }
  }

  // Validación del payload
  $answers = [];
  foreach ($respuestas as $r){
    $qid = isset($r['id_pregunta']) ? (int)$r['id_pregunta'] : 0;
    if ($qid <= 0 || !isset($mapPreg[$qid])) out(['ok'=>false,'error'=>'Pregunta inválida'], 422);

    $tipo = $mapPreg[$qid]['tipo'];
    $val  = $r['valor'] ?? null;
    $txt  = isset($r['texto']) ? trim((string)$r['texto']) : null;

    if ($tipo === 'unica'){
      if (!is_numeric($val)) out(['ok'=>false,'error'=>'Respuesta inválida'], 422);
      $val = (float)$val;
      $perm = $opcionesPorPregunta[$qid] ?? [];
      if (!in_array($val, $perm, true)) out(['ok'=>false,'error'=>'Opción no permitida'], 422);
      $txt = null;
    } elseif ($tipo === 'likert'){
      if (!is_numeric($val)) out(['ok'=>false,'error'=>'Respuesta inválida'], 422);
      $val = (float)$val; // 1..5
      $txt = null;
    } else { // texto
      if ($txt === null || $txt === '') out(['ok'=>false,'error'=>'Respuesta de texto vacía'], 422);
      $val = null;
    }

    $answers[] = ['id_pregunta'=>$qid, 'valor'=>$val, 'texto'=>$txt];
  }

  // Inserción
  $pdo->beginTransaction();
  $insHead = $pdo->prepare("INSERT INTO respuestas_encuesta (id_encuesta, enviada_en) VALUES (:e, NOW())");
  $insHead->execute([':e'=>$id_enc]);
  $id_resp = (int)$pdo->lastInsertId();

  $insDet  = $pdo->prepare(
    "INSERT INTO respuestas_detalle (id_respuesta, id_pregunta, valor, texto)
     VALUES (:r, :p, :v, :t)"
  );
  foreach ($answers as $a){
    $insDet->execute([
      ':r' => $id_resp,
      ':p' => $a['id_pregunta'],
      ':v' => $a['valor'],
      ':t' => $a['texto']
    ]);
  }
  $pdo->commit();

  out(['ok'=>true, 'id_respuesta'=>$id_resp]);
}catch(Throwable $e){
  if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
  out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
