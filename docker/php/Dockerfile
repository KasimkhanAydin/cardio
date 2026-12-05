# PHP-FPM для КардиоКП: Laravel + PostgreSQL + Redis + чтение PDF (poppler) и распознавание сканов (tesseract).
FROM php:8.4-fpm-bookworm

# UID/GID пользователя WSL, чтобы файлы, созданные в контейнере
# (кэш, логи, vendor), принадлежали вам, а не root.
ARG UID=1000
ARG GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip curl ca-certificates \
        libpq-dev libicu-dev libzip-dev \
        poppler-utils tesseract-ocr tesseract-ocr-rus \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip pcntl bcmath opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-cardio.ini

RUN groupadd -o -g "${GID}" app \
    && useradd -o -u "${UID}" -g app -m -s /bin/bash app

WORKDIR /var/www/html
USER app

EXPOSE 9000
CMD ["php-fpm"]
