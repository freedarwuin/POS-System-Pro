# Respaldos automáticos al cerrar caja

Al cerrar correctamente un turno, POS System Pro genera automáticamente un respaldo SQL completo en el servidor. No inicia una descarga ni muestra mensajes al cajero. El respaldo se realiza una vez por cada turno que efectivamente pasa de `Abierta` a `Cerrada`; reenviar el formulario no crea una copia duplicada.

## Ubicación de los archivos

Por seguridad, los archivos deben almacenarse fuera del directorio público del servidor web. PHP usa la variable de entorno `POS_BACKUP_DIR` cuando está configurada. Si no está configurada, intenta usar `pos-system-pro-backups` dos niveles por encima de la carpeta de la aplicación.

Configure `POS_BACKUP_DIR` explícitamente para elegir un directorio persistente y escribible por el usuario que ejecuta Apache/PHP. Por ejemplo:

- Linux: `/var/backups/pos-system-pro`
- AppServ/Windows: `C:\POS-Backups\POS-System-Pro`

Asegúrese de que solo la cuenta del servicio y los administradores autorizados puedan leer la carpeta. Si el directorio no existe, PHP intentará crearlo con permisos restrictivos. Si no puede guardar el respaldo, el cierre de caja continuará normalmente y el error se escribirá en el registro de PHP/Apache; no se muestra al cajero.

Cada copia se guarda como `respaldo_pos_AAAA-MM-DD_HH-MM-SS_<identificador>.sql`. Primero se escribe un archivo temporal y solo se publica con el nombre final cuando la exportación termina correctamente. Los archivos temporales incompletos se eliminan ante errores.

## Prueba recomendada

1. Configure la carpeta `POS_BACKUP_DIR` y otorgue permisos de escritura al proceso PHP.
2. Cierre un turno de prueba.
3. Verifique que apareció un archivo `.sql` en la carpeta configurada y que su tamaño no es cero.
4. Pruebe periódicamente la restauración en una base de datos de prueba. Un respaldo que nunca se ha restaurado no está verificado.

La generación se ejecuta durante la solicitud de cierre; en bases de datos muy grandes, el cierre puede tardar más mientras termina la copia. Mantenga también un respaldo externo o fuera del mismo equipo para protegerse ante fallas del disco.
