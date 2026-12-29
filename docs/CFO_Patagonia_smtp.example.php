<?php

declare(strict_types=1);

/**
 * Ejemplo de configuración SMTP para el formulario de la landing.
 *
 * Copiar este archivo en el VPS a:
 *   /etc/cfopatagonia/smtp.php
 *
 * Ese destino queda fuera de la carpeta web y fuera del repo.
 * Completar los valores solo en el servidor. No guardar credenciales acá.
 *
 * Permisos sugeridos:
 *   dueño root:www-data, modo 640
 *
 * Los errores de envío se registran en el log de PHP-FPM y, si existe
 * el directorio, en /var/log/cfopatagonia/contacto.log.
 * Ese log no guarda nombre, correo ni mensaje de la consulta.
 */

return [
    'host' => '',
    'port' => 587,
    'encryption' => 'tls', // tls = STARTTLS (587). ssl = TLS implícito (465).
    'username' => '',
    'password' => '',
    'from_email' => '', // casilla de cfopatagonia.com.ar
    'from_name' => 'CFO Patagonia Web',
    'to_email' => 'alfredo@cfopatagonia.com.ar',
];
