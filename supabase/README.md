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

### Ver la demo generada en Supabase

1. Obtén el UUID local desde MySQL/MariaDB:

```sql
SELECT id, servidor_id, estado, fecha_vencimiento, ultimo_uso
FROM licencia
ORDER BY id
LIMIT 1;
```

2. Abre **Supabase → SQL Editor** y sustituye el UUID de ejemplo por `servidor_id`:

```sql
SELECT
    installation_id,
    license_type,
    status,
    started_at,
    expires_at,
    updated_at
FROM public.pos_installations
WHERE installation_id = '00000000-0000-4000-8000-000000000000';
```

Una demo recién creada debe mostrar:

- `license_type = demo`
- `status = active`
- `started_at` con la fecha y hora de la primera consulta
- `expires_at` aproximadamente 15 días después de `started_at`

Para consultar por todas las demos existentes:

```sql
SELECT
    installation_id,
    status,
    started_at,
    expires_at,
    updated_at
FROM public.pos_installations
WHERE license_type = 'demo'
ORDER BY started_at DESC;
```

Si una demo venció, `expires_at` será anterior a la fecha actual. El estado efectivo puede consultarse con:

```sql
SELECT public.pos_license_status(
    '00000000-0000-4000-8000-000000000000'::uuid
);
```

Esta consulta también crea la demo si el UUID todavía no existe. Una vez creado el registro, llamarla nuevamente no reinicia los 15 días.

## Verificar el UUID local

En la base de datos MySQL/MariaDB del POS:

```sql
SELECT id, servidor_id, estado, fecha_vencimiento, ultimo_uso
FROM licencia
ORDER BY id
LIMIT 1;
```

`servidor_id` debe contener un UUID válido. Si el registro aún no existe, el cliente de licencias lo crea durante la validación.

## Cómo generar una licencia anual de 1 año

La clave anual es una clave aleatoria de un solo uso. El proceso genera la clave original una sola vez y guarda únicamente su hash SHA-256 en Supabase. El cliente recibe la clave original por un canal privado y nunca la almacena como texto en `pos_license_keys`.

### 1. Obtener o confirmar el UUID del cliente

Solicita al cliente su UUID registrado en MySQL:

```sql
SELECT servidor_id
FROM licencia
ORDER BY id
LIMIT 1;
```

También puedes pedirle que la aplicación muestre el identificador remoto. No generes licencias usando el nombre de la computadora, el nombre de usuario o el dominio; usa el UUID persistente.

### 2. Generar una clave segura

Genera una clave aleatoria con al menos 32 caracteres y hasta 256 caracteres. Desde PowerShell:

```powershell
-join ((65..90) + (97..122) + (48..57) | Get-Random -Count 48 | ForEach-Object {[char]$_})
```

Esto genera una clave de 48 caracteres. También puedes usar un gestor de contraseñas o cualquier generador criptográficamente seguro. Guarda temporalmente la clave original para entregarla una sola vez al cliente.

### 3. Calcular el hash en Supabase

El esquema aplica las mismas reglas que `pos_activate_annual_license`: convierte la clave a mayúsculas y calcula SHA-256. Sustituye `CLAVE_GENERADA` por la clave original sin guardar el valor en comentarios, capturas o tablas adicionales:

```sql
SELECT encode(
    extensions.digest(
        upper(trim('CLAVE_GENERADA')),
        'sha256'
    ),
    'hex'
) AS key_hash;
```

Ejemplo conceptual: si el resultado es `9f86d081884c7d659a2feaa0c55ad015a3bf...`, registra ese hash.

### 4. Registrar la clave disponible

Inserta solamente el hash obtenido:

```sql
INSERT INTO public.pos_license_keys (
    key_hash,
    is_active
)
VALUES (
    'PEGAR_AQUI_EL_HASH_DE_64_CARACTERES_HEXADECIMALES',
    true
)
ON CONFLICT (key_hash) DO NOTHING;
```

Verifica que la clave quedó disponible:

