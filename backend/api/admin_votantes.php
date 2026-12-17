<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
requiere_admin();

// Solo dice QUIÉN ha votado, nunca a quién (los votos no guardan persona)
$han = []; $no = [];
foreach ($pdo->query('SELECT nombre, ha_votado FROM personas ORDER BY nombre') as $p) {
    if ($p['ha_votado']) $han[] = $p['nombre']; else $no[] = $p['nombre'];
}
salida(['han_votado' => $han, 'no_han_votado' => $no]);