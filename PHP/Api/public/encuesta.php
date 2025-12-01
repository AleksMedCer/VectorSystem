<?php
declare(strict_types=1);

/*
  Encuesta pública AUTOSUFICIENTE
  - GET ?t=TOKEN   => muestra encuesta
  - POST (mismo)   => guarda respuestas y agradece

  Requiere: /VectorSystem/PHP/Api/db.php con función db()
*/

header('Content-Type: text/html; charset=utf-8');

// ---- Rutas/DB ---------------------------------------------------------------
$DB_BOOTSTRAP = __DIR__ . '/../PHP/Api/db.php';
if (!is_file($DB_BOOTSTRAP)) {
  http_response_code(500);
  echo "<h1>Error</h1><p>No se encontró el archivo DB en: <code>{$DB_BOOTSTRAP}</code></p>";
  exit;
}
require_once $DB_BOOTSTRAP;

function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function abort(int $code, string $msg) {
  http_response_code($code);
  echo "<!doctype html><html lang='es'><head><meta charset='utf-8'><title>Error</title>
  <meta name='viewport' content='width=device-width, initial-scale=1'></head><body>
  <h1>Error</h1><p>".h($msg)."</p></body></html>";
  exit;
}

// ---- Inputs ----------------------------------------------------------------
$token = $_GET['t'] ?? $_GET['token'] ?? '';
$token = trim((string)$token);
if ($token === '') abort(400, 'Encuesta no encontrada (falta token).');

