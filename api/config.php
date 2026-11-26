<?php
declare(strict_types=1);

/** Configuración pública para la tienda (sin datos sensibles). */
require_once __DIR__ . '/../config/helpers.php';
permitir_cors_publico();
header('Content-Type: application/json; charset=utf-8');

$numero = preg_replace('/\D/', '', getenv('WHATSAPP_NUMBER') ?: '51987654321');
$mensaje = 'Hola EDCIN Mobile, necesito información sobre sus accesorios y servicios.';

if (strlen($numero) === 11 && str_starts_with($numero, '51')) {
    $telefono = '+51 ' . implode(' ', str_split(substr($numero, 2), 3));
} else {
    $telefono = '+' . $numero;
}

echo json_encode([
    'negocio'      => 'EDCIN Mobile',
    'whatsapp'     => $numero,
    'telefono'     => $telefono,
    'whatsapp_url' => 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje),
], JSON_UNESCAPED_UNICODE);
