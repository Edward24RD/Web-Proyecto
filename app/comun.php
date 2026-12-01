<?php
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

// Un cambio de contraseña invalida la marca de todas las sesiones de esa cuenta.
$rolSesion = null;
if (isset($_SESSION['usuario_id'])) {
    require_once __DIR__ . '/conexion.php';
    $verificarSesion = $conexion->prepare('SELECT clave_hash, rol FROM usuarios WHERE id = ? AND activo = 1');
    $verificarSesion->execute([$_SESSION['usuario_id']]);
    $cuentaVigente = $verificarSesion->fetch(PDO::FETCH_ASSOC);
    if (!$cuentaVigente || !hash_equals(hash('sha256', $cuentaVigente['clave_hash']), $_SESSION['marca_sesion'] ?? '')) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $rolSesion = $cuentaVigente['rol'];
    }
}

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ir(string $pagina): void
{
    header("Location: $pagina", true, 303);
    exit;
}

function exigirSesion(): int
{
    header('Cache-Control: no-store');
    if (!isset($_SESSION['usuario_id'])) {
        ir('entrar.php');
    }
    return (int) $_SESSION['usuario_id'];
}

function campo(string $nombre): string
{
    $valor = $_POST[$nombre] ?? '';
    return is_string($valor) ? $valor : '';
}

function claveValida(string $clave): bool
{
    return strlen($clave) <= 72 && !str_contains($clave, "\0") && preg_match('/^.{8,}$/usD', $clave) === 1;
}

function correoValido(string $correo): bool
{
    return strlen($correo) <= 150 && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
}

function mostrarAviso(string $clave): void
{
    if (isset($_SESSION[$clave])) {
        echo '<p class="exito" role="status">' . escapar($_SESSION[$clave]) . '</p>';
        unset($_SESSION[$clave]);
    }
}

// El token vincula cada formulario con la sesión que lo abrió.
$_SESSION['token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['token'], campo('token'))) {
    http_response_code(403);
    exit('Vuelve a abrir el formulario e inténtalo otra vez.');
}

function tokenFormulario(): void
{
    echo '<input type="hidden" name="token" value="' . escapar($_SESSION['token']) . '">';
}

function cabecera(string $titulo, bool $ancho = false, ?string $seccion = null): void
{
    global $rolSesion;
    $menu = match ($rolSesion) {
        'administrador' => [
            'cuenta.php' => 'Inicio', 'solicitudes.php' => 'Solicitudes', 'clientes.php' => 'Clientes',
            'empleados.php' => 'Empleados', 'servicios.php' => 'Servicios', 'reportes.php' => 'Reportes',
        ],
        'empleado' => ['cuenta.php' => 'Inicio', 'empleado-solicitudes.php' => 'Mis solicitudes'],
        'cliente' => ['cuenta.php' => 'Inicio', 'solicitudes.php' => 'Mis solicitudes', 'cuenta.php?vista=ficha' => 'Mi ficha'],
        default => [],
    };
    $pagina = basename($_SERVER['SCRIPT_NAME']);
    $seccion ??= match ($pagina) {
        'cliente-nuevo.php', 'cliente-desactivar.php' => 'clientes.php',
        'empleado.php', 'empleado-desactivar.php' => 'empleados.php',
        'empleado-solicitudes.php' => $rolSesion === 'administrador' ? 'empleados.php' : $pagina,
        'solicitud-historial.php' => $rolSesion === 'empleado' ? 'empleado-solicitudes.php'
            : ($rolSesion === 'administrador' && !empty($_GET['origen']) ? 'empleados.php' : 'solicitudes.php'),
        'cuenta.php' => $rolSesion === 'cliente' && ($_GET['vista'] ?? '') === 'ficha' ? 'cuenta.php?vista=ficha' : $pagina,
        default => $pagina,
    };
    $iconos = [
        'cuenta.php' => 'layout-dashboard',
        'solicitudes.php' => 'ticket',
        'clientes.php' => 'users',
        'empleados.php' => 'contact',
        'servicios.php' => 'wrench',
        'reportes.php' => 'chart-no-axes-column',
        'empleado-solicitudes.php' => 'ticket',
        'cuenta.php?vista=ficha' => 'id-card',
    ];
    $acceso = in_array($pagina, ['entrar.php', 'registro.php', 'recuperar.php', 'restablecer.php', 'confirmar-vinculacion.php'], true);
    ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escapar($titulo) ?> · Soporte técnico</title>
    <link rel="stylesheet" href="css/tema.css">
    <?php if (!in_array($pagina, ['restablecer.php', 'confirmar-vinculacion.php'], true)): ?>
        <script defer src="https://unpkg.com/lucide@latest"></script>
    <?php endif; ?>
    <script defer src="js/interfaz.js"></script>
</head>
<body class="<?= $rolSesion ? 'app' : ($acceso ? 'pagina-acceso' : 'pagina-publica') ?>">
    <header class="cabecera-app">
        <div class="barra-superior">
            <a class="marca" href="<?= $rolSesion ? 'cuenta.php' : 'index.php' ?>">
                <span class="marca-icono"><i data-lucide="headset" aria-hidden="true"></i></span>
                Soporte técnico
            </a>
            <?php if ($menu): ?>
                <button class="boton-secundario menu-toggle" type="button" aria-controls="navegacion-panel" aria-expanded="false">
                    <i data-lucide="panel-left" aria-hidden="true"></i> Menú
                </button>
            <?php elseif (!$acceso || $pagina !== 'entrar.php'): ?>
                <a class="boton boton-secundario" href="entrar.php">Iniciar sesión</a>
            <?php endif; ?>
        </div>
        <?php if ($menu): ?>
            <div class="navegacion-panel" id="navegacion-panel">
                <nav class="menu-app" aria-label="Navegación principal">
                    <?php foreach ($menu as $ruta => $etiqueta): ?>
                        <a href="<?= escapar($ruta) ?>" <?= $seccion === $ruta ? 'aria-current="page"' : '' ?>>
                            <i data-lucide="<?= $iconos[$ruta] ?>" aria-hidden="true"></i><?= escapar($etiqueta) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <form class="salida" method="post" action="salir.php">
                    <?php tokenFormulario(); ?>
                    <button class="boton-secundario"><i data-lucide="log-out" aria-hidden="true"></i> Cerrar sesión</button>
                </form>
            </div>
        <?php endif; ?>
    </header>
    <main<?= $ancho ? ' class="contenido-ancho"' : '' ?>>
    <?php
}

function pie(): void
{
    echo '</main></body></html>';
}
