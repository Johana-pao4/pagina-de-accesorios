<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

require_login();
require_role(['admin']);

$accion = $_GET['accion'] ?? 'resumen';

if ($accion === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ventas_' . date('Ymd') . '.csv"');
    $salida = fopen('php://output', 'w');
    fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel respete los acentos
    fputcsv($salida, ['Correlativo', 'Fecha', 'Cliente', 'Método de pago', 'Total', 'Vendedor'], ';');

    $stmt = $pdo->query(
        'SELECT v.correlativo, v.fecha, v.cliente_nombre, v.metodo_pago, v.total, u.nombre AS vendedor
         FROM ventas v INNER JOIN usuarios u ON u.id = v.usuario_id
         ORDER BY v.id DESC'
    );
    while ($fila = $stmt->fetch()) {
        fputcsv($salida, [
            $fila['correlativo'], $fila['fecha'], $fila['cliente_nombre'],
            $fila['metodo_pago'], $fila['total'], $fila['vendedor'],
        ], ';');
    }
    fclose($salida);
    exit;
}

$ventas = $pdo->query(
    'SELECT COUNT(*) AS num_ventas, COALESCE(SUM(total), 0) AS ingresos FROM ventas'
)->fetch();

$costos = $pdo->query(
    'SELECT COALESCE(SUM(d.subtotal), 0) AS ingresos,
            COALESCE(SUM(d.cantidad * p.costo_compra), 0) AS costos
     FROM detalle_ventas d
     INNER JOIN productos p ON p.id = d.producto_id'
)->fetch();

$porMetodo = $pdo->query(
    'SELECT metodo_pago, COUNT(*) AS num_ventas, COALESCE(SUM(total), 0) AS total
     FROM ventas GROUP BY metodo_pago ORDER BY total DESC'
)->fetchAll();

$ultimas = $pdo->query(
    'SELECT v.correlativo, v.fecha, v.cliente_nombre, v.metodo_pago, v.total, u.nombre AS vendedor
     FROM ventas v INNER JOIN usuarios u ON u.id = v.usuario_id
     ORDER BY v.id DESC LIMIT 10'
)->fetchAll();

$porEstado = $pdo->query(
    'SELECT estado, COUNT(*) AS cantidad FROM reparaciones GROUP BY estado ORDER BY cantidad DESC'
)->fetchAll();

$stockBajo = $pdo->query(
    'SELECT nombre, stock, stock_minimo FROM productos
     WHERE stock <= stock_minimo ORDER BY stock ASC'
)->fetchAll();

json_response([
    'num_ventas' => (int) $ventas['num_ventas'],
    'ingresos'   => (float) $ventas['ingresos'],
    'costos'     => (float) $costos['costos'],
    'ganancia'   => (float) $costos['ingresos'] - (float) $costos['costos'],
    'por_metodo' => $porMetodo,
    'ultimas'    => $ultimas,
    'por_estado' => $porEstado,
    'stock_bajo' => $stockBajo,
]);
