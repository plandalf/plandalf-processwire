#!/bin/sh
set -eu
cd "$(dirname "$0")/.sandbox"
docker start pd-cms-processwire >/dev/null
until docker exec pd-cms-processwire healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; do sleep 1; done
exec php -S 127.0.0.1:8371 router.php
