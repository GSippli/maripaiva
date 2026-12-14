#!/bin/sh
# Início do serviço de DEMONSTRAÇÃO: recria o banco com dados fictícios e sobe o Apache.
set -e
cd /var/www/html

# Domínio do serviço (o Render informa em RENDER_EXTERNAL_HOSTNAME).
export IMPLANTACAO_DOMINIO="${IMPLANTACAO_DOMINIO:-$RENDER_EXTERNAL_HOSTNAME}"
export APP_URL="https://${IMPLANTACAO_DOMINIO}"

# O Render gera a chave em base64 puro; o Laravel espera o prefixo "base64:".
case "$APP_KEY" in
  base64:*) ;;
  "") export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" ;;
  *) export APP_KEY="base64:${APP_KEY}" ;;
esac

PORTA="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORTA}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORTA}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private
touch database/database.sqlite
chown -R www-data:www-data storage bootstrap/cache database

artisan() { runuser -u www-data -- php artisan "$@"; }

artisan package:discover --ansi
artisan migrate:fresh --seed --force
artisan config:cache
artisan route:cache
artisan view:cache

# Substitui o cron do cPanel: agendador a cada minuto (fila e lembretes simulados).
( while true; do artisan schedule:run >/dev/null 2>&1 || true; sleep 60; done ) &

exec apache2-foreground
