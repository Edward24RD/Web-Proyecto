<?php
require_once __DIR__ . '/paginacion.php';

const ESTADOS_SOLICITUD = ['Pendiente', 'En proceso', 'En espera', 'Finalizada'];
const PRIORIDADES_SOLICITUD = ['Baja', 'Media', 'Alta'];

function claseEtiquetaSolicitud(string $valor): string
{
    return match ($valor) {
        'Pendiente' => 'etiqueta-pendiente',
        'En proceso' => 'etiqueta-azul',
        'En espera' => 'etiqueta-morada',
        'Finalizada' => 'etiqueta-verde',
        'Alta' => 'etiqueta-alta',
        'Media' => 'etiqueta-ambar',
        default => 'etiqueta-neutra',
    };
}

function etiquetaSolicitud(string $valor): string
{
    return '<span class="etiqueta ' . claseEtiquetaSolicitud($valor) . '">' . escapar($valor) . '</span>';
}

function leerFiltrosSolicitudes(bool $permitirPorAsignar): array
{
    return [
        'numero' => trim(filter_input(INPUT_GET, 'numero') ?? ''),
        'estado' => filter_input(INPUT_GET, 'estado') ?? '',
        'prioridad' => filter_input(INPUT_GET, 'prioridad') ?? '',
        'por_asignar' => $permitirPorAsignar && filter_input(INPUT_GET, 'por_asignar') === '1' ? '1' : '',
    ];
}

function listadoSolicitudes(PDO $conexion, array $filtros, string $permiso, array $parametros): array
{
    $condiciones = [$permiso];
    $textoNumero = preg_replace('/^#\s*/', '', $filtros['numero']);
    if ($textoNumero !== '') {
        $numero = ctype_digit($textoNumero) ? filter_var(ltrim($textoNumero, '0'), FILTER_VALIDATE_INT) : false;
        $condiciones[] = 's.id = ?';
        $parametros[] = $numero ?: 0;
    }
    if (in_array($filtros['estado'], ESTADOS_SOLICITUD, true)) {
        $condiciones[] = 's.estado = ?';
        $parametros[] = $filtros['estado'];
    }
    if (in_array($filtros['prioridad'], PRIORIDADES_SOLICITUD, true)) {
        $condiciones[] = 's.prioridad = ?';
        $parametros[] = $filtros['prioridad'];
    }
    if ($filtros['por_asignar']) {
        $condiciones[] = "s.empleado_id IS NULL AND s.estado = 'Pendiente'";
    }
    $desde = ' FROM solicitudes s JOIN clientes c ON c.id = s.cliente_id';
    $donde = ' WHERE ' . implode(' AND ', $condiciones);
    return paginar(
        $conexion,
        'SELECT COUNT(*)' . $desde . $donde,
        'SELECT s.id, s.estado, s.prioridad, s.fecha,
                v.nombre AS servicio, c.nombre AS cliente, u.nombre AS responsable'
        . $desde . ' JOIN servicios v ON v.id = s.servicio_id
        LEFT JOIN empleados e ON e.id = s.empleado_id LEFT JOIN usuarios u ON u.id = e.usuario_id'
        . $donde . ' ORDER BY s.fecha DESC, s.id DESC',
        $parametros
    );
}

function filtrosSolicitudes(string $ruta, array $contexto, array $filtros, bool $permitirPorAsignar): void
{
    ?>
    <form class="filtros-solicitudes" method="get" action="<?= escapar($ruta) ?>">
        <?php foreach ($contexto as $nombre => $valor): ?>
            <input type="hidden" name="<?= escapar($nombre) ?>" value="<?= escapar($valor) ?>">
        <?php endforeach; ?>
        <label>Buscar por número de solicitud
            <input type="search" name="numero" placeholder="Ej. #30" value="<?= escapar($filtros['numero']) ?>">
        </label>
        <label>Filtrar por estado
            <select name="estado">
                <option value="">Todos los estados</option>
                <?php foreach (ESTADOS_SOLICITUD as $estado): ?>
                    <option <?= $filtros['estado'] === $estado ? 'selected' : '' ?>><?= $estado ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Filtrar por prioridad
            <select name="prioridad">
                <option value="">Todas las prioridades</option>
                <?php foreach (PRIORIDADES_SOLICITUD as $prioridad): ?>
                    <option <?= $filtros['prioridad'] === $prioridad ? 'selected' : '' ?>><?= $prioridad ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="acciones filtros-acciones">
            <?php if ($permitirPorAsignar): ?>
                <label class="filtro-rapido"><input type="checkbox" name="por_asignar" value="1" <?= $filtros['por_asignar'] ? 'checked' : '' ?>> Pendientes sin responsable</label>
            <?php endif; ?>
            <button>Buscar</button>
            <?php if (array_filter($filtros)): ?>
                <a href="<?= escapar(urlListado($ruta, $contexto)) ?>">Limpiar filtros</a>
            <?php endif; ?>
        </div>
    </form>
    <?php
}
