<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_login();
require_role(['admin', 'tecnico']);

$id = entero($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    exit('ID de orden no válido.');
}

$stmt = $pdo->prepare(
    'SELECT r.*, u.nombre AS tecnico FROM reparaciones r
     INNER JOIN usuarios u ON u.id = r.usuario_id WHERE r.id = ?'
);
$stmt->execute([$id]);
$rep = $stmt->fetch();
if (!$rep) {
    http_response_code(404);
    exit('Orden no encontrada.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket <?= e($rep['ticket']) ?> | EDCIN Mobile</title>
    <style>
        body { background: #eee; font-family: 'Courier New', monospace; margin: 0; }
        .ticket {
            width: 80mm; max-width: 100%; margin: 20px auto; padding: 10mm 6mm;
            background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.2);
        }
        .center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; margin: 3px 0; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 6px 0 0; }
        p, small { font-size: 11px; margin: 3px 0; }
        strong { font-size: 12px; }
        .no-print { text-align: center; margin-top: 15px; }
        button { padding: 10px 22px; font-size: 14px; cursor: pointer; border: 0; border-radius: 6px; background: #12805c; color: #fff; }
        @media print {
            body { background: #fff; }
            .ticket { box-shadow: none; margin: 0 auto; }
            .no-print { display: none; }
            @page { size: 80mm auto; margin: 0; }
        }
    </style>
</head>
<body>
<div class="ticket">
    <div class="center">
        <img src="/assets/logo.svg" alt="EDCIN Mobile" style="max-width:85%;height:auto;">
        <h2>SERVICIO TÉCNICO</h2>
        <small>Lima, Perú</small>
    </div>
    <div class="line"></div>
    <div class="center"><strong>ORDER: <?= e($rep['ticket']) ?></strong></div>
    <div class="line"></div>
    <div class="row"><span>Fecha ingreso</span><span><?= e(date('d/m/Y H:i', strtotime($rep['fecha_ingreso']))) ?></span></div>
    <div class="row"><span>Cliente</span><span><?= e($rep['cliente_nombre']) ?></span></div>
    <div class="row"><span>Teléfono</span><span><?= e($rep['cliente_telefono']) ?></span></div>
    <div class="row"><span>Equipo</span><span><?= e($rep['equipo_modelo']) ?></span></div>
    <?php if (!empty($rep['imei_serie'])): ?>
        <div class="row"><span>IMEI/Serie</span><span><?= e($rep['imei_serie']) ?></span></div>
    <?php endif; ?>
    <?php if (!empty($rep['patron_clave'])): ?>
        <div class="row"><span>Patrón/Clave</span><span><?= e($rep['patron_clave']) ?></span></div>
    <?php endif; ?>
    <div class="line"></div>
    <p><strong>Falla reportada:</strong><br><?= nl2br(e($rep['falla_reportada'])) ?></p>
    <?php if (!empty($rep['diagnostico_tecnico'])): ?>
        <p><strong>Diagnóstico:</strong><br><?= nl2br(e($rep['diagnostico_tecnico'])) ?></p>
    <?php endif; ?>
    <div class="line"></div>
    <div class="row"><span>Estado</span><span><?= e($rep['estado']) ?></span></div>
    <div class="row"><span>Costo estimado</span><span>S/ <?= number_format((float) $rep['costo_estimado'], 2) ?></span></div>
    <div class="row"><span>Adelanto</span><span>S/ <?= number_format((float) $rep['adelanto'], 2) ?></span></div>
    <div class="row"><span>Saldo</span><span>S/ <?= number_format((float) $rep['costo_estimado'] - (float) $rep['adelanto'], 2) ?></span></div>
    <?php if (!empty($rep['fecha_entrega'])): ?>
        <div class="row"><span>Entregado</span><span><?= e(date('d/m/Y H:i', strtotime($rep['fecha_entrega']))) ?></span></div>
    <?php endif; ?>
    <div class="line"></div>
    <small>Atendido por: <?= e($rep['tecnico']) ?></small>
    <div class="center" style="margin-top:14px;"><small>¡Gracias por confiar en EDCIN Mobile!</small></div>
</div>
<div class="no-print">
    <button onclick="window.print()"><i>🖨</i> Imprimir ticket</button>
    <a href="/sistema_movil/index.php" style="display:block;margin-top:12px;">← Volver al sistema</a>
</div>
</body>
</html>
