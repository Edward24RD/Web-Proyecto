<?php
// Ejecutar en consola con el correo de la nueva cuenta.
if (PHP_SAPI !== 'cli') {
    exit;
}
$correo = $argv[1] ?? '';
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) {
    fwrite(STDERR, "Uso: php herramientas/crear-admin.php correo\n");
    exit(1);
}
require __DIR__ . '/../app/conexion.php';
$clave = bin2hex(random_bytes(12));
$crear = $conexion->prepare("INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES ('Administrador', ?, ?, 'administrador')");
try {
    $crear->execute([$correo, password_hash($clave, PASSWORD_DEFAULT)]);
} catch (PDOException $error) {
    fwrite(STDERR, "No se pudo crear el administrador. Comprueba que el correo sea nuevo.\n");
    exit(1);
}
echo $clave, PHP_EOL;
