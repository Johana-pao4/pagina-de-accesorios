<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();

$user = current_user();
$rol  = $user['rol'];

$verAccesorios = in_array($rol, ['admin', 'vendedor'], true);
$verTaller     = in_array($rol, ['admin', 'tecnico'], true);
$tabInicial    = (!$verAccesorios && $verTaller) ? 'taller' : 'accesorios';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS y Taller | EDCIN Mobile</title>
    <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/theme-green.css">
    <link rel="stylesheet" href="../assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <style>
        body { padding-bottom: 80px; background-color: #f4faf6; }
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; box-shadow: 0 -2px 10px rgba(0,0,0,.1); z-index: 1000; }
        .nav-item-btn { border: none; background: none; color: #6c757d; padding: 10px 0; font-size: .8rem; }
        .nav-item-btn.active { color: #12805c; font-weight: bold; }
        .card-movil { border-radius: 14px; border: none; box-shadow: 0 2px 6px rgba(0,0,0,.05); }
        .card-img-mini { width: 52px; height: 52px; object-fit: contain; background: #f4fbf7; border: 1px solid #cbe8d8; border-radius: 10px; padding: 3px; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand p-0" href="/sistema_movil/index.php" aria-label="EDCIN Mobile">
            <img src="../assets/logo.svg" alt="EDCIN Mobile" style="height:38px;filter:brightness(0) invert(1);">
        </a>
        <div class="d-flex align-items-center gap-2">
            <?php if ($rol === 'admin'): ?>
                <a class="btn btn-light btn-sm" href="/reportes.php" title="Reportes"><i class="bi bi-graph-up"></i></a>
            <?php endif; ?>
            <span class="text-white small d-none d-sm-inline"><?= e($user['nombre']) ?> · <?= e($rol) ?></span>
            <a class="btn btn-light btn-sm" href="/logout.php" title="Cerrar sesión"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</nav>

<div class="container mt-3">
    <?php if ($verAccesorios): ?>
    <section id="sec-accesorios" class="<?= $tabInicial === 'accesorios' ? '' : 'd-none' ?>">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-bag-check"></i> Accesorios en stock</h5>
            <button class="btn btn-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalNuevoProducto">
                <i class="bi bi-plus-lg"></i> Nuevo
            </button>
        </div>
        <button class="btn btn-outline-primary btn-sm w-100 mb-3" data-bs-toggle="modal" data-bs-target="#modalCarrito">
            <i class="bi bi-cart3"></i> Ver carrito (<span id="cart-count">0</span>)
        </button>
        <div id="venta-aviso" class="alert alert-success d-none"></div>
        <div id="lista-productos" class="row g-2"></div>
    </section>
    <?php endif; ?>

    <?php if ($verTaller): ?>
    <section id="sec-taller" class="<?= $tabInicial === 'taller' ? '' : 'd-none' ?>">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-tools"></i> Órdenes de reparación</h5>
            <button class="btn btn-success btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalNuevaReparacion">
                <i class="bi bi-plus-lg"></i> Ingresar equipo
            </button>
        </div>
        <div id="wa-aviso" class="alert alert-success d-none"></div>
        <div id="lista-reparaciones" class="row g-2"></div>
    </section>
    <?php endif; ?>
</div>

<?php if ($verAccesorios || $verTaller): ?>
<div class="bottom-nav d-flex justify-content-around">
    <?php if ($verAccesorios): ?>
        <button class="nav-item-btn w-50 <?= $tabInicial === 'accesorios' ? 'active' : '' ?>"
                onclick="cambiarTab('accesorios', this)">
            <i class="bi bi-bag-check fs-4 d-block"></i> Accesorios
        </button>
    <?php endif; ?>
    <?php if ($verTaller): ?>
        <button class="nav-item-btn w-50 <?= $tabInicial === 'taller' ? 'active' : '' ?>"
                onclick="cambiarTab('taller', this)">
            <i class="bi bi-wrench-adjustable fs-4 d-block"></i> Servicio técnico
        </button>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($verAccesorios): ?>
<!-- MODAL NUEVO ACCESORIO -->
<div class="modal fade" id="modalNuevoProducto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" onsubmit="guardarProducto(event)">
            <div class="modal-header"><h6 class="modal-title fw-bold">Registrar accesorio</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="text" id="prod-codigo" class="form-control mb-2" placeholder="Código (Ej: EDC-015)" required>
                <input type="text" id="prod-nombre" class="form-control mb-2" placeholder="Nombre del accesorio" required>
                <input type="text" id="prod-categoria" class="form-control mb-2" placeholder="Categoría (Fundas, Audio, ...)" required>
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="number" step="0.01" min="0" id="prod-costo" class="form-control" placeholder="Costo (S/)" value="0"></div>
                    <div class="col-6"><input type="number" step="0.01" min="0" id="prod-precio" class="form-control" placeholder="Precio venta (S/)" required></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="number" min="0" id="prod-stock" class="form-control" placeholder="Stock inicial" required></div>
                    <div class="col-6"><input type="number" min="0" id="prod-minimo" class="form-control" placeholder="Stock mínimo" value="3"></div>
                </div>
                <input type="text" id="prod-imagen" class="form-control mb-2" placeholder="Imagen (Ej: funda.jpg)">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="prod-destacado"><label class="form-check-label" for="prod-destacado">Mostrar en la tienda</label></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Guardar producto</button></div>
        </form>
    </div>
</div>

<!-- MODAL CARRITO -->
<div class="modal fade" id="modalCarrito" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Detalle de venta</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="text" id="venta-cliente" class="form-control mb-2" placeholder="Nombre del cliente (opcional)">
                <select id="venta-metodo" class="form-select mb-3">
                    <option>Efectivo</option>
                    <option>Tarjeta</option>
                    <option>Yape/Plin</option>
                    <option>Transferencia</option>
                </select>
                <ul id="carrito-items" class="list-group mb-3"></ul>
                <h5 class="text-end fw-bold">Total: S/ <span id="carrito-total">0.00</span></h5>
                <small class="text-muted">El total se recalcula en el servidor con los precios vigentes.</small>
            </div>
            <div class="modal-footer"><button onclick="procesarVenta()" class="btn btn-success w-100">Confirmar venta</button></div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($verTaller): ?>
<!-- MODAL NUEVA REPARACIÓN -->
<div class="modal fade" id="modalNuevaReparacion" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" onsubmit="guardarReparacion(event)">
            <div class="modal-header"><h6 class="modal-title fw-bold">Nueva orden técnica</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="text" id="rep-cliente" class="form-control mb-2" placeholder="Nombre del cliente" required>
                <input type="tel" id="rep-telefono" class="form-control mb-2" placeholder="Teléfono / WhatsApp" required>
                <input type="text" id="rep-modelo" class="form-control mb-2" placeholder="Marca y modelo (Ej: Redmi Note 13)" required>
                <div class="row g-2 mb-2">
                    <div class="col-6"><input type="text" id="rep-imei" class="form-control" placeholder="IMEI / Serie"></div>
                    <div class="col-6"><input type="text" id="rep-clave" class="form-control" placeholder="Patrón / Clave"></div>
                </div>
                <textarea id="rep-falla" class="form-control mb-2" placeholder="Descripción de la falla" required></textarea>
                <div class="row g-2">
                    <div class="col-6"><input type="number" step="0.01" min="0" id="rep-costo" class="form-control" placeholder="Costo estimado (S/)" required></div>
                    <div class="col-6"><input type="number" step="0.01" min="0" id="rep-adelanto" class="form-control" placeholder="Adelanto (S/)" value="0"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success w-100">Generar ticket</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script>
const ROL = <?= json_encode($rol, JSON_UNESCAPED_UNICODE) ?>;
const esc = valor => String(valor ?? '').replace(/[&<>"']/g, c => (
    {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]
));

let carrito = [];
let productosCache = {};

async function api(url, opciones = {}) {
    const res = await fetch(url, opciones);
    let data;
    try { data = await res.json(); }
    catch (e) { throw new Error('El servidor no devolvió una respuesta válida.'); }
    if (!res.ok || data.status === 'error') {
        throw new Error(data.mensaje || 'Ocurrió un error en la solicitud.');
    }
    return data;
}

function postJSON(url, payload) {
    return api(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    });
}

// Cierra un modal incluso si todavía estaba animando la apertura.
function cerrarModal(id) {
    const el = document.getElementById(id);
    const modal = el ? bootstrap.Modal.getInstance(el) : null;
    if (!modal) return;
    modal.hide();
    setTimeout(() => {
        if (el.classList.contains('show')) modal.hide();
    }, 350);
}

function cambiarTab(tab, btn) {
    document.querySelectorAll('.nav-item-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    const acc = document.getElementById('sec-accesorios');
    const tal = document.getElementById('sec-taller');
    if (acc) acc.classList.toggle('d-none', tab !== 'accesorios');
    if (tal) tal.classList.toggle('d-none', tab !== 'taller');
    if (tab === 'accesorios') cargarProductos();
    if (tab === 'taller') cargarReparaciones();
}

<?php if ($verAccesorios): ?>
async function cargarProductos() {
    try {
        const productos = await api('/api/productos.php?accion=listar');
        productosCache = Object.fromEntries(productos.map(p => [p.id, p]));
        document.getElementById('lista-productos').innerHTML = productos.map(p => `
            <div class="col-12">
                <div class="card card-movil p-3 d-flex flex-row justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        ${p.imagen ? `<img class="card-img-mini" src="/${esc(encodeURI(String(p.imagen)))}" alt="">` : ''}
                        <div>
                            <span class="badge bg-secondary mb-1">${esc(p.categoria)}</span>
                            <h6 class="mb-0 fw-bold">${esc(p.nombre)}</h6>
                            <small class="text-muted">Stock: ${p.stock} uds · S/ ${Number(p.precio_venta).toFixed(2)}
                                ${Number(p.stock) <= Number(p.stock_minimo) ? ' · <span class="text-danger">Stock bajo</span>' : ''}</small>
                        </div>
                    </div>
                    <button class="btn btn-outline-primary btn-sm" ${Number(p.stock) <= 0 ? 'disabled' : ''}
                            onclick="agregarCarrito(${p.id})" title="Agregar al carrito">
                        <i class="bi bi-cart-plus fs-5"></i>
                    </button>
                </div>
            </div>
        `).join('');
    } catch (err) {
        document.getElementById('lista-productos').innerHTML =
            `<div class="alert alert-danger">${esc(err.message)}</div>`;
    }
}

function agregarCarrito(id) {
    const prod = productosCache[id];
    if (!prod) return;
    const actual = carrito.find(i => i.id === id);
    const usadas = actual ? actual.cantidad : 0;
    if (usadas >= Number(prod.stock)) {
        alert('Stock máximo alcanzado');
        return;
    }
    const precio = Number(prod.precio_venta);
    if (actual) {
        actual.cantidad++;
        actual.subtotal = actual.cantidad * precio;
    } else {
        carrito.push({id, nombre: prod.nombre, precio, cantidad: 1, subtotal: precio});
    }
    actualizarCarritoUI();
}

function quitarItem(indice) {
    carrito.splice(indice, 1);
    actualizarCarritoUI();
}

function actualizarCarritoUI() {
    document.getElementById('cart-count').innerText = carrito.reduce((acc, i) => acc + i.cantidad, 0);
    let total = 0;
    document.getElementById('carrito-items').innerHTML = carrito.map((i, idx) => {
        total += i.subtotal;
        return `<li class="list-group-item d-flex justify-content-between align-items-center">
            <div>${esc(i.nombre)} <small class="text-muted">(x${i.cantidad})</small></div>
            <div>S/ ${i.subtotal.toFixed(2)}
                <button class="btn btn-sm text-danger" onclick="quitarItem(${idx})" title="Quitar">x</button>
            </div>
        </li>`;
    }).join('') || '<li class="list-group-item text-muted">El carrito está vacío</li>';
    document.getElementById('carrito-total').innerText = total.toFixed(2);
}

async function procesarVenta() {
    if (carrito.length === 0) return alert('El carrito está vacío');
    const payload = {
        cliente: document.getElementById('venta-cliente').value,
        metodo_pago: document.getElementById('venta-metodo').value,
        items: carrito.map(i => ({id: i.id, cantidad: i.cantidad}))
    };
    try {
        const data = await postJSON('/api/productos.php?accion=vender', payload);
        const aviso = document.getElementById('venta-aviso');
        aviso.innerHTML = `<strong>${esc(data.mensaje)}</strong><br>
            Venta <strong>${esc(data.correlativo)}</strong> · Total S/ ${Number(data.total).toFixed(2)}<br>
            <a id="link-boleta" class="btn btn-sm btn-success mt-2" target="_blank" rel="noopener">
                <i class="bi bi-receipt"></i> Ver boleta electrónica
            </a>`;
        document.getElementById('link-boleta').href =
            '/boleta.php?correlativo=' + encodeURIComponent(data.correlativo);
        aviso.classList.remove('d-none');
        carrito = [];
        actualizarCarritoUI();
        document.getElementById('venta-cliente').value = '';
        cerrarModal('modalCarrito');
        await cargarProductos();
    } catch (err) {
        alert(err.message);
    }
}

async function guardarProducto(e) {
    e.preventDefault();
    const payload = {
        codigo: document.getElementById('prod-codigo').value,
        nombre: document.getElementById('prod-nombre').value,
        categoria: document.getElementById('prod-categoria').value,
        costo_compra: document.getElementById('prod-costo').value,
        precio_venta: document.getElementById('prod-precio').value,
        stock: document.getElementById('prod-stock').value,
        stock_minimo: document.getElementById('prod-minimo').value,
        imagen: document.getElementById('prod-imagen').value,
        destacado: document.getElementById('prod-destacado').checked ? 1 : 0
    };
    try {
        const data = await postJSON('/api/productos.php?accion=crear', payload);
        alert(data.mensaje);
        e.target.reset();
        cerrarModal('modalNuevoProducto');
        await cargarProductos();
    } catch (err) {
        alert(err.message);
    }
}
<?php endif; ?>

<?php if ($verTaller): ?>
function colorEstado(estado) {
    if (estado === 'Entregado') return 'bg-success';
    if (estado === 'Cancelado') return 'bg-danger';
    if (estado === 'Reparado') return 'bg-info text-dark';
    return 'bg-warning text-dark';
}

async function cargarReparaciones() {
    try {
        const reps = await api('/api/reparaciones.php?accion=listar');
        const estados = ['Recibido', 'En Diagnóstico', 'Esperando Repuesto', 'Reparado', 'Entregado', 'Cancelado'];
        document.getElementById('lista-reparaciones').innerHTML = reps.map(r => `
            <div class="col-12">
                <div class="card card-movil p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="fw-bold text-primary">${esc(r.ticket)}</span>
                            <span class="fw-bold">· ${esc(r.equipo_modelo)}</span>
                        </div>
                        <span class="badge ${colorEstado(r.estado)}">${esc(r.estado)}</span>
                    </div>
                    <p class="mb-1 small"><strong>Cliente:</strong> ${esc(r.cliente_nombre)} (${esc(r.cliente_telefono)})</p>
                    <p class="mb-2 small text-muted"><strong>Falla:</strong> ${esc(r.falla_reportada)}</p>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="fw-bold text-success">S/ ${Number(r.costo_estimado).toFixed(2)}</span>
                        <div class="d-flex gap-2 align-items-center">
                            <a class="btn btn-sm btn-outline-secondary" href="/ticket.php?id=${r.id}" target="_blank" title="Ticket 80mm">
                                <i class="bi bi-printer"></i>
                            </a>
                            <select class="form-select form-select-sm w-auto" onchange="cambiarEstadoRep(${r.id}, this.value)">
                                ${estados.map(est => `<option ${est === r.estado ? 'selected' : ''}>${est}</option>`).join('')}
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        `).join('') || '<div class="alert alert-info">No hay órdenes registradas.</div>';
    } catch (err) {
        document.getElementById('lista-reparaciones').innerHTML =
            `<div class="alert alert-danger">${esc(err.message)}</div>`;
    }
}

async function guardarReparacion(e) {
    e.preventDefault();
    const payload = {
        cliente_nombre: document.getElementById('rep-cliente').value,
        cliente_telefono: document.getElementById('rep-telefono').value,
        equipo_modelo: document.getElementById('rep-modelo').value,
        imei_serie: document.getElementById('rep-imei').value,
        patron_clave: document.getElementById('rep-clave').value,
        falla_reportada: document.getElementById('rep-falla').value,
        costo_estimado: document.getElementById('rep-costo').value,
        adelanto: document.getElementById('rep-adelanto').value
    };
    try {
        const data = await postJSON('/api/reparaciones.php?accion=crear', payload);
        const aviso = document.getElementById('wa-aviso');
        aviso.innerHTML = `Orden <strong>${esc(data.ticket)}</strong> registrada.
            <a id="wa-link" class="btn btn-sm btn-success ms-2" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp"></i> Notificar por WhatsApp
            </a>`;
        document.getElementById('wa-link').href = data.whatsapp;
        aviso.classList.remove('d-none');
        e.target.reset();
        cerrarModal('modalNuevaReparacion');
        await cargarReparaciones();
    } catch (err) {
        alert(err.message);
    }
}

async function cambiarEstadoRep(id, estado) {
    try {
        await postJSON('/api/reparaciones.php?accion=estado', {id, estado});
        await cargarReparaciones();
    } catch (err) {
        alert(err.message);
        await cargarReparaciones();
    }
}
<?php endif; ?>

if ('<?= $tabInicial ?>' === 'accesorios') cargarProductos();
else cargarReparaciones();
</script>
</body>
</html>
