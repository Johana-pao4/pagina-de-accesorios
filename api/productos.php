<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

$accion = $_GET['accion'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'];

// Estos endpoints son públicos: la tienda también se abre desde el disco.
if (in_array($accion, ['destacados', 'catalogo', 'vender_publico'], true)) {
    permitir_cors_publico();
}

// Catálogo público para la tienda (solo lectura, sin costos ni stock).
if ($metodo === 'GET' && in_array($accion, ['destacados', 'catalogo'], true)) {
    $sql = 'SELECT id, nombre, categoria, imagen, precio_venta AS precio FROM productos';
    if ($accion === 'destacados') {
        $sql .= ' WHERE destacado = 1 ORDER BY id ASC LIMIT 8';
    } else {
        $sql .= ' ORDER BY categoria ASC, id ASC';
    }
    json_response($pdo->query($sql)->fetchAll());
}

/** Registra una venta, descuenta stock y devuelve el correlativo. */
function procesar_venta(PDO $pdo, array $d, int $usuarioId): array
{
    $cliente = limpiar($d['cliente'] ?? '') ?: 'Cliente General';
    $pago    = limpiar($d['metodo_pago'] ?? 'Efectivo') ?: 'Efectivo';
    $metodos = ['Efectivo', 'Tarjeta', 'Yape/Plin', 'Transferencia'];
    if (!in_array($pago, $metodos, true)) {
        json_error('Método de pago no válido.');
    }
    if (strlen($cliente) > 120) {
        json_error('El nombre del cliente es demasiado largo.');
    }

    $items = $d['items'] ?? [];
    if (!is_array($items) || $items === [] || count($items) > 50) {
        json_error('El carrito está vacío o tiene demasiados productos.');
    }

    $cantidades = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            json_error('Hay un item inválido en el carrito.');
        }
        $id       = entero($item['id'] ?? null);
        $cantidad = entero($item['cantidad'] ?? null);
        if ($id === null || $cantidad === null) {
            json_error('Cada item debe tener id y cantidad válidos.');
        }
        $cantidades[$id] = ($cantidades[$id] ?? 0) + $cantidad;
    }

    $pdo->beginTransaction();

    $select = $pdo->prepare(
        'SELECT id, nombre, precio_venta, stock FROM productos WHERE id = ? FOR UPDATE'
    );
    $productos = [];
    $total     = 0.0;

    // FOR UPDATE evita ventas simultáneas que dejen stock negativo.
    foreach ($cantidades as $id => $cantidad) {
        $select->execute([$id]);
        $producto = $select->fetch();
        if (!$producto) {
            throw new RuntimeException('El producto con id ' . $id . ' ya no existe.');
        }
        if ((int) $producto['stock'] < $cantidad) {
            throw new RuntimeException('Stock insuficiente para ' . $producto['nombre']);
        }
        $subtotal = (float) $producto['precio_venta'] * $cantidad;
        $productos[] = [
            'id'       => $id,
            'cantidad' => $cantidad,
            'precio'   => (float) $producto['precio_venta'],
            'subtotal' => $subtotal,
        ];
        $total += $subtotal;
    }

    $correlativo = 'V-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $stmtVenta = $pdo->prepare(
        'INSERT INTO ventas (correlativo, usuario_id, cliente_nombre, metodo_pago, total)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtVenta->execute([$correlativo, $usuarioId, $cliente, $pago, $total]);
    $ventaId = (int) $pdo->lastInsertId();

    $stmtDetalle = $pdo->prepare(
        'INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtStock = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?');

    foreach ($productos as $p) {
        $stmtStock->execute([$p['cantidad'], $p['id']]);
        $stmtDetalle->execute([
            $ventaId, $p['id'], $p['cantidad'], $p['precio'], $p['subtotal'],
        ]);
    }

    $pdo->commit();

    return ['correlativo' => $correlativo, 'total' => $total];
}

try {
    // Compra desde la tienda pública: no pide login y usa el usuario interno "publico".
    if ($metodo === 'POST' && $accion === 'vender_publico') {
        $resultado = procesar_venta($pdo, leer_json(), usuario_publico_id($pdo));
        json_response([
            'status'      => 'ok',
            'mensaje'     => 'Compra registrada con éxito.',
            'comprado'    => true,
            'correlativo' => $resultado['correlativo'],
            'total'       => $resultado['total'],
            'boleta_url'  => '/boleta.php?correlativo=' . rawurlencode($resultado['correlativo']),
        ], 201);
    }

    require_login();

    if ($metodo === 'GET' && $accion === 'listar') {
        require_role(['admin', 'vendedor']);
        $stmt = $pdo->query(
            'SELECT id, codigo, nombre, categoria, imagen, costo_compra, precio_venta,
                    stock, stock_minimo, destacado
             FROM productos ORDER BY id DESC'
        );
        json_response($stmt->fetchAll());
    }

    if ($metodo === 'POST' && $accion === 'crear') {
        require_role(['admin', 'vendedor']);
        $d = leer_json();

        $codigo     = limpiar($d['codigo'] ?? '');
        $nombre     = limpiar($d['nombre'] ?? '');
        $categoria  = limpiar($d['categoria'] ?? '');
        $precio     = isset($d['precio_venta']) ? (float) $d['precio_venta'] : (float) ($d['precio'] ?? -1);
        $costo      = isset($d['costo_compra']) ? (float) $d['costo_compra'] : 0.0;
        $stock      = entero($d['stock'] ?? null, 0);
        $stockMin   = entero($d['stock_minimo'] ?? 3, 0);
        $destacado  = !empty($d['destacado']) ? 1 : 0;

        if ($codigo === '' || $nombre === '' || $categoria === '') {
            json_error('Código, nombre y categoría son obligatorios.');
        }
        if ($precio < 0 || $costo < 0 || $stock === null || $stockMin === null) {
            json_error('Revisa los valores numéricos del producto.');
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO productos
                    (codigo, nombre, categoria, imagen, costo_compra, precio_venta, stock, stock_minimo, destacado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $codigo, $nombre, $categoria,
                limpiar($d['imagen'] ?? ''),
                $costo, $precio, $stock, $stockMin, $destacado,
            ]);
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate')) {
                json_error('Ese código de producto ya existe.', 409);
            }
            throw $e;
        }

        json_response([
            'status'  => 'ok',
            'mensaje' => 'Accesorio registrado correctamente.',
            'id'      => (int) $pdo->lastInsertId(),
        ], 201);
    }

    if ($metodo === 'POST' && $accion === 'vender') {
        require_role(['admin', 'vendedor']);
        $resultado = procesar_venta($pdo, leer_json(), (int) current_user()['id']);
        json_response([
            'status'      => 'ok',
            'mensaje'     => 'Venta registrada con éxito.',
            'correlativo' => $resultado['correlativo'],
            'total'       => $resultado['total'],
        ]);
    }

    json_error('Acción no válida.', 404);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('API productos (PDO): ' . $e->getMessage());
    json_error('Ocurrió un error de base de datos al procesar la venta.', 500);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_error($e->getMessage(), 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('API productos: ' . $e->getMessage());
    json_error('Ocurrió un error interno al procesar la venta.', 500);
}
