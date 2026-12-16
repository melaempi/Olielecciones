<?php
require __DIR__ . '/_bootstrap.php';
solo_metodo('POST');
$_SESSION = [];
session_destroy();
salida(['ok' => true]);
