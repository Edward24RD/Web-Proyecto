<?php
function urlAplicacion(): string
{
    return rtrim(getenv('APP_URL') ?: 'http://127.0.0.1:8000', '/');
}

function enviarCorreo(string $correo, string $asunto, string $mensaje): bool
{
    $url = urlAplicacion();
    // El servidor local de PHP guarda los mensajes en un buzón fuera de public.
    if (PHP_SAPI === 'cli-server' && $url === 'http://127.0.0.1:8000') {
        $local = getenv('LOCALAPPDATA');
        if (!$local) {
            return false;
        }
        $buzon = $local . '/WebProyecto/buzon';
        if (!is_dir($buzon) && !mkdir($buzon, 0700, true) && !is_dir($buzon)) {
            return false;
        }
        $archivo = $buzon . '/' . bin2hex(random_bytes(12)) . '.eml';
        $cabecera = "From: soporte@soporte.test\r\nTo: $correo\r\nSubject: $asunto\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n";
        return file_put_contents($archivo, $cabecera . $mensaje, LOCK_EX) !== false;
    }

    $remitente = getenv('CORREO_REMITENTE');
    if (!str_starts_with($url, 'https://') || !filter_var($remitente, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    return mail($correo, $asunto, $mensaje, [
        'From' => $remitente,
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
}
