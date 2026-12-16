<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function salida(array $datos, int $codigo = 200): never {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
function fallo(string $mensaje, int $codigo = 400): never {
    salida(['error' => $mensaje], $codigo);
}

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    fallo('Error interno del servidor', 500);
});

// Producción: config.php en /privado (fuera de www). Local: backend/config.php
$config = null;
foreach ([__DIR__ . '/../../privado/config.php', __DIR__ . '/../config.php'] as $ruta) {
    if (is_file($ruta)) { $config = require $ruta; break; }
}
if (!is_array($config)) fallo('Falta config.php', 500);

$pdo = new PDO(
    "mysql:host={$config['db_host']};dbname={$config['db_nombre']};charset=utf8mb4",
    $config['db_usuario'],
    $config['db_clave'],
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

ini_set('session.gc_maxlifetime', '604800');
session_set_cookie_params([
    'lifetime' => 604800,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function solo_metodo(string $metodo): void {
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) fallo('Método no permitido', 405);
    // Los POST solo se aceptan como JSON (protección extra contra formularios de otras webs)
    if ($metodo === 'POST' && !str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        fallo('Formato no válido', 415);
    }
}

function entrada(): array {
    $j = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($j) ? $j : [];
}

function fase(): string {
    global $pdo;
    return (string)$pdo->query("SELECT valor FROM ajustes WHERE clave='fase'")->fetchColumn();
}

function normaliza_codigo(string $c): string {
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c));
}

function persona_actual(): ?array {
    global $pdo;
    if (empty($_SESSION['persona_id'])) return null;
    $st = $pdo->prepare('SELECT id, nombre, rol, ha_votado FROM personas WHERE id = ?');
    $st->execute([$_SESSION['persona_id']]);
    return $st->fetch() ?: null;
}

function requiere_login(): array {
    $p = persona_actual();
    if (!$p) fallo('No has iniciado sesión', 401);
    return $p;
}

function requiere_admin(): array {
    $p = requiere_login();
    if ($p['rol'] !== 'admin') fallo('Solo para admins', 403);
    return $p;
}

// Añade atributos y propuestas a una lista de partidos
function adjuntar_detalles(array $partidos): array {
    global $pdo;
    if (!$partidos) return [];
    $in = implode(',', array_map(fn($p) => (int)$p['id'], $partidos));

    $attrs = [];
    $q = $pdo->query("SELECT pa.partido_id, c.nombre AS categoria, o.nombre AS opcion
                      FROM partido_atributos pa
                      JOIN categorias c ON c.id = pa.categoria_id
                      JOIN opciones o ON o.id = pa.opcion_id
                      WHERE pa.partido_id IN ($in) ORDER BY c.orden");
    foreach ($q as $f) $attrs[$f['partido_id']][] = ['categoria' => $f['categoria'], 'opcion' => $f['opcion']];

    $props = [];
    $q = $pdo->query("SELECT partido_id, texto FROM propuestas WHERE partido_id IN ($in) ORDER BY orden, id");
    foreach ($q as $f) $props[$f['partido_id']][] = $f['texto'];

    return array_map(function ($p) use ($attrs, $props) {
        $p['atributos']   = $attrs[$p['id']] ?? [];
        $p['propuestas']  = $props[$p['id']] ?? [];
        return $p;
    }, $partidos);
}
