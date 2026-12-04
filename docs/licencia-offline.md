# Caché offline de licencias

La validación sigue usando Supabase como fuente normal de verdad.

## Política

- Demo: permitida offline hasta `expires_at`.
- Annual: permitida offline hasta `expires_at`.
- VIP sin fecha de vencimiento: permitida offline durante el periodo configurado, 7 días por defecto.
- VIP con fecha de vencimiento: permitida offline hasta esa fecha.
- Suspended o expired: nunca se guarda una caché offline; la caché existente se elimina.
- Sin caché previa o caché vencida: el POS queda bloqueado sin Internet.

Cuando se recupera Internet, cada petición vuelve a consultar Supabase y reemplaza la caché con la respuesta remota.

## Integridad

La caché se guarda en las tablas MySQL `licencia_offline_secret` y `licencia_offline_cache`. PHP verifica la firma HMAC-SHA256 antes de aceptarla.

Por defecto, el secreto HMAC se crea aleatoriamente dentro de MySQL. Para centralizar y rotar secretos se puede configurar:

```text
POS_LICENSE_OFFLINE_SECRET=una-cadena-aleatoria-de-al-menos-32-caracteres
POS_LICENSE_OFFLINE_VIP_GRACE_DAYS=7
```

- El secreto debe configurarse en Apache/PHP, no en archivos públicos.
- Un usuario normal del POS no debe tener acceso al phpMyAdmin ni a la base de datos.
- La firma detecta modificaciones manuales de tipo, estado, fechas o UUID en la caché.
- El administrador del servidor siempre conserva control sobre el servidor y el reloj; esto no reemplaza controles físicos y de sistema operativo.

## Revalidación

Cada carga importante del POS intenta consultar Supabase. Esto permite aplicar suspensiones, vencimientos y renovaciones tan pronto como vuelva el servicio.
