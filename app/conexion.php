<?php
$configuracionLocal = __DIR__ . '/configuracion.local.php';
if (is_file($configuracionLocal)) {
    require $configuracionLocal;
}
$servidor = getenv('DB_HOST') ?: '127.0.0.1';
$puerto = getenv('DB_PORT') ?: '3306';
$baseDatos = getenv('DB_NOMBRE') ?: 'gestion_servicios';
$contarFilas = defined('Pdo\\Mysql::ATTR_FOUND_ROWS') ? Pdo\Mysql::ATTR_FOUND_ROWS : PDO::MYSQL_ATTR_FOUND_ROWS;
try {
    $conexion = new PDO(
        "mysql:host=$servidor;port=$puerto;dbname=$baseDatos;charset=utf8mb4",
        getenv('DB_USUARIO'),
        getenv('DB_CLAVE'),
        [
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Un UPDATE cuenta la fila encontrada incluso si se guardan los mismos datos.
            $contarFilas => true,
        ]
    );
} catch (PDOException $error) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "No se pudo conectar a la base de datos.\n");
        exit(1);
    }
    http_response_code(503);
    exit('No se pudo conectar a la base de datos.');
}
