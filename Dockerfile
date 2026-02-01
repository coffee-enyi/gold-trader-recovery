# FROM php:8.4-fpm

# # Install build dependencies
# RUN apt-get update && apt-get install -y \
#     git \
#     unzip \
#     gcc \
#     make \
#     re2c \
#     libpcre2-dev \
#     libtool \
#     automake \
#     autoconf \
#     pkg-config \
#     && rm -rf /var/lib/apt/lists/*

# # Clone Phalcon source
# RUN git clone --branch 5.0.x --depth=1 https://github.com/phalcon/cphalcon.git /usr/src/cphalcon

# WORKDIR /usr/src/cphalcon/build

# # Build & install
# RUN ./install

# # Enable extension
# RUN echo "extension=phalcon.so" > /usr/local/etc/php/conf.d/phalcon.ini

# WORKDIR /var/www

# CMD ["php-fpm"]

# FROM php:8.4-fpm

# # Install build dependencies
# RUN apt-get update && apt-get install -y \
#     git \
#     unzip \
#     gcc \
#     make \
#     re2c \
#     libpcre2-dev \
#     libtool \
#     automake \
#     autoconf \
#     pkg-config \
#     && rm -rf /var/lib/apt/lists/*

# # Clone Phalcon source
# # RUN git clone --branch 5.0.x --depth=1 https://github.com/phalcon/cphalcon.git /usr/src/cphalcon
# RUN git clone --branch 5.0.x https://github.com/phalcon/cphalcon.git \
#     && cd cphalcon/build && ./install \
#     && docker-php-ext-enable phalcon

# # Build & install Phalcon
# #WORKDIR /usr/src/cphalcon/build
# #RUN ./install

# # Enable extension
# # RUN echo "extension=phalcon.so" > /usr/local/etc/php/conf.d/phalcon.ini
# #COPY phalcon.so /usr/local/lib/php/extensions/no-debug-non-zts-20240924/

# #RUN echo "extension=phalcon.so" > /usr/local/etc/php/conf.d/phalcon.ini

# # Set working directory for your app
# WORKDIR /var/www

# # Default command
# CMD ["php-fpm"]


# Use PHP 8.4 FPM as base image
# Use PHP 8.4 FPM as base image
# Use PHP 8.4 FPM as base image
# FROM php:8.1-fpm

# # Set working directory
# WORKDIR /var/www/html

# # Install system dependencies
# RUN apt-get update && apt-get install -y \
#     git \
#     curl \
#     libpng-dev \
#     libonig-dev \
#     libxml2-dev \
#     libzip-dev \
#     libicu-dev \
#     zip \
#     unzip \
#     && rm -rf /var/lib/apt/lists/*

# # Install PHP extensions
# RUN docker-php-ext-install \
#     pdo_mysql \
#     mysqli \
#     mbstring \
#     exif \
#     pcntl \
#     bcmath \
#     gd \
#     zip \
#     intl

# # Install PSR extension (required by Phalcon)
# RUN pecl install psr \
#     && docker-php-ext-enable psr

# # Install Phalcon 5.0.x branch
# RUN cd /tmp && \
#     git clone --depth=1 -b 5.0.x https://github.com/phalcon/cphalcon.git && \
#     cd cphalcon/build && \
#     ./install && \
#     docker-php-ext-enable phalcon

# # Set user permissions
# RUN usermod -u 1000 www-data \
#     && groupmod -g 1000 www-data \
#     && chown -R www-data:www-data /var/www/html

# # Expose port 9000 for PHP-FPM
# EXPOSE 9000

# # Start PHP-FPM
# CMD ["php-fpm"]

FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

# Install build tools and libraries needed for PHP and extensions
RUN apt-get update && apt-get install -y \
    git \
    gcc \
    make \
    autoconf \
    automake \
    bison \
    re2c \
    pkg-config \
    libpcre3-dev \
    libz-dev \
    libssl-dev \
    libonig-dev \
    libjson-c-dev \
    libfreetype6-dev \
    libjpeg-dev \
    libpng-dev \
    libmagickwand-dev \
    libcurl4-openssl-dev \
    libmysqlclient-dev \
    libmemcached-dev \
    gettext \
    && rm -rf /var/lib/apt/lists/*

# Add PHP repository
RUN apt-get update && apt-get install -y software-properties-common \
    && add-apt-repository ppa:ondrej/php -y \
    && apt-get update

# Install PHP 8.1 and required extensions (MySQL client only, no server)
RUN apt-get install -y \
    php8.1-cli \
    php8.1-dev \
    php8.1-fpm \
    php8.1-pdo \
    php8.1-pdo-mysql \
    php8.1-mbstring \
    php8.1-curl \
    php8.1-gd \
    php8.1-fileinfo \
    php8.1-gettext 

# Set default PHP binary
RUN update-alternatives --set php /usr/bin/php8.1

# Build Phalcon 5
WORKDIR /tmp/phalcon

RUN git clone --depth=1 --branch=v5.9.2 https://github.com/phalcon/cphalcon.git . \
    && cd build && ./install

# Enable Phalcon extension
RUN echo "extension=phalcon.so" > /etc/php/8.1/mods-available/phalcon.ini

# Copy custom PHP settings for uploads
RUN echo "upload_max_filesize = 50M" > /etc/php/8.1/fpm/conf.d/uploads.ini \
    && echo "post_max_size = 50M" >> /etc/php/8.1/fpm/conf.d/uploads.ini \
    && echo "memory_limit = 256M" >> /etc/php/8.1/fpm/conf.d/uploads.ini

# Optional: also apply to CLI (useful for artisan/console scripts)
RUN cp /etc/php/8.1/fpm/conf.d/uploads.ini /etc/php/8.1/cli/conf.d/uploads.ini

# Link Phalcon to CLI and FPM
RUN ln -sf /etc/php/8.1/mods-available/phalcon.ini /etc/php/8.1/cli/conf.d/20-phalcon.ini \
    && ln -sf /etc/php/8.1/mods-available/phalcon.ini /etc/php/8.1/fpm/conf.d/20-phalcon.ini

# Configure PHP-FPM to listen on TCP (for Docker)
RUN sed -i 's|^\s*listen\s*=.*|listen = 0.0.0.0:9000|' /etc/php/8.1/fpm/pool.d/www.conf

# Set user/group (important for permissions)
RUN sed -i 's|^\s*;*\s*user\s*=.*|user = www-data|' /etc/php/8.1/fpm/pool.d/www.conf \
    && sed -i 's|^\s*;*\s*group\s*=.*|group = www-data|' /etc/php/8.1/fpm/pool.d/www.conf

# Expose port 9000
EXPOSE 9000

# Start PHP-FPM in foreground
CMD ["sh", "-c", "mkdir -p /run/php && exec php-fpm8.1 --nodaemonize"]

# # Enable Phalcon extension
# RUN echo "extension=phalcon.so" > /etc/php/8.1/mods-available/phalcon.ini

# RUN sed -i 's|listen = /run/php/php8.1-fpm.sock|listen = 0.0.0.0:9000|' /etc/php/8.1/fpm/pool.d/www.conf

# RUN ln -sf /etc/php/8.1/mods-available/phalcon.ini /etc/php/8.1/cli/conf.d/20-phalcon.ini

# CMD ["php-fpm8.1"]