.PHONY: install phpcs phpstan phpcsfixer test qa

install:
	composer update

phpcs:
	vendor/bin/phpcs

phpstan:
	vendor/bin/phpstan analyse

phpcsfixer:
	vendor/bin/php-cs-fixer fix --dry-run --diff

test:
	vendor/bin/phpunit --testdox

qa: phpcs phpstan phpcsfixer test
