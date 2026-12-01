<?php
function paginaPedida(): int
{
    return filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
}

function urlListado(string $ruta, array $parametros): string
{
    $consulta = http_build_query(array_filter($parametros, fn($valor) => $valor !== ''));
    return $ruta . ($consulta === '' ? '' : '?' . $consulta);
}

function paginar(PDO $conexion, string $sqlTotal, string $sqlLista, array $parametros): array
{
    $consulta = $conexion->prepare($sqlTotal);
    $consulta->execute($parametros);
    $total = (int) $consulta->fetchColumn();
    $porPagina = 20;
    $paginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(paginaPedida(), $paginas);
    $inicio = ($pagina - 1) * $porPagina;
    $consulta = $conexion->prepare($sqlLista . " LIMIT $porPagina OFFSET $inicio");
    $consulta->execute($parametros);
    return [$consulta->fetchAll(PDO::FETCH_ASSOC), $total, $pagina, $paginas, $inicio];
}

function mostrarPaginacion(array $listado, string $ruta, array $parametros, string $etiqueta): void
{
    [$registros, $total, $pagina, $paginas, $inicio] = $listado;
    ?>
    <nav class="paginacion-listado" aria-label="<?= escapar($etiqueta) ?>">
        <span>Mostrando <?= $inicio + 1 ?>–<?= $inicio + count($registros) ?> de <?= $total ?></span>
        <div class="acciones">
            <?php if ($pagina > 1): ?>
                <a href="<?= escapar(urlListado($ruta, $parametros + ['pagina' => $pagina - 1])) ?>" rel="prev">Anterior</a>
            <?php endif; ?>
            <?php if ($pagina < $paginas): ?>
                <a href="<?= escapar(urlListado($ruta, $parametros + ['pagina' => $pagina + 1])) ?>" rel="next">Siguiente</a>
            <?php endif; ?>
        </div>
    </nav>
    <?php
}
