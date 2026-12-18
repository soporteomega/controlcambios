#!/bin/sh
# Prepara una base LOCAL. Uso: db/aplicar-local.sh [base]
# 1. Si la base no tiene tablas de la aplicacion, carga db/inicial.sql.
# 2. Aplica los cambios posteriores que falten en db/migraciones/ (si hay).
# Lleva su propia cuenta en la tabla migracion_local: no toca `migraciones`, que
# es del sistema de migraciones de Omega.
set -e
BASE=${1:-opain_control_de_cambios}
DIR=$(dirname "$0")
my() { mysql -h127.0.0.1 -uroot --default-character-set=utf8mb4 "$@"; }
my -e "CREATE DATABASE IF NOT EXISTS \`$BASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
if [ -z "$(my -N "$BASE" -e "SHOW TABLES LIKE 'user'")" ]; then
  my "$BASE" < "$DIR/inicial.sql"
  echo "cargada inicial.sql"
fi
my "$BASE" -e "CREATE TABLE IF NOT EXISTS migracion_local (archivo varchar(190) NOT NULL PRIMARY KEY, fecha datetime NOT NULL)"
for f in "$DIR"/migraciones/*.sql; do
  [ -e "$f" ] || continue
  n=$(basename "$f")
  if [ -z "$(my -N "$BASE" -e "SELECT 1 FROM migracion_local WHERE archivo='$n'")" ]; then
    my "$BASE" < "$f"
    my "$BASE" -e "INSERT INTO migracion_local VALUES ('$n', NOW())"
    echo "aplicada $n"
  fi
done
