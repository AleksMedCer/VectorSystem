<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

/* ---------------- helpers ---------------- */

function respond(array $data, int $code = 200): void {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

function read_json(): array {
  $raw = file_get_contents('php://input') ?: '';
  $d = json_decode($raw, true);
  return is_array($d) ? $d : [];
}

function norm_dt(?string $v): ?string {
  if (!$v) return null;
  $t = trim($v);
  if ($t === '') return null;
  if (strpos($t, 'T') !== false) $t = str_replace('T', ' ', $t);
  if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $t)) $t .= ':00';
  return $t;
}

function make_token(): string {
  return bin2hex(random_bytes(16));
}

/**
 * Normaliza una pregunta proveniente del front.
 * - cerrada_opciones / subtipo=opciones -> tipo='unica',   metrica='1-5' (valor permitido por el ENUM)
 * - abierta_likert / subtipo=likert     -> tipo='likert',  metrica='1-5'
 * - abierta                             -> tipo='texto',   metrica='1-5' o '0-10' (si viene algo distinto, se usa '1-5')
 */
function map_pregunta(array $q, int $orden): array {
  $texto       = trim((string)($q['texto'] ?? ''));
  $obligatoria = (int)!empty($q['obligatoria']);
  $tipoFront   = (string)($q['tipo'] ?? '');
  $subtipo     = (string)($q['subtipo'] ?? '');

  $tipoDB  = 'texto';
  $metrica = '1-5'; // nunca NULL; siempre valor válido del ENUM

  if ($tipoFront === 'cerrada_opciones' || $subtipo === 'opciones') {
    $tipoDB  = 'unica';
    $metrica = '1-5'; // <-- ANTES: '' (causaba 1265). AHORA: valor permitido por el ENUM.
  } elseif ($tipoFront === 'abierta_likert' || $subtipo === 'likert') {
    $tipoDB  = 'likert';
    $metrica = '1-5';
  } else {
    $tipoDB  = 'texto';
    $m = (string)($q['metrica'] ?? '');
    $metrica = in_array($m, ['1-5','0-10'], true) ? $m : '1-5';
  }

  // Opciones solo si 'unica'
  $ops = [];
  if ($tipoDB === 'unica') {
    $opsSrc = $q['opciones'] ?? [];
    $auto   = 1;
    foreach ($opsSrc as $row) {
      $t = trim((string)($row['texto'] ?? ''));
      if ($t === '') continue;
      $vRaw = $row['valor'] ?? null;
      $v    = is_numeric($vRaw) ? (int)$vRaw : $auto++;
      $ops[] = ['texto'=>$t, 'valor'=>$v];
    }
  }

  return [
    'texto'        => $texto,
    'tipo'         => $tipoDB,
    'metrica'      => $metrica,   // <-- siempre STRING válida
    'orden'        => $orden,
    'obligatoria'  => $obligatoria,
    'opciones'     => $ops,
  ];
}

/* ---------------- auth ---------------- */

$uid   = current_user_id();
$roles = array_map('strtolower', current_roles());

if (!$uid || (!in_array('admin',$roles,true) && !in_array('gerente',$roles,true))) {
  respond(['ok'=>false,'error'=>'No autenticado o sin permiso'], 401);
}

/* ---------------- input ---------------- */

$in = read_json();

$titulo      = trim((string)($in['titulo'] ?? ''));
$descripcion = isset($in['descripcion']) ? trim((string)$in['descripcion']) : null;
$inicia_en   = norm_dt($in['inicia_en'] ?? null);
$termina_en  = norm_dt($in['termina_en'] ?? null);
$estado      = strtolower((string)($in['estado'] ?? 'borrador'));
$estado      = in_array($estado, ['borrador','publicada'], true) ? $estado : 'borrador';
$preguntasIn = $in['preguntas'] ?? [];

