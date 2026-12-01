<?php
function cargarFicha(PDO $conexion): array
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $consulta = $conexion->prepare('SELECT * FROM clientes WHERE id = ?');
    $consulta->execute([$id ?: 0]);
    $ficha = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$ficha) {
        http_response_code(404);
        cabecera('Cliente no encontrado');
        echo '<h1>Cliente no encontrado</h1><a href="clientes.php">Volver a clientes</a>';
        pie();
        exit;
    }
    return $ficha;
}

function validarContacto(string $identificacion, string $telefono): string
{
    if (strlen($identificacion) > 25 || !preg_match('/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/D', $identificacion)) {
        return 'La identificación admite letras, números y guiones, hasta 25 caracteres.';
    }
    $digitos = preg_replace('/[^0-9]/', '', $telefono);
    if (strlen($telefono) > 25 || !preg_match('/^\+?[0-9 ()-]+$/D', $telefono) || strlen($digitos) < 7 || strlen($digitos) > 15) {
        return 'Escribe un teléfono con entre 7 y 15 dígitos. Puedes incluir el prefijo del país.';
    }
    return '';
}
