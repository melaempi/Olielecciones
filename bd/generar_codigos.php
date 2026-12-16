<?php
// Se ejecuta EN TU ORDENADOR :
//   php generar_codigos.php nombres.txt
//
// nombres.txt: un nombre por línea. Añade ",admin" a los admins. Ejemplo:
//   Oliver,admin
//   Marta
//   Jordi
//
// Genera:
//   codigos.txt            -> nombre + código en claro (para enviarlo por privado). NO subir a GitHub.
//   insertar_personas.sql  -> se importa en phpMyAdmin (guarda solo el hash de cada código).

if (PHP_SAPI !== 'cli') exit("Ejecútalo desde la terminal.\n");

$archivo = $argv[1] ?? __DIR__ . '/nombres.txt';
if (!is_file($archivo)) exit("No encuentro $archivo. Crea un archivo con un nombre por línea.\n");

$alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sin 0/O/1/I para evitar confusiones
function codigo_aleatorio(string $alfabeto): string {
    $c = '';
    for ($i = 0; $i < 10; $i++) $c .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    return $c;
}

$usados = [];
$filas = [];
$texto = '';
foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
    $partes = array_map('trim', explode(',', $linea));
    $nombre = $partes[0];
    if ($nombre === '') continue;
    $rol = (($partes[1] ?? '') === 'admin') ? 'admin' : 'votante';

    do { $c = codigo_aleatorio($alfabeto); } while (isset($usados[$c]));
    $usados[$c] = true;

    $nombreSql = str_replace(['\\', "'"], ['\\\\', "''"], $nombre);
    $filas[] = "('$nombreSql', '" . hash('sha256', $c) . "', '$rol')";
    $texto  .= sprintf("%-25s %s-%s  (%s)\n", $nombre, substr($c, 0, 5), substr($c, 5), $rol);
}

file_put_contents(__DIR__ . '/insertar_personas.sql',
    "INSERT INTO personas (nombre, codigo_hash, rol) VALUES\n" . implode(",\n", $filas) . ";\n");
file_put_contents(__DIR__ . '/codigos.txt', $texto);
echo count($filas) . " personas generadas.\nRevisa codigos.txt e importa insertar_personas.sql en phpMyAdmin.\n";