if ($titulo === '') respond(['ok'=>false,'error'=>'El título es obligatorio'], 400);
if ($inicia_en && $termina_en && strtotime($termina_en) < strtotime($inicia_en)) {
  respond(['ok'=>false,'error'=>'La fecha final no puede ser anterior a la inicial'], 400);
}
if (!is_array($preguntasIn) || count($preguntasIn) === 0) {
  respond(['ok'=>false,'error'=>'Agrega al menos una pregunta'], 400);
}

/* Normalizar preguntas (descarta vacías) */
$preguntas = [];
$orden = 1;
foreach ($preguntasIn as $q) {
  $m = map_pregunta(is_array($q)?$q:[], $orden);
  if ($m['texto'] !== '') { $preguntas[] = $m; $orden++; }
}
if (!$preguntas) respond(['ok'=>false,'error'=>'Todas las preguntas están vacías'], 400);

/* ---------------- DB ---------------- */

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
  $pdo->beginTransaction();

  // 1) Plantilla (NO insertar columnas de timestamp inexistentes)
  $nombrePlantilla = 'Auto: ' . $titulo;
  $stP = $pdo->prepare(
    "INSERT INTO plantillas (nombre, descripcion, estado)
     VALUES (:n, :d, 'activa')"
  );
  $stP->execute([
    ':n' => $nombrePlantilla,
    ':d' => $descripcion ?: null,
  ]);
  $idPlantilla = (int)$pdo->lastInsertId();

  // 2) Preguntas
  $stQ = $pdo->prepare(
    "INSERT INTO plantilla_preguntas (id_plantilla, texto, tipo, metrica, orden)
     VALUES (:pid, :t, :tipo, :m, :o)"
  );
  $stO = $pdo->prepare(
    "INSERT INTO plantilla_opciones (id_pregunta, texto, valor, orden)
     VALUES (:qid, :t, :v, :o)"
  );

  foreach ($preguntas as $q) {
    $stQ->execute([
      ':pid'  => $idPlantilla,
      ':t'    => $q['texto'],
      ':tipo' => $q['tipo'],
      ':m'    => (string)$q['metrica'], // '1-5' | '0-10'
      ':o'    => (int)$q['orden'],
    ]);
    $idPregunta = (int)$pdo->lastInsertId();

    if ($q['tipo'] === 'unica' && !empty($q['opciones'])) {
      $ord = 1;
      foreach ($q['opciones'] as $op) {
        $stO->execute([
          ':qid' => $idPregunta,
          ':t'   => (string)$op['texto'],
          ':v'   => (int)$op['valor'],
          ':o'   => $ord++,
        ]);
      }
    }
  }

  // 3) Encuesta
  $token = ($estado === 'publicada') ? make_token() : null;

  $stE = $pdo->prepare(
    "INSERT INTO encuestas
      (titulo, descripcion, inicia_en, termina_en, estado, token_publico, id_usuario, id_plantilla)
     VALUES
      (:t, :d, :fi, :ff, :es, :tp, :u, :pid)"
  );
  $stE->execute([
    ':t'   => $titulo,
    ':d'   => $descripcion ?: null,
    ':fi'  => $inicia_en,
    ':ff'  => $termina_en,
    ':es'  => $estado,
    ':tp'  => $token,
    ':u'   => $uid,
    ':pid' => $idPlantilla,
  ]);

  $idEncuesta = (int)$pdo->lastInsertId();
  $pdo->commit();

  respond([
    'ok'               => true,
    'id_encuesta'      => $idEncuesta,
    'id_plantilla'     => $idPlantilla,
    'estado'           => $estado,
    'token_publico'    => $token,
    'total_preguntas'  => count($preguntas),
  ]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $msg = $e->getMessage();
  if (stripos($msg, 'Unknown column') !== false || stripos($msg, '42S22') !== false) {
    $msg .= ' · Verifica que NO se intenten insertar columnas de timestamps inexistentes.';
  }
  if (stripos($msg, '1265') !== false && stripos($msg, 'metrica') !== false) {
    $msg .= " · La columna 'metrica' seguramente es ENUM('1-5','0-10'). Ya forzamos valores válidos.";
  }
  respond(['ok'=>false,'error'=>$msg], 500);
}
