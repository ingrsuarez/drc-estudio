<?php
declare(strict_types=1);

/**
 * CFO Patagonia by DRC & Co. — Recepción del formulario de consulta.
 * Hostinger shared hosting, PHP 8.x. Envía la consulta por correo a la casilla del estudio.
 * Sin base de datos y sin intermediarios de terceros.
 */

const DESTINO        = 'alfredo@cfopatagonia.com.ar';
const REMITENTE      = 'CFO Patagonia Web <no-reply@cfopatagonia.com.ar>';
const REMITENTE_SOBRE = 'no-reply@cfopatagonia.com.ar';

const SERVICIOS = ['CFO Externo', 'Controller de Gestión', 'BPO Contable', 'Automatización e IA', 'Diagnóstico integral'];

const LIMITES = [
    'nombre'   => [2, 120],
    'empresa'  => [2, 160],
    'email'    => [5, 180],
    'telefono' => [0, 40],
    'servicio' => [1, 60],
    'mensaje'  => [10, 3000],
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
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
}

function escapar(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
            $lista .= '<li>' . escapar((string)$e) . '</li>';
        }
        $lista .= '</ul>';
    }
    $volver = $ok ? 'index.html' : 'index.html#contacto';
    echo '<!doctype html><html lang="es-AR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . escapar($titulo) . ' | CFO Patagonia</title>'
        . '<link rel="icon" href="favicon.ico" sizes="any"><link rel="stylesheet" href="styles.css"></head>'
        . '<body><main class="legal-page"><div class="container"><h1>' . escapar($titulo) . '</h1><p>' . escapar($mensaje) . '</p>' . $lista
        . '<p><a class="btn btn-accent" href="' . $volver . '">Volver al sitio</a></p>'
        . '<p>También podés escribirnos a <a href="mailto:' . DESTINO . '">' . DESTINO . '</a> o por WhatsApp al <a href="https://wa.me/5492993439206" rel="noopener noreferrer">+54 9 299 343-9206</a>.</p>'
        . '</div></main></body></html>';
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    responder(false, 405, 'Este formulario solo acepta envíos por POST.');
}

$ctype = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (str_contains($ctype, 'application/json')) {
    $raw = file_get_contents('php://input', false, null, 0, 65536);
    $data = json_decode((string)$raw, true);
    if (!is_array($data)) {
        responder(false, 400, 'El envío no tiene un formato válido.');
    }
} else {
    $data = $_POST;
}

$campo = static function (string $k) use ($data): string {
    $v = $data[$k] ?? '';
    return is_scalar($v) ? (string)$v : '';
};

// Honeypot: si un bot completa el campo oculto, respondemos como si todo hubiera salido bien, sin enviar nada.
if (trim($campo('sitio_web')) !== '') {
    responder(true, 200, 'Recibimos tu consulta. Te vamos a contactar a la brevedad.');
}

$nombre   = limpiar_linea($campo('nombre'));
$empresa  = limpiar_linea($campo('empresa'));
$emailRaw = trim($campo('email'));
$email    = limpiar_linea($emailRaw);
$telefono = limpiar_linea($campo('telefono'));
$servicio = limpiar_linea($campo('servicio'));
$mensaje  = limpiar_texto($campo('mensaje'));
$consent  = strtolower(trim($campo('consentimiento')));

$errores = [];

if (tiene_saltos($emailRaw) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores['email'] = 'Ingresá un correo electrónico válido.';
}
foreach (['nombre' => $nombre, 'empresa' => $empresa, 'email' => $email, 'telefono' => $telefono, 'servicio' => $servicio, 'mensaje' => $mensaje] as $k => $v) {
    [$min, $max] = LIMITES[$k];
    $n = largo($v);
    if ($n < $min && !isset($errores[$k])) {
        $errores[$k] = $min > 0 && $n === 0 ? 'Completá este campo.' : 'El texto es demasiado corto.';
    } elseif ($n > $max) {
        $errores[$k] = 'El texto supera el máximo de ' . $max . ' caracteres.';
    }
}
if ($servicio !== '' && !in_array($servicio, SERVICIOS, true)) {
    $errores['servicio'] = 'Elegí un servicio de la lista.';
}
if ($telefono !== '' && !preg_match('/^[0-9+()\-\.\s]{6,40}$/', $telefono)) {
    $errores['telefono'] = 'Ingresá un teléfono válido (solo números, espacios, +, guiones o paréntesis).';
}
if (!in_array($consent, ['acepto', 'on', '1', 'true', 'si', 'sí'], true)) {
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

$asuntoTexto = 'Consulta web CFO Patagonia | ' . $empresa;
$asunto = '=?UTF-8?B?' . base64_encode($asuntoTexto) . '?=';

$cuerpo = implode("\n", [
    'Nueva consulta desde el formulario de cfopatagonia.com.ar',
    '',
    'Nombre y apellido: ' . $nombre,
    'Empresa: ' . $empresa,
    'Correo electrónico: ' . $email,
    'Teléfono: ' . ($telefono !== '' ? $telefono : '(no informado)'),
    'Servicio de interés: ' . $servicio,
    '',
    'Principal desafío:',
    $mensaje,
    '',
    'Consentimiento de privacidad: aceptado',
    'Fecha (UTC): ' . gmdate('Y-m-d H:i:s'),
]);
$cuerpo = str_replace("\n", "\r\n", $cuerpo);

$cabeceras = [
    'From: ' . REMITENTE,
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: CFO Patagonia Web',
];
foreach ($cabeceras as $h) {
    if (tiene_saltos($h)) {
        responder(false, 400, 'Revisá los datos del formulario.');
    }
}

$enviado = @mail(DESTINO, $asunto, $cuerpo, implode("\r\n", $cabeceras), '-f' . REMITENTE_SOBRE);
if (!$enviado) {
    // Algunos servidores rechazan el parámetro -f; se reintenta sin él.
    $enviado = @mail(DESTINO, $asunto, $cuerpo, implode("\r\n", $cabeceras));
}

if (!$enviado) {
    responder(false, 500, 'No pudimos enviar tu consulta en este momento. Escribinos a ' . DESTINO . ' o por WhatsApp al +54 9 299 343-9206.');
}

responder(true, 200, 'Recibimos tu consulta. Te vamos a contactar a la brevedad.');
