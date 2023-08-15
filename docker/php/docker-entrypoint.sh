#!/bin/sh
set -e

# first arg is `-f` or `--some-option`
if [ "${1#-}" != "$1" ]; then
	set -- php-fpm "$@"
fi

if [ "$1" = 'php-fpm' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then
	# Install the project the first time PHP is started
	# After the installation, the following block can be deleted
#	if [ ! -f composer.json ]; then
#		rm -Rf tmp/
#		composer create-project "symfony/skeleton $SYMFONY_VERSION" tmp --stability="$STABILITY" --prefer-dist --no-progress --no-interaction --no-install
#
#		cd tmp
#		composer require "php:>=$PHP_VERSION"
#		composer config --json extra.symfony.docker 'true'
#		cp -Rp . ..
#		cd -
#
#
#	fi
#	rm -Rf tmp/
	# check if we need to initialize project
	if grep -q 1 initialize.lock; then

		#composer require "php:>=$PHP_VERSION"
		composer config --json extra.symfony.docker 'true'
		touch initialize_themes.lock
		touch initialize_database.lock
		echo 0 > initialize.lock

		mkdir -p public/files public/theme public/thumbs var/cache var/log
		# setfacl does not work: gives error "... setfacl: /path/to/file: Operation not supported"
		#setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX config public/files public/theme public/thumbs var ; RETURN_CODE=_1$?
		#setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX config public/files public/theme public/thumbs var; RETURN_CODE_2=$?
		# But changing ownership seems to do the job
		chown -R 100999:100881 config public/files public/theme public/thumbs var
		# Manually it can be done using:
		# docker compose run --rm php chown -R $(id -u):www-data config public/files public/theme public/thumbs var

		echo "RETURN_CODE: $RETURN_CODE"
		echo "RETURN_CODE_2: $RETURN_CODE_2"

		if grep -q ^DATABASE_URL= .env; then
			echo "To finish the installation please press Ctrl+C to stop Docker Compose and run: docker compose up --build --wait"
			sleep infinity
		fi
	fi


	if [ "$APP_ENV" != 'prod' ]; then
		composer install --prefer-dist --no-progress --no-interaction
	fi

	if [ -f initialize_themes.lock  ] 2>&1; then
		bin/console doctrine:database:create --if-not-exists --no-interaction
		composer run post-create-project-cmd
		composer run post-install-cmd
		rm initialize_themes.lock
	fi

	if grep -q ^DATABASE_URL= .env; then
		echo "Waiting for db to be ready..."
		ATTEMPTS_LEFT_TO_REACH_DATABASE=100
		until [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ] || DATABASE_ERROR=$(bin/console dbal:run-sql "SELECT 1" 2>&1); do
			if [ $? -eq 255 ]; then
				# If the Doctrine command exits with 255, an unrecoverable error occurred
				ATTEMPTS_LEFT_TO_REACH_DATABASE=0
				break
			fi
			sleep 1
			ATTEMPTS_LEFT_TO_REACH_DATABASE=$((ATTEMPTS_LEFT_TO_REACH_DATABASE - 1))
			echo "Still waiting for db to be ready... Or maybe the db is not reachable. $ATTEMPTS_LEFT_TO_REACH_DATABASE attempts left"
		done

		if [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ]; then
			echo "The database is not up or not reachable:"
			echo "$DATABASE_ERROR"
			exit 1
		else
			echo "The db is now ready and reachable"
			if [ -f initialize_database.lock ]; then

				if [ "$APP_ENV" != 'prod' ]; then
					bin/console doctrine:schema:create --no-interaction
					bin/console doctrine:fixtures:load --no-interaction # Load fixtures in database (step not compulsory)
					bin/console bolt:add-user "antiftw" "localadmin" "admin@antiftw.nl" "AntiFTW" --admin --developer --no-interaction
				fi

				rm initialize_database.lock
			fi
			php bin/console bolt:info
		fi

		if [ "$( find ./migrations -iname '*.php' -print -quit )" ]; then
			bin/console doctrine:migrations:migrate --no-interaction
		fi
	fi

	setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX var
	setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX var
fi

exec docker-php-entrypoint "$@"
