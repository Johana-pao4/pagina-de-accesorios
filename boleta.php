<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

$correlativo = trim((string) ($_GET['correlativo'] ?? ''));
$id          = entero($_GET['id'] ?? null, 1);
$publico     = $correlativo !== '';

// La boleta pública se consulta solo por correlativo; el acceso por id queda interno.
if (!$publico) {
    require_login();
    require_role(['admin', 'vendedor']);
}

$volver = $publico ? '/index.html' : '/reportes.php';

if ($correlativo === '' && $id === null) {
    http_response_code(400);
    exit('Parámetro de venta no válido.');
}

if ($correlativo !== '') {
    $stmt = $pdo->prepare(
        'SELECT v.*, u.nombre AS vendedor
         FROM ventas v INNER JOIN usuarios u ON u.id = v.usuario_id
         WHERE v.correlativo = ? LIMIT 1'
    );
    $stmt->execute([$correlativo]);
} else {
    $stmt = $pdo->prepare(
        'SELECT v.*, u.nombre AS vendedor
         FROM ventas v INNER JOIN usuarios u ON u.id = v.usuario_id
         WHERE v.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
}
$venta = $stmt->fetch();

if (!$venta) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Boleta no encontrada</title>'
       . '<link href="/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">'
       . '<link href="/assets/theme-green.css" rel="stylesheet"></head>'
       . '<body class="container py-5"><div class="alert alert-warning"><h1 class="h4">Boleta no encontrada</h1>'
       . '<p>No existe una venta con ese número. Si es un enlace antiguo de prueba, genera una compra nueva desde la tienda.</p>'
       . '<a class="btn btn-primary" href="' . $volver . '">Volver a la tienda</a>'
       . '</div></body></html>';
    exit;
}

$detalle = $pdo->prepare(
    'SELECT d.cantidad, d.precio_unitario, d.subtotal, p.nombre
     FROM detalle_ventas d INNER JOIN productos p ON p.id = d.producto_id
     WHERE d.venta_id = ? ORDER BY d.id ASC'
);
$detalle->execute([(int) $venta['id']]);
$items = $detalle->fetchAll();

$totalCalculado = 0.0;
foreach ($items as $item) {
    $totalCalculado += (float) $item['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Boleta <?= e($venta['correlativo']) ?> | EDCIN Mobile</title>
    <link href="/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/theme-green.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <style>
        :root { --verde: #0b5d3b; --verde-claro: #2eaa72; --lima: #7cb342; }
        body { background: #eef7f1; }
        .boleta { max-width: 820px; margin: 32px auto; background: #fff; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 40px rgba(11,93,59,.14); }
        .boleta-header { padding: 26px 34px; background: linear-gradient(120deg, var(--verde), var(--verde-claro)); color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .boleta-header img { max-height: 52px; filter: brightness(0) invert(1); }
        .boleta-header .tag { text-transform: uppercase; letter-spacing: 2px; font-size: .75rem; opacity: .85; }
        .boleta-body { padding: 30px 34px; }
        .boleta-title { font-size: 1.7rem; font-weight: 800; color: var(--verde); }
        .datos { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin: 22px 0; }
        .dato { background: #f1f9f4; border-radius: 12px; padding: 12px 16px; }
        .dato small { display: block; color: #6c757d; font-size: .72rem; text-transform: uppercase; letter-spacing: .6px; }
        .dato strong { font-size: .95rem; }
        table { --bs-table-bg: transparent; }
        thead th { color: #5f7a6d; font-size: .75rem; text-transform: uppercase; letter-spacing: .6px; border-bottom: 2px solid #cbe8d8; }
        tbody td { vertical-align: middle; border-color: #e8f5ee; }
        .total-box { border-top: 2px dashed #d7dee8; margin-top: 10px; padding-top: 14px; display: flex; justify-content: flex-end; }
        .total-box div { min-width: 230px; }
        .total-box .monto { font-size: 1.9rem; font-weight: 800; color: var(--verde); }
        .boleta-footer { padding: 18px 34px; background: #f1f9f4; color: #5f7a6d; font-size: .85rem; text-align: center; }
        .acciones { max-width: 820px; margin: 0 auto 26px; display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; }
        @media print {
            body { background: #fff; }
            .acciones, .no-print { display: none !important; }
            .boleta { margin: 0; box-shadow: none; border-radius: 0; }
            .boleta-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="acciones no-print">
    <a class="btn btn-outline-primary" href="<?= e($volver) ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    <button class="btn btn-outline-secondary" type="button" onclick="descargarHTML()"><i class="bi bi-download"></i> Descargar HTML</button>
    <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir / Guardar PDF</button>
</div>

<main class="boleta">
    <div class="boleta-header">
        <img src="/assets/logo.svg" alt="EDCIN Mobile">
        <div class="text-end">
            <div class="tag">Comprobante de venta</div>
            <div class="fw-bold"><?= e($venta['correlativo']) ?></div>
        </div>
    </div>

    <div class="boleta-body">
        <h1 class="boleta-title">Boleta electrónica</h1>
        <p class="text-muted mb-0">Documento generado por EDCIN Mobile · <?= e(date('d/m/Y H:i', strtotime($venta['fecha']))) ?></p>

        <div class="datos">
            <div class="dato"><small>Cliente</small><strong><?= e($venta['cliente_nombre']) ?></strong></div>
            <div class="dato"><small>Método de pago</small><strong><?= e($venta['metodo_pago']) ?></strong></div>
            <div class="dato"><small>Registrado por</small><strong><?= e($venta['vendedor']) ?></strong></div>
            <div class="dato"><small>Número de venta</small><strong><?= e($venta['correlativo']) ?></strong></div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">P. unitario</th><th class="text-end">Subtotal</th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['nombre']) ?></td>
                        <td class="text-center"><?= (int) $item['cantidad'] ?></td>
                        <td class="text-end">S/ <?= number_format((float) $item['precio_unitario'], 2) ?></td>
                        <td class="text-end fw-semibold">S/ <?= number_format((float) $item['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="total-box">
            <div class="text-end">
                <small class="text-muted d-block">Total pagado</small>
                <span class="monto">S/ <?= number_format((float) $venta['total'], 2) ?></span>
                <small class="text-muted d-block">Subtotal items: S/ <?= number_format($totalCalculado, 2) ?></small>
            </div>
        </div>
    </div>

    <div class="boleta-footer">
        ¡Gracias por confiar en EDCIN Mobile! · Lima, Perú · ventas@edcinmobile.com
    </div>
</main>

<script>
const correlativo = <?= json_encode($venta['correlativo'], JSON_UNESCAPED_UNICODE) ?>;

function descargarHTML() {
    const copia = document.documentElement.cloneNode(true);
    copia.querySelectorAll('.no-print').forEach(el => el.remove());
    const blob = new Blob(['<!DOCTYPE html>\n' + copia.outerHTML], {type: 'text/html;charset=utf-8'});
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = 'boleta-' + correlativo + '.html';
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
</script>
</body>
</html>
