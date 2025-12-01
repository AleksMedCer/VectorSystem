<?php
require __DIR__ . '/../../app/bootstrap.php';
use App\Auth\Auth;

$auth = new Auth(db());
$auth->requiereLogin();
if (!$auth->tieneRol('admin')) { json_out(['error'=>'Solo admin'],403); exit; }

$data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$id = (int)($data['id'] ?? 0);
$nombre = isset($data['nombre']) ? trim((string)$data['nombre']) : null;
$correo = isset($data['correo']) ? trim((string)$data['correo']) : null;
$pass   = isset($data['contrasena']) ? (string)$data['contrasena'] : null;

if ($id<=0) { json_out(['error'=>'ID inválido'],422); exit; }

$pdo = db();
$sets = [];
$params = [];
if ($nombre !== null){ $sets[] = "nombre = ?"; $params[] = $nombre; }
if ($correo !== null){ $sets[] = "correo = ?"; $params[] = ($correo !== '' ? $correo : null); }
if ($pass !== null)  {
    if (strlen($pass) < 6) { json_out(['error'=>'Contraseña muy corta'],422); exit; }
    $sets[] = "contra = ?"; $params[] = password_hash($pass, PASSWORD_DEFAULT);
}
$sets[] = "actualizado_el = NOW()";
$params[] = $id;

$sql = "UPDATE usuarios SET ".implode(',', $sets)." WHERE id = ?";
$stm = $pdo->prepare($sql);
$stm->execute($params);

json_out(['ok'=>true,'rows'=>$stm->rowCount()]);
