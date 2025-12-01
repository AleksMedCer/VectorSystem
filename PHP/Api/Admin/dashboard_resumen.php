<?php
// VectorSystem/php/api/admin/dashboard_resumen.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
session_start();

try {
    // ===== Seguridad: sesión y rol (admin o gerente)
    if (!isset($_SESSION['usuario'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'No autenticado']);
        exit;
    }
    // Compatibilidad: roles puede ser array o string
    $roles = $_SESSION['usuario']['roles'] ?? ($_SESSION['usuario']['rol'] ?? []);
    if (is_string($roles)) $roles = [$roles];
    if (!array_intersect($roles, ['admin', 'gerente'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'No autorizado']);
        exit;
    }

    require_once __DIR__ . '/../../app/bootstrap.php'; // Debe exponer get_pdo()
    $pdo = get_pdo();

    // Helpers de robustez
    $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

    $hasTable = function(string $table) use ($pdo, $dbName): bool {
        $q = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $q->execute([$dbName, $table]);
        return (bool)$q->fetchColumn();
    };

    $hasColumn = function(string $table, string $col) use ($pdo, $dbName): bool {
        $q = $pdo->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $q->execute([$dbName, $table, $col]);
        return (bool)$q->fetchColumn();
    };

    $safeScalar = function(string $sql) use ($pdo) {
        try {
            return (int)$pdo->query($sql)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    };

    // ===== Totales (con comprobaciones)
    $encuestas_totales = $hasTable('encuestas')
        ? $safeScalar('SELECT COUNT(*) FROM encuestas')
        : 0;

    $encuestas_vigentes = 0;
    if ($hasTable('encuestas') && $hasColumn('encuestas','estado') && $hasColumn('encuestas','fecha_inicio') && $hasColumn('encuestas','fecha_fin')) {
        // Usamos CURDATE() para compararlo con DATE/DATETIME
        $encuestas_vigentes = $safeScalar("
            SELECT COUNT(*) FROM encuestas
            WHERE estado = 'publicada'
              AND CURDATE() BETWEEN DATE(fecha_inicio) AND DATE(fecha_fin)
        ");
    }

    $respuestas_totales = $hasTable('respuestas')
        ? $safeScalar('SELECT COUNT(*) FROM respuestas')
        : 0;

    // Encuestados únicos (si existe tabla/columna)
    $encuestados_totales = null;
    if ($hasTable('respuestas') && $hasColumn('respuestas','id_usuario_final')) {
        $encuestados_totales = $safeScalar('SELECT COUNT(DISTINCT id_usuario_final) FROM respuestas WHERE id_usuario_final IS NOT NULL');
    } elseif ($hasTable('usuarios_finales')) {
        // Si existe tabla usuarios_finales pero no la FK, dejamos null para no inducir a error
        $encuestados_totales = null;
    }

    // ===== Últimos 10 envíos
    $recientes = [];
    if ($hasTable('respuestas')) {
        $joinUF = ($hasTable('usuarios_finales') && $hasColumn('respuestas','id_usuario_final'));
        $sql = "
            SELECT r.id,
                   r.creado_el AS enviado_el,
                   e.titulo    AS encuesta" .
                   ($joinUF ? ",
                   uf.nombre   AS nombre,
                   uf.apellido AS apellido,
                   uf.celular  AS celular,
                   uf.correo   AS correo" : "") . "
            FROM respuestas r
            LEFT JOIN encuestas e ON e.id = r.id_encuesta " .
            ($joinUF ? "LEFT JOIN usuarios_finales uf ON uf.id = r.id_usuario_final " : "") . "
            ORDER BY r.creado_el DESC
            LIMIT 10
        ";
        try {
            $st = $pdo->query($sql);
            $recientes = $st->fetchAll(PDO::FETCH_ASSOC);
            if (!$joinUF) {
                // Normalizamos campos faltantes
                foreach ($recientes as &$row) {
                    $row['nombre'] = null; $row['apellido'] = null;
                    $row['celular'] = null; $row['correo'] = null;
                }
            }
        } catch (\Throwable $e) {
            // Si algo falla, devolvemos arreglo vacío
            $recientes = [];
        }
    }

    echo json_encode([
        'ok' => true,
        'totales' => [
            'encuestas_vigentes'  => $encuestas_vigentes,
            'encuestas_totales'   => $encuestas_totales,
            'respuestas_totales'  => $respuestas_totales,
            'encuestados_totales' => $encuestados_totales,
        ],
        'recientes' => $recientes
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error en el servidor']);
}
