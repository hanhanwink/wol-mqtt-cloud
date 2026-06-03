FROM mcr.microsoft.com/devcontainers/php:8.3

# 切换到root用户，执行系统配置
USER root

# 修复apt缓存目录，更新包列表，安装系统依赖
RUN mkdir -p /var/lib/apt/lists/partial \
    && chmod 755 /var/lib/apt/lists/ \
    && chmod 755 /var/lib/apt/lists/partial/ \
    && apt-get update \
    && apt-get install -y libicu-dev libzip-dev zip unzip git curl sudo \
    # 安装PHP扩展
    && docker-php-ext-install pcntl sockets intl zip pdo_mysql opcache \
    # 清理apt缓存，减小镜像体积
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# 配置vscode用户的sudo权限，避免后续权限问题
RUN echo "vscode ALL=(ALL) NOPASSWD:ALL" >> /etc/sudoers

# 修复项目目录权限
RUN mkdir -p /var/www/html \
    && chown -R vscode:vscode /var/www

# 切换回vscode用户，安全运行
USER vscode

# 暴露端口
EXPOSE 8000
