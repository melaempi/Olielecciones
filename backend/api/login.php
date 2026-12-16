<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('POST');

$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$pdo->exec("DELETE FROM intentos_login WHERE fecha < NOW() - INTERVAL 1 DAY");
$st = $pdo->prepare("SELECT COUNT(*) FROM intentos_login WHERE ip = ? AND fecha > NOW() - INTERVAL 15 MINUTE");
$st->execute([$ip]);
if ((int)$st->fetchColumn() >= 10) fallo('Demasiados intentos. Espera 15 minutos.', 429);

$codigo = normaliza_codigo((string)(entrada()['codigo'] ?? ''));
$st = $pdo->prepare('SELECT id, nombre, rol, ha_votado FROM personas WHERE codigo_hash = ?');
$st->execute([hash('sha256', $codigo)]);
$p = $st->fetch();

if (!$codigo || !$p) {
    $pdo->prepare('INSERT INTO intentos_login (ip) VALUES (?)')->execute([$ip]);
    fallo('Código incorrecto.', 401);
}

session_regenerate_id(true);
$_SESSION['persona_id'] = (int)$p['id'];
salida(['nombre' => $p['nombre'], 'rol' => $p['rol'], 'ha_votado' => (bool)$p['ha_votado'], 'fase' => fase()]);
