# Instalador web de POS System Pro

1. Copia el proyecto al servidor web y verifica que exista `puntodeventa_instalacion.sql` en la raíz.
2. Al abrir la página principal, si todavía no existe `conexion.php`, se redirige automáticamente a `/instal/`.
3. Completa la conexión MySQL/MariaDB y crea una contraseña de administrador de al menos 12 caracteres.
4. El usuario de MySQL necesita poder crear la base de datos, crear tablas e insertar datos.
5. Confirma la instalación únicamente si la base elegida es nueva o está vacía. El instalador se niega a operar si encuentra tablas existentes.
6. Al terminar, se intenta eliminar automáticamente la carpeta `instal/`. Si el servidor no permite borrarla, quítala manualmente. El archivo oculto `.pos-installed` también bloquea futuras ejecuciones.

El asistente utiliza `puntodeventa_instalacion.sql`, genera `conexion.php` en la raíz y crea la primera cuenta con `password_hash()`. No contiene credenciales predeterminadas. Si una importación falla después de comenzar, puede haber tablas parciales: revisa el mensaje/log y limpia solo la base nueva de esta instalación antes de volver a intentarlo; nunca borres una base que tenga datos reales.
