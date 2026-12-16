<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
requiere_login();

$cats = $pdo->query('SELECT id, nombre FROM categorias ORDER BY orden, id')->fetchAll();
$ops  = $pdo->query('SELECT id, categoria_id, nombre FROM opciones ORDER BY orden, id')->fetchAll();
foreach ($cats as &$c) {
    $c['opciones'] = array_values(array_filter($ops, fn($o) => $o['categoria_id'] == $c['id']));
}
salida(['categorias' => $cats]);
