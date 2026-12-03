#!/bin/sh

case "$1" in
    'test-sw')
        composer install
        exec ./vendor/bin/phpunit
        ;;
    'update-vendor')
        exec composer update --no-interaction --no-scripts --no-autoloader --prefer-dist
        ;;
    'php-cs-fixer')
        exec php vendor/bin/php-cs-fixer fix --allow-risky=yes --diff
        ;;
    'rector')
        exec php vendor/bin/rector process
        ;;
    'qa')
        composer install
        php vendor/bin/rector process --dry-run \
            && php vendor/bin/php-cs-fixer fix --dry-run --diff \
            && php vendor/bin/phpstan analyse -c phpstan.neon --no-progress
        exit $?
        ;;
    'phpstan')
        exec php vendor/bin/phpstan analyse -c phpstan.neon
        ;;
    'sh')
        exec sh
        ;;
    *)
        echo "commands allowed"
        echo " - test-sw"
        echo " - update-vendor"
        echo " - php-cs-fixer"
        echo " - qa"
        echo " - rector"
        echo " - phpstan"
        echo " - sh"
        exit 1
        ;;
esac


