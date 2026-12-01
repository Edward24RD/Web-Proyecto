<?php
require __DIR__ . '/../app/administrador.php';
require __DIR__ . '/../app/paginacion.php';

$busqueda = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$desde = ' FROM clientes';
$parametros = [];
if ($busqueda !== '') {
    // INSTR encuentra el texto aunque solo se escriba una parte del dato.
    $desde .= ' WHERE INSTR(nombre, ?) OR INSTR(identificacion, ?) OR INSTR(telefono, ?)';
    $parametros = [$busqueda, $busqueda, $busqueda];
    $digitos = preg_replace('/[^0-9]/', '', $busqueda);
    if ($digitos !== '' && preg_match('/^[0-9 ()+-]+$/D', $busqueda)) {
        $desde .= " OR INSTR(REGEXP_REPLACE(telefono, '[^0-9]', ''), ?)";
        $parametros[] = $digitos;
    }
}
$listado = paginar($conexion, 'SELECT COUNT(*)' . $desde,
    'SELECT id, nombre, identificacion, telefono, activo' . $desde . ' ORDER BY nombre, id', $parametros);
[$clientes] = $listado;

// Al escribir en el buscador, JavaScript pide únicamente los resultados.
$soloResultados = ($_GET['vista'] ?? '') === 'resultados';
if (!$soloResultados):
    cabecera('Clientes', true);
?>
<div class="encabezado-pagina">
    <h1>Clientes</h1>
    <a class="boton" href="cliente-nuevo.php"><i data-lucide="plus" aria-hidden="true"></i> Registrar cliente</a>
</div>
<?php mostrarAviso('aviso_cliente'); ?>
<form class="buscador-listado" id="buscador" method="get" action="clientes.php" role="search">
    <label>Buscar por nombre, identificación o teléfono
        <input type="search" name="q" value="<?= escapar($busqueda) ?>">
    </label>
    <button class="boton-secundario"><i data-lucide="search" aria-hidden="true"></i> Buscar</button>
</form>
<section id="resultados" aria-label="Resultados de clientes" aria-live="polite">
<?php endif; ?>
<?php if (!$clientes): ?>
    <p><?= $busqueda === '' ? 'Todavía no hay fichas de clientes.' : 'No se encontraron clientes.' ?></p>
<?php else: ?>
    <table class="tabla-listado" role="table" aria-label="Listado de clientes">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">Cliente</th><th scope="col">Identificación</th><th scope="col">Teléfono</th>
                <th scope="col">Estado de la ficha</th><th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
        <?php foreach ($clientes as $cliente): ?>
            <tr role="row">
                <td class="fila-titulo" role="cell"><?= escapar($cliente['nombre']) ?></td>
                <td role="cell"><span class="dato-movil" aria-hidden="true">Identificación</span><?= escapar($cliente['identificacion']) ?></td>
                <td role="cell"><span class="dato-movil" aria-hidden="true">Teléfono</span><?= escapar($cliente['telefono']) ?></td>
                <td role="cell"><span class="dato-movil" aria-hidden="true">Estado de la ficha</span>
                    <span class="etiqueta <?= $cliente['activo'] ? 'etiqueta-verde' : 'etiqueta-roja' ?>"><?= $cliente['activo'] ? 'Activa' : 'Ficha desactivada' ?></span>
                </td>
                <td class="fila-opciones" role="cell"><div class="acciones">
                    <?php if ($cliente['activo']): ?>
                        <a href="cliente-nuevo.php?id=<?= (int) $cliente['id'] ?>">Editar</a>
                        <a href="cliente-desactivar.php?id=<?= (int) $cliente['id'] ?>">Desactivar</a>
                    <?php else: ?>
                        <a href="cliente-desactivar.php?id=<?= (int) $cliente['id'] ?>&amp;accion=reactivar">Reactivar</a>
                    <?php endif; ?>
                    <a href="solicitudes.php?cliente=<?= (int) $cliente['id'] ?>" aria-label="Ver solicitudes de <?= escapar($cliente['nombre']) ?>">Ver solicitudes</a>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php mostrarPaginacion($listado, 'clientes.php', ['q' => $busqueda], 'Páginas de clientes'); ?>
<?php endif; ?>
<?php if (!$soloResultados): ?>
</section>
<script src="js/clientes.js"></script>
<?php pie(); endif; ?>
