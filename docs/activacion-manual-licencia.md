# Activar manualmente una licencia anual en Supabase

Esta guía permite activar una instalación específica desde el SQL Editor de Supabase. Se necesita una clave anual original que todavía no haya sido consumida por otra instalación. No publiques ni guardes la clave original en Git.

## 1. Confirmar el UUID de la instalación

Usa el UUID persistente que muestra el POS. Para esta instalación:

```text
d7a33459-e4d5-4da3-9a55-d441e150257f
```

El UUID debe coincidir exactamente con `licencia.servidor_id` en MySQL y con el que muestra el panel del POS.

## 2. Crear una clave segura

Genera una clave aleatoria de al menos 32 caracteres fuera del repositorio. Por ejemplo, con OpenSSL:

```bash
openssl rand -hex 32
```

Conserva temporalmente la clave original en un lugar seguro: se necesita en el paso de activación y no se puede recuperar de su hash.

## 3. Registrar el hash de la clave

En Supabase → SQL Editor, sustituye `REEMPLAZAR_CON_LA_CLAVE_ORIGINAL` por la clave generada y ejecuta:

```sql
INSERT INTO public.pos_license_keys (key_hash, is_active)
VALUES (
  encode(
    extensions.digest(
      upper(trim('REEMPLAZAR_CON_LA_CLAVE_ORIGINAL')),
      'sha256'
    ),
    'hex'
  ),
  true
)
ON CONFLICT (key_hash) DO NOTHING;
```

La clave debe tener entre 32 y 256 caracteres. El sistema calcula el hash SHA-256 de la clave en mayúsculas y sin espacios externos.

Comprueba que se registró y está disponible:

```sql
SELECT key_hash, is_active, activated_by, activated_at
FROM public.pos_license_keys
ORDER BY created_at DESC;
```

Antes de la activación, la fila de esa clave debe tener `is_active = true`, `activated_by = NULL` y `activated_at = NULL`. No borres ni restablezcas esos campos para reutilizar una clave ya consumida.

## 4. Activar el UUID

En el SQL Editor, sustituye el marcador por la misma clave original (no por el hash) y ejecuta:

```sql
SELECT public.pos_activate_annual_license(
  'd7a33459-e4d5-4da3-9a55-d441e150257f'::uuid,
  'REEMPLAZAR_CON_LA_CLAVE_ORIGINAL'
);
```

La respuesta esperada incluye `status = active`, `license_type = annual` y `expires_at`. La RPC vincula y consume la clave para ese UUID. Una clave ya usada por otra instalación no se puede reasignar.

## 5. Verificar la activación

```sql
SELECT installation_id, license_type, status, expires_at, updated_at
FROM public.pos_installations
WHERE installation_id = 'd7a33459-e4d5-4da3-9a55-d441e150257f';
```

Debe mostrar `license_type = annual`, `status = active` y un vencimiento anual. Comprueba también que la clave quedó vinculada al UUID:

```sql
SELECT key_hash, is_active, activated_by, activated_at
FROM public.pos_license_keys
WHERE activated_by = 'd7a33459-e4d5-4da3-9a55-d441e150257f'
ORDER BY activated_at DESC;
```

Después, vuelve a cargar el POS con conexión a Supabase. La validación sincroniza el estado remoto con MySQL; el panel debería mostrar la licencia anual activa.

## Si la clave no funciona

- Verifica que `supabase/licensing.sql` se ejecutó en el mismo proyecto Supabase que usa Apache.
- Si `key_hash` ya tiene `activated_by` asignado a otro UUID, genera una clave nueva.
- Comprueba que se usó la clave original idéntica, no el hash, en la llamada RPC.
- No compartas la clave original ni la incluyas en commits, capturas o mensajes.
- No actualices directamente `pos_installations` para forzar un estado: usa la RPC para que la instalación y el consumo de la clave queden consistentes.
