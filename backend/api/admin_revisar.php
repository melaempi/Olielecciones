<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('POST');
requiere_admin();
if (fase() !== 'propuestas') fallo('La fase de propuestas ha terminado: ya no se puede revisar.', 403);

$d       = entrada();
$id      = (int)($d['partido_id'] ?? 0);
$accion  = (string)($d['accion'] ?? '');
$mensaje = trim((string)($d['mensaje'] ?? ''));

$st = $pdo->prepare('SELECT id FROM partidos WHERE id = ?');
$st->execute([$id]);
if (!$st->fetchColumn()) fallo('Partido no encontrado.', 404);

if ($accion === 'aprobar') {
    $pdo->prepare("UPDATE partidos SET estado='aprobado', mensaje_admin=NULL WHERE id=?")->execute([$id]);
} elseif ($accion === 'rechazar') {
    if ($mensaje === '') fallo('Escribe un mensaje explicando qué debe cambiar.');
    if (mb_strlen($mensaje) > 500) fallo('Mensaje demasiado largo (máx. 500).');
    $pdo->prepare("UPDATE partidos SET estado='rechazado', mensaje_admin=? WHERE id=?")->execute([$mensaje, $id]);
} else {
    fallo('Acción no válida.');
}
salida(['ok' => true]);
