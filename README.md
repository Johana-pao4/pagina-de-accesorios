# EDCIN Mobile

Tienda de accesorios para celulares, sistema POS y servicio técnico, unificados en un solo proyecto con Docker, PHP 8.2 y MySQL 8.0.

## Descripción del proyecto

EDCIN Mobile es una aplicación web peruana que reúne dos experiencias en una misma plataforma:

- **Tienda pública**: catálogo de accesorios, categorías, carrito, compra registrada y boleta electrónica descargable, sin exigir inicio de sesión.
- **Sistema interno** (`sistema_movil`): panel POS para administrar inventario, registrar ventas, generar reportes y dar seguimiento a las reparaciones, con accesos por rol.

Toda la información se persiste en MySQL. Las ventas y los movimientos de stock se procesan con transacciones para evitar inconsistencias. La identidad visual usa tonos verdes, incluye botones flotantes de WhatsApp y teléfono, y muestra la marca EDCIN Mobile en todas las pantallas.

## Quiénes somos, misión y visión

### Quiénes somos

Somos una empresa peruana ubicada en Lima dedicada a la venta de accesorios para celulares y servicio técnico especializado. Ofrecemos fundas, cargadores, audífonos, smartwatches y reparaciones garantizadas. Acompañamos a nuestros clientes en cada decisión tecnológica: desde elegir el accesorio ideal hasta mantener su equipo en óptimas condiciones.

### Misión

Brindar accesorios tecnológicos de alta calidad y reparaciones confiables que mantengan a nuestros clientes siempre conectados, con atención cercana, precios justos y soluciones rápidas.

### Visión

Consolidarnos como una marca referente en accesorios móviles y servicio técnico en todo el Perú, reconocidos por nuestra confianza, innovación y excelencia en cada atención.

Estos textos se muestran en la sección **Quiénes Somos** de `index.html`.

## Funcionalidades principales

### 1. Tienda

- Catálogo cargado desde `GET /api/productos.php?accion=catalogo`, que expone solo nombre, categoría, imagen y precio (nunca costo ni stock).
- Catálogo de respaldo en `index.html` para abrir la tienda directamente desde el disco (`file://`) sin servidor.
- Filtro por categorías: Fundas, Protección, Audio, Cargadores, Cables, Smartwatch, Almacenamiento, Adaptadores y Accesorios.
- Productos destacados con insignias ("Nuevo", "Oferta", "Más vendido", "Destacado").
- Secciones de testimonios, newsletter y datos de contacto.
- Número de WhatsApp y enlaces configurables desde `GET /api/config.php` y la variable `WHATSAPP_NUMBER`.

### 2. Carrito

- Carrito persistente en `localStorage` con la clave `edcin_carrito`.
- Contador de productos, modificación de cantidades, vaciado y botón que cambia a "Comprado" mientras el producto esté en el carrito.
- Al finalizar la compra se envían cliente, método de pago (Efectivo, Tarjeta, Yape/Plin, Transferencia) y los ítems a `POST /api/productos.php?accion=vender_publico`.
- El servidor valida el carrito, recalcula precios desde la base de datos, bloquea las filas con `SELECT ... FOR UPDATE`, descuenta el stock y confirma la transacción. Si hay un error, ejecuta `ROLLBACK`.
- El navegador abre la boleta en otra pestaña y muestra el correlativo de la venta. Si no hay servidor disponible, ofrece enviar el pedido por WhatsApp como alternativa.

### 3. Boleta electrónica

- Generada por `boleta.php` a partir del correlativo de la venta.
- Acceso público mediante `boleta.php?correlativo=...`; el acceso por ID queda restringido a los roles `admin` y `vendedor`.
- Muestra cliente, método de pago, vendedor, número de venta, fecha, detalle de productos, subtotales y total.
- Incluye botones para **Descargar HTML** y **Imprimir / Guardar PDF**, con estilos optimizados para impresión.
- Una venta inexistente devuelve una página de aviso con enlace de regreso a la tienda.

