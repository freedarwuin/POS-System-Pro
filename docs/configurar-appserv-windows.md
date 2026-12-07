# Configuración automatizada de AppServ en Windows

Para facilitar la instalación en equipos Windows, el repositorio incluye `scripts/configurar_appserv_windows.ps1`. El script prepara el `php.ini` y el `httpd.conf` que utiliza AppServ, configura las extensiones PHP requeridas por el POS, instala el bundle de certificados CA de cURL y define las variables de Supabase para Apache.

## Requisitos

- AppServ instalado, con Apache y PHP.
- Ejecutar Windows PowerShell **como administrador**.
- Las DLL de `mysqli`, `curl`, `zip`, `mbstring` y `gd` disponibles en la carpeta `ext` de PHP.
- Una URL de proyecto Supabase y su clave **publicable/anon**. Nunca uses una clave `secret` o `service_role`.
- Conexión a Internet para descargar el bundle CA oficial desde `https://curl.se/ca/cacert.pem`.

## Ejecutar

Desde PowerShell, en la carpeta raíz del proyecto:

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\scripts\configurar_appserv_windows.ps1
```

El script busca `php.ini` y `httpd.conf` bajo `C:\AppServ` y `Program Files\AppServ`. Si encuentra varias copias, permite seleccionar el archivo activo. También admite rutas explícitas:

```powershell
.\scripts\configurar_appserv_windows.ps1 `
  -PhpIniPath 'C:\AppServ\php7\php.ini' `
  -ApacheConfPath 'C:\AppServ\Apache24\conf\httpd.conf' `
  -ApacheExePath 'C:\AppServ\Apache24\bin\httpd.exe'
```

Confirma las rutas contra la configuración activa de Apache/PHP cuando AppServ esté instalado en una ubicación distinta. El script pide la URL y la clave publicable de Supabase en la consola; no imprime la clave en pantalla.

## Qué modifica

- Habilita `mysqli`, `curl`, `zip`, `mbstring` y `gd` en el `php.ini` seleccionado. Antes comprueba que las DLL correspondientes estén presentes.
- Descarga `cacert.pem` en la carpeta `conf` del Apache seleccionado y configura `curl.cainfo` y `openssl.cafile` en PHP. La validación TLS permanece habilitada.
- Añade las directivas `SetEnv SUPABASE_URL` y `SetEnv SUPABASE_PUBLISHABLE_KEY` al final de `httpd.conf`, fuera de bloques `<Directory>`.
- Crea copias de seguridad con el sufijo `.pos-backup-AAAAmmdd-HHmmss` antes de cambiar los archivos.
- Ejecuta `httpd.exe -t` antes de reiniciar Apache. Si la validación o el reinicio falla, restaura los archivos respaldados.

La configuración es idempotente: volver a ejecutar el script actualiza las directivas administradas sin acumular copias duplicadas de `SetEnv`. Las copias de seguridad se conservan; elimínalas manualmente cuando hayas verificado que el POS funciona correctamente.

## Si el reinicio automático no se realiza

Algunas instalaciones de AppServ registran Apache con nombres de servicio distintos o no lo registran como servicio. En ese caso el script deja los cambios validados y muestra una indicación: reinicia Apache desde el panel de AppServ o desde **Servicios** de Windows.

Después del reinicio, comprueba que la página de login funcione y que la conexión a Supabase esté disponible. No publiques los valores de configuración ni compartas la clave publicable junto con credenciales de administración; la clave `publishable` no debe confundirse con las claves privadas `secret` o `service_role`.
