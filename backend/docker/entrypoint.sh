#!/bin/sh
set -eu

# Cria as tabelas caso ainda não existam (idempotente).
php /var/www/html/bin/init-db.php

exec docker-php-entrypoint apache2-foreground
