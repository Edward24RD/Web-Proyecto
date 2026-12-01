<?php
// Ejecutar después de verificar la identidad de quien solicita el cambio.
if (PHP_SAPI !== 'cli') {
    exit;
}
$correo = $argv[1] ?? '';
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) {
    fwrite(STDERR, "Uso: php herramientas/restablecer-clave.php correo\n");
    exit(1);
}
require __DIR__ . '/../app/conexion.php';
$clave = bin2hex(random_bytes(12));
$actualizar = $conexion->prepare('UPDATE usuarios SET clave_hash = ? WHERE correo = ? AND activo = 1');
$actualizar->execute([password_hash($clave, PASSWORD_DEFAULT), $correo]);
if ($actualizar->rowCount() !== 1) {
    fwrite(STDERR, "No se encontró una cuenta activa con ese correo.\n");
    exit(1);
}
echo $clave, PHP_EOL;
