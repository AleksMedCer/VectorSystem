<?php
require __DIR__ . '/../../app/bootstrap.php';
use App\Auth\Auth;

$auth = new Auth(db());
$auth->requiereLogin();
if (!$auth->tieneRol('admin') && !$auth->tieneRol('gerente')) { json_out(['error'=>'Solo admin o gerente'],403); exit; }

$sql = "SELECT e.titulo, COUNT(re.id) AS total
        FROM encuestas e
        LEFT JOIN respuestas_encuesta re ON re.id_encuesta = e.id
        GROUP BY e.id, e.titulo
        ORDER BY total DESC, e.id DESC";
$rows = db()->query($sql)->fetchAll();
$labels = array_column($rows,'titulo');
$values = array_map('intval', array_column($rows,'total'));
json_out(['labels'=>$labels,'values'=>$values]);
