# POS System Pro

POS System Pro es una aplicación web de punto de venta desarrollada principalmente en PHP y compatible con MySQL/MariaDB. Permite administrar ventas, inventario, compras, proveedores, créditos, caja, facturas, usuarios y reportes.

> **Versión de esta rama:** `1.2.6`  
> **Canal:** estable  
> **Licencias:** integración remota con Supabase  
> **Base operativa:** MySQL/MariaDB  
> **Tecnologías:** PHP, MySQL/MariaDB, HTML, CSS y JavaScript

Esta guía explica cómo instalar el sistema desde cero, cómo configurar las licencias y cómo comprobar que todo quedó funcionando correctamente.

## Índice

- [Funcionalidades](#funcionalidades)
- [Requisitos mínimos](#requisitos-mínimos)
- [Instalación desde cero](#instalación-desde-cero)
  - [Instalación automatizada en Raspberry Pi OS/Debian](#instalación-automatizada-en-raspberry-pi-os-o-debian)
  - [Instalación manual en Windows/AppServ](#instalación-manual-en-windowsappserv)
  - [Instalación manual en Linux](#instalación-manual-en-linux)
- [Configuración de la base de datos](#configuración-de-la-base-de-datos)
- [Configuración de la conexión PHP](#configuración-de-la-conexión-phpp)
- [Configuración de Supabase](#configuración-de-supabase)
- [Primer inicio y licencia demo](#primer-inicio-y-licencia-demo)
- [Activación de licencias](#activación-de-licencias)
- [Comprobación de la instalación](#comprobación-de-la-instalación)
- [Actualizaciones](#actualizaciones)
- [Respaldos](#respaldos)
- [Solución de problemas](#solución-de-problemas)
- [Seguridad](#seguridad)
- [Autor y licencia del repositorio](#autor-y-licencia-del-repositorio)

## Funcionalidades

- Punto de venta y ventas múltiples.
- Inventario, stock y movimientos.
- Productos, departamentos y proveedores.
- Compras y facturas de proveedores.
- Clientes y créditos personales.
- Historial de ventas y pagos.
- Pago móvil, punto de venta, efectivo, Cashea, BioPago y métodos múltiples.
- Apertura y cierre de caja.
- Cortes de caja y reportes.
- Configuración de empresa, impuestos, impresora y tasa de cambio.
- Soporte para licencias demo, anual y VIP mediante Supabase.
- Actualización desde GitHub Releases.
- Respaldos automáticos al cerrar caja y respaldos manuales desde la configuración.

## Requisitos mínimos

### Sistema operativo

- Windows con AppServ/XAMPP, o
- Raspberry Pi OS/Debian, o
- otro sistema compatible con Apache, PHP y MariaDB/MySQL.

### PHP y extensiones

- PHP 7.3 o posterior recomendado; PHP 8.x también puede usarse según la configuración del sistema.
- `mysqli`.
- `curl`.
- `zip` para el actualizador.
- `mbstring`.
- `gd`.
- Certificados CA válidos para validar HTTPS.

Compruebe las extensiones con:

```bash
php -m | grep -E 'mysqli|curl|mbstring|zip|gd'
```

Si falta una extensión en Debian/Raspberry Pi:

```bash
sudo apt update
sudo apt install php-mysql php-curl php-zip php-mbstring php-gd
```

### Base de datos

- MySQL 5.7 o posterior, o
- MariaDB compatible.
- phpMyAdmin o cliente `mysql`/`mariadb`.

### Licencias remotas

- Un proyecto Supabase.
- Acceso a **SQL Editor** y **Project Settings → API**.
- Conexión HTTPS desde PHP hacia el dominio de Supabase.
- Una clave publicable o compatible de tipo `anon/publishable`.

Nunca coloque en PHP una clave `service_role`, `sb_secret_*` o cualquier clave secreta de Supabase.

## Instalación desde cero

Existen dos archivos SQL distintos:

- `puntodeventa_instalacion.sql`: esquema limpio recomendado para una instalación nueva.
- `puntodeventa.sql`: dump histórico de la versión principal. Puede contener datos antiguos y no se recomienda para una instalación limpia.

No ejecute scripts de limpieza sobre una instalación que tenga datos reales sin haber hecho un respaldo completo.

## Instalación automatizada en Raspberry Pi OS o Debian

El proyecto incluye `instalador.sh`. Está preparado para instalar Apache, PHP, MariaDB y el esquema limpio del proyecto.

### Requisitos previos

- Debian/Raspberry Pi OS actualizado.
- Acceso con un usuario que pueda usar `sudo` o ejecutar como root.
- Base de datos `puntodeventa` inexistente.
- Directorio `/var/www/html/POS-System-Pro` inexistente.
- Conexión a GitHub y, si la rama está privada, un token con permiso de lectura de contenido.

El instalador descarga la rama configurada por defecto dentro de `BRANCH="feature/licencias-supabase"`.

### Ejecutar

Desde una sesión administrativa:

```bash
sudo bash instalador.sh
```

El instalador puede pedir el token de GitHub si no se define `GH_TOKEN`.

También puede proporcionar el token sin mostrarlo en el historial de Bash:

```bash
read -s GH_TOKEN
export GH_TOKEN
sudo -E bash instalador.sh
unset GH_TOKEN
```

Durante la ejecución se realizan estos pasos:

1. Instala Apache, PHP, MariaDB y las extensiones necesarias.
2. Descarga el código de la rama indicada.
3. Extrae el proyecto en `/var/www/html/POS-System-Pro`.
4. Crea la base de datos `puntodeventa` si no existe.
5. Crea el usuario limitado `pos_app`.
6. Importa `puntodeventa_instalacion.sql`.
7. Genera `conexion.php` con las credenciales locales creadas.
8. Configura permisos de Apache/PHP.
9. Reinicia Apache.

No use el instalador sobre una copia existente: abortará si ya existe la carpeta de la aplicación o la base de datos `puntodeventa`.

Al finalizar, el sistema mostrará la dirección local. Abra:

```text
http://DIRECCION-IP/POS-System-Pro/
```

La configuración actual del instalador debe revisarse antes de exponer el servidor:

- Cambie la contraseña fija de `pos_app`.
- Configure `SUPABASE_URL` y `SUPABASE_PUBLISHABLE_KEY` para Apache/PHP.
- Cambie el usuario y la contraseña iniciales del POS si el esquema o el instalador los crea.
- Configure un firewall y HTTPS si el equipo será accesible desde otra red.

## Instalación manual en Windows/AppServ

### 1. Instalar AppServ

Instale AppServ y confirme que Apache, MySQL/MariaDB y PHP estén activos.

Ubicación habitual del proyecto:

```text
C:\AppServ\www\POS-System-Pro
```

### 2. Obtener el código

Desde Git Bash, PowerShell o CMD:

```bash
git clone https://github.com/freedarwuin/POS-System-Pro.git
cd POS-System-Pro
git fetch origin
git switch feature/licencias-supabase
```

Si recibe una copia ZIP, extraiga el contenido en:

```text
C:\AppServ\www\POS-System-Pro
```

No extraiga el archivo dentro de una carpeta adicional como `POS-System-Pro-main` si la URL debe apuntar directamente a `.../POS-System-Pro/`.

### 3. Habilitar PHP

Edite el `php.ini` cargado por Apache, normalmente dentro de AppServ, y habilite:

```ini
extension=mysqli
extension=curl
extension=zip
extension=mbstring
extension=gd
```

Reinicie Apache desde los servicios o el panel de AppServ.

### 4. Configurar certificados HTTPS

Descargue `cacert.pem` desde el [paquete de certificados CA de cURL](https://curl.se/ca/cacert.pem) y guárdelo, por ejemplo:

```text
C:\AppServ\Apache24\conf\cacert.pem
```

Configure el `php.ini` utilizado por Apache:

```ini
curl.cainfo="C:/AppServ/Apache24/conf/cacert.pem"
openssl.cafile="C:/AppServ/Apache24/conf/cacert.pem"
```

No desactive la validación TLS.

### 5. Crear la base de datos

Abra phpMyAdmin o el cliente MySQL y cree:

```sql
CREATE DATABASE puntodeventa
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Importe `puntodeventa_instalacion.sql`, no el dump histórico si necesita una instalación limpia.

Desde una consola:

```bash
mysql -u root -p puntodeventa < puntodeventa_instalacion.sql
```

## Instalación manual en Linux

Instale los paquetes:

```bash
sudo apt update
sudo apt install apache2 mariadb-server mariadb-client \
  php libapache2-mod-php php-mysql php-curl php-zip \
  php-mbstring php-gd unzip ca-certificates
```

Habilite y reinicie los servicios:

```bash
sudo systemctl enable --now apache2
sudo systemctl enable --now mariadb
sudo systemctl restart apache2
```

Copie el proyecto al directorio público:

```bash
sudo mkdir -p /var/www/html/POS-System-Pro
sudo cp -a . /var/www/html/POS-System-Pro/
sudo chown -R www-data:www-data /var/www/html/POS-System-Pro
sudo find /var/www/html/POS-System-Pro -type d -exec chmod 755 {} +
sudo find /var/www/html/POS-System-Pro -type f -exec chmod 644 {} +
```

Luego cree la base de datos e importe el esquema como se explica a continuación.

## Configuración de la base de datos

### Crear un usuario limitado

No configure `root` dentro de `conexion.php`. Desde el cliente MySQL administrativo:

```sql
CREATE DATABASE puntodeventa
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'pos_app'@'localhost'
  IDENTIFIED BY 'CAMBIAR_POR_UNA_CONTRASEÑA_SEGURA';

GRANT ALL PRIVILEGES ON puntodeventa.*
  TO 'pos_app'@'localhost';

FLUSH PRIVILEGES;
```

Si MySQL se ejecuta desde otro equipo, ajuste el host permitido o proteja la conexión mediante las políticas de red del servidor. No abra el puerto MySQL a Internet sin cifrado y controles de acceso.

### Importar el esquema limpio

```bash
mysql --default-character-set=utf8mb4 -u root -p puntodeventa \
  < puntodeventa_instalacion.sql
```

El esquema crea las tablas necesarias para ventas, inventario, proveedores, créditos, caja, facturación y licencias, además de los métodos de pago iniciales y el plan de respaldos.

### Verificar tablas

```sql
USE puntodeventa;
SHOW TABLES;
SELECT COUNT(*) AS metodos_pago FROM metodos_pago;
SELECT COUNT(*) AS usuarios FROM usuarios;
```

El esquema limpio no debe contener datos operativos ni información histórica de demostración.

## Configuración de la conexión PHP

Edite `conexion.php`:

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
?>
```

No confirme contraseñas reales ni datos de servidores privados en Git.

## Configuración de Supabase

### Variables requeridas

```text
SUPABASE_URL=https://TU-PROYECTO.supabase.co
SUPABASE_PUBLISHABLE_KEY=TU_CLAVE_PUBLICABLE
```

Compatibilidad heredada:

```text
SUPABASE_ANON_KEY=TU_CLAVE_ANON
```

No use:

```text
SUPABASE_SERVICE_ROLE_KEY
SUPABASE_SECRET_KEY
sb_secret_* 
```

### Configuración en Apache/AppServ

Dentro de `httpd.conf` o un bloque Apache adecuado:

```apache
SetEnv SUPABASE_URL "https://TU-PROYECTO.supabase.co"
SetEnv SUPABASE_PUBLISHABLE_KEY "TU_CLAVE_PUBLICABLE"
```

Reinicie Apache:

```bat
C:\AppServ\Apache24\bin\httpd.exe -k restart
```

### Configuración en Linux

Puede configurar variables dentro de una sección de Apache:

```apache
SetEnv SUPABASE_URL "https://TU-PROYECTO.supabase.co"
SetEnv SUPABASE_PUBLISHABLE_KEY "TU_CLAVE_PUBLICABLE"
```

Cargue el virtual host y reinicie:

```bash
sudo apache2ctl configtest
sudo systemctl reload apache2
```

### Scripts SQL de Supabase

En el SQL Editor de Supabase, ejecute una sola vez los scripts necesarios:

1. `supabase/licensing.sql`: crea la infraestructura principal de licencias.
2. `supabase/license_contract.sql`: crea el registro de aceptación de contratos.
3. `supabase/customer_profile_rpc.sql`: crea la consulta segura del perfil de cliente.
4. Si necesita la integración adicional documentada por el proyecto, revise `supabase/licensing.sql` y `supabase/README.md` antes de ejecutar cambios personalizados.

Puede verificar el esquema con:

```sql
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'public'
  AND table_name LIKE 'pos_%'
ORDER BY table_name;
```

La guía completa está disponible en [`supabase/README.md`](supabase/README.md).

## Primer inicio y licencia demo

### Acceder

Abra:

```text
http://localhost/POS-System-Pro/login.php
```

Si no tiene un usuario cargado en una instalación limpia, cree uno desde MySQL antes del primer acceso:

```sql
INSERT INTO usuarios (
    username,
    password,
    nombre,
    rol,
    p_pos,
    p_inventario,
    p_facturas,
    p_corte,
    p_config,
    estado
)
VALUES (
    'admin',
    'CAMBIAR_ESTO_A_UN_HASH_O_CONTRASEÑA_SEGURA',
    'Administrador',
    'Admin',
    1,
    1,
    1,
    1,
    1,
    'Activo'
);
```

Importante: el flujo real de contraseñas debe revisarse y endurecerse antes de producir el sistema. Si la aplicación usa texto plano en la instalación actual, cambie el esquema de autenticación a `password_hash()`/`password_verify()` antes de exponer el servidor.

### Demostración automática

- La primera consulta válida crea una demo de 15 días.
- El UUID persistente se guarda en `licencia.servidor_id`.
- Supabase registra la misma instalación en `public.pos_installations`.
- Consultar nuevamente no reinicia la demo.
- Al vencer, el sistema redirige a la pantalla de licencia bloqueada.
- Una licencia suspendida redirige a la pantalla específica de licencia suspendida.

Ejemplo de comprobación local:

```sql
SELECT id, servidor_id, estado, fecha_vencimiento, ultimo_uso
FROM licencia;
```

Ejemplo de comprobación remota:

```sql
SELECT
  installation_id,
  license_type,
  status,
  started_at,
  expires_at
FROM public.pos_installations;
```

## Activación de licencias

Las licencias pueden ser:

- `demo`.
- `annual`.
- `vip`.

### Licencia anual

1. Solicite al cliente su UUID desde:

```sql
SELECT servidor_id FROM licencia LIMIT 1;
```

2. Generar una clave segura:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

3. Calcule su hash SHA-256 en Supabase:

```sql
SELECT encode(
  extensions.digest(upper(trim('CLAVE_GENERADA')), 'sha256'),
  'hex'
) AS key_hash;
```

4. Registre únicamente el hash:

```sql
INSERT INTO public.pos_license_keys (key_hash, is_active)
VALUES ('HASH_SHA256_DE_64_CARACTERES', true)
ON CONFLICT (key_hash) DO NOTHING;
```

5. Entregue la clave original por un canal privado al usuario autorizado.
6. El cliente la ingresará en la pantalla de activación del POS.

El flujo consume la clave una sola vez y la vincula al UUID de la instalación. Una clave activada no puede reutilizarse en otra instalación.

La guía completa está en [`docs/activacion-manual-licencia.md`](docs/activacion-manual-licencia.md) y [`supabase/README.md`](supabase/README.md).

### Licencia VIP

La licencia VIP usa el mismo flujo remoto de estado y permite reconocer el tipo VIP en la interfaz. Su vigencia y concesión deben administrarse desde Supabase mediante el campo `license_type` o las funciones creadas por el esquema correspondiente.

### Contrato de licencia

Las licencias anuales y VIP pueden requerir una aceptación de contrato identificada por versión. El proyecto incluye:

- `validar_contrato.php`.
- `supabase/license_contract.sql`.
- `supabase/customer_profile_rpc.sql`.

Revise y adapte el texto legal antes de usar el contrato en producción.

## Comprobación de la instalación

### Verificar PHP

Cree temporalmente un archivo fuera del repositorio público o elimínelo inmediatamente después:

```php
<?php
phpinfo();
```

Compruebe:

- `mysqli` habilitado.
- `curl` habilitado.
- `zip` habilitado.
- CA y rutas TLS correctas.
- Variables `SUPABASE_URL` y `SUPABASE_PUBLISHABLE_KEY` visibles para PHP.

Desde PHP:

```php
<?php
echo extension_loaded('mysqli') ? 'mysqli: OK' : 'mysqli: FALTA';
echo PHP_EOL;
echo extension_loaded('curl') ? 'curl: OK' : 'curl: FALTA';
echo PHP_EOL;
echo extension_loaded('zip') ? 'zip: OK' : 'zip: FALTA';
echo PHP_EOL;
echo getenv('SUPABASE_URL') ?: 'SUPABASE_URL: NO CONFIGURADA';
```

### Verificar Apache

```text
http://localhost/POS-System-Pro/login.php
```

Revise los logs de Apache/PHP si recibe código 500:

- Linux: `/var/log/apache2/error.log`.
- AppServ: la carpeta de logs configurada por Apache/PHP.

### Verificar MySQL

```sql
USE puntodeventa;
SHOW TABLES;
SELECT estado, fecha_vencimiento, servidor_id FROM licencia;
SELECT nombre, rol, estado FROM usuarios;
```

Una instalación limpia debe permitir:

- Conexión de PHP a MySQL.
- Acceso a `login.php`.
- Conexión HTTPS de PHP a Supabase.
- Generación del UUID local.
- Sincronización de la demo con Supabase.

## Actualizaciones

El sistema incluye:

- `actualizaciones.php`: historial estable y de desarrollo.
- `actualizar_sistema.php`: actualización estable desde GitHub Releases.
- `instalar_version.php`: instalación manual de una versión estable anterior.
- `instalar_version_desarrollo.php`: instalación manual de prereleases.
- `api_comprobar_actualizacion.php`: consulta para el aviso automático.

La actualización automática:

- Solo debe ejecutarse desde una cuenta `Admin`.
- Valida CSRF.
- Descarga el ZIP asociado al release.
- Conserva `conexion.php`, `.htaccess` y `facturas_adjuntas/`.
- Registra la versión instalada en `version.json`.

Antes de actualizar:

1. Realice un respaldo completo de archivos y base de datos.
2. Confirme que `ZipArchive` esté activo.
3. Revise el release y sus requisitos.
4. Compruebe compatibilidad con la base de datos actual.
5. Pruebe la actualización en una copia antes de producción.

## Respaldos

### Respaldo automático al cerrar caja

`procesar_turno.php` genera un respaldo SQL silencioso cuando un turno pasa correctamente de `Abierta` a `Cerrada`. Reenvíos del formulario no deberían crear respaldos duplicados, porque se confirma que el turno estaba abierto.

La ubicación puede configurarse con:

```text
POS_BACKUP_DIR=/var/backups/pos-system-pro
```

Para Linux o Apache, configure la variable fuera del directorio público y permita escritura al usuario que ejecuta PHP.

Ejemplo Apache:

```apache
SetEnv POS_BACKUP_DIR "/var/backups/pos-system-pro"
```

Si no se configura, el sistema intenta utilizar una carpeta de respaldos fuera de las rutas públicas conocidas. Mantener un respaldo fuera del mismo disco sigue siendo una buena práctica.

Consulte la guía específica:

- [`docs/respaldos-automaticos.md`](docs/respaldos-automaticos.md)

### Respaldo manual

El proyecto incluye `respaldo_db.php` y el plan de respaldos. El usuario debe tener permisos administrativos y se recomienda:

- Respaldo diario o semanal según el volumen operativo.
- Copia fuera del servidor.
- Prueba periódica de restauración.
- Protección de archivos SQL, que pueden contener datos sensibles.

## Solución de problemas

### No conecta a MySQL

Compruebe:

- Nombre, usuario y contraseña en `conexion.php`.
- Que la base `puntodeventa` existe.
- Que el usuario MySQL tenga permisos sobre la base.
- Que MySQL/MariaDB esté ejecutándose.
- Que el host coincida con `localhost` o la dirección real.

### `mysqli` no existe

Instale `php-mysql` en Debian/Raspberry Pi o habilite `mysqli` en el `php.ini` de AppServ. Reinicie Apache.

### `curl` no existe o falla HTTPS

Instale `php-curl`, actualice el CA bundle y configure `curl.cainfo` y `openssl.cafile`. Compruebe la salida HTTPS desde el servidor:

```bash
curl -I https://TU-PROYECTO.supabase.co
```

### Variables de Supabase no disponibles

- Configure `SetEnv` en el contexto Apache correcto.
- Reinicie Apache después de cambiar variables.
- Evite escribir claves reales dentro de archivos PHP versionados.
- No use una clave secreta o `service_role`.

### UUID no disponible

Revise:

- Que la tabla `licencia` existe.
- Que PHP puede escribir en MySQL.
- Que Supabase responde correctamente.
- Que el usuario de MySQL tiene permisos `SELECT`, `INSERT` y `UPDATE`.

### Licencia vencida

El POS redirige a `licencia_bloqueada.php`. Consulte el estado en Supabase y active una clave anual válida.

### Licencia suspendida

Desde `licencia_suspendida.php` se puede copiar el UUID y verificar nuevamente el estado. La suspensión debe desactivarse desde el proveedor o Supabase; el sistema local no puede quitarla por sí solo.

### La clave ya fue utilizada

Una clave anual solo puede vincularse una vez a un UUID. Solicite una clave nueva al administrador.

### Falló una actualización

- Revise el registro de errores de PHP/Apache.
- Confirme que `ZipArchive` está disponible.
- Compruebe permisos de escritura sobre los archivos del proyecto.
- Restaure el respaldo si hubo incompatibilidad.
- No borre `conexion.php`, `.htaccess` ni `facturas_adjuntas/`.

## Seguridad

Antes de poner el POS en producción:

- Cambie todas las contraseñas predeterminadas.
- Use cuentas MySQL limitadas y no use `root` desde PHP.
- Endurezca el almacenamiento de contraseñas de usuarios.
- Configure HTTPS con certificados válidos.
- Mantenga Supabase fuera del alcance público y nunca exponga claves secretas.
- Proteja directorios de respaldos y facturas adjuntas.
- Restrinja el acceso a PHP, SQL y archivos de configuración.
- Configure copias externas de la base de datos y archivos.
- Habilite firewall y controles de acceso a la LAN.
- Revise usuarios, permisos y auditoría regularmente.
- Cambie el esquema de licencias si necesita políticas adicionales.
- Pruebe la restauración completa antes de depender de un respaldo.

Archivos relacionados:

- `conexion.php`.
- `.env.example` dentro de `supabase/`.
- `supabase/licensing.sql`.
- `supabase/license_contract.sql`.
- `supabase/customer_profile_rpc.sql`.
- `respaldo_db.php`.
- `respaldo_automatico_helper.php`.
- `limpiar_base_datos.sql`.

## Autor y licencia del repositorio

**Autor:** freedarwuin

- Repositorio: https://github.com/freedarwuin/POS-System-Pro
- Rama de esta guía: https://github.com/freedarwuin/POS-System-Pro/tree/feature/licencias-supabase
- Releases: https://github.com/freedarwuin/POS-System-Pro/releases

El repositorio no declara actualmente una licencia de software específica. Revise los términos antes de redistribuir, vender o modificar el proyecto para uso comercial.