```sql
SELECT
    key_hash,
    is_active,
    activated_by,
    activated_at,
    created_at
FROM public.pos_license_keys
ORDER BY created_at DESC;
```

Antes de activarla, una clave disponible debe mostrar:

- `is_active = true`
- `activated_by = NULL`
- `activated_at = NULL`

No selecciones ni exportes la clave original desde Supabase, porque no se almacena allí.

### 5. Entregar la clave al cliente

Entrega la clave original por un canal privado al administrador o usuario autorizado del POS. La clave debe ingresarse exactamente igual que fue generada. Aunque el sistema elimina espacios externos y la convierte internamente a mayúsculas para comparar el hash, no compartas ni publiques la clave.

### 6. Activar la licencia desde el POS

El cliente envía al POS:

- El UUID persistente de `licencia.servidor_id`.
- La clave anual entregada por el administrador.

El POS llama internamente a:

```sql
SELECT public.pos_activate_annual_license(
    '00000000-0000-4000-8000-000000000000'::uuid,
    'CLAVE_ANUAL_ENTREGADA'
);
```

En un uso real no ejecutes esta RPC desde SQL Editor si puedes hacerlo desde la pantalla de activación del POS, ya que debes usar la clave original exactamente una vez y mantenerla fuera de registros compartidos.

### 7. Verificar que la licencia quedó activa

Consulta el registro de la instalación:

```sql
SELECT
    installation_id,
    license_type,
    status,
    started_at,
    expires_at,
    updated_at
FROM public.pos_installations
WHERE installation_id = '00000000-0000-4000-8000-000000000000';
```

Una activación anual correcta debe mostrar:

- `license_type = annual`
- `status = active`
- `expires_at` alrededor de un año después de la activación o vencimiento anterior
- `updated_at` con la fecha de activación

Comprueba también qué clave fue consumida y a qué UUID quedó ligada:

```sql
SELECT
    key_hash,
    is_active,
    activated_by,
    activated_at,
    created_at
FROM public.pos_license_keys
WHERE activated_by = '00000000-0000-4000-8000-000000000000'
ORDER BY activated_at DESC;
```

Si `activated_by` es el UUID del cliente y `activated_at` tiene una fecha, la clave fue consumida correctamente.

### Reglas de vigencia anual

- Si la instalación tenía una demo vigente o una licencia anual vigente, Supabase suma un año desde el vencimiento existente.
- Si la licencia ya venció, Supabase comienza un año desde la fecha actual.
- Una clave usada por una instalación no puede activarse en otro UUID.
- La misma clave puede consultarse nuevamente por el UUID que la activó y seguirá devolviendo el estado activo mientras no haya vencido.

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

En el `php.ini` que utiliza Apache, configura la ruta absoluta al archivo:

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
    O --> P[Calcular hash SHA-256 de la clave]
    P --> Q[Guardar únicamente el hash en Supabase]
    Q --> R[Entregar la clave original por canal privado]
    R --> S[Ingresar la clave en el flujo de activación del POS]
    S --> T[Llamar pos_activate_annual_license con UUID y clave]
    T --> U{¿Clave válida y no usada en otra instalación?}
    U -->|No| V[Informar clave inválida o ya utilizada]
    U -->|Sí| W[Activar licencia anual y vincular clave al UUID]
    W --> X[Devolver estado y vencimiento actualizados]
    X --> Y[POS habilitado con licencia anual]
```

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
6. Inicia el POS para que realice la primera consulta de estado. Esa consulta registra la demo automáticamente; verifica el resultado siguiendo la sección **Ver la demo generada en Supabase**.
7. Para generar una licencia anual, sigue la sección **Cómo generar una licencia anual de 1 año** y entrega la clave original al cliente por un canal privado.

Como referencia, [`.env.example`](.env.example) muestra los nombres de las variables. En AppServ se utiliza `SetEnv` en `httpd.conf` como se indica arriba; no guardes valores sensibles en archivos públicos del repositorio.
