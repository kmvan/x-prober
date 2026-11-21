#!/bin/bash
set -e
vendor/bin/php-cs-fixer fix ./src --config=.php-cs-fixer.dist.php
php ./Make.php build
echo '\nPlease access via http://localhost:8001/prober.php'
PHP_CLI_SERVER_WORKERS=8  php -S localhost:8001 -t dist