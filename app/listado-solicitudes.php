<?php
[$solicitudes, , $pagina] = $listado;
$parametrosLista = $contexto + $filtros;
filtrosSolicitudes($rutaLista, $contexto, $filtros, $mostrarResponsable);
?>
<?php if (!$solicitudes): ?>
    <p><?= array_filter($filtros) ? 'No hay solicitudes que coincidan con los filtros.' : $mensajeVacio ?></p>
<?php else: ?>
    <table class="tabla-listado" role="table" aria-label="Listado de solicitudes">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col">Solicitud</th>
                <?php if ($mostrarCliente): ?><th scope="col">Cliente</th><?php endif; ?>
                <th scope="col">Estado</th>
                <th scope="col">Prioridad</th>
                <?php if ($mostrarResponsable): ?><th scope="col">Responsable</th><?php endif; ?>
                <th scope="col">Fecha de solicitud</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
        <?php foreach ($solicitudes as $solicitud): ?>
            <?php
            $detalle = urlListado('solicitud-historial.php', [
                'id' => (int) $solicitud['id'],
                'origen' => $contexto['id'] ?? '',
                'cliente' => $contexto['cliente'] ?? '',
                'pagina' => $pagina > 1 ? $pagina : '',
            ] + $filtros);
            $fecha = new DateTimeImmutable($solicitud['fecha']);
            ?>
            <tr role="row">
                <td class="fila-titulo" role="cell"><a href="<?= escapar($detalle) ?>">#<?= (int) $solicitud['id'] ?> · <?= escapar($solicitud['servicio']) ?></a></td>
                <?php if ($mostrarCliente): ?>
                    <td role="cell"><span class="dato-movil">Cliente</span><?= escapar($solicitud['cliente']) ?></td>
                <?php endif; ?>
                <td role="cell"><span class="dato-movil">Estado</span><?= etiquetaSolicitud($solicitud['estado']) ?></td>
                <td role="cell"><span class="dato-movil">Prioridad</span><?= etiquetaSolicitud($solicitud['prioridad']) ?></td>
                <?php if ($mostrarResponsable): ?>
                    <td role="cell"><span class="dato-movil">Responsable</span><?= escapar($solicitud['responsable'] ?? 'Por asignar') ?></td>
                <?php endif; ?>
                <td role="cell"><span class="dato-movil">Fecha de solicitud</span><time datetime="<?= $fecha->format('Y-m-d') ?>"><?= $fecha->format('d/m/Y') ?></time></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php mostrarPaginacion($listado, $rutaLista, $parametrosLista, 'Páginas de solicitudes'); ?>
<?php endif; ?>
