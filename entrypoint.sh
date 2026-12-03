#!/bin/sh
set -e

echo "[NeusiiReads] Preparant carpetes persistents i permisos..."
mkdir -p /var/www/html/data/uploads /var/www/html/data/backups
chown -R www-data:www-data /var/www/html/data

echo "[NeusiiReads] Executant migracions automàtiques i còpia diària de SQLite..."
su -m -s /bin/sh www-data -c "php /var/www/html/config/migrate.php"

# Reassegurem permisos per si la base de dades o les còpies s'acaben de crear
chown -R www-data:www-data /var/www/html/data

echo "[NeusiiReads] Arrencant servidor Apache..."
exec apache2-foreground
