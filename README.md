# POS System Pro

POS System Pro es una aplicación web de punto de venta desarrollada en PHP y MySQL. Permite administrar ventas, inventario, facturación, proveedores, créditos, caja, usuarios y reportes.

> Versión estable registrada: **1.1.7**  
> Licencias remotas: **Supabase**  
> Base operativa: **MySQL/MariaDB**

## Activación gratuita

El sistema ofrece una activación demo gratuita por 15 días para cada instalación. Esta prueba permite comprobar el funcionamiento del POS antes de adquirir una licencia anual.

- La primera consulta crea una licencia demo de 15 días.
- La demo vencida no se reinicia.
- Después de vencer, se necesita una licencia anual válida para continuar.
- La licencia anual se vincula al UUID persistente de la instalación y solo puede activarse una vez en esa instalación.

Para activar una licencia anual manualmente desde Supabase, consulta [`docs/activacion-manual-licencia.md`](docs/activacion-manual-licencia.md).

## Índice

- [Requisitos](#requisitos)
- [Instalación completa desde cero](#instalación-completa-desde-cero)
- [Instalación en Windows con AppServ](#instalación-en-windows-con-appserv)
- [Instalación en Raspberry Pi OS o Debian](#instalación-en-raspberry-pi-os-o-debian)
- [Configuración de licencias con Supabase](#configuración-de-licencias-con-supabase)
- [Crear licencias anuales](#crear-licencias-anuales)
- [Activar una licencia](#activar-una-licencia)
- [Comprobación de la instalación](#comprobación-de-la-instalación)
- [Comprobación de licencias](#comprobación-de-licencias)
- [Solución de problemas](#solución-de-problemas)
- [Seguridad y respaldos](#seguridad-y-respaldos)

## Requisitos

### Aplicación PHP

- PHP 7.3 o posterior
- Extensión `mysqli`
- Extensión `curl`
- Extensiones `zip`, `mbstring` y `gd`
- Apache 2 o servidor compatible
- Certificados CA válidos para conexiones HTTPS

### Base de datos

- MySQL 5.7+
- MariaDB compatible
- phpMyAdmin o cliente MySQL/MariaDB

### Licencias

- Proyecto Supabase
- Acceso al SQL Editor
- Acceso a Project Settings → API
- HTTPS saliente desde PHP hacia el proyecto Supabase
- No se debe usar `service_role` ni una clave secreta `sb_secret_*` dentro de PHP

## Instalación completa desde cero

### 1. Obtener el código

Para instalar la rama de licencias:

```bash
git clone https://github.com/freedarwuin/POS-System-Pro.git
cd POS-System-Pro
git fetch origin
git switch feature/licencias-supabase
```

La instalación debe conservar estos archivos:

```text
conexion.php
puntodeventa.sql
validar_licencia.php
licencia_bloqueada.php
supabase/licensing.sql
supabase/license_client.php
supabase/license_display.php
supabase/.env.example
supabase/README.md
```

Si no aparecen, no continúe: no use una copia incompleta del proyecto.

### 2. Crear la base de datos

Desde phpMyAdmin o MySQL:

```sql
CREATE DATABASE puntodeventa
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Importe `puntodeventa.sql`:

```bash
mysql -u root -p puntodeventa < puntodeventa.sql
```

Antes de ejecutar scripts de limpieza o restauración en una instalación existente, cree un respaldo completo.

### 3. Crear un usuario MySQL limitado

Ejecute desde una consola MySQL administrada:

```sql
CREATE USER 'pos_app'@'localhost'
IDENTIFIED BY 'CAMBIE_ESTA_CONTRASEÑA';

GRANT ALL PRIVILEGES ON puntodeventa.*
TO 'pos_app'@'localhost';

FLUSH PRIVILEGES;
```

No use la cuenta `root` desde la aplicación.

### 4. Configurar la conexión

Edite `conexion.php`:

```php
<?php
$host = "localhost";
$user = "pos_app";
$pass = "CAMBIE_ESTA_CONTRASEÑA";
$db   = "puntodeventa";

$conexion = mysqli_connect($host, $user, $pass, $db);

if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}
```

No confirme contraseñas reales en Git.

### 5. Configurar los archivos públicos del servidor

Coloque el proyecto dentro de un directorio servido por Apache:

- AppServ/XAMPP: `C:\AppServ\www\POS-System-Pro`
- Linux: `/var/www/html/POS-System-Pro`

La aplicación podrá abrirse mediante:

```text
http://localhost/POS-System-Pro/
```

### 6. Configurar Supabase

Consulte la guía detallada en [`supabase/README.md`](supabase/README.md). El proceso mínimo es:

1. Ejecutar `supabase/licensing.sql` en el SQL Editor.
2. Obtener la URL del proyecto y una clave publicable desde Supabase.
3. Definir ambas variables fuera del directorio público.
4. Reiniciar Apache.

## Instalación en Windows con AppServ

En AppServ, las extensiones PHP deben estar habilitadas en `C:\AppServ\php\php.ini`.

Confirme que existen estas líneas:

```ini
extension=mysqli
extension=curl
```

Descargue el [paquete actualizado de certificados CA `cacert.pem`](https://curl.se/ca/cacert.pem) y guárdelo en `C:\AppServ\Apache24\conf\cacert.pem`.

Configure PHP para utilizar ese archivo en `C:\AppServ\php\php.ini`:

```ini
curl.cainfo="C:/AppServ/Apache24/conf/cacert.pem"
openssl.cafile="C:/AppServ/Apache24/conf/cacert.pem"
```

Puede configurar las variables de licencias mediante el entorno de Windows o Apache. Ejemplo para `C:\AppServ\Apache24\bin\environment.bat`:

```bat
set SUPABASE_URL=https://TU-PROYECTO.supabase.co
set SUPABASE_PUBLISHABLE_KEY=TU_CLAVE_PUBLICABLE
```

Reinicie Apache:

```bat
C:\AppServ\Apache24\bin\httpd.exe -k restart
```

Verifique cURL y MySQL desde PHP:

```php
<?php
echo extension_loaded('mysqli') ? 'mysqli: OK' : 'mysqli: FALLA';
echo PHP_EOL;
echo extension_loaded('curl') ? 'curl: OK' : 'curl: FALLA';
echo PHP_EOL;
```

## Instalación en Raspberry Pi OS o Debian

Instale primero las dependencias:

```bash
sudo apt update
sudo apt install apache2 mariadb-server mariadb-client \
  php libapache2-mod-php php-mysql php-curl php-zip \
  php-mbstring php-gd unzip ca-certificates
```

Configure variables de entorno para Apache:

```apache
SetEnv SUPABASE_URL "https://TU-PROYECTO.supabase.co"
SetEnv SUPABASE_PUBLISHABLE_KEY "TU_CLAVE_PUBLICABLE"
```

Reinicie servicios:

```bash
sudo systemctl restart apache2
sudo systemctl restart mariadb
```

El archivo `instalador.sh` incluido descarga la rama `main`; no lo use si necesita instalar específicamente `feature/licencias-supabase` hasta modificar `BRANCH="main"` a `BRANCH="feature/licencias-supabase"`.

## Configuración de licencias con Supabase

Ejecute una sola vez `supabase/licensing.sql` en el SQL Editor de Supabase. Este script crea:

- `public.pos_installations`
- `public.pos_license_keys`
- `public.pos_license_status`
- `public.pos_activate_annual_license`

El sistema usa estas reglas:

- El UUID se guarda en `licencia.servidor_id` y en Supabase.
- La primera consulta crea una licencia demo de 15 días.
- Una demo vencida no se reinicia.
- Una clave anual solamente puede activarse una vez.
- Supabase almacena el hash SHA-256 de la clave.
- Varias computadoras usando el mismo servidor y base de datos cuentan como una instalación.

No configure la clave secreta de Supabase en `conexion.php`, JavaScript, HTML ni archivos dentro de la carpeta pública.

### Variables admitidas

Preferido:

```text
SUPABASE_URL
SUPABASE_PUBLISHABLE_KEY
```

Compatibilidad heredada:

```text
SUPABASE_ANON_KEY
```

No use:

```text
SUPABASE_SERVICE_ROLE_KEY
SUPABASE_SECRET_KEY
sb_secret_*
```

## Crear licencias anuales

Las claves deben generarse fuera del repositorio y enviarse al cliente por un canal privado.

Ejemplo seguro desde PHP:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Ejemplo seguro desde OpenSSL:

```bash
openssl rand -hex 32
```

Guarde en Supabase únicamente el hash SHA-256 de la clave:

```sql
INSERT INTO public.pos_license_keys (
    key_hash,
    is_active
)
VALUES (
    encode(
        extensions.digest(
            upper('REEMPLACE_CON_LA_CLAVE_ORIGINAL'),
            'sha256'
        ),
        'hex'
    ),
    true
);
```

Comprueba que quedó registrada:

```sql
SELECT key_hash, is_active, activated_by, activated_at
FROM public.pos_license_keys
ORDER BY created_at DESC;
```

No confirme las claves originales en Git ni las muestras en capturas o documentación.

## Activar una licencia

1. Abra `licencia_bloqueada.php` cuando el POS esté bloqueado.
2. Copie el UUID mostrado en la pantalla.
3. Entregue ese UUID al administrador si se requiere soporte.
4. Pegue la clave anual recibida.
5. Presione **Reactivar Sistema**.

La activación llama a `pos_activate_annual_license` y:

- vincula la clave al UUID;
- consume la clave;
- establece una licencia anual activa;
- suma un año desde hoy o extiende el vencimiento existente;
- sincroniza el resultado con MySQL.

La clave anual no puede reutilizarse en otra instalación.

## Comprobación de la instalación

### Comprobar PHP

```bash
php -m | grep -E 'mysqli|curl|mbstring|zip|gd'
```

También puede abrir un archivo temporal fuera del repositorio que imprima:

```php
<?php
phpinfo();
```

Elimine ese archivo inmediatamente después de la prueba.

### Comprobar Apache y MySQL

```text
http://localhost/POS-System-Pro/login.php
```

Compruebe MySQL:

```sql
SELECT id, servidor_id, codigo_licencia,
       fecha_vencimiento, estado, ultimo_uso
FROM puntodeventa.licencia;
```

La instalación funciona si:

- `login.php` carga;
- Apache conecta con MySQL;
- PHP tiene `mysqli` y `curl`;
- PHP puede alcanzar la URL HTTPS de Supabase;
- `servidor_id` contiene un UUID válido.

## Comprobación de licencias

### Comprobar la licencia demo

Después de abrir el POS por primera vez:

```sql
SELECT id, servidor_id, fecha_vencimiento, estado
FROM licencia;
```

Compruebe el mismo registro en Supabase:

```sql
SELECT
    installation_id,
    license_type,
    status,
    started_at,
    expires_at
FROM public.pos_installations
ORDER BY started_at DESC;
```

Resultados esperados:

- `license_type = demo`
- `status = active`
- `expires_at` aproximadamente 15 días después de `started_at`
- El UUID coincide con `licencia.servidor_id`

### Comprobar una licencia anual activada

```sql
SELECT
    installation_id,
    license_type,
    status,
    expires_at
FROM public.pos_installations;
```

Resultado esperado:

- `license_type = annual`
- `status = active`
- `expires_at` aproximadamente un año después de la activación o renovación

En MySQL:

```sql
SELECT estado, fecha_vencimiento, servidor_id
FROM licencia;
```

Resultado esperado:

- `estado = Activo`
- Fecha de vencimiento sincronizada
- El mismo UUID registrado en Supabase

Una clave activada debe mostrar `activated_by` y `activated_at`:

```sql
SELECT key_hash, is_active, activated_by, activated_at
FROM public.pos_license_keys;
```

## Solución de problemas

### UUID no disponible

Revise:

- que exista la tabla `licencia`;
- que `conexion.php` sea accesible;
- que el usuario MySQL tenga permiso de lectura y escritura;
- que PHP tenga `mysqli`.

### No fue posible contactar Supabase

Compruebe:

- `SUPABASE_URL` comienza por `https://`;
- no hay espacios ni barras extras;
- `SUPABASE_PUBLISHABLE_KEY` está configurada;
- cURL está habilitado;
- el servidor tiene salida HTTPS;
- el certificado CA está configurado;
- Apache fue reiniciado después de cambiar variables.

### Falta la clave publicable

PHP rechazará una configuración incompleta. Revise el entorno de Apache/PHP antes de ocultar el problema modificando el cliente.

### Se rechaza una clave secreta

El cliente de licencias rechaza `sb_secret_*`, `service_role` y claves secretas. Use únicamente una clave anon/publishable.

### La clave ya fue utilizada

Una clave de licencia queda vinculada a un UUID. No puede usarse desde otra instalación. Solicite una clave nueva al administrador.

### Licencia vencida

La aplicación sincroniza el vencimiento con MySQL y redirige a `licencia_bloqueada.php`. Active una clave anual disponible para renovar.

### Licencia suspendida

Comunique el UUID al administrador y revise el campo `status` en Supabase:

```sql
SELECT *
FROM public.pos_installations
WHERE installation_id = 'PEGUE_EL_UUID_AQUI';
```

## Seguridad y respaldos

Antes de producción:

- cambie todas las contraseñas predeterminadas;
- cree usuarios MySQL limitados;
- no use `root` desde PHP;
- cambie las credenciales de demostración;
- mantenga claves de Supabase fuera del repositorio;
- habilite HTTPS;
- limite permisos de archivos y directorios;
- haga respaldos antes de limpiar o restaurar;
- revise usuarios, auditoría y copias periódicamente;
- conserve `conexion.php` fuera del control de versiones cuando sea posible.

Scripts incluidos:

- `respaldo_db.php`
- `limpiar_sistema.php`
- `limpiar_base_datos.sql`
- `actualizar_plan_respaldos.sql`

## Uso principal

1. Inicie sesión con un usuario registrado.
2. Configure empresa, impuestos y tasa de cambio.
3. Cree productos, departamentos y proveedores.
4. Abra caja y opere el punto de venta.
5. Registre ventas, pagos, créditos y abonos.
6. Consulte facturas, inventario y movimientos.
7. Cierre caja y revise reportes.

## Licencia del repositorio

El repositorio no declara actualmente una licencia de software específica. Revise los términos antes de redistribuir o vender el proyecto.

## Autor

**freedarwuin**

- Repositorio: https://github.com/freedarwuin/POS-System-Pro
- Releases: https://github.com/freedarwuin/POS-System-Pro/releases
