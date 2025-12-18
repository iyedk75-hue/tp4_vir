#!/usr/bin/env bash
set -euo pipefail

port="${PORT:-80}"

# Render fournit $PORT pour les services Web. Apache ecoute sur 80 par defaut,
# donc on remplace la config pour supporter un port dynamique.
if [[ -f /etc/apache2/ports.conf ]]; then
  sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf || true
fi

if [[ -f /etc/apache2/sites-available/000-default.conf ]]; then
  sed -i "s/<VirtualHost \\*:80>/<VirtualHost \\*:${port}>/" /etc/apache2/sites-available/000-default.conf || true
fi

exec apache2-foreground
