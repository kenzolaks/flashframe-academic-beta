FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev libzip-dev ffmpeg \
 && docker-php-ext-install pdo_sqlite zip \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers \
 && sed -i 's#/var/www/html#/var/www/html/public#g' /etc/apache2/sites-available/000-default.conf \
 && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY app ./app
COPY public ./public
COPY docker/academic.ini /usr/local/etc/php/conf.d/academic.ini
COPY docker/start.sh /usr/local/bin/academic-start
RUN tr -d '\r' < /usr/local/bin/academic-start > /usr/local/bin/academic-start-clean && chmod 755 /usr/local/bin/academic-start-clean \
 && printf 'StartServers 1\nMinSpareServers 1\nMaxSpareServers 2\nServerLimit 2\nMaxRequestWorkers 2\nMaxConnectionsPerChild 80\n' > /etc/apache2/mods-available/mpm_prefork.conf \
 && printf 'KeepAlive Off\nTimeout 45\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/academic.conf
ENV PORT=10000
EXPOSE 10000
HEALTHCHECK --interval=30s --timeout=5s CMD php -r "exit(@file_get_contents('http://127.0.0.1:'.getenv('PORT').'/healthz')===false?1:0);"
CMD ["/usr/local/bin/academic-start-clean"]
