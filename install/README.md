# Instalador web de POS System Pro

Abre `http://tu-servidor/install/` para iniciar la instalación. Esta ruta es una entrada compatible al asistente existente en `instal/`; ambos utilizan el esquema limpio `puntodeventa_instalacion.sql`.

El asistente comprueba los requisitos de PHP y `mysqli`, solicita los datos de MySQL/MariaDB y la cuenta administradora, y solo importa el esquema si la base de datos elegida está vacía. Al finalizar guarda `conexion.php` y el marcador `.pos-installed`; este marcador bloquea nuevas instalaciones para proteger los datos.

Usa una base nueva o vacía. Si el instalador no puede eliminar la carpeta anterior `instal/`, elimínala manualmente después de completar la instalación. No elimines `.pos-installed` salvo que vayas a reinstalar deliberadamente y hayas respaldado los datos.

La integración de licencias requiere además configurar las variables de entorno de Supabase que se describen en `supabase/README.md`.
