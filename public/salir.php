<?php
require __DIR__ . '/../app/comun.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Usa el botón Cerrar sesión de tu cuenta.');
}
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
ir('entrar.php');
