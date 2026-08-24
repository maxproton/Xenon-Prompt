FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libpng-dev \
    libonig-dev \
    default-mysql-client \
    cron \
    && docker-php-ext-install pdo pdo_mysql mysqli zip intl gd opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN sed -i 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

# Replace default vhost with one pointing at Symfony's public/ dir
COPY apache-config.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . /var/www/html
COPY crontab /etc/cron.d/prompt-william-cron
RUN chmod 0644 /etc/cron.d/prompt-william-cron \
    && mkdir -p /var/log/cron \
    && chown -R www-data:www-data /var/log/cron \
    && touch /var/log/cron/analyser.log /var/log/cron/collector.log \
    && chown www-data:www-data /var/log/cron/analyser.log /var/log/cron/collector.log

COPY cron-wrapper.sh /usr/local/bin/cron-wrapper.sh
RUN chmod +x /usr/local/bin/cron-wrapper.sh

COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
