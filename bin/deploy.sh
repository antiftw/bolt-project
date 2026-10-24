#!/usr/bin/env bash
# Deploy a git tag to production.
#
#   bin/deploy.sh [tag]      (default: latest tag reachable from HEAD)
#
# Run from your own machine. On the server it backs up the database,
# checks out the tag, rebuilds the image (pulling the latest base image)
# and restarts the app, then prints the PHP version that is now running.
#
# Override the target with DEPLOY_HOST / DEPLOY_DIR.
set -euo pipefail

HOST=${DEPLOY_HOST:-pi5}
DIR=${DEPLOY_DIR:-repos/antiftw/project}
TAG=${1:-$(git describe --tags --abbrev=0)}

if ! git ls-remote --exit-code --tags origin "refs/tags/$TAG" >/dev/null; then
	echo "Tag '$TAG' does not exist on origin, push it first (git push origin $TAG)." >&2
	exit 1
fi

echo "Deploying $TAG to $HOST:$DIR"

ssh "$HOST" bash -s -- "$DIR" "$TAG" <<'REMOTE'
set -euo pipefail
cd "$1"
TAG=$2

# </dev/null: this script itself arrives on stdin, docker must not eat the rest of it
dc() { docker compose --env-file .env.docker.local -f docker-compose.yml -f docker-compose.prod.yml "$@" </dev/null 2> >(grep -v 'attribute `version` is obsolete' >&2); }

echo "==> Backing up database"
mkdir -p ~/backups
dump=~/backups/project-$(date +%Y%m%d-%H%M%S)-before-$TAG.sql.gz
dc exec -T database sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --routines "$MARIADB_DATABASE"' | gzip > "$dump"
if [ "$(gzip -dc "$dump" | head -c 1000 | wc -c)" -lt 1000 ]; then
	echo "Backup $dump looks empty, aborting." >&2
	exit 1
fi
echo "    $dump ($(du -h "$dump" | cut -f1))"

echo "==> Checking out $TAG (was $(git describe --tags --always))"
git fetch --tags --quiet origin
git checkout --quiet "$TAG"

echo "==> Building image"
dc build --pull php

echo "==> Starting app"
dc up -d --wait php

echo "==> Running:"
dc exec -T php php -v | head -1
dc ps php --format '    {{.Name}}: {{.Status}}'
REMOTE
