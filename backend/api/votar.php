<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('POST');
$p = requiere_login();
if (fase() !== 'votacion') fallo('La votación no está abierta.', 403);

$d         = entrada();
$enBlanco  = ($d['en_blanco'] ?? false) === true;
$partidoId = (int)($d['partido_id'] ?? 0);

$pdo->beginTransaction();
// Marca "ha votado" solo si aún no lo había hecho (atómico: evita doble voto con dos pestañas)
$st = $pdo->prepare('UPDATE personas SET ha_votado = 1 WHERE id = ? AND ha_votado = 0');
$st->execute([$p['id']]);
if ($st->rowCount() !== 1) { $pdo->rollBack(); fallo('Ya has votado.', 409); }

if (!$enBlanco) {
    $st = $pdo->prepare("SELECT id FROM partidos WHERE id = ? AND estado = 'aprobado'");
    $st->execute([$partidoId]);
    if (!$st->fetchColumn()) { $pdo->rollBack(); fallo('Partido no válido.'); }
}

// El voto NO guarda quién lo emitió. partido_id NULL = voto en blanco.
$pdo->prepare('INSERT INTO votos (partido_id) VALUES (?)')->execute([$enBlanco ? null : $partidoId]);
$pdo->commit();
salida(['ok' => true]);