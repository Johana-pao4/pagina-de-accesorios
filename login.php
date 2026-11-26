<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

if (current_user() !== null) {
    header('Location: /sistema_movil/index.php');
    exit;
}

$error   = '';
$usuario = '';

// Protección básica contra fuerza bruta: 5 intentos por sesión.
$_SESSION['login_intentos'] = $_SESSION['login_intentos'] ?? 0;
$_SESSION['login_bloqueo']  = $_SESSION['login_bloqueo'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = limpiar($_POST['usuario'] ?? '');
    $clave   = (string) ($_POST['password'] ?? '');

    if ($_SESSION['login_bloqueo'] > time()) {
        $error = 'Demasiados intentos. Intenta de nuevo en ' . ($_SESSION['login_bloqueo'] - time()) . ' segundos.';
    } elseif ($usuario === '' || $clave === '') {
        $error = 'Ingresa tu usuario y contraseña.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, nombre, usuario, password, rol FROM usuarios
             WHERE usuario = ? AND activo = 1 LIMIT 1'
        );
        $stmt->execute([$usuario]);
        $fila = $stmt->fetch();

        if ($fila && password_verify($clave, $fila['password'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id'      => (int) $fila['id'],
                'nombre'  => $fila['nombre'],
                'usuario' => $fila['usuario'],
                'rol'     => $fila['rol'],
            ];
            unset($_SESSION['login_intentos'], $_SESSION['login_bloqueo']);
            header('Location: /sistema_movil/index.php');
            exit;
        }

        $_SESSION['login_intentos']++;
        if ($_SESSION['login_intentos'] >= 5) {
            $_SESSION['login_bloqueo']  = time() + 60;
            $_SESSION['login_intentos'] = 0;
            $error = 'Demasiados intentos fallidos. Espera 60 segundos.';
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | EDCIN Mobile</title>
    <link href="/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/theme-green.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <style>
        body { background: linear-gradient(135deg, #0b5d3b, #2eaa72); min-height: 100vh; }
        .login-card { border-radius: 18px; box-shadow: 0 12px 40px rgba(0,0,0,.25); }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
    <main class="card login-card w-100" style="max-width: 420px;">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <img src="/assets/logo.svg" alt="EDCIN Mobile" style="max-width:230px;width:100%;">
                <p class="text-muted mt-2 mb-0">Acceso al sistema POS y taller</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="/login.php" autocomplete="on">
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="usuario" name="usuario"
                           placeholder="Usuario" value="<?= e($usuario) ?>" required autofocus>
                    <label for="usuario">Usuario</label>
                </div>
                <div class="form-floating mb-4">
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Contraseña" required>
                    <label for="password">Contraseña</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                    <i class="bi bi-box-arrow-in-right"></i> Ingresar
                </button>
            </form>

            <hr class="my-4">
            <p class="small text-muted text-center mb-0">
                Usuarios de prueba: <strong>admin</strong> / admin123 ·
                <strong>vendedor</strong> / vendedor123 · <strong>tecnico</strong> / tecnico123
            </p>
            <p class="text-center mt-3 mb-0"><a href="/index.html">← Volver a la tienda</a></p>
        </div>
    </main>
</body>
</html>
