FROM php:8.4-cli-bookworm

# 切换到root用户，执行系统配置
USER root

# 修复apt缓存目录，更新包列表，安装系统依赖
RUN mkdir -p /var/lib/apt/lists/partial \
    && chmod 755 /var/lib/apt/lists/ \
    && chmod 755 /var/lib/apt/lists/partial/ \
    && apt-get update \
    && apt-get install -y supervisor libicu-dev libzip-dev zip unzip git curl sudo \
    # 安装PHP扩展
    && docker-php-ext-install pcntl sockets intl zip pdo_mysql opcache \
    # 清理apt缓存，减小镜像体积
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY ../composer.json /app/composer.json
COPY ../composer.lock /app/composer.lock
WORKDIR /app
RUN composer install --no-dev --no-scripts --no-interaction

USER root
# 暴露端口
EXPOSE 80

COPY ./supervisor.conf /etc/supervisor/conf.d/laravel.conf
COPY ./entrypoint.sh /entrypoint.sh
COPY . /app

ENTRYPOINT ["/entrypoint.sh"]
