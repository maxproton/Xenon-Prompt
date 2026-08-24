#!/bin/bash
# cron jobs run with a nearly empty environment -- they do NOT automatically
# see variables set via `docker run -e` or docker-compose's `environment:`
# block. entrypoint.sh dumps the container's actual environment to
# /etc/container_env.sh at startup; this wrapper sources it before running
# whatever command was passed in, so `php bin/console` sees DATABASE_URL,
# APP_ENV, etc. exactly as Apache does.

source /etc/container_env.sh
cd /var/www/html || exit 1
exec "$@"
