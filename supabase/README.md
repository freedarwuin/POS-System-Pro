# Licencias remotas con Supabase

Esta guía documenta la configuración desde cero del servicio remoto de licencias de POS System Pro. MySQL/MariaDB se conserva como base de datos operativa del POS; Supabase actúa como servicio remoto de validación y activación de licencias.

El sistema implementa una demo automática de 15 días y licencias anuales que se activan con una clave.

## Funcionamiento

- Cada instalación tiene un UUID persistente en `licencia.servidor_id` (MySQL) y `public.pos_installations.installation_id` (Supabase).
- La primera consulta remota de estado crea una demo de 15 días para ese UUID. La demo no se reinicia al vencer.
- Una licencia anual requiere una clave de activación que queda ligada al UUID de la instalación.
- Supabase almacena el hash SHA-256 de las claves; la clave original no se puede recuperar desde la base de datos.
- Una instalación compartida por varias computadoras que usa el mismo servidor y base de datos cuenta como una instalación.

## Cómo se activa la demo

La demo **no se activa ingresando una clave ni pulsando un botón**. Se crea automáticamente la primera vez que el POS consulta en Supabase el estado de una instalación mediante la función RPC `pos_license_status`.

1. Inicia el POS con la configuración de Supabase completa y la base de datos local disponible.
2. En la primera validación, el POS obtiene o genera el UUID persistente de la instalación y lo guarda en `licencia.servidor_id`.
3. El POS consulta `pos_license_status` con ese UUID.
4. Si Supabase todavía no tiene ese UUID, crea el registro como tipo `demo`, estado `active` y vencimiento de 15 días desde ese momento.
5. En las siguientes consultas se devuelve el estado del mismo registro. Volver a consultar no reinicia ni amplía la demo.

Si la instalación ya existe, Supabase conserva su tipo, estado y vencimiento; no crea una demo nueva. Al vencer, el estado devuelto pasa a `expired` y se debe activar una licencia anual para continuar.

## Cómo verificar la activación

### Verificar el UUID local

En la base de datos MySQL/MariaDB del POS, consulta el identificador de instalación:

```sql
SELECT id, servidor_id, estado, fecha_vencimiento, ultimo_uso
FROM licencia
ORDER BY id
LIMIT 1;
```

`servidor_id` debe contener un UUID. Si el registro aún no existe, el cliente de licencias lo crea durante la validación.

### Verificar el registro remoto en Supabase

En **Supabase → SQL Editor**, busca el UUID de la instalación. Sustituye el valor de ejemplo por el `servidor_id` obtenido arriba:

```sql
SELECT installation_id, license_type, status, started_at, expires_at, updated_at
FROM public.pos_installations
WHERE installation_id = '00000000-0000-4000-8000-000000000000';
```

Para una demo recién creada, `license_type` debe ser `demo`, `status` debe ser `active` y `expires_at` debe corresponder a 15 días después de su creación. Para una licencia anual, `license_type` debe ser `annual`.

### Consultar el estado efectivo

La RPC devuelve el estado y los días restantes. Ejecutarla también crea la demo si ese UUID aún no existe; úsala teniendo en cuenta ese efecto:

```sql
SELECT public.pos_license_status('00000000-0000-4000-8000-000000000000'::uuid);
```

La respuesta incluye `status` (`active`, `expired` o `suspended`), `license_type`, `expires_at` y `remaining_days`. Si el servicio está funcionando, el POS sincroniza el resultado en el registro local `licencia`: estado `Activo` cuando la respuesta es `active`, `Bloqueado` cuando está suspendida y `Expirado` cuando venció.

Si no aparece el registro remoto, revisa que el POS esté consultando el proyecto correcto, que `SUPABASE_URL` y `SUPABASE_PUBLISHABLE_KEY` estén configuradas en el entorno de PHP y que el servidor pueda conectarse por HTTPS a Supabase. No publiques claves secretas ni uses `service_role` en PHP.

## Configuración en Apache (AppServ)

En esta instalación, las variables de Supabase se agregan en el archivo `httpd.conf` de Apache mediante `SetEnv`. Abre el archivo de configuración activo de Apache, agrega estas líneas dentro de la configuración del servidor (fuera de cualquier bloque `<Directory>`):

```apache
SetEnv SUPABASE_URL "https://rjvlflraaslbgkggtyhn.supabase.co"
SetEnv SUPABASE_PUBLISHABLE_KEY "sb_publishable_SRBWUzww-2-jINLn5h6K4Q_TOaRaSfN"
```

Guarda el archivo y reinicia Apache para que los cambios surtan efecto. PHP lee estas variables con `getenv()`. La clave `publishable` puede usarse desde la aplicación; no reemplazarla por una clave `secret` ni `service_role`.

### Certificados HTTPS para cURL

Para que PHP/cURL valide el certificado TLS de Supabase, descarga un paquete actualizado de certificados raíz CA (por ejemplo, el bundle `cacert.pem` de cURL) y guárdalo en el servidor. En AppServ se puede utilizar esta ruta:

