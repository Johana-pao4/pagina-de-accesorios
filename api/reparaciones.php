<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

$accion = $_GET['accion'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'];

// El registro público de servicios se usa también desde index.html en file://.
if ($accion === 'solicitar') {
    permitir_cors_publico();
}

function nuevo_ticket(PDO $pdo): string
{
    for ($i = 0; $i < 5; $i++) {
        $ticket = 'REP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $stmt = $pdo->prepare('SELECT 1 FROM reparaciones WHERE ticket = ?');
        $stmt->execute([$ticket]);
        if (!$stmt->fetchColumn()) {
            return $ticket;
        }
    }
    throw new RuntimeException('No se pudo generar un ticket único.');
}

try {
    // Solicitud pública desde la tienda: el cliente registra su equipo sin iniciar sesión.
    if ($metodo === 'POST' && $accion === 'solicitar') {
        $d = leer_json();

        $cliente  = limpiar($d['cliente_nombre'] ?? '');
        $telefono = limpiar($d['cliente_telefono'] ?? '');
        $modelo   = limpiar($d['equipo_modelo'] ?? '');
        $falla    = limpiar($d['falla_reportada'] ?? '');
        $imei     = limpiar($d['imei_serie'] ?? '');
        $clave    = limpiar($d['patron_clave'] ?? '');

        if ($cliente === '' || $telefono === '' || $modelo === '' || $falla === '') {
            json_error('Nombre, teléfono, equipo y falla son obligatorios.');
        }
        if (strlen(preg_replace('/\D/', '', $telefono)) < 7) {
            json_error('Ingresa un teléfono válido.');
        }
        if (strlen($cliente) > 120 || strlen($modelo) > 120 || strlen($falla) > 1000) {
            json_error('Uno de los campos es demasiado largo.');
        }

        $ticket = nuevo_ticket($pdo);
        $stmt = $pdo->prepare(
            'INSERT INTO reparaciones
                (ticket, usuario_id, cliente_nombre, cliente_telefono, equipo_modelo,
                 imei_serie, patron_clave, falla_reportada, costo_estimado, adelanto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0.00, 0.00)'
        );
        $stmt->execute([
            $ticket, usuario_publico_id($pdo), $cliente, $telefono, $modelo,
            $imei ?: null, $clave ?: null, $falla,
        ]);

        $mensaje = "Hola {$cliente}, registramos tu equipo {$modelo} en EDCIN Mobile. "
                 . "Ticket: {$ticket}. Te contactaremos para el diagnóstico.";

        json_response([
            'status'   => 'ok',
            'mensaje'  => 'Solicitud de servicio registrada.',
            'ticket'   => $ticket,
            'whatsapp' => whatsapp_url($mensaje),
        ], 201);
    }

    require_login();
    require_role(['admin', 'tecnico']);

    if ($metodo === 'GET' && $accion === 'listar') {
        $stmt = $pdo->query(
            'SELECT id, ticket, cliente_nombre, cliente_telefono, equipo_modelo, imei_serie,
                    falla_reportada, estado, costo_estimado, adelanto, fecha_ingreso, fecha_entrega
             FROM reparaciones ORDER BY id DESC'
        );
        json_response($stmt->fetchAll());
    }

    if ($metodo === 'POST' && $accion === 'crear') {
        $d = leer_json();

        $cliente  = limpiar($d['cliente_nombre'] ?? '');
        $telefono = limpiar($d['cliente_telefono'] ?? '');
        $modelo   = limpiar($d['equipo_modelo'] ?? '');
        $falla    = limpiar($d['falla_reportada'] ?? '');
        $imei     = limpiar($d['imei_serie'] ?? '');
        $clave    = limpiar($d['patron_clave'] ?? '');
        $costo    = isset($d['costo_estimado']) ? (float) $d['costo_estimado'] : -1.0;
        $adelanto = isset($d['adelanto']) ? (float) $d['adelanto'] : 0.0;

        if ($cliente === '' || $telefono === '' || $modelo === '' || $falla === '') {
            json_error('Cliente, teléfono, equipo y falla son obligatorios.');
        }
        if ($costo < 0 || $adelanto < 0) {
            json_error('Los montos no pueden ser negativos.');
        }

        $ticket = nuevo_ticket($pdo);
        $stmt = $pdo->prepare(
            'INSERT INTO reparaciones
                (ticket, usuario_id, cliente_nombre, cliente_telefono, equipo_modelo,
                 imei_serie, patron_clave, falla_reportada, costo_estimado, adelanto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $ticket, current_user()['id'], $cliente, $telefono, $modelo,
            $imei ?: null, $clave ?: null, $falla, $costo, $adelanto,
        ]);

        $mensaje = "Hola {$cliente}, tu equipo {$modelo} fue registrado en EDCIN Mobile. "
                 . "Ticket: {$ticket}. Costo estimado: S/ " . number_format($costo, 2) . ".";

        json_response([
            'status'   => 'ok',
            'mensaje'  => 'Orden registrada correctamente.',
            'ticket'   => $ticket,
            'whatsapp' => whatsapp_url($mensaje),
        ], 201);
    }

    if ($metodo === 'POST' && $accion === 'estado') {
        $d = leer_json();
        $id     = entero($d['id'] ?? null);
        $estado = limpiar($d['estado'] ?? '');
        $permitidos = ['Recibido', 'En Diagnóstico', 'Esperando Repuesto', 'Reparado', 'Entregado', 'Cancelado'];

        if ($id === null || !in_array($estado, $permitidos, true)) {
            json_error('Estado o identificador no válido.');
        }

        $existe = $pdo->prepare('SELECT 1 FROM reparaciones WHERE id = ?');
        $existe->execute([$id]);
        if (!$existe->fetchColumn()) {
            json_error('No se encontró la orden solicitada.', 404);
        }

        $stmt = $pdo->prepare(
            'UPDATE reparaciones
             SET estado = ?, fecha_entrega = IF(? = "Entregado", NOW(), fecha_entrega)
             WHERE id = ?'
        );
        $stmt->execute([$estado, $estado, $id]);

        json_response(['status' => 'ok', 'mensaje' => 'Estado actualizado.']);
    }

    json_error('Acción no válida.', 404);
} catch (PDOException $e) {
    error_log('API reparaciones (PDO): ' . $e->getMessage());
    json_error('Ocurrió un error de base de datos al procesar la reparación.', 500);
} catch (RuntimeException $e) {
    json_error($e->getMessage(), 400);
} catch (Throwable $e) {
    error_log('API reparaciones: ' . $e->getMessage());
    json_error('Ocurrió un error interno al procesar la reparación.', 500);
}
