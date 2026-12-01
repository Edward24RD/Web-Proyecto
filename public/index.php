<?php
require __DIR__ . '/../app/comun.php';
require_once __DIR__ . '/../app/conexion.php';

$servicios = $conexion->query('SELECT nombre FROM servicios ORDER BY nombre')->fetchAll(PDO::FETCH_COLUMN);
cabecera('Servicios');
?>
<h1>Servicios</h1>
<ul class="catalogo">
    <?php foreach ($servicios as $nombre): ?>
        <li><?= escapar($nombre) ?></li>
    <?php endforeach; ?>
</ul>
<?php if (!isset($_SESSION['usuario_id'])): ?>
    <a class="boton" href="registro.php">Crear cuenta</a>
<?php endif; ?>
<?php pie(); ?>
