<?php

declare(strict_types=1);

/**
 * CFO Patagonia by DRC & Co. — Recepción del formulario de consulta.
 * VPS con Nginx y PHP-FPM. Envía la consulta por SMTP autenticado con TLS.
 * Las credenciales se leen de un archivo fuera de la carpeta web.
 * Sin base de datos.
 */
const DESTINO = 'alfredo@cfopatagonia.com.ar';
const SMTP_CONFIG_PREDETERMINADO = '/etc/cfopatagonia/smtp.php';
const SMTP_TIMEOUT = 15;

const SERVICIOS = ['CFO Externo', 'Controller de Gestión', 'BPO Contable', 'Automatización e IA', 'Diagnóstico integral'];

const LIMITES = [
    'nombre' => [2, 120],
    'empresa' => [2, 160],
    'email' => [5, 180],
    'telefono' => [0, 40],
    'servicio' => [1, 60],
    'mensaje' => [10, 3000],
];

function largo(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function limpiar_linea(string $s): string
{
    $s = strip_tags($s);
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? '';
    $s = preg_replace('/\s+/u', ' ', $s) ?? '';

    return trim($s);
}

function limpiar_texto(string $s): string
{
    $s = strip_tags($s);
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';

    return trim($s);
}

function tiene_saltos(string $s): bool
{
    return preg_match('/[\r\n]/', $s) === 1;
}

function quiere_json(): bool
{
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

    return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
}

function escapar(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function registrar_error_envio(string $motivo): void
{
    $motivo = preg_replace('/[\r\n]+/', ' ', $motivo) ?? $motivo;
    $linea = '[cfo-contacto] envio SMTP fallido: '.$motivo;
    error_log($linea);

    $archivo = getenv('CFO_CONTACTO_ERROR_LOG');
    if (! is_string($archivo) || $archivo === '') {
        $archivo = '/var/log/cfopatagonia/contacto.log';
    }
    $dir = realpath(dirname($archivo));
    $web = realpath(__DIR__);
    if ($dir === false || $web === false) {
        return;
    }
    $dirNorm = strtolower(rtrim(str_replace('\\', '/', $dir), '/')).'/';
    $webNorm = strtolower(rtrim(str_replace('\\', '/', $web), '/')).'/';
    if (str_starts_with($dirNorm, $webNorm)) {
        return;
    }
    if (is_writable($dir)) {
        @file_put_contents($archivo, gmdate('c').' '.$linea.PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function responder(bool $ok, int $status, string $mensaje, array $errores = []): never
{
    http_response_code($status);
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if (quiere_json()) {
        header('Content-Type: application/json; charset=utf-8');
        $out = ['ok' => $ok, $ok ? 'message' : 'error' => $mensaje];
        if ($errores) {
            $out['fields'] = $errores;
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    $titulo = $ok ? 'Recibimos tu consulta' : 'No pudimos enviar tu consulta';
    $lista = '';
    if ($errores) {
        $lista = '<ul>';
        foreach ($errores as $e) {
            $lista .= '<li>'.escapar((string) $e).'</li>';
        }
        $lista .= '</ul>';
    }
    $volver = $ok ? 'index.html' : 'index.html#contacto';
    echo '<!doctype html><html lang="es-AR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        .'<meta name="robots" content="noindex, nofollow"><title>'.escapar($titulo).' | CFO Patagonia</title>'
        .'<link rel="icon" href="favicon.ico" sizes="any"><link rel="stylesheet" href="styles.css"></head>'
        .'<body><main class="legal-page"><div class="container"><h1>'.escapar($titulo).'</h1><p>'.escapar($mensaje).'</p>'.$lista
        .'<p><a class="btn btn-accent" href="'.$volver.'">Volver al sitio</a></p>'
        .'<p>También podés escribirnos a <a href="mailto:'.DESTINO.'">'.DESTINO.'</a> o por WhatsApp al <a href="https://wa.me/5492993439206" rel="noopener noreferrer">+54 9 299 343-9206</a>.</p>'
        .'</div></main></body></html>';
    exit;
}

function ruta_config_smtp(): string
{
    $env = getenv('CFO_SMTP_CONFIG');
    if (is_string($env) && $env !== '') {
        return $env;
    }

    return SMTP_CONFIG_PREDETERMINADO;
}

function config_smtp_fuera_de_web(string $ruta): bool
{
    $real = realpath($ruta);
    $web = realpath(__DIR__);
    if ($real === false || $web === false) {
        return false;
    }
    $realNorm = strtolower(str_replace('\\', '/', $real));
    $webNorm = strtolower(rtrim(str_replace('\\', '/', $web), '/')).'/';

    return ! str_starts_with($realNorm, $webNorm);
}

/**
 * @return array{host:string,port:int,encryption:string,username:string,password:string,from_email:string,from_name:string,to_email:string}|null
 */
function cargar_config_smtp(): ?array
{
    $ruta = ruta_config_smtp();
    if (! is_file($ruta) || ! is_readable($ruta)) {
        registrar_error_envio('archivo de configuracion SMTP ausente o ilegible');

        return null;
    }
    if (! config_smtp_fuera_de_web($ruta)) {
        registrar_error_envio('archivo de configuracion SMTP dentro de la carpeta web');

        return null;
    }

    $cfg = include $ruta;
    if (! is_array($cfg)) {
        registrar_error_envio('archivo de configuracion SMTP invalido');

        return null;
    }

    $host = trim((string) ($cfg['host'] ?? ''));
    $port = (int) ($cfg['port'] ?? 0);
    $encryption = strtolower(trim((string) ($cfg['encryption'] ?? '')));
    $username = (string) ($cfg['username'] ?? '');
    $password = (string) ($cfg['password'] ?? '');
    $fromEmail = strtolower(trim((string) ($cfg['from_email'] ?? '')));
    $fromName = trim((string) ($cfg['from_name'] ?? 'CFO Patagonia Web'));
    $toEmail = strtolower(trim((string) ($cfg['to_email'] ?? DESTINO)));

    if ($host === '' || $port < 1 || $port > 65535 || $username === '' || $password === '') {
        registrar_error_envio('configuracion SMTP incompleta');

        return null;
    }
    if (! in_array($encryption, ['tls', 'ssl'], true)) {
        registrar_error_envio('la configuracion SMTP exige TLS');

        return null;
    }
    if (! filter_var($fromEmail, FILTER_VALIDATE_EMAIL) || ! str_ends_with($fromEmail, '@cfopatagonia.com.ar')) {
        registrar_error_envio('el remitente SMTP debe ser una casilla de cfopatagonia.com.ar');

        return null;
    }
    if (! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        registrar_error_envio('destinatario SMTP invalido');

        return null;
    }
    if ($fromName === '' || tiene_saltos($fromName) || tiene_saltos($fromEmail) || tiene_saltos($toEmail)) {
        registrar_error_envio('cabeceras SMTP invalidas');

        return null;
    }

    return [
        'host' => $host,
        'port' => $port,
        'encryption' => $encryption,
        'username' => $username,
        'password' => $password,
        'from_email' => $fromEmail,
        'from_name' => $fromName,
        'to_email' => $toEmail,
    ];
}

/**
 * @param  resource  $fp
 */
function smtp_leer($fp): string
{
    $respuesta = '';
    while (! feof($fp)) {
        $linea = fgets($fp, 1024);
        if ($linea === false) {
            break;
        }
        $respuesta .= $linea;
        if (preg_match('/^\d{3} /', $linea) === 1) {
            break;
        }
    }

    return $respuesta;
}

/**
 * @param  resource  $fp
 */
function smtp_escribir($fp, string $comando): void
{
    fwrite($fp, $comando."\r\n");
}

function smtp_codigo(string $respuesta): int
{
    return (int) substr($respuesta, 0, 3);
}

/**
 * @param  array{host:string,port:int,encryption:string,username:string,password:string,from_email:string,from_name:string,to_email:string}  $cfg
 */
function smtp_enviar(array $cfg, string $replyTo, string $asunto, string $cuerpo): bool
{
    $remoto = ($cfg['encryption'] === 'ssl' ? 'ssl://' : 'tcp://').$cfg['host'].':'.$cfg['port'];
    $contexto = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'SNI_enabled' => true,
            'peer_name' => $cfg['host'],
        ],
    ]);

    $fp = @stream_socket_client(
        $remoto,
        $errno,
        $errstr,
        SMTP_TIMEOUT,
        STREAM_CLIENT_CONNECT,
        $contexto
    );
    if ($fp === false) {
        registrar_error_envio('no se pudo conectar al servidor SMTP');

        return false;
    }

    stream_set_timeout($fp, SMTP_TIMEOUT);

    $cerrar = static function () use ($fp): void {
        fclose($fp);
    };

    $esperar = static function (int $codigo) use ($fp, $cerrar): bool {
        $respuesta = smtp_leer($fp);
        if (smtp_codigo($respuesta) !== $codigo) {
            registrar_error_envio('respuesta SMTP inesperada ('.smtp_codigo($respuesta).')');
            $cerrar();

            return false;
        }

        return true;
    };

    if (! $esperar(220)) {
        return false;
    }

    smtp_escribir($fp, 'EHLO cfopatagonia.com.ar');
    if (! $esperar(250)) {
        return false;
    }

    if ($cfg['encryption'] === 'tls') {
        smtp_escribir($fp, 'STARTTLS');
        if (! $esperar(220)) {
            return false;
        }
        $crypto = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($crypto !== true) {
            registrar_error_envio('no se pudo iniciar TLS con el servidor SMTP');
            $cerrar();

            return false;
        }
        smtp_escribir($fp, 'EHLO cfopatagonia.com.ar');
        if (! $esperar(250)) {
            return false;
        }
    }

    smtp_escribir($fp, 'AUTH LOGIN');
    if (! $esperar(334)) {
        return false;
    }
    smtp_escribir($fp, base64_encode($cfg['username']));
    if (! $esperar(334)) {
        return false;
    }
    smtp_escribir($fp, base64_encode($cfg['password']));
    if (! $esperar(235)) {
        return false;
    }

    smtp_escribir($fp, 'MAIL FROM:<'.$cfg['from_email'].'>');
    if (! $esperar(250)) {
        return false;
    }
    smtp_escribir($fp, 'RCPT TO:<'.$cfg['to_email'].'>');
    if (! $esperar(250)) {
        return false;
    }
    smtp_escribir($fp, 'DATA');
    if (! $esperar(354)) {
        return false;
    }

    $fromName = addcslashes($cfg['from_name'], '"\\');
    $cabeceras = [
        'Date: '.date('r'),
        'From: "'.$fromName.'" <'.$cfg['from_email'].'>',
        'To: <'.$cfg['to_email'].'>',
        'Reply-To: <'.$replyTo.'>',
        'Subject: '.$asunto,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: CFO Patagonia Web',
    ];
    foreach ($cabeceras as $h) {
        if (tiene_saltos($h)) {
            registrar_error_envio('cabecera de correo invalida');
            $cerrar();

            return false;
        }
    }

    $mensaje = implode("\r\n", $cabeceras)."\r\n\r\n".$cuerpo;
    $mensaje = str_replace(["\r\n.", "\n."], ["\r\n..", "\n.."], $mensaje);
    fwrite($fp, $mensaje."\r\n.\r\n");
    if (! $esperar(250)) {
        return false;
    }

    smtp_escribir($fp, 'QUIT');
    $cerrar();

    return true;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    responder(false, 405, 'Este formulario solo acepta envíos por POST.');
}

$ctype = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
if (str_contains($ctype, 'application/json')) {
    $raw = file_get_contents('php://input', false, null, 0, 65536);
    $data = json_decode((string) $raw, true);
    if (! is_array($data)) {
        responder(false, 400, 'El envío no tiene un formato válido.');
    }
} else {
    $data = $_POST;
}

$campo = static function (string $k) use ($data): string {
    $v = $data[$k] ?? '';

    return is_scalar($v) ? (string) $v : '';
};

// Honeypot: si un bot completa el campo oculto, respondemos como si todo hubiera salido bien, sin enviar nada.
if (trim($campo('sitio_web')) !== '') {
    responder(true, 200, 'Recibimos tu consulta. Te vamos a contactar a la brevedad.');
}

$nombre = limpiar_linea($campo('nombre'));
$empresa = limpiar_linea($campo('empresa'));
$emailRaw = trim($campo('email'));
$email = limpiar_linea($emailRaw);
$telefono = limpiar_linea($campo('telefono'));
$servicio = limpiar_linea($campo('servicio'));
$mensaje = limpiar_texto($campo('mensaje'));
$consent = strtolower(trim($campo('consentimiento')));

$errores = [];

if (tiene_saltos($emailRaw) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores['email'] = 'Ingresá un correo electrónico válido.';
}
foreach (['nombre' => $nombre, 'empresa' => $empresa, 'email' => $email, 'telefono' => $telefono, 'servicio' => $servicio, 'mensaje' => $mensaje] as $k => $v) {
    [$min, $max] = LIMITES[$k];
    $n = largo($v);
    if ($n < $min && ! isset($errores[$k])) {
        $errores[$k] = $min > 0 && $n === 0 ? 'Completá este campo.' : 'El texto es demasiado corto.';
    } elseif ($n > $max) {
        $errores[$k] = 'El texto supera el máximo de '.$max.' caracteres.';
    }
}
if ($servicio !== '' && ! in_array($servicio, SERVICIOS, true)) {
    $errores['servicio'] = 'Elegí un servicio de la lista.';
}
if ($telefono !== '' && ! preg_match('/^[0-9+()\-\.\s]{6,40}$/', $telefono)) {
    $errores['telefono'] = 'Ingresá un teléfono válido (solo números, espacios, +, guiones o paréntesis).';
}
if (! in_array($consent, ['acepto', 'on', '1', 'true', 'si', 'sí'], true)) {
    $errores['consentimiento'] = 'Tenés que aceptar la Política de privacidad.';
}

if ($errores) {
    responder(false, 400, 'Revisá los datos del formulario.', $errores);
}

// Defensa adicional contra inyección de cabeceras.
foreach ([$nombre, $empresa, $email] as $v) {
    if (tiene_saltos($v)) {
        responder(false, 400, 'Revisá los datos del formulario.');
    }
}

$asuntoTexto = 'Consulta web CFO Patagonia | '.$empresa;
$asunto = '=?UTF-8?B?'.base64_encode($asuntoTexto).'?=';

$cuerpo = implode("\n", [
    'Nueva consulta desde el formulario de cfopatagonia.com.ar',
    '',
    'Nombre y apellido: '.$nombre,
    'Empresa: '.$empresa,
    'Correo electrónico: '.$email,
    'Teléfono: '.($telefono !== '' ? $telefono : '(no informado)'),
    'Servicio de interés: '.$servicio,
    '',
    'Principal desafío:',
    $mensaje,
    '',
    'Consentimiento de privacidad: aceptado',
    'Fecha (UTC): '.gmdate('Y-m-d H:i:s'),
]);
$cuerpo = str_replace("\n", "\r\n", $cuerpo);

$cfg = cargar_config_smtp();
if ($cfg === null) {
    responder(false, 500, 'No pudimos enviar tu consulta en este momento. Escribinos a '.DESTINO.' o por WhatsApp al +54 9 299 343-9206.');
}

$enviado = smtp_enviar($cfg, $email, $asunto, $cuerpo);
if (! $enviado) {
    responder(false, 500, 'No pudimos enviar tu consulta en este momento. Escribinos a '.DESTINO.' o por WhatsApp al +54 9 299 343-9206.');
}

responder(true, 200, 'Recibimos tu consulta. Te vamos a contactar a la brevedad.');
