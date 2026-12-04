#!/usr/bin/env bash
set -euo pipefail

secrets_dir="${HOME}/.config/koreisha-codespaces"
app_env="${secrets_dir}/app.env"
mysql_env="${secrets_dir}/mysql.env"

mkdir -p "${secrets_dir}"
chmod 700 "${secrets_dir}"

if [[ -f "${app_env}" && -f "${mysql_env}" ]]; then
    exit 0
fi

if [[ -e "${app_env}" || -e "${mysql_env}" ]]; then
    echo "Incomplete Codespaces environment files; remove both files and recreate the Codespace." >&2
    exit 1
fi

db_password="$(openssl rand -hex 32)"
mysql_root_password="$(openssl rand -hex 32)"
admin_bootstrap_password="$(openssl rand -hex 32)"
backup_key="$(openssl rand -hex 32)"

cat > "${mysql_env}" <<EOF
MYSQL_ROOT_PASSWORD=${mysql_root_password}
MYSQL_DATABASE=gestion_residencia
MYSQL_USER=koreisha_app
MYSQL_PASSWORD=${db_password}
EOF

cat > "${app_env}" <<EOF
KOREISHA_DB_HOST=db
KOREISHA_DB_NAME=gestion_residencia
KOREISHA_DB_USER=koreisha_app
KOREISHA_DB_PASSWORD=${db_password}
KOREISHA_ADMIN_USERNAME=admin_pruebas
KOREISHA_ADMIN_EMAIL=admin.pruebas@example.test
KOREISHA_ADMIN_PASSWORD=${admin_bootstrap_password}
KOREISHA_BACKUP_KEY=${backup_key}
KOREISHA_BACKUP_DIR=/tmp/koreisha-backups
EOF

chmod 600 "${app_env}" "${mysql_env}"
