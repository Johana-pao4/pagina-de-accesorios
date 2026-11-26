<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
require_login();
require_role(['admin']);
$user = current_user();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportes | EDCIN Mobile</title>
    <link href="/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/theme-green.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand p-0" href="/sistema_movil/index.php" aria-label="EDCIN Mobile">
            <img src="/assets/logo.svg" alt="EDCIN Mobile" style="height:38px;filter:brightness(0) invert(1);">
        </a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white small d-none d-sm-inline"><?= e($user['nombre']) ?> (<?= e($user['rol']) ?>)</span>
            <a class="btn btn-light btn-sm" href="/logout.php"><i class="bi bi-box-arrow-right"></i> Salir</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h1 class="h3 fw-bold mb-0">Panel gerencial</h1>
        <a class="btn btn-success btn-sm" href="/api/reportes.php?accion=csv">
            <i class="bi bi-file-earmark-excel"></i> Exportar CSV
        </a>
    </div>

    <div id="mensaje" class="alert alert-danger d-none"></div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card card-body"><small class="text-muted">Ventas</small><h3 id="k-ventas" class="fw-bold mb-0">-</h3></div></div>
        <div class="col-6 col-lg-3"><div class="card card-body"><small class="text-muted">Ingresos</small><h3 id="k-ingresos" class="fw-bold text-success mb-0">-</h3></div></div>
        <div class="col-6 col-lg-3"><div class="card card-body"><small class="text-muted">Costos</small><h3 id="k-costos" class="fw-bold text-danger mb-0">-</h3></div></div>
        <div class="col-6 col-lg-3"><div class="card card-body"><small class="text-muted">Ganancia neta</small><h3 id="k-ganancia" class="fw-bold text-primary mb-0">-</h3></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card"><div class="card-header fw-bold">Ventas por método de pago</div>
                <div class="card-body"><table class="table table-sm mb-0">
                    <thead><tr><th>Método</th><th>Ventas</th><th class="text-end">Total</th></tr></thead>
                    <tbody id="tabla-metodos"></tbody></table></div></div>
        </div>
        <div class="col-lg-6">
            <div class="card"><div class="card-header fw-bold">Órdenes por estado</div>
                <div class="card-body"><table class="table table-sm mb-0">
                    <thead><tr><th>Estado</th><th class="text-end">Cantidad</th></tr></thead>
                    <tbody id="tabla-estados"></tbody></table></div></div>
        </div>
        <div class="col-lg-7">
            <div class="card"><div class="card-header fw-bold">Últimas ventas</div>
                <div class="card-body table-responsive"><table class="table table-sm mb-0">
                    <thead><tr><th>Ticket</th><th>Cliente</th><th>Pago</th><th class="text-end">Total</th><th>Boleta</th></tr></thead>
                    <tbody id="tabla-ventas"></tbody></table></div></div>
        </div>
        <div class="col-lg-5">
            <div class="card"><div class="card-header fw-bold">Stock bajo</div>
                <div class="card-body"><table class="table table-sm mb-0">
                    <thead><tr><th>Producto</th><th>Stock</th><th>Mínimo</th></tr></thead>
                    <tbody id="tabla-stock"></tbody></table></div></div>
        </div>
    </div>
</main>

<script>
const money = n => 'S/ ' + Number(n).toFixed(2);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function cargar() {
    try {
        const res = await fetch('/api/reportes.php?accion=resumen');
        if (!res.ok) throw new Error('No se pudo cargar el reporte');
        const d = await res.json();

        document.getElementById('k-ventas').textContent = d.num_ventas;
        document.getElementById('k-ingresos').textContent = money(d.ingresos);
        document.getElementById('k-costos').textContent = money(d.costos);
        document.getElementById('k-ganancia').textContent = money(d.ganancia);

        document.getElementById('tabla-metodos').innerHTML = d.por_metodo.map(x =>
            `<tr><td>${esc(x.metodo_pago)}</td><td>${x.num_ventas}</td><td class="text-end">${money(x.total)}</td></tr>`
        ).join('') || '<tr><td colspan="3" class="text-muted">Sin ventas</td></tr>';

        document.getElementById('tabla-estados').innerHTML = d.por_estado.map(x =>
            `<tr><td>${esc(x.estado)}</td><td class="text-end">${x.cantidad}</td></tr>`
        ).join('') || '<tr><td colspan="2" class="text-muted">Sin órdenes</td></tr>';

        document.getElementById('tabla-ventas').innerHTML = d.ultimas.map(x =>
            `<tr>
                <td>${esc(x.correlativo)}</td>
                <td>${esc(x.cliente_nombre)}</td>
                <td>${esc(x.metodo_pago)}</td>
                <td class="text-end">${money(x.total)}</td>
                <td><a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"
                       href="/boleta.php?correlativo=${encodeURIComponent(x.correlativo)}"
                       title="Ver boleta electrónica"><i class="bi bi-receipt"></i></a></td>
             </tr>`
        ).join('') || '<tr><td colspan="5" class="text-muted">Sin ventas</td></tr>';

        document.getElementById('tabla-stock').innerHTML = d.stock_bajo.map(x =>
            `<tr><td>${esc(x.nombre)}</td><td>${x.stock}</td><td>${x.stock_minimo}</td></tr>`
        ).join('') || '<tr><td colspan="3" class="text-muted">Todo el stock está por encima del mínimo</td></tr>';
    } catch (err) {
        const box = document.getElementById('mensaje');
        box.textContent = err.message;
        box.classList.remove('d-none');
    }
}
cargar();
</script>
</body>
</html>
