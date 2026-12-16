<?php
require __DIR__ . '/_bootstrap.php';
$p = requiere_login();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare('SELECT id, nombre, lema, descripcion, estado, mensaje_admin FROM partidos WHERE persona_id = ?');
    $st->execute([$p['id']]);
    $partido = $st->fetch();
    if ($partido) {
        $a = $pdo->prepare('SELECT categoria_id, opcion_id FROM partido_atributos WHERE partido_id = ?');
        $a->execute([$partido['id']]);
        $partido['atributos'] = $a->fetchAll();
        $r = $pdo->prepare('SELECT texto FROM propuestas WHERE partido_id = ? ORDER BY orden, id');
        $r->execute([$partido['id']]);
        $partido['propuestas'] = $r->fetchAll(PDO::FETCH_COLUMN);
    }
    salida(['partido' => $partido ?: null, 'editable' => fase() === 'propuestas', 'fase' => fase()]);
}

solo_metodo('POST');
if (fase() !== 'propuestas') fallo('La fase de propuestas ha terminado: ya no se puede editar.', 403);

$d      = entrada();
$nombre = trim((string)($d['nombre'] ?? ''));
$lema   = trim((string)($d['lema'] ?? ''));
$desc   = trim((string)($d['descripcion'] ?? ''));
if ($nombre === '' || mb_strlen($nombre) > 60) fallo('El nombre es obligatorio (máx. 60 caracteres).');
if (mb_strlen($lema) > 120)  fallo('El lema es demasiado largo (máx. 120).');
if (mb_strlen($desc) > 1000) fallo('La descripción es demasiado larga (máx. 1000).');

// Atributos: entre 1 y 3, una opción por categoría
$validas = [];
foreach ($pdo->query('SELECT id, categoria_id FROM opciones') as $o) $validas[(int)$o['id']] = (int)$o['categoria_id'];
$limpios = [];
foreach (is_array($d['atributos'] ?? null) ? $d['atributos'] : [] as $a) {
    $cat = (int)($a['categoria_id'] ?? 0);
    $op  = (int)($a['opcion_id'] ?? 0);
    if (!isset($validas[$op]) || $validas[$op] !== $cat) fallo('Atributo no válido.');
    $limpios[$cat] = $op;
}
if (count($limpios) < 1 || count($limpios) > 3) fallo('Elige entre 1 y 3 atributos.');

// Propuestas: máximo 5, hasta 200 caracteres
$props = [];
foreach (is_array($d['propuestas'] ?? null) ? $d['propuestas'] : [] as $t) {
    $t = trim((string)$t);
    if ($t === '') continue;
    if (mb_strlen($t) > 200) fallo('Una propuesta supera los 200 caracteres.');
    $props[] = $t;
}
if (count($props) > 5) fallo('Máximo 5 propuestas.');

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT id FROM partidos WHERE persona_id = ?');
    $st->execute([$p['id']]);
    $id = $st->fetchColumn();

    if ($id) {
        $pdo->prepare("UPDATE partidos SET nombre=?, lema=?, descripcion=?, estado='pendiente', mensaje_admin=NULL WHERE id=?")
            ->execute([$nombre, $lema, $desc, $id]);
        $pdo->prepare('DELETE FROM partido_atributos WHERE partido_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM propuestas WHERE partido_id=?')->execute([$id]);
    } else {
        $pdo->prepare('INSERT INTO partidos (persona_id, nombre, lema, descripcion) VALUES (?,?,?,?)')
            ->execute([$p['id'], $nombre, $lema, $desc]);
        $id = $pdo->lastInsertId();
    }
    $ins = $pdo->prepare('INSERT INTO partido_atributos (partido_id, categoria_id, opcion_id) VALUES (?,?,?)');
    foreach ($limpios as $cat => $op) $ins->execute([$id, $cat, $op]);
    $ins = $pdo->prepare('INSERT INTO propuestas (partido_id, texto, orden) VALUES (?,?,?)');
    foreach ($props as $i => $t) $ins->execute([$id, $t, $i]);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23000') fallo('Ya existe un partido con ese nombre.', 409);
    throw $e;
}
salida(['ok' => true]);
