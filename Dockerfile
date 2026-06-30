FROM php:8.1-fpm

# 安装 PHP 扩展所需的系统库
RUN apt-get update && apt-get install -y --no-install-recommends \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    libcurl4-openssl-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    && rm -rf /var/lib/apt/lists/*

# 配置 GD 扩展（验证码 captcha.php 需要 FreeType + JPEG + WebP）
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp

# 一次性编译安装所有 WordPress 需要的 PHP 扩展
RUN docker-php-ext-install -j$(nproc) \
    mysqli \
    gd \
    mbstring \
    xml \
    curl \
    zip \
    intl \
    opcache \
    exif

# 安装 WP-CLI（用于域名替换、数据库操作等部署任务）
RUN curl -sO https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
    && chmod +x wp-cli.phar \
    && mv wp-cli.phar /usr/local/bin/wp

# 设置时区
ENV TZ=Asia/Shanghai
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

EXPOSE 9000

CMD ["php-fpm"]