```text
C:\AppServ\Apache24\conf\cacert.pem
```

En el `php.ini` que utiliza Apache, configura la ruta absoluta al archivo (ajústala si lo guardaste en otra ubicación):

```ini
curl.cainfo = "C:\AppServ\Apache24\conf\cacert.pem"
openssl.cafile = "C:\AppServ\Apache24\conf\cacert.pem"
```

Guarda los cambios y reinicia Apache. Confirma que el archivo existe y que la cuenta que ejecuta Apache puede leerlo. No desactives la verificación TLS (`CURLOPT_SSL_VERIFYPEER`/`CURLOPT_SSL_VERIFYHOST`) para resolver errores de certificado.

## Flujo de activación de la licencia

```mermaid
flowchart TD
    A[Instalación del POS] --> B{¿Existe un servidor_id válido?}
    B -->|No| C[Generar UUID persistente]
    B -->|Sí| D[Usar UUID existente]
    C --> E[Guardar UUID en MySQL]
    D --> E
    E --> F[Llamar pos_license_status con el UUID]

    F --> G{¿Existe la instalación en Supabase?}
    G -->|No| H[Crear demo de 15 días]
    G -->|Sí| I[Consultar licencia existente]
    H --> J{¿Licencia activa y vigente?}
    I --> J
    J -->|Sí| K[POS habilitado]
    J -->|No| L[POS bloqueado o expirado]

    K --> M{¿Se activará una licencia anual?}
    L --> M
    M -->|No| N[Continuar con la demo o gestionar renovación]
    M -->|Sí| O[Administrador genera una clave aleatoria]
    O --> P[Guardar en Supabase solo el hash SHA-256]
    P --> Q[Entregar la clave original por canal privado]
    Q --> R[Ingresar la clave en el flujo de activación del POS]
    R --> S[Llamar pos_activate_annual_license con UUID y clave]
    S --> T{¿Clave válida y no usada en otra instalación?}
    T -->|No| U[Informar que la clave no es válida o ya fue usada]
    T -->|Sí| V[Activar licencia anual y vincular clave al UUID]
    V --> W[Devolver estado y vencimiento actualizados]
    W --> X[POS habilitado con licencia anual]
```

### Detalle de la activación anual

1. Un administrador genera una clave de activación y registra en `public.pos_license_keys` su hash SHA-256, no la clave original. El esquema y las funciones están en [`licensing.sql`](licensing.sql).
2. La clave original se entrega al cliente por un canal privado.
3. En la instalación correspondiente, se envían el UUID persistente y la clave a la RPC `pos_activate_annual_license`.
4. Supabase calcula el hash de la clave y verifica que exista y esté activa. Una clave ligada a otro UUID no puede reutilizarse en otra instalación.
5. Si la clave es válida, Supabase cambia el tipo a `annual`, activa la licencia y la vincula al UUID. La vigencia se extiende un año desde el vencimiento actual si todavía está vigente; si ya venció, comienza desde la fecha actual.
6. El POS vuelve a consultar o sincroniza el estado remoto y debe mostrar la licencia anual activa y su vencimiento.

## Requisitos

- Proyecto Supabase con acceso a **Project Settings → API** y **SQL Editor**.
- PHP 7.3+ con extensiones `mysqli` y `curl` activas.
- MySQL 5.7+ o MariaDB compatible y Apache.
- Conexión HTTPS saliente desde PHP hacia el proyecto Supabase.
- Bundle de certificados raíz CA configurado para cURL/OpenSSL.

## Instalación nueva completa

Realiza estos pasos para cada instalación desde cero. No reutilices una clave de activación entre instalaciones.

1. Crea el proyecto Supabase y ejecuta una sola vez el script [`licensing.sql`](licensing.sql) en **SQL Editor**.
2. Configura `SUPABASE_URL` y `SUPABASE_PUBLISHABLE_KEY` en `httpd.conf` usando la sección **Configuración en Apache (AppServ)**.
3. Descarga `cacert.pem`, configúralo en el `php.ini` cargado por Apache y reinicia el servicio, según la sección **Certificados HTTPS para cURL**.
4. Confirma que PHP tiene habilitados `mysqli` y `curl`, y que el servidor puede hacer solicitudes HTTPS al proyecto Supabase.
5. Instala o actualiza el POS con los archivos de integración de licencias y conserva la base de datos local existente.
6. Inicia el POS para que realice la primera consulta de estado. Esa consulta registra la demo automáticamente; verifica el resultado siguiendo la sección anterior.
7. Para pasar a anual, genera y registra una clave en Supabase, y actívala desde el flujo de activación del POS.

Como referencia, [` .env.example`](.env.example) muestra los nombres de las variables. En AppServ se utiliza `SetEnv` en `httpd.conf` como se indica arriba; no guardes valores sensibles en archivos públicos del repositorio.
