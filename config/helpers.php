<?php
declare(strict_types=1);

/**
 * Permite que la tienda abierta desde el disco (file://) consulte los
 * endpoints públicos del servidor local. No habilita credenciales.
 */
function permitir_cors_publico(): void
{
    header('Access-Control-Allow-Origin: *');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Access-Control-Max-Age: 86400');
        http_response_code(204);
        exit;
    }
}

/** Respuestas JSON estándar para la API. */
function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $mensaje, int $code = 400): void
{
    json_response(['status' => 'error', 'mensaje' => $mensaje], $code);
}

/** Lee el cuerpo JSON de una petición y valida que sea un objeto/arreglo. */
function leer_json(): array
{
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) {
        json_error('El cuerpo de la petición debe ser un JSON válido.');
    }
    return $data;
}

/** Limpia y recorta un texto de entrada. */
function limpiar(mixed $valor): string
{
    return trim(strip_tags((string) $valor));
}

/** Entero positivo o null cuando el valor no es válido. */
function entero(mixed $valor, int $min = 1): ?int
{
    if (is_int($valor)) {
        return $valor >= $min ? $valor : null;
    }
    if (is_float($valor) && floor($valor) === $valor) {
        return $valor >= $min ? (int) $valor : null;
    }
    if (is_string($valor) && ctype_digit($valor)) {
        $num = (int) $valor;
        return $num >= $min ? $num : null;
    }
    return null;
}

/** Escapa texto para imprimirlo en HTML. */
function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Enlace de WhatsApp para notificar una orden de reparación. */
function whatsapp_url(string $mensaje): string
{
    $numero = getenv('WHATSAPP_NUMBER') ?: '51987654321';
    $numero = preg_replace('/\D/', '', $numero);
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
}

/**
 * Usuario interno usado por las operaciones públicas (compras y solicitudes de taller).
 * Está desactivado para que nadie pueda iniciar sesión con él.
 */
function usuario_publico_id(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
    $stmt->execute(['publico']);
    $id = (int) $stmt->fetchColumn();
    if ($id > 0) {
        return $id;
    }

    $password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    try {
        $insert = $pdo->prepare(
            'INSERT INTO usuarios (nombre, usuario, password, rol, activo)
             VALUES (?, ?, ?, ?, 0)'
        );
        $insert->execute(['Cliente Web', 'publico', $password, 'vendedor']);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        // Otra petición pudo crear el usuario al mismo tiempo.
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
        $stmt->execute(['publico']);
        $id = (int) $stmt->fetchColumn();
        if ($id > 0) {
            return $id;
        }
        throw $e;
    }
}
