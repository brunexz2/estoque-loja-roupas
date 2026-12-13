#!/bin/sh
set -e
php /var/www/html/bin/init-db.php
exec apache2-foreground
