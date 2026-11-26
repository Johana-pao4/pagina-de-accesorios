<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_start();
}

function es_api(): bool
{
    return str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
}

function current_user(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function require_login(): void
{
    if (current_user() !== null) {
        return;
    }
    if (es_api()) {
        json_error('Debes iniciar sesión para usar esta API.', 401);
    }
    header('Location: /login.php');
    exit;
}

function require_role(array $roles): void
{
    $usuario = current_user();
    if ($usuario !== null && in_array($usuario['rol'], $roles, true)) {
        return;
    }
    if (es_api()) {
        json_error('Tu rol no tiene permiso para esta acción.', 403);
    }
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Acceso denegado</title>'
       . '<link href="/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">'
       . '<link href="/assets/theme-green.css" rel="stylesheet"></head>'
       . '<body class="container py-5"><div class="alert alert-danger"><h1 class="h4">Acceso denegado</h1>'
       . '<p>Tu rol no tiene permiso para ver esta página.</p><a class="btn btn-primary" href="/sistema_movil/index.php">Volver</a>'
       . '</div></body></html>';
    exit;
}
