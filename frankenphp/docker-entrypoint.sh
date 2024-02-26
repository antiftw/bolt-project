#!/bin/sh
set -e

if [ "$1" = 'frankenphp' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then

	if [ ! -d 'vendor/' ]; then
		composer config --json extra.symfony.docker 'true'
		composer install --prefer-dist --no-progress --no-interaction
	fi

	if ! ls public/theme/base-2021/index.twig > /dev/null 2>&1; then
		bin/console doctrine:database:create --if-not-exists --no-interaction
		composer run post-create-project-cmd
		composer run post-install-cmd
		bin/console lexik:jwt:generate-keypair  --no-interaction --overwrite
		touch initialize_database.lock
	fi

	if grep -q ^DATABASE_URL= .env; then
		echo "Waiting for database to be ready..."
		ATTEMPTS_LEFT_TO_REACH_DATABASE=60
		until [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ] || DATABASE_ERROR=$(php bin/console dbal:run-sql -q "SELECT 1" 2>&1); do
			if [ $? -eq 255 ]; then
				# If the Doctrine command exits with 255, an unrecoverable error occurred
				ATTEMPTS_LEFT_TO_REACH_DATABASE=0
				break
			fi
			sleep 1
			ATTEMPTS_LEFT_TO_REACH_DATABASE=$((ATTEMPTS_LEFT_TO_REACH_DATABASE - 1))
			echo "Still waiting for database to be ready... Or maybe the database is not reachable. $ATTEMPTS_LEFT_TO_REACH_DATABASE attempts left."
		done

		if [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ]; then
			echo "The database is not up or not reachable:"
			echo "$DATABASE_ERROR"
			exit 1
		else
			echo "The database is now ready and reachable"
				if [ -f initialize_database.lock ]; then

					if [ "$APP_ENV" != 'prod' ]; then
						bin/console doctrine:schema:update --no-interaction --force --complete
						bin/console doctrine:fixtures:load --no-interaction # Load fixtures in database (step not compulsory)
						bin/console bolt:add-user "antiftw" "localadmin" "admin@antiftw.nl" "AntiFTW" --admin --developer --no-interaction
					fi

					rm initialize_database.lock
				fi
		fi

		if [ "$( find ./migrations -iname '*.php' -print -quit )" ]; then
			php bin/console doctrine:migrations:migrate --no-interaction
		fi
	fi

	if [ "$APP_ENV" = 'prod' ]; then
		setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX config public/files public/theme public/thumbs var ;
		setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX config public/files public/theme public/thumbs var;
	else
		# setfacl does not work with bind mounts, so we need another way to allow writing
		# since its dev mode, chmod 777 is fine
		chmod -R 777 config public/files public/theme public/thumbs var

	fi
fi

exec docker-php-entrypoint "$@"