### 4. Servicio técnico

- Formulario público en la tienda para registrar nombre, teléfono/WhatsApp, modelo, IMEI o serie, clave/patrón y falla reportada.
- Envía la solicitud a `POST /api/reparaciones.php?accion=solicitar`.
- Genera un ticket único `REP-AAMMDD-XXXX` y devuelve un enlace de WhatsApp con el mensaje de confirmación.
- En el sistema interno, los roles `admin` y `tecnico` pueden listar órdenes, crearlas con diagnóstico y costo estimado, y actualizar el estado: Recibido, En Diagnóstico, Esperando Repuesto, Reparado, Entregado o Cancelado.

### 5. Sistema interno y seguridad

- Inicio de sesión en `login.php` con contraseñas cifradas con `password_hash` / `password_verify` (bcrypt).
- Protección contra fuerza bruta: 5 intentos fallidos bloquean el acceso durante 60 segundos por sesión.
- Renovación del identificador de sesión al iniciar sesión y verificación de roles en cada Endpoint interno.
- Apache bloquea todos los archivos ocultos, por lo que `.env` no se sirve desde el navegador.
- Los endpoints públicos habilitan CORS de forma explícita; los datos sensibles quedan fuera de las respuestas públicas.

## Tecnologías usadas

| Capa | Tecnología |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript (Fetch API, `localStorage`), Bootstrap 5, Font Awesome y Bootstrap Icons |
| Backend | PHP 8.2 con Apache (`php:8.2-apache`), extensión `pdo_mysql`, sesiones nativas |
| Base de datos | MySQL 8.0, juego de caracteres `utf8mb4`, motor InnoDB |
| Contenedores | Docker y Docker Compose (servicios `web`, `db` y `phpmyadmin`) |
| Administración | phpMyAdmin |
| Pruebas de carga | k6 (`k6_load_test.js`) |

## Estructura principal

```text
.
├── index.html              Tienda pública, carrito y formulario de servicio
├── login.php               Acceso al sistema interno
├── boleta.php              Boleta electrónica e impresión/PDF
├── logout.php              Cierre de sesión
├── style.css               Estilos de la tienda (verde, responsive, carrito y toast)
├── database.sql            Esquema y datos iniciales de MySQL
├── docker-compose.yml      Definición de web, db y phpmyadmin
├── Dockerfile              Imagen PHP 8.2 + Apache + pdo_mysql
├── .env.example            Plantilla de configuración
├── api/
│   ├── config.php          Contacto público (WhatsApp y teléfono)
│   ├── productos.php       Catálogo, ventas e inventario
│   ├── reparaciones.php    Solicitudes públicas y gestión técnica
│   └── reportes.php        Reportes del sistema
├── config/                 Conexión PDO, autenticación y utilidades
├── docker/mysql-init.sh    Importación inicial respetando DB_NAME
├── assets/                 Logo, tema verde y librerías vendor
└── sistema_movil/          Panel POS, stock, reparaciones y reportes
```

## Base de datos

`database.sql` crea la base `edcin_mobile_db` y las tablas:

| Tabla | Contenido |
| --- | --- |
| `usuarios` | Usuarios con rol `admin`, `vendedor` o `tecnico` y contraseña hash |
| `productos` | Código, nombre, categoría, imagen, costo, precio, stock y stock mínimo |
| `ventas` | Correlativo único, vendedor, cliente, método de pago, total y fecha |
| `detalle_ventas` | Productos de cada venta con cantidad, precio unitario y subtotal |
| `reparaciones` | Ticket, cliente, equipo, falla, diagnóstico, estado, costos y fechas |

El script se importa **solo la primera vez** que se crea el volumen `db_data`. Incluye 14 productos de ejemplo y tres usuarios de prueba.

## Instalación local con Docker

### Requisitos

- Docker Engine y Docker Compose (o Docker Desktop).
- Puertos libres: `8080` (web), `3308` (MySQL) y `8083` (phpMyAdmin).

