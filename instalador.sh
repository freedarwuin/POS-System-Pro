#!/usr/bin/env bash
# Instalador para Raspberry Pi OS / Debian.
# Instala Apache, PHP y MariaDB, descarga el proyecto e importa su esquema inicial.
set -Eeuo pipefail

REPO="freedarwuin/POS-System-Pro"
BRANCH="feature/licencias-supabase"
WEB_ROOT="/var/www/html"
APP_DIR="${WEB_ROOT}/POS-System-Pro"
ZIP_FILE="/tmp/pos-system-pro.zip"
EXTRACT_DIR="/tmp/pos-system-pro-extract"
CURL_CONFIG="/tmp/pos-system-pro-curl.conf"
DB_NAME="puntodeventa"
DB_USER="pos_app"
DB_PASSWORD="p0o9i8u7"

cleanup() {
  rm -f "$ZIP_FILE" "$CURL_CONFIG"
  rm -rf "$EXTRACT_DIR"
}
trap cleanup EXIT

fail() { echo "Error: $*" >&2; exit 1; }

if [[ "${EUID}" -ne 0 ]]; then
  fail "Ejecuta este instalador como administrador: sudo bash instalador.sh"
fi
if ! command -v apt-get >/dev/null 2>&1; then
  fail "Este instalador requiere Raspberry Pi OS o Debian con apt-get."
fi
if [[ -e "$APP_DIR" ]]; then
  fail "Ya existe $APP_DIR. Haz una copia de seguridad y muévelo o elimínalo antes de continuar; no se sobrescribió nada."
fi

if ! command -v curl >/dev/null 2>&1; then
  apt-get update
  DEBIAN_FRONTEND=noninteractive apt-get install -y curl ca-certificates
fi

if [[ -z "${GH_TOKEN:-}" ]]; then
  echo "El repositorio es privado. Se requiere un token de GitHub con permiso de lectura (Contents: read)."
  read -r -s -p "Token de GitHub: " GH_TOKEN
  echo
fi
[[ -n "$GH_TOKEN" ]] || fail "No se proporcionó un token de GitHub."

# Evita poner el token en la URL o en los argumentos visibles de curl.
umask 077
printf 'header = "Authorization: Bearer %s"\n' "$GH_TOKEN" > "$CURL_CONFIG"
unset GH_TOKEN

export DEBIAN_FRONTEND=noninteractive
echo "[1/5] Instalando Apache, PHP y MariaDB..."
apt-get update
apt-get install -y \
  apache2 mariadb-server mariadb-client php libapache2-mod-php \
  php-mysql php-zip php-mbstring php-curl php-gd unzip ca-certificates curl

systemctl enable --now mariadb
systemctl enable --now apache2

SQL_CLIENT="$(command -v mariadb || command -v mysql || true)"
[[ -n "$SQL_CLIENT" ]] || fail "No se encontró el cliente de MariaDB/MySQL."

if "$SQL_CLIENT" --protocol=socket -uroot -Nse "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='${DB_NAME}'" | grep -Fxq "$DB_NAME"; then
  fail "La base de datos $DB_NAME ya existe. Haz un respaldo y elimínala manualmente antes de volver a instalar; no se sobrescribió nada."
fi

mkdir -p "$WEB_ROOT" "$EXTRACT_DIR"
echo "[2/5] Descargando el código del repositorio..."
curl --fail --silent --show-error --location --retry 3 \
  --config "$CURL_CONFIG" \
  --header 'Accept: application/vnd.github+json' \
  --header 'X-GitHub-Api-Version: 2022-11-28' \
  --user-agent 'POS-System-Pro-Raspberry-Pi-Installer' \
  "https://api.github.com/repos/${REPO}/zipball/${BRANCH}" \
  --output "$ZIP_FILE"

[[ -s "$ZIP_FILE" ]] || fail "La descarga del repositorio está vacía."
echo "[3/5] Extrayendo el proyecto en $APP_DIR..."
unzip -q "$ZIP_FILE" -d "$EXTRACT_DIR"
SOURCE_DIR="$(find "$EXTRACT_DIR" -mindepth 1 -maxdepth 1 -type d -print -quit)"
[[ -n "$SOURCE_DIR" && -d "$SOURCE_DIR" ]] || fail "No se encontró la carpeta del proyecto dentro del ZIP."
mkdir -p "$APP_DIR"
cp -a "$SOURCE_DIR"/. "$APP_DIR"/

SQL_FILE="$APP_DIR/puntodeventa_instalacion.sql"
[[ -s "$SQL_FILE" ]] || fail "No se encontró puntodeventa_instalacion.sql o el archivo está vacío."

# El instalador solo crea una base nueva; nunca elimina ni reemplaza una existente.
echo "[4/5] Creando usuario de base de datos e importando el esquema unificado..."
"$SQL_CLIENT" --protocol=socket -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
"$SQL_CLIENT" --protocol=socket -uroot --default-character-set=utf8mb4 < "$SQL_FILE"

cat > "$APP_DIR/conexion.php" <<'PHP'
<?php
$host = "localhost";
$user = "pos_app";
$pass = "p0o9i8u7";
$db   = "puntodeventa";

$conexion = mysqli_connect($host, $user, $pass, $db);
if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}
?>
PHP

echo "[5/5] Configurando permisos..."
chown -R www-data:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} +
find "$APP_DIR" -type f -exec chmod 644 {} +
chmod 755 "$APP_DIR/instalador.sh" 2>/dev/null || true

systemctl reload apache2
IP_LOCAL="$(hostname -I | awk '{print $1}')"
echo
echo "Instalación completada."
echo "Proyecto: $APP_DIR"
echo "Aplicación: http://${IP_LOCAL:-localhost}/POS-System-Pro/"
echo "Usuario temporal: admin"
echo "Contraseña temporal: Cambiar123!"
echo "Cambie inmediatamente el usuario y contraseña después del primer acceso."
echo "Configure SUPABASE_URL y SUPABASE_PUBLISHABLE_KEY antes de iniciar sesión."
