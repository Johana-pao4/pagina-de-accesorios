# EDCIN Mobile — Tienda, POS y Servicio Técnico

Aplicación web **Mobile-First** en **PHP 8.2 (PDO)** + **MySQL 8.0**, con **Docker Compose**.
Incluye la tienda pública, el punto de venta (POS), el control de inventario transaccional,
la gestión de reparaciones, reportes y autenticación por roles.

> **Ya no se necesita XAMPP.** Todo (Apache + PHP + MySQL + phpMyAdmin) se levanta con Docker.

---

## Requisitos

- Docker Desktop (o Docker Engine + Compose plugin)
- Opcional: [k6](https://k6.io/) para las pruebas de carga

---

## Puesta en marcha

```bash
cd "D:\pagina de accesorios"
docker compose up -d --build
```

Espera a que el contenedor `edcin_db` esté healthy (aprox. 20-40 s la primera vez).

| Servicio | URL | Descripción |
|---|---|---|
| Tienda pública | http://localhost:8080/index.html | Catálogo, carrito, compra y solicitudes de servicio técnico |
| Login | http://localhost:8080/login.php | Acceso al sistema |
| POS / Taller | http://localhost:8080/sistema_movil/index.php | Ventas y reparaciones |
| Reportes | http://localhost:8080/reportes.php | Solo rol `admin`, con botón de boleta por venta |
| Boleta electrónica | http://localhost:8080/boleta.php?correlativo=... | Ver, descargar HTML o guardar PDF |
| phpMyAdmin | http://localhost:8083 | Usuario `edcin_user` / contraseña `edcin_pass` |

La boleta se puede abrir por `correlativo` sin iniciar sesión (cliente), mientras
que el acceso por `id` queda reservado al panel interno.

Los puertos se configuran en `.env` (`WEB_PORT`, `MYSQL_PORT`, `PMA_PORT`).
MySQL se publica en `127.0.0.1:3308` para no chocar con otros MySQL en 3306/3307.
Si cambias `DB_NAME`, ejecuta `docker compose down -v` antes de volver a levantar:
el script `docker/mysql-init.sh` usa ese valor al importar `database.sql` solo en
la primera inicialización del volumen. La importación usa `utf8mb4` para conservar
los acentos correctamente.

### Usuarios de prueba

| Usuario | Contraseña | Rol | Permisos |
|---|---|---|---|
| `admin` | `admin123` | admin | Todo: ventas, taller y reportes |
| `vendedor` | `vendedor123` | vendedor | Productos y ventas |
| `tecnico` | `tecnico123` | tecnico | Reparaciones y tickets |

Las compras y solicitudes de la tienda pública se asocian al usuario interno
`publico` (creado automáticamente, `activo = 0`), por lo que no puede iniciar sesión.

Las contraseñas están almacenadas con `password_hash()` (bcrypt). Para cambiarlas:

```bash
docker compose exec db mysql -uroot -prootpass edcin_mobile_db \
  -e "UPDATE usuarios SET password='NUEVO_HASH' WHERE usuario='admin';"
```

---

## Estructura

```
.
├── docker-compose.yml        # Apache+PHP, MySQL 8.0 y phpMyAdmin
├── Dockerfile                # php:8.2-apache + pdo_mysql
├── .env / .env.example       # Variables de entorno
├── database.sql              # Esquema unificado + datos de prueba (init de MySQL)
├── assets/logo.svg           # Marca EDCIN Mobile reutilizable
├── boleta.php                # Boleta electrónica: ver, descargar e imprimir
├── config/
│   ├── db.php                # Conexión PDO única (lee variables de entorno)
│   ├── auth.php              # Sesiones, requires de login y roles
│   └── helpers.php           # JSON, validación, WhatsApp y usuario público
├── api/
│   ├── productos.php         # Catálogo, alta y venta transaccional
│   ├── reparaciones.php      # Ordene de servicio y cambios de estado
│   ├── reportes.php          # Resumen y exportación CSV
│   └── config.php            # Datos públicos de contacto (WhatsApp/teléfono)
├── login.php / logout.php
├── reportes.php / ticket.php # Panel gerencial e impresión térmica 80 mm
├── index.html / style.css    # Tienda pública
└── sistema_movil/
    └── index.php             # Panel POS + taller (mismos endpoints /api)
```

Las carpetas `sistema_movil/config` y `sistema_movil/api` conservan archivos de
compatibilidad que redirigen a la configuración y API reales de la raíz.

---

## API

Todas las respuestas son JSON. Las rutas privadas requieren sesión iniciada.

| Método | Ruta | Rol | Uso |
|---|---|---|---|
| GET | `/api/config.php` | público | Número de WhatsApp/teléfono para los botones de atención |
| GET | `/api/productos.php?accion=destacados` | público | Productos destacados para la tienda |
| GET | `/api/productos.php?accion=catalogo` | público | Catálogo completo para filtrar por categoría |
| GET | `/api/productos.php?accion=listar` | admin, vendedor | Listado completo |
| POST | `/api/productos.php?accion=crear` | admin, vendedor | Alta de accesorio |
| POST | `/api/productos.php?accion=vender` | admin, vendedor | Venta con descuento de stock |
| POST | `/api/productos.php?accion=vender_publico` | público | Compra desde la tienda + boleta |
| POST | `/api/reparaciones.php?accion=solicitar` | público | Solicitud pública de servicio técnico |
| GET | `/api/reparaciones.php?accion=listar` | admin, tecnico | Listado de órdenes |
| POST | `/api/reparaciones.php?accion=crear` | admin, tecnico | Nueva orden + enlace WhatsApp |
| POST | `/api/reparaciones.php?accion=estado` | admin, tecnico | Cambio de estado |
| GET | `/api/reportes.php?accion=resumen` | admin | Métricas del negocio |
| GET | `/api/reportes.php?accion=csv` | admin | Exportación de ventas |

### Venta segura

El cliente envía solo `id` y `cantidad` por item. El servidor:

1. Bloquea las filas con `SELECT ... FOR UPDATE` dentro de una transacción.
2. Valida stock y **recalcula precios y total** desde la base de datos.
3. Inserta `ventas` + `detalle_ventas` y descuenta el stock.
4. Hace `COMMIT`; ante cualquier error, `ROLLBACK`.

El total enviado por el navegador nunca se confía.

---

## Base de datos

`database.sql` crea `edcin_mobile_db` con: `usuarios`, `productos`, `ventas`,
`detalle_ventas` y `reparaciones`, claves foráneas, índices y datos de ejemplo.
Se ejecuta **solo la primera vez** que se crea el volumen `db_data`.

Para volver a empezar desde cero (borra los datos):

```bash
docker compose down -v
docker compose up -d --build
```

---

## Pruebas de carga (k6)

```bash
# Prueba pública
k6 run k6_load_test.js

# Prueba con login y APIs privadas
TEST_USER=admin TEST_PASS=admin123 k6 run sistema_movil/k6_load_test.js

# Otra URL base
APP_URL=http://localhost:8080 k6 run k6_load_test.js
```

---

## Comandos útiles

```bash
docker compose ps                       # Estado de contenedores
docker compose logs -f web              # Logs de PHP/Apache
docker compose logs -f db               # Logs de MySQL
docker compose exec web php -v
docker compose restart web
```

---

## Solución de problemas

- **Error de conexión a la BD:** verifica que `edcin_db` esté healthy y que `.env`
  coincida con las variables del compose. No uses `localhost` desde el contenedor: el host es `db`.
- **`Bind for 0.0.0.0:3306 failed: port is already allocated`:** otro servicio ocupa
  el puerto. En Windows comprueba `netstat -ano | findstr :3306` y, en Docker,
  `docker ps -a`. Este proyecto usa 3308 (MySQL) y 8083 (phpMyAdmin); ajústalos en
  `MYSQL_PORT` / `PMA_PORT` si otro proyecto ocupa esos puertos.
- **Página sin estilos:** espera a que el contenedor `web` esté arriba y recarga con `Ctrl+F5`.
- **Cambios de código no visibles:** el volumen bind hace que se vean al instante;
  si cambiaste el `Dockerfile`, ejecuta `docker compose up -d --build`.
- **504/502 al iniciar:** MySQL aún está inicializando; espera unos segundos y recarga.
- **¿XAMPP?** Puedes seguir usando la carpeta con XAMPP si importas `database.sql` y
  defines `DB_HOST=localhost`, `DB_NAME=edcin_mobile_db`, `DB_USER=root`, `DB_PASSWORD=`,
  pero la forma recomendada y probada es Docker.
