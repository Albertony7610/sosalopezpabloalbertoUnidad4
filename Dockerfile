FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends $PHPIZE_DEPS && pecl install redis && docker-php-ext-enable redis && docker-php-ext-install pdo pdo_mysql && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
RUN printf 'session.save_handler=redis\nsession.save_path="tcp://redis:6379?database=0"\n' > /usr/local/etc/php/conf.d/redis-sessions.ini
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
