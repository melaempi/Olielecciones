<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('GET');
requiere_login();
// Los resultados solo se ven cuando se pasa a la fase 'resultados' (tampoco los admins antes)
if (fase() !== 'resultados') fallo('Los resultados aún no están disponibles.', 403);

$partidos = $pdo->query("SELECT pa.id, pa.nombre, COUNT(v.id) AS votos
                         FROM partidos pa LEFT JOIN votos v ON v.partido_id = pa.id
                         WHERE pa.estado = 'aprobado'
                         GROUP BY pa.id, pa.nombre ORDER BY votos DESC, pa.nombre")->fetchAll();
foreach ($partidos as &$x) $x['votos'] = (int)$x['votos'];

$enBlanco = (int)$pdo->query('SELECT COUNT(*) FROM votos WHERE partido_id IS NULL')->fetchColumn();
$total    = (int)$pdo->query('SELECT COUNT(*) FROM votos')->fetchColumn();
$censo    = (int)$pdo->query('SELECT COUNT(*) FROM personas')->fetchColumn();
salida(['partidos' => $partidos, 'en_blanco' => $enBlanco, 'total_votos' => $total, 'censo' => $censo]);