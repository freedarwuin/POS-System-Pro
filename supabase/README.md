# Licencias remotas con Supabase

Esta guía documenta la configuración desde cero del servicio remoto de licencias de POS System Pro, incluyendo una instalación local nueva en Windows con AppServ/Apache 2.4 y PHP. El POS conserva MySQL/MariaDB como base de datos operativa; Supabase se usa únicamente para consultar y administrar licencias.

El sistema implementa una demo automática de 15 días y licencias anuales de activación única.

## Funcionamiento

- Cada instalación tiene un UUID persistente en `licencia.servidor_id` (MySQL) y `public.pos_installations.installation_id` (Supabase).
- La primera consulta remota registra una demo de 15 días. La demo no se reinicia al vencer.
- Una licencia anual requiere una clave aleatoria de un solo uso, que queda ligada al UUID de la instalación.
- Supabase almacena el hash SHA-256 de las claves; la clave original no se puede recuperar desde la base de datos.
- Una instalación compartida por varias computadoras que usan el mismo servidor y base de datos cuenta como una instalación. Instalaciones independientes necesitan UUID y claves independientes.

## Requisitos

- Proyecto Supabase con acceso a **Project Settings → API** y **SQL Editor**.
- PHP 7.3+ con extensiones `mysqli` y `curl` activas.
- MySQL 5.7+ o MariaDB compatible y Apache.
- Conexión HTTPS saliente desde PHP hacia `https://TU-PROYECTO.supabase.co`.
- Certificados raíz CA configurados para cURL/OpenSSL. En AppServ, esta guía utiliza `C:\AppServ\Apache24\conf\cacert.pem`.

## Instalación nueva completa

Realiza estos pasos para cada instalación desde cero. No reutilices una clave de activación entre instalaciones.

### 1. Copiar el proyecto y preparar MySQL

1. Copia o descarga el proyecto en el directorio web, por ejemplo:

   ```text
   C:\AppServ\www\POS-System-Pro
   ```

2. Crea una base de datos MySQL para esta instalación, por ejemplo `puntodeventa`.
3. Importa el archivo `puntodeventa.sql` en esa base de datos desde phpMyAdmin o el cliente MySQL.
4. Edita `conexion.php` con el host, usuario, contraseña y nombre de base de datos locales. Para producción, usa un usuario MySQL dedicado con privilegios mínimos; no uses `root` ni publiques credenciales.
5. Confirma que la tabla local `licencia` incluya `id`, `servidor_id`, `codigo_licencia`, `fecha_vencimiento`, `estado` y `ultimo_uso`. El identificador inicial del SQL puede ser `localhost`; el cliente de licencias lo reemplazará por un UUID persistente.

> Antes de reinstalar sobre una base existente, realiza un respaldo. No borres `licencia.servidor_id` para intentar reiniciar una demo o trasladar una licencia: el UUID identifica la instalación y las claves quedan vinculadas a él.

### 2. Crear y preparar el proyecto Supabase

1. Crea un proyecto en Supabase (o selecciona el proyecto que corresponde a esta instalación).
2. En **SQL Editor**, copia y ejecuta completo [`licensing.sql`](licensing.sql).
3. Confirma que existan las tablas:
   - `public.pos_installations`
   - `public.pos_license_keys`
4. Confirma que se hayan creado las funciones:
   - `public.pos_license_status(uuid)`
   - `public.pos_activate_annual_license(uuid, text)`
5. Desde **Project Settings → API Keys**, copia la URL HTTPS del proyecto y la clave **Publishable** correspondiente a ese mismo proyecto.

No ejecutes las directivas Apache `SetEnv` en phpMyAdmin. No uses claves `service_role`, `sb_secret_*` ni claves privadas en la aplicación PHP.

### 3. Configurar Supabase en Apache/AppServ (Windows)

En AppServ se configuraron las variables en el archivo Apache:

```text
C:\AppServ\Apache24\conf\httpd.conf
```

Añade las directivas en el contexto global o dentro del `<VirtualHost>` correspondiente. No las pongas en SQL ni en `conexion.php`:

```apache
SetEnv SUPABASE_URL "https://TU-PROYECTO.supabase.co"
SetEnv SUPABASE_PUBLISHABLE_KEY "TU_CLAVE_PUBLISHABLE_REAL"
```

Reemplaza ambos valores por los del proyecto correcto. Guarda el archivo y reinicia el servicio Apache24 desde AppServ. En esta instalación, un archivo `.htaccess` en la carpeta del proyecto no hizo que PHP recibiera las variables; `httpd.conf` sí las proporcionó.

Para comprobar temporalmente que PHP ve las variables, crea `test_env.php` en la raíz del proyecto:

```php
<?php
echo 'URL: ' . (getenv('SUPABASE_URL') ? 'configurada' : 'NO configurada') . '<br>';
echo 'Clave: ' . (getenv('SUPABASE_PUBLISHABLE_KEY') ? 'configurada' : 'NO configurada');
```

