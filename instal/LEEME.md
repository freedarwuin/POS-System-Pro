# Instalador web de POS System Pro

1. Copia el proyecto al servidor y abre `http://tu-servidor/instal/`.
2. El instalador comprueba el archivo `.pos-installed`; cuando existe, muestra que el sistema ya está instalado y no permite repetir el proceso.
3. Configura la conexión MySQL/MariaDB y crea una contraseña de administrador de al menos 12 caracteres.
4. Utiliza una base nueva o vacía. El instalador se niega a importar el esquema si encuentra tablas, para no sobrescribir datos.
5. Al terminar, genera `conexion.php`, crea `.pos-installed` y trata de eliminar la carpeta `instal/`. Si no puede, elimínala manualmente.

El esquema usado es `puntodeventa_instalacion.sql`. La contraseña administrativa se guarda mediante `password_hash()`. Una importación SQL puede dejar tablas parciales si el servidor corta el proceso: en ese caso, revisa el error y limpia únicamente la base nueva de esta instalación antes de volver a intentarlo. Nunca ejecutes una limpieza sobre una base con datos reales.
