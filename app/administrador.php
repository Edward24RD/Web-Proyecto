<?php
require __DIR__ . '/comun.php';
exigirSesion();
if ($rolSesion !== 'administrador') {
    http_response_code(403);
    cabecera('Acceso restringido');
    echo '<h1>Acceso restringido</h1><p>Esta página requiere una cuenta de administrador.</p>';
    pie();
    exit;
}