// ---- Cargar encuesta + plantilla -------------------------------------------
try {
  $pdo = db();
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $qEnc = $pdo->prepare("
    SELECT id, titulo, descripcion, estado, id_plantilla, inicia_en, termina_en
    FROM encuestas
    WHERE token_publico = :t
    LIMIT 1
  ");
  $qEnc->execute([':t' => $token]);
  $enc = $qEnc->fetch(PDO::FETCH_ASSOC);
  if (!$enc) abort(404, 'Encuesta no encontrada.');

  // Validaciones de estado/fechas
  if (($enc['estado'] ?? '') !== 'publicada') abort(403, 'Encuesta no disponible.');
  if (!empty($enc['inicia_en'])  && strtotime((string)$enc['inicia_en'])  > time()) abort(403, 'Aún no inicia.');
  if (!empty($enc['termina_en']) && strtotime((string)$enc['termina_en']) < time()) abort(403, 'Encuesta finalizada.');

  $id_encuesta  = (int)$enc['id'];
  $id_plantilla = (int)$enc['id_plantilla'];
  if ($id_plantilla <= 0) abort(409, 'Encuesta sin plantilla.');

  // Preguntas
  $qPreg = $pdo->prepare("
    SELECT id, texto, tipo, metrica, orden
    FROM plantilla_preguntas
    WHERE id_plantilla = :p
    ORDER BY orden, id
  ");
  $qPreg->execute([':p' => $id_plantilla]);
  $preguntas = $qPreg->fetchAll(PDO::FETCH_ASSOC);

  // Opciones por pregunta (solo para tipo 'unica')
  $qOpsListado = $pdo->prepare("
    SELECT id, texto, valor, orden
    FROM plantilla_opciones
    WHERE id_pregunta = :q
    ORDER BY orden, id
  ");

  $opsPorPregunta = [];
  foreach ($preguntas as $pr) {
    if (($pr['tipo'] ?? '') === 'unica') {
      $qOpsListado->execute([':q' => (int)$pr['id']]);
      $opsPorPregunta[(int)$pr['id']] = $qOpsListado->fetchAll(PDO::FETCH_ASSOC);
    }
  }

} catch (Throwable $e) {
  abort(500, 'Error de base de datos: '.$e->getMessage());
}

// ---- Guardar (POST) ---------------------------------------------------------
$guardado_ok = false;
$error_envio  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    // Recolectar respuestas del formulario
    // name="q_<id>" => para 'unica' y 'likert' (valor numérico)
    // name="t_<id>" => para 'texto' (string)
    $answers = [];
    foreach ($preguntas as $pr) {
      $pid  = (int)$pr['id'];
      $tipo = (string)$pr['tipo'];

      if ($tipo === 'unica') {
        $field = 'q_'.$pid;
        $val   = $_POST[$field] ?? null;
        if ($val === null || $val === '') { throw new RuntimeException('Debes responder todas las preguntas.'); }
        if (!is_numeric($val))           { throw new RuntimeException('Respuesta inválida.'); }

        // Validar que el valor pertenezca a las opciones configuradas (comparación como string para evitar problemas 1 vs 1.0)
        $permitidos = array_map(function($o){
          return is_null($o['valor']) ? null : (string)$o['valor'];
        }, $opsPorPregunta[$pid] ?? []);
        if (!in_array((string)$val, $permitidos, true)) {
          throw new RuntimeException('Opción no permitida.');
        }

        $answers[] = [
          'id_pregunta' => $pid,
          'valor'       => (float)$val,  // numérico que guardaremos en respuesta_numero
          'texto'       => null
        ];

      } elseif ($tipo === 'likert') {
        $field = 'q_'.$pid;
        $val   = $_POST[$field] ?? null;
        if ($val === null || $val === '') { throw new RuntimeException('Debes responder todas las preguntas.'); }
        if (!is_numeric($val))           { throw new RuntimeException('Respuesta inválida.'); }
        $answers[] = ['id_pregunta' => $pid, 'valor' => (float)$val, 'texto' => null];

      } else { // texto abierto
        $field = 't_'.$pid;
        $txt   = trim((string)($_POST[$field] ?? ''));
        if ($txt === '') { throw new RuntimeException('Debes responder todas las preguntas.'); }
        $answers[] = ['id_pregunta' => $pid, 'valor' => null, 'texto' => $txt];
      }
    }

    // Insertar cabecera + detalle
    $pdo->beginTransaction();

    // Cabecera (ajústalo si tu tabla requiere más columnas)
    $insHead = $pdo->prepare("INSERT INTO respuestas_encuesta (id_encuesta, enviada_en) VALUES (:e, NOW())");
    $insHead->execute([':e' => $id_encuesta]);
    $id_respuesta = (int)$pdo->lastInsertId();

    // Detalle
    $insDet = $pdo->prepare("
      INSERT INTO respuestas_detalle (id_respuesta, id_pregunta, id_opcion, respuesta_texto, respuesta_numero)
      VALUES (:r, :p, :o, :t, :n)
    ");

    // Buscador de id_opcion para preguntas 'unica'
    $qFindOp = $pdo->prepare("
      SELECT id FROM plantilla_opciones
      WHERE id_pregunta = :p AND valor = :v
      LIMIT 1
    ");

    foreach ($answers as $a) {
      $id_opcion = null;
      if ($a['valor'] !== null) {
        // Si existe una opción configurada con ese valor, la asociamos
        $qFindOp->execute([':p' => $a['id_pregunta'], ':v' => $a['valor']]);
        $opcion = $qFindOp->fetch(PDO::FETCH_ASSOC);
        $id_opcion = $opcion ? (int)$opcion['id'] : null;
      }

      $insDet->execute([
        ':r' => $id_respuesta,
        ':p' => $a['id_pregunta'],
        ':o' => $id_opcion,
        ':t' => $a['texto'],
        ':n' => $a['valor']
      ]);
    }

    $pdo->commit();
    $guardado_ok = true;

  } catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $error_envio = $e->getMessage();
  }
}

// ---- HTML -------------------------------------------------------------------
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title><?= h($enc['titulo'] ?: 'Encuesta') ?> — Vector System</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="../Image/VECTOR-SYSTEM.png">
<link rel="stylesheet" href="../css/dashboard.css">
<style>
  main { max-width: 900px; margin: 0 auto; }
  .muted{color:#6b7280}
  .q-card{border:1px solid #e5e7eb;border-radius:12px;padding:12px;background:#fff;margin:10px 0}
  .q-title{font-weight:700;margin-bottom:6px}
  .opts{display:flex;flex-direction:column;gap:8px;margin-top:8px}
  .opt-row{display:flex;gap:8px;align-items:center}
  .likert-wrap{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:6px}
  .star{font-size:22px;cursor:pointer;user-select:none;line-height:1}
  .star[data-active="1"]{color:#f59e0b}
  .notice{border:1px solid;border-radius:10px;padding:.7rem .9rem;margin-top:14px}
  .ok{border-color:#a7f3d0;background:#ecfdf5;color:#065f46}
  .error{border-color:#fecaca;background:#fef2f2;color:#7f1d1d}
  .actions{display:flex;gap:10px;margin-top:14px}
  textarea{width:100%}
</style>
<script>
// Pequeño helper para estrellas (likert 1..5)
function initLikert(){
  document.querySelectorAll('.likert-wrap').forEach(w=>{
    const input = w.querySelector('input[type=hidden]');
    w.querySelectorAll('.star').forEach(st=>{
      st.addEventListener('click', ()=>{
        const v = st.dataset.v;
        input.value = v;
        w.querySelectorAll('.star').forEach(x=>{
          x.setAttribute('data-active', Number(x.dataset.v) <= Number(v) ? '1' : '0');
        });
      });
    });
  });
}
document.addEventListener('DOMContentLoaded', initLikert);
</script>
</head>
<body>
<header>
  <div class="brand">VECTOR SYSTEM · <span style="opacity:.8;font-weight:600">Encuesta</span></div>
</header>

<main class="dashboard-grid">
  <section class="panel-box col-12">

    <h2><?= h($enc['titulo']) ?></h2>
    <?php if (!empty($enc['descripcion'])): ?>
      <p class="muted"><?= h($enc['descripcion']) ?></p>
    <?php endif; ?>

    <?php if ($guardado_ok): ?>
      <div class="notice ok">¡Gracias! Tu respuesta fue enviada.</div>
    <?php elseif ($error_envio): ?>
      <div class="notice error">No se pudo enviar: <?= h($error_envio) ?></div>
    <?php else: ?>
      <p class="muted">Responde las siguientes preguntas</p>
    <?php endif; ?>

    <?php if (!$guardado_ok): ?>
    <form method="post" autocomplete="off" novalidate>
      <?php foreach ($preguntas as $idx => $pr): ?>
        <?php
          $pid  = (int)$pr['id'];
          $tipo = (string)$pr['tipo'];
          $texto= (string)$pr['texto'];
          $met  = $pr['metrica'] ?? null;
        ?>
        <div class="q-card">
          <div class="q-title"><?= ($idx+1).'. '.h($texto) ?></div>

          <?php if ($tipo === 'unica'): ?>
            <div class="opts">
              <?php foreach ($opsPorPregunta[$pid] ?? [] as $i => $op): ?>
                <?php
                  $valor = is_null($op['valor']) ? '' : (string)$op['valor']; // value oculto (no se muestra)
                  $text  = (string)$op['texto'];                               // SOLO texto visible
                  $idFor = "q{$pid}_op{$i}";
                ?>
                <div class="opt-row">
                  <input type="radio" id="<?= h($idFor) ?>" name="q_<?= $pid ?>" value="<?= h($valor) ?>">
                  <label for="<?= h($idFor) ?>"><?= h($text) ?></label>
                </div>
              <?php endforeach; ?>
              <?php if (empty($opsPorPregunta[$pid])): ?>
                <div class="muted">Sin opciones configuradas</div>
              <?php endif; ?>
            </div>

          <?php elseif ($tipo === 'likert'): ?>
            <div class="likert-wrap">
              <?php for ($i=1; $i<=5; $i++): ?>
                <span class="star" data-v="<?= $i ?>">★</span>
              <?php endfor; ?>
              <input type="hidden" name="q_<?= $pid ?>" value="">
            </div>
            <div class="muted">Selecciona de 1 a 5 estrellas</div>

          <?php else: /* texto abierto */ ?>
            <textarea name="t_<?= $pid ?>" rows="3" placeholder="Escribe aquí..."></textarea>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <div class="actions">
        <button class="btn" type="submit">Enviar</button>
        <a class="btn secondary" href="javascript:history.back()">Atrás</a>
      </div>
    </form>
    <?php endif; ?>

  </section>
</main>
</body>
</html>
