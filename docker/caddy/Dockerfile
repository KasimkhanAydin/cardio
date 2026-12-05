# Веб-сервер с автоматическим HTTPS (Let's Encrypt). Статика сайта копируется в образ.
FROM caddy:2-alpine
COPY docker/caddy/Caddyfile /etc/caddy/Caddyfile
COPY public /var/www/html/public
