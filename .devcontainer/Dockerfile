FROM debian:bookworm-slim

ARG DEBIAN_FRONTEND=noninteractive

# ── System packages & deb.sury.org PHP 7.4 ─────────────────────────────────────
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    lsb-release \
    && curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb \
    && dpkg -i /tmp/debsuryorg-archive-keyring.deb \
    && rm -f /tmp/debsuryorg-archive-keyring.deb \
    && printf "Types: deb\nURIs: https://packages.sury.org/php/\nSuites: bookworm\nComponents: main\nSigned-By: /usr/share/keyrings/debsuryorg-archive-keyring.gpg\n" > /etc/apt/sources.list.d/php.sources \
    && apt-get update && apt-get install -y --no-install-recommends \
    apache2 \
    default-mysql-client \
    git \
    jq \
    libapache2-mod-php7.4 \
    php7.4-cli \
    php7.4-common \
    php7.4-curl \
    php7.4-intl \
    php7.4-json \
    php7.4-mbstring \
    php7.4-mysql \
    php7.4-opcache \
    php7.4-pcov \
    php7.4-readline \
    php7.4-xml \
    php7.4-zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# ── php.ini tweaks & Dev Environment Bootstrap ─────────────────────────────────
RUN echo "<?php \$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; unset(\$_SERVER['HTTP_CLIENT_IP'], \$_SERVER['HTTP_X_FORWARDED_FOR']);" > /etc/php-dev-bootstrap.php
RUN { \
    echo 'memory_limit = -1'; \
    echo 'mbstring.internal_encoding = UTF-8'; \
    echo 'display_errors = On'; \
    echo 'error_reporting = E_ALL'; \
    echo 'date.timezone = UTC'; \
    echo 'opcache.enable = 1'; \
    echo 'pcov.enabled = 0'; \
    echo 'pcov.directory = /var/www/html/nrdb/src'; \
    echo 'auto_prepend_file = /etc/php-dev-bootstrap.php'; \
} > /etc/php/7.4/mods-available/nrdb.ini \
    && ln -sf /etc/php/7.4/mods-available/nrdb.ini /etc/php/7.4/apache2/conf.d/99-nrdb.ini \
    && ln -sf /etc/php/7.4/mods-available/nrdb.ini /etc/php/7.4/cli/conf.d/99-nrdb.ini

# ── Apache config ──────────────────────────────────────────────────────────────
# Switch to port 8080 (matches docker/docker-compose.yml) and enable mod_rewrite
RUN sed -i "s/Listen 80/Listen 8080/" /etc/apache2/ports.conf \
    && a2enmod rewrite \
    && ln -sf /dev/stdout /var/log/apache2/access.log \
    && ln -sf /dev/stderr /var/log/apache2/error.log \
    && ln -sf /dev/stdout /var/log/apache2/other_vhosts_access.log \
    && printf '#!/bin/sh\nset -e\nrm -f /var/run/apache2/apache2.pid\nexec apache2ctl -D FOREGROUND "$@"\n' > /usr/local/bin/apache2-foreground \
    && chmod +x /usr/local/bin/apache2-foreground

# Copy the virtual-host config for devcontainer (routes to app_dev.php)
COPY .devcontainer/000-default.conf /etc/apache2/sites-available/000-default.conf

# ── Composer 2.2 (LTS – supports PHP 7.x) ─────────────────────────────────────
RUN curl -sS https://getcomposer.org/installer \
    | php -- --install-dir=/usr/local/bin --filename=composer --version=2.2.23

# ── Permissions ────────────────────────────────────────────────────────────────
RUN chown -R www-data:www-data /var/www

WORKDIR /var/www/html/nrdb

EXPOSE 8080

CMD ["apache2-foreground"]
