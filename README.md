# POS System Pro

Aplicación web de punto de venta desarrollada en PHP, con MySQL/MariaDB como base operativa y Supabase para la gestión remota de licencias.

**Versión documentada:** 1.2.6

**Rama:** `feature/licencias-supabase`

**Tecnologías:** PHP, MySQL/MariaDB, HTML, CSS y JavaScript

## Funcionalidades principales

### Punto de venta y ventas

- Ventas individuales y ventas múltiples.
- Varias facturas abiertas simultáneamente.
- Búsqueda por nombre o código de barras.
- Atención de productos por unidad, peso o paquete.
- Descuentos y ajuste de cantidades.
- Clientes públicos o personalizados.
- Cálculo de impuestos, tasa de cambio y totales.
- Métodos de pago: efectivo Bs, efectivo USD, pago móvil, punto, BioPago, Cashea, crédito y pago múltiple.
- Conversión automática entre USD y bolívares.
- Generación de tickets y facturas imprimibles.
- Adjuntos para facturas.
- Devoluciones parciales y anulaciones con ajuste de inventario.

### Inventario y catálogo

- Alta, edición y desactivación de productos.
- Control de stock y alertas de existencias bajas.
- Productos por unidad, granel, paquete o servicio.
- Códigos de barras únicos.
- Departamentos y categorías de productos.
- Movimientos y ajustes de inventario.
- Aumentos masivos de precios.
- Reportes de stock e inventario valorizado.
- Exportación de listas e informes.
- Impresión de etiquetado o habladores.

### Compras y proveedores

- Registro y administración de proveedores.
- Facturas de proveedores.
- Registro de mercancía recibida.
- Actualización automática de costo e inventario.
- Adjuntos PDF o imágenes.
- Abonos a facturas pendientes.
- Consulta de saldos y proveedores.

### Créditos y clientes

- Registro de clientes y límites de crédito.
- Venta a crédito con validación del saldo disponible.
- Registro de deudas y abonos.
- Abonos generales o específicos por factura.
- Historial de crédito y pagos.
- Distribución de abonos a facturas pendientes.
- Control de clientes morosos o con saldo.

### Caja y reportes

- Apertura y cierre de turno.
- Registro de fondos iniciales en USD y bolívares.
- Cortes por fecha y cajero.
- Totales por efectivo, pago móvil, punto, BioPago, crédito y Cashea.
- Estadísticas de ventas y tendencias.
- Productos más vendidos.
- Indicadores de créditos y existencias bajas.
- Resúmenes de caja y operación diaria.

### Administración y seguridad

- Usuarios con roles `Admin` y `Cajero`.
- Permisos configurables por módulos.
- Administración de perfiles y contraseñas.
- Configuración de la empresa y datos fiscales.
- Configuración de impuestos, impresora y ticket.
- Configuración de la tasa de cambio.
- Activación y desactivación de métodos de pago.
- Historial de ventas, movimientos y pagos.
- Cierre seguro de sesión.
- Validaciones administrativas y controles de acceso.

### Licencias con Supabase

- Licencia demo automática de 15 días.
- Licencias anuales de un solo uso.
- Licencias VIP.
- Identificador UUID persistente por instalación.
- Sincronización entre MySQL y Supabase.
- Estados activo, suspendido, vencido y error.
- Activación mediante clave anual.
- Claves almacenadas únicamente como hash SHA-256.
- Contratos de licencia con aceptación y control de versión.
- Opciones de licencia offline local.
- Pantallas específicas para licencia suspendida, bloqueada o con error.

### Actualizaciones y respaldos

- Consulta de releases publicados en GitHub.
- Clasificación de canales estable y desarrollo.
- Actualización desde releases estable.
- Instalación manual de una versión estable anterior.
- Instalación de prereleases.
- Validación CSRF para operaciones administrativas.
- Validación de rutas y archivos antes de reemplazar el sistema.
- Conservación de `conexion.php`, `.htaccess` y `facturas_adjuntas`.
- Respaldo temporal y restauración ante fallos.
- Respaldo automático de MySQL al cerrar el turno.
- Respaldo manual desde configuración.
- Planificación y recordatorios de respaldo.
- Ubicación configurable mediante `POS_BACKUP_DIR`.

## Requisitos

### Sistema operativo

- Windows con AppServ o XAMPP.
- Raspberry Pi OS o Debian.
- Linux compatible con Apache y PHP.