Abre `http://localhost/POS-System-Pro/test_env.php`. Debe mostrar las dos como `configurada`. **Elimina `test_env.php` inmediatamente después**, porque no debe quedar un archivo de diagnóstico público. El resultado solo confirma que hay valores, no que la clave corresponda al proyecto.

### 4. Configurar certificados CA para PHP/cURL en AppServ

Si el log de Apache/PHP muestra un error similar a:

```text
SSL certificate problem: unable to get local issuer certificate
```

PHP no encuentra un certificado raíz CA confiable para verificar Supabase. No desactives la verificación SSL.

1. Descarga el paquete CA oficial desde [https://curl.se/ca/cacert.pem](https://curl.se/ca/cacert.pem).
2. Guárdalo en:

   ```text
   C:\AppServ\Apache24\conf\cacert.pem
   ```

3. Identifica el `php.ini` que usa Apache, no asumas que es el mismo que usa PHP desde la consola. Se puede consultar temporalmente con `phpinfo()` y el campo **Loaded Configuration File**. Elimina el archivo `phpinfo.php` después de la comprobación.
4. Edita ese `php.ini` y añade o actualiza:

   ```ini
   curl.cainfo = "C:/AppServ/Apache24/conf/cacert.pem"
   openssl.cafile = "C:/AppServ/Apache24/conf/cacert.pem"
   ```

   Usa barras `/` en la ruta y ajústala si guardaste `cacert.pem` en otra ubicación.

5. Guarda y reinicia Apache24. Comprueba en `phpinfo()` que cURL está habilitado y que la configuración CA apunta a la ruta correcta. Borra inmediatamente `phpinfo.php`.

El aviso de Apache `SSLSessionCache is not configured` no es el error de confianza del certificado que impide la conexión cURL a Supabase; la línea importante es `unable to get local issuer certificate`.

### 5. Primera verificación y creación de la demo

1. Abre el POS local, por ejemplo `http://localhost/POS-System-Pro/`, o solicita una página que incluya `validar_licencia.php`.
2. En la primera consulta, el cliente genera o conserva un UUID local en `licencia.servidor_id` y llama a `pos_license_status`.
3. Supabase crea una licencia demo de 15 días, si la instalación aún no existe.
4. Comprueba el UUID local en phpMyAdmin:

   ```sql
   SELECT servidor_id, estado, fecha_vencimiento
   FROM licencia
   LIMIT 1;
   ```

5. Comprueba que Supabase tenga ese mismo UUID:

   ```sql
   SELECT installation_id, license_type, status, started_at, expires_at, updated_at
   FROM public.pos_installations
   ORDER BY updated_at DESC;
   ```

La llamada `pos_license_status` debe crear la fila remota. Si no aparece, revisa los logs de Apache antes de generar más claves.

### 6. Generar y registrar una clave anual

Genera una clave segura en el equipo administrativo. En PowerShell de Windows:

```powershell
$bytes = New-Object byte[] 48
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes)
$clave = [Convert]::ToBase64String($bytes)
$clave
```

Guarda el texto original en un gestor de contraseñas y entrégalo por un canal privado. No publiques la clave en chats, issues, capturas, repositorios ni registros compartidos. Si se expone, desactiva el registro y genera otra.

En Supabase **SQL Editor**, registra solo el hash. Sustituye el marcador por la clave original completa, en una sola línea, sin saltos ni espacios añadidos:

```sql
INSERT INTO public.pos_license_keys (key_hash)
VALUES (
    encode(
        extensions.digest(
            upper(trim('PEGUE_AQUI_LA_CLAVE_ORIGINAL')),
            'sha256'
        ),
        'hex'
    )
);
```

La clave original contiene únicamente caracteres de Base64; no cambies mayúsculas/minúsculas ni elimines caracteres `+`, `/` o `=`. El SQL aplica `upper(trim(...))`, igual que la función de activación.

Comprueba que se creó una fila disponible:

```sql
SELECT is_active, activated_by, activated_at, created_at
FROM public.pos_license_keys
ORDER BY created_at DESC;
```

La nueva fila debe tener `is_active = true` y `activated_by = NULL`. No es posible recuperar la clave original a partir de `key_hash`.

### 7. Activar la licencia anual

1. En la pantalla de licencia del POS, introduce la clave original, no el hash.
2. La función `pos_activate_annual_license` valida el hash, consume la clave y la vincula al UUID local.
3. Comprueba el resultado en Supabase:

   ```sql
   SELECT installation_id, license_type, status, expires_at
   FROM public.pos_installations
   ORDER BY updated_at DESC;

   SELECT is_active, activated_by, activated_at
   FROM public.pos_license_keys
   ORDER BY created_at DESC;
   ```

La instalación debe figurar con `license_type = annual`, `status = active` y vigencia futura. `activated_by` debe ser el UUID de esa instalación. Una clave usada en otra instalación no se puede reutilizar.

La vigencia inicial se calcula como `greatest(vencimiento_actual, ahora) + 1 año`. Una clave nueva renueva una instalación anual que aún está vigente; si ya venció, comienza un año desde la activación.

## Reinstalaciones y nuevas instalaciones

- **Instalación realmente nueva:** usa una base local nueva/restaurada desde el SQL inicial y deja que el sistema genere su UUID; Supabase la tratará como una instalación nueva y creará otra demo. Para una licencia anual necesita una clave propia.
- **Reinstalar conservando la misma base y `servidor_id`:** se conserva la identidad remota y el estado/licencia existente. No se reinicia la demo.
- **Cambiar de computadora/servidor o base:** decide explícitamente si es una migración de la misma instalación (conservar el UUID y su autorización) o una instalación nueva (nuevo UUID y nueva clave). No copies ni modifiques UUIDs a mano para eludir límites de licencias.
- Cada instalación independiente requiere una clave anual diferente. Varias computadoras que usan un único servidor y una única base local cuentan como una sola instalación en el diseño actual.

## Consultas de administración

### Ver instalaciones

```sql
SELECT installation_id, license_type, status, started_at, expires_at, updated_at
FROM public.pos_installations
ORDER BY updated_at DESC;
```

Estados: `active` con `expires_at > now()` es vigente; una fecha vencida se reporta como `expired` al consultar la función; `suspended` está bloqueada.

### Ver claves registradas

```sql
SELECT key_hash, is_active, activated_by, activated_at, created_at
FROM public.pos_license_keys
ORDER BY created_at DESC;
```

- `activated_by IS NULL`: clave todavía disponible.
- `activated_by` con UUID: clave ya vinculada a esa instalación.
- `is_active = false`: clave revocada.

### Suspender una instalación

```sql
UPDATE public.pos_installations
SET status = 'suspended', updated_at = now()
WHERE installation_id = 'UUID-DE-LA-INSTALACION';
```

### Reactivar una instalación suspendida con licencia vigente

```sql
UPDATE public.pos_installations
SET status = 'active', updated_at = now()
WHERE installation_id = 'UUID-DE-LA-INSTALACION'
  AND expires_at > now();
```

Si venció, activa una clave anual nueva en vez de cambiar manualmente la fecha.

### Revocar una clave todavía no usada

```sql
UPDATE public.pos_license_keys
SET is_active = false
WHERE key_hash = encode(
    extensions.digest(upper(trim('CLAVE_ORIGINAL')), 'sha256'),
    'hex'
);
```

La revocación impide activaciones futuras; no desvincula automáticamente una instalación ya activada.

## Diagnóstico de conexión

Si el POS muestra `No se pudo verificar la licencia en línea` o `No se pudo conectar con el servicio de licencias`, consulta el log del servidor. En AppServ/Windows normalmente:

```text
C:\AppServ\Apache24\logs\error.log
```

Busca la entrada `[licencia]` que coincide con la hora del intento. Diagnósticos frecuentes:

- `SSL certificate problem: unable to get local issuer certificate`: configura `cacert.pem` y `curl.cainfo`/`openssl.cafile` como se describe arriba.
- Falta `SUPABASE_URL` o `SUPABASE_PUBLISHABLE_KEY`: revisa `httpd.conf`, reinicia Apache y valida temporalmente con `getenv()`.
- Error HTTP de Supabase: confirma que URL y clave pertenecen al mismo proyecto y que `licensing.sql` se ejecutó completo, incluidas las funciones y permisos RPC.
- No existe cURL: habilita la extensión `curl` en el `php.ini` usado por Apache y reinicia el servicio.
- Las tablas remotas no muestran filas: la RPC de estado no llegó a ejecutarse correctamente; usa el detalle del log, no registres más claves hasta solucionar la comunicación.

No compartas en reportes la clave Publishable, la clave de licencia original, contraseñas MySQL ni el contenido completo del entorno. El log debe compartirse saneado.

## Seguridad operativa

- Mantén `httpd.conf`, `php.ini`, `cacert.pem`, `conexion.php` y credenciales fuera del repositorio.
- No guardes la clave original en Supabase ni en archivos públicos; solo registra su hash.
- No uses `service_role`, `sb_secret_*` ni desactives la verificación TLS.
- Protege el acceso administrativo a Supabase y crea respaldos de las tablas de licencias.
- No borres o cambies manualmente UUIDs, vencimientos o asociaciones para reiniciar una demo.
- Elimina después de su uso los archivos temporales `test_env.php` y `phpinfo.php`.

## Alcance actual

El esquema soporta demo automática de 15 días y licencias anuales. No soporta licencias de una hora ni planes por cantidad de equipos conectados. Añadirlos requiere cambios coordinados al esquema, RPC y aplicación.
