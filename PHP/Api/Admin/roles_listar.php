<?php
require __DIR__ . '/../../app/bootstrap.php';
use App\Auth\Auth;
$auth = new Auth(db());
$auth->requiereLogin();
if (!$auth->tieneRol('admin')) { json_out(['error'=>'Solo admin'],403); exit; }

$rows = db()->query("SELECT id, nombre, slug FROM roles ORDER BY nombre")->fetchAll();
json_out($rows);
