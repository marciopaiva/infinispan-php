#!/usr/bin/env bash
# Runs the user guide's examples (documentation/examples/) against the
# server the guide starts in "Starting a Server": the image and version
# index.adoc names, a user admin with the password password, and a
# cache named demo created through REST. The commands are those of the
# guide, with the container detached; keep the two in step.
#
# Needs PHP with the extension loaded, Composer, and Docker.
#
# Usage:
#   ci/run-examples.sh

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

attribute() {
  sed -n "s/^:$1: *//p" documentation/index.adoc
}
IMAGE="$(attribute server_image):$(attribute server_version)"

docker rm -f infinispan >/dev/null 2>&1 || true
docker run -d --name infinispan -p 11222:11222 \
  -e USER="admin" -e PASS="password" \
  "$IMAGE"
trap 'docker rm -f infinispan >/dev/null 2>&1 || true' EXIT

for _ in $(seq 1 60); do
  if curl --silent --fail --digest -u admin:password \
    http://127.0.0.1:11222/rest/v2/server >/dev/null; then
    break
  fi
  sleep 2
done

curl --fail --silent --show-error --digest -u admin:password -X POST \
  -H "Content-Type: application/json" \
  -d '{"distributed-cache":{"mode":"SYNC"}}' \
  http://127.0.0.1:11222/rest/v2/caches/demo

composer install --quiet --no-interaction --working-dir=documentation/examples
php ci/run-examples.php
