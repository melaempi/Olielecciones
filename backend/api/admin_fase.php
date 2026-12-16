<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('POST');
requiere_admin();

$nueva = (string)(entrada()['fase'] ?? '');
if (!in_array($nueva, ['propuestas', 'votacion', 'cerrada', 'resultados'], true)) fallo('Fase no válida.');

if ($nueva === 'votacion') {
    $pend = (int)$pdo->query("SELECT COUNT(*) FROM partidos WHERE estado='pendiente'")->fetchColumn();
    if ($pend > 0) fallo("Quedan $pend partido(s) pendientes de revisar.", 409);
    $apr = (int)$pdo->query("SELECT COUNT(*) FROM partidos WHERE estado='aprobado'")->fetchColumn();
    if ($apr < 2) fallo('Hace falta al menos 2 partidos aprobados.', 409);
}
if ($nueva === 'propuestas') {
    $votos = (int)$pdo->query('SELECT COUNT(*) FROM votos')->fetchColumn();
    if ($votos > 0) fallo('Ya hay votos emitidos: no se puede volver a la fase de propuestas.', 409);
}

$pdo->prepare("UPDATE ajustes SET valor = ? WHERE clave = 'fase'")->execute([$nueva]);
salida(['ok' => true, 'fase' => $nueva]);