### Software

- PHP 7.3 o posterior; PHP 8.x recomendado según el entorno.
- MySQL 5.7 o posterior, o MariaDB compatible.
- Apache.
- Extensiones PHP:
  - `mysqli`
  - `curl`
  - `zip`
  - `mbstring`
  - `gd`
- Proyecto Supabase con acceso SQL y API pública.
- Certificados CA válidos para conexiones HTTPS.

Comprobación rápida:

```bash
php -m | grep -E 'mysqli|curl|zip|mbstring|gd'
```

## Instalación

También puede iniciar el asistente web desde `http://tu-servidor/install/`.

### Instalación automatizada en Debian o Raspberry Pi

Instalar desde una sesión administrativa:

```bash
sudo bash instalador.sh
```

El instalador puede configurar:

- Apache y PHP.
- MariaDB.
- Dependencias de PHP.
- Base de datos `puntodeventa`.
- Usuario limitado `pos_app`.
- Esquema limpio `puntodeventa_instalacion.sql`.
- Archivo `conexion.php`.
- Permisos de Apache/PHP.

No ejecute el instalador sobre una instalación existente. Requiere una carpeta y una base de datos nuevas o inexistentes.

### Instalación manual en Windows/AppServ

1. Instale AppServ y active Apache, MySQL/MariaDB y PHP.
2. Clone o copie el proyecto dentro del directorio web:

```text
C:\AppServ\www\POS-System-Pro
```

3. Habilite estas extensiones en `php.ini`:

```ini
extension=mysqli
extension=curl
extension=zip
extension=mbstring
extension=gd
```

4. Configure un bundle CA válido para cURL y OpenSSL.
5. Cree la base `puntodeventa`.
6. Importe `puntodeventa_instalacion.sql`.
7. Configure `conexion.php`.

### Instalación manual en Linux

```bash
sudo apt update
sudo apt install apache2 mariadb-server mariadb-client \
  php libapache2-mod-php php-mysql php-curl php-zip \
  php-mbstring php-gd unzip ca-certificates

sudo systemctl enable --now apache2
sudo systemctl enable --now mariadb
sudo systemctl restart apache2
```

Copiar el proyecto:

```bash
sudo mkdir -p /var/www/html/POS-System-Pro
sudo cp -a . /var/www/html/POS-System-Pro/
sudo chown -R www-data:www-data /var/www/html/POS-System-Pro
sudo find /var/www/html/POS-System-Pro -type d -exec chmod 755 {} +
sudo find /var/www/html/POS-System-Pro -type f -exec chmod 644 {} +
```

## Base de datos

Use únicamente el esquema limpio para una instalación nueva:

```bash
mysql --default-character-set=utf8mb4 -u root -p puntodeventa \
  < puntodeventa_instalacion.sql
```

No use `puntodeventa.sql` como esquema limpio si necesita una instalación sin datos históricos.

Configure en `conexion.php` una cuenta limitada:

```php
<?php
$host = "localhost";
$user = "pos_app";
$pass = "CAMBIAR_POR_UNA_CONTRASEÑA_SEGURA";
$db   = "puntodeventa";

$conexion = mysqli_connect($host, $user, $pass, $db);

if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}
```

No use `root` desde PHP ni publique contraseñas reales en Git.

## Configuración de Supabase

Configure las variables en Apache:

```apache
SetEnv SUPABASE_URL "https://TU-PROYECTO.supabase.co"
SetEnv SUPABASE_PUBLISHABLE_KEY "TU_CLAVE_PUBLICABLE"
```

Ejecute una sola vez en el SQL Editor de Supabase:

1. `supabase/licensing.sql`.
2. `supabase/license_contract.sql`.
3. `supabase/customer_profile_rpc.sql`.

Nunca use `SUPABASE_SERVICE_ROLE_KEY`, `SUPABASE_SECRET_KEY` o una clave secreta dentro de PHP público.

La primera consulta válida crea una licencia demo de 15 días. Las consultas posteriores no reinician la vigencia.

Consulte [Licencias remotas con Supabase](supabase/README.md) para el flujo completo.

## Primer inicio

Abra:

```text
http://localhost/POS-System-Pro/login.php
```

Para una instalación limpia, cree primero una cuenta administrativa desde MySQL y cambie inmediatamente la contraseña inicial.

Acceso de ejemplo:

- Usuario: `admin`
- Contraseña: definida por el administrador durante la instalación o creación inicial

Si no hay usuarios cargados, revise el esquema y la sección de configuración de usuarios antes de iniciar sesión.

## Respaldos

Configure una ubicación fuera del directorio público:

```apache
SetEnv POS_BACKUP_DIR "/var/backups/pos-system-pro"
```

En Windows puede utilizar una ruta absoluta fuera de la carpeta web, por ejemplo:

```text
C:\POS-Backups\POS-System-Pro
```

El sistema puede generar respaldos:

- Automáticamente al cerrar un turno.
- Manualmente desde configuración.
- Mediante el plan de recordatorios.
- Antes de operaciones administrativas críticas.

Consulte [Respaldos automáticos](docs/respaldos-automaticos.md).

## Documentación

- [Manual de usuario](docs/manual-usuario.md)
- [Diagramas de flujo](docs/diagrama-flujo.md)
- [Licencias remotas con Supabase](supabase/README.md)
- [Activación manual de licencia](docs/activacion-manual-licencia.md)
- [Licencias sin conexión](docs/licencia-offline.md)
- [Respaldos automáticos](docs/respaldos-automaticos.md)
- [Instalador web](install/README.md)

## Seguridad recomendada

- Cambie todas las contraseñas predeterminadas.
- Utilice cuentas MySQL limitadas.
- Endurezca el almacenamiento de contraseñas de usuarios.
- Configure HTTPS.
- Proteja respaldos y adjuntos facturas.
- Restrinja archivos SQL y configuraciones.
- No publique claves públicas o privadas innecesarias.
- Use cuentas individuales y permisos mínimos.
- Mantenga copias externas y pruebe restauraciones.
- Realice respaldos antes de actualizar o limpiar datos.
- Configure firewall y controles de acceso a la red local.

## Solución rápida

| Problema | Comprobación |
|---|---|
| No conecta a MySQL | `conexion.php`, servicio MySQL/MariaDB, usuario y permisos |
| Falta `mysqli` | Instalar `php-mysql` o habilitar la extensión en `php.ini` |
| Falla HTTPS con Supabase | Extensión `curl`, certificado CA y variables Apache |
| Variables Supabase no visibles | Reiniciar Apache después de configurar `SetEnv` |
| UUID no disponible | Tabla `licencia`, permisos de MySQL y comunicación con Supabase |
| Licencia vencida | Activar una clave anual válida |
| Licencia suspendida | Revisar el estado en Supabase y solicitar su reactivación |
| Clave ya utilizada | Solicitar una clave nueva al proveedor |
| Falló una actualización | Revisar registros, `ZipArchive`, permisos y restaurar el respaldo |
| Licencia offline no permite acceso | Verificar vigencia, UUID y sincronización posterior |

## Autor y estado del repositorio

**Autor del repositorio:** [freedarwuin](https://github.com/freed arwuin)

### Colaboradores

Colaboradores que GitHub muestra para este repositorio y sus contribuciones registradas. La barra visual compara el número de contribuciones con el valor más alto de esta lista; no representa horas trabajadas ni una evaluación de la calidad del trabajo.

| Colaborador | Contribuciones registradas | Barra relativa |
|---|---:|---|
| [freedarwuin](https://github.com/freedarwuin) | 73 | `██████████` 100% |
| [LTGuason](https://github.com/LTGuason) | 68 | `█████████░` 93% |
| [CRONO-VISOR](https://github.com/CRONO-VISOR) | 52 | `███████░░░` 71% |
| [chiru58](https://github.com/chiru58) | 13 | `██░░░░░░░░` 18% |

> Los conteos de contribuciones los proporciona GitHub y pueden cambiar con el tiempo. Para atribuir tareas o módulos concretos, consulta el [historial de commits](https://github.com/freedarwuin/POS-System-Pro/commits/feature/licencias-supabase/) de cada colaborador; el conteo por sí solo no permite determinar qué función implementó cada persona.

- [Repositorio](https://github.com/freedarwuin/POS-System-Pro)
- [Rama feature/licencias-supabase](https://github.com/freedarwuin/POS-System-Pro/tree/feature/licencias-supabase)
- [Releases](https://github.com/freedarwuin/POS-System-Pro/releases)

El repositorio no declara actualmente una licencia de software específica. Revise los términos antes de redistribuir, vender o modificar el proyecto comercialmente.
