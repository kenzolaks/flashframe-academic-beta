#!/bin/sh
set -eu
case "${PORT:-10000}" in *[!0-9]*|'') exit 1;; esac
mkdir -p /tmp/flashframe-academic
chown www-data:www-data /tmp/flashframe-academic
chmod 700 /tmp/flashframe-academic
sed -i "s/Listen 80/Listen ${PORT:-10000}/" /etc/apache2/ports.conf
sed -i "s/\*:80/*:${PORT:-10000}/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
