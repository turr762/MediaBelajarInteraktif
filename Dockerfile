FROM php:8.3-apache

RUN a2enmod rewrite headers

COPY docker/apache-koderasa.conf /etc/apache2/conf-available/koderasa.conf
COPY docker/php-prod.ini /usr/local/etc/php/conf.d/koderasa.ini
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint.sh

RUN a2enconf koderasa && chmod +x /usr/local/bin/render-entrypoint.sh

WORKDIR /var/www/html
COPY . /var/www/html

RUN rm -rf /var/www/html/docker /var/www/html/tests /var/www/html/*.pdf /var/www/html/*.zip /var/www/html/skill.md 
    && chown -R www-data:www-data /var/www/html

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/render-entrypoint.sh"]