### Pasos

1. Clonar o descargar este proyecto y entrar en la carpeta raíz:

   ```bash
   cd "pagina de accesorios"
   ```

2. Crear el archivo de configuración a partir de la plantilla:

   ```bash
   cp .env.example .env
   ```

   En Windows (PowerShell):

   ```powershell
   Copy-Item .env.example .env
   ```

3. Levantar los servicios:

   ```bash
   docker compose up -d --build
   ```

4. Verificar que todo esté activo:

   ```bash
   docker compose ps
   ```

### URLs locales

| Servicio | URL |
| --- | --- |
| Tienda | http://localhost:8080/index.html |
| Iniciar sesión | http://localhost:8080/login.php |
| Sistema POS | http://localhost:8080/sistema_movil/index.php |
| phpMyAdmin | http://localhost:8083 |

### Usuarios de prueba

| Usuario | Contraseña | Rol |
| --- | --- | --- |
| `admin` | `admin123` | Administrador |
| `vendedor` | `vendedor123` | Vendedor |
| `tecnico` | `tecnico123` | Técnico |

La compra desde la tienda y el formulario de servicio son públicos: no requieren iniciar sesión.

### Variables de entorno

| Variable | Valor por defecto | Descripción |
| --- | --- | --- |
| `WEB_PORT` | `8080` | Puerto HTTP de la tienda |
| `MYSQL_PORT` | `3308` | Puerto de MySQL en el host (evita conflictos con 3306/3307) |
| `PMA_PORT` | `8083` | Puerto de phpMyAdmin |
| `DB_NAME` | `edcin_mobile_db` | Nombre de la base de datos |
| `DB_USER` | `edcin_user` | Usuario de aplicación |
| `DB_PASSWORD` | `edcin_pass` | Contraseña del usuario de aplicación |
| `MYSQL_ROOT_PASSWORD` | `rootpass` | Contraseña de root de MySQL |
| `WHATSAPP_NUMBER` | `51987654321` | Número usado en enlaces de WhatsApp |
| `TEST_USER` / `TEST_PASS` | `admin` / `admin123` | Credenciales para las pruebas k6 |

El puerto `3308` está enlazado solo a `127.0.0.1` y mysql-init.sh sustituye el nombre de la base en `database.sql` si cambias `DB_NAME` antes del primer arranque.

### Comandos útiles

```bash
# Ver logs
docker compose logs -f web db

# Detener sin borrar datos
docker compose down

# Volver a levantar conservando la base de datos
docker compose up -d

# Recrear la base de datos desde cero (borra todos los datos)
docker compose down -v
docker compose up -d --build
```

> **Precaución:** `docker compose down -v` elimina el volumen `db_data`, incluidas ventas y reparaciones registradas. Úsalo solo si deseas restaurar los datos de demostración.

## Verificación rápida

Después de levantar los contenedores:

- Abrir http://localhost:8080/index.html y comprobar que se listan los productos.
- Agregar un producto al carrito, finalizar la compra y abrir la boleta generada.
- Registrar una reparación desde la sección **Servicio técnico** y copiar el ticket devuelto.
- Ingresar a http://localhost:8080/login.php con `admin` / `admin123` y revisar el panel interno.
- En phpMyAdmin, comprobar las tablas `productos`, `ventas`, `detalle_ventas` y `reparaciones`.

## Solución de problemas

- **El contenedor `db` no inicia:** revisa si otro servicio usa el puerto 3308 y verifica `MYSQL_ROOT_PASSWORD` en `.env`.
- **La tienda muestra el catálogo de respaldo:** la API no está disponible; revisa `docker compose logs web` y confirma que la base esté `healthy`.
- **No se ve la boleta:** usa el enlace mostrado tras la compra con el correlativo `V-YYYYMMDD-XXXXXX`; las boletas antiguas de pruebas pueden ya no existir si se recreó el volumen.
- **Cambios en `.env` sin efecto:** recrea los contenedores con `docker compose up -d --force-recreate`.
