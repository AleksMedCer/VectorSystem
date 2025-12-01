<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

$uid = require_login();
$roles = current_roles();
if (!in_array('admin',$roles,true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Solo administrador'], JSON_UNESCAPED_UNICODE);
    exit;
}

try{
    $pdo = db();
    // Un único rol por usuario (si existiese más de uno, tomamos el de menor id_rol)
    $sql = "
      SELECT u.id, u.nombre, u.usuario, u.correo,
             COALESCE(r.slug, LOWER(r.nombre)) AS rol
      FROM usuarios u
      LEFT JOIN (
        SELECT ur1.id_usuario, ur1.id_rol
        FROM usuarios_roles ur1
        JOIN (
          SELECT id_usuario, MIN(id_rol) AS min_rol
          FROM usuarios_roles GROUP BY id_usuario
        ) t ON t.id_usuario = ur1.id_usuario AND t.min_rol = ur1.id_rol
      ) x ON x.id_usuario = u.id
      LEFT JOIN roles r ON r.id = x.id_rol
      ORDER BY u.id ASC
    ";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
} catch(Throwable $e){
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
