<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
$p = requiere_login();
salida(['nombre' => $p['nombre'], 'rol' => $p['rol'], 'ha_votado' => (bool)$p['ha_votado'], 'fase' => fase()]);
