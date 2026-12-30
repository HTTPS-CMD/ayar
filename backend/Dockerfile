# Laravel for the server in Iran. The PHP image already carries pgsql, redis, intl, pcntl, zip, bcmath and opcache,
# so nothing is compiled or downloaded here; vendor/ is installed before upload (deploy/deploy.sh).
FROM webdevops/php-nginx:8.4-alpine

ENV WEB_DOCUMENT_ROOT=/app/public \
    PHP_DATE_TIMEZONE=Asia/Tehran \
    PHP_MEMORY_LIMIT=256M \
    PHP_POST_MAX_SIZE=12M \
    PHP_UPLOAD_MAX_FILESIZE=10M \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 \
    PHP_OPCACHE_MEMORY_CONSUMPTION=96 \
    FPM_PM_MAX_CHILDREN=6 \
    FPM_PM_START_SERVERS=2 \
    FPM_PM_MIN_SPARE_SERVERS=1 \
    FPM_PM_MAX_SPARE_SERVERS=3

# pg_dump for db:backup, matching the postgres:16 server; dl-cdn is blocked from the server, so the Arvan mirror.
RUN printf 'https://mirror.arvancloud.ir/alpine/v3.24/main\nhttps://mirror.arvancloud.ir/alpine/v3.24/community\n' > /tmp/repos \
 && apk add --no-cache --repositories-file=/tmp/repos postgresql16-client \
 && rm /tmp/repos

WORKDIR /app
COPY --chown=application:application . /app
RUN ln -sfn /app/storage/app/public /app/public/storage \
 && cp deploy/laravel-cache.sh /opt/docker/provision/entrypoint.d/50-laravel.sh \
 && chmod +x /opt/docker/provision/entrypoint.d/50-laravel.sh deploy/run.sh

# The web role (default) is nginx + php-fpm under supervisord; the other roles run deploy/run.sh <artisan command>.
EXPOSE 80
