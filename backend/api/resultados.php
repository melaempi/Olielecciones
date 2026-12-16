<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
$p = requiere_login();
$publicos = fase() === 'resultados';
if (!$publicos && $p['rol'] !== 'admin') fallo('Los resultados aún no están disponibles.', 403);

$partidos = $pdo->query("SELECT pa.id, pa.nombre, COUNT(v.id) AS votos
                         FROM partidos pa LEFT JOIN votos v ON v.partido_id = pa.id
                         WHERE pa.estado = 'aprobado'
                         GROUP BY pa.id, pa.nombre ORDER BY votos DESC, pa.nombre")->fetchAll();
foreach ($partidos as &$x) $x['votos'] = (int)$x['votos'];

$total = array_sum(array_column($partidos, 'votos'));
$censo = (int)$pdo->query('SELECT COUNT(*) FROM personas')->fetchColumn();
salida(['publicos' => $publicos, 'partidos' => $partidos, 'total_votos' => $total, 'censo' => $censo]);
