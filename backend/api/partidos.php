<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
$p = requiere_login();

$partidos = $pdo->query("SELECT pa.id, pa.nombre, pa.lema, pa.descripcion, pe.nombre AS representante
                         FROM partidos pa JOIN personas pe ON pe.id = pa.persona_id
                         WHERE pa.estado = 'aprobado' ORDER BY RAND()")->fetchAll();

salida([
    'fase'      => fase(),
    'ha_votado' => (bool)$p['ha_votado'],
    'partidos'  => adjuntar_detalles($partidos),
]);
