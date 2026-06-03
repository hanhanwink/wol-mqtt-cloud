FROM library/php:8.3-cli-bullseye

# 切换到root用户，执行系统配置
USER root

# 修复apt缓存目录，更新包列表，安装系统依赖
RUN  apt-get update \
    && apt-get install -y vim supervisor libicu-dev libzip-dev zip unzip git curl sudo \
    && docker-php-ext-install pcntl sockets intl zip pdo_mysql opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=library/composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json /app/composer.json
COPY composer.lock /app/composer.lock
WORKDIR /app
RUN composer install --no-dev --no-scripts --no-interaction

USER root
# 暴露端口
EXPOSE 80

COPY build/supervisor.conf /etc/supervisor/conf.d/laravel.conf
COPY build/entrypoint.sh /entrypoint.sh
COPY . /app

RUN touch /app/database/database.sqlite \
&& cp .env.example /app/.env \
&& php artisan migrate --force \
&& php artisan make:filament-user --name=admin --email=admin@admin.com --password=adminadmin --panel=admin -n


ENTRYPOINT ["/entrypoint.sh"]
