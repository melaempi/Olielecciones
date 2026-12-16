<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
requiere_admin();

$partidos = $pdo->query("SELECT pa.id, pa.nombre, pa.lema, pa.descripcion, pa.estado, pa.mensaje_admin, pe.nombre AS representante
                         FROM partidos pa JOIN personas pe ON pe.id = pa.persona_id
                         ORDER BY FIELD(pa.estado,'pendiente','aprobado','rechazado'), pa.creado")->fetchAll();
$pendientes = count(array_filter($partidos, fn($x) => $x['estado'] === 'pendiente'));
salida(['fase' => fase(), 'pendientes' => $pendientes, 'partidos' => adjuntar_detalles($partidos)]);
