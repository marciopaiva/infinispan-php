#!/usr/bin/env bash
# Starts the two servers the Install workflow's round trip uses, on the
# runner, for a PHP container on the host network:
#
#   127.0.0.1:11222  plain Hot Rod, user admin with the password password,
#                    the way the guide starts a server
#   127.0.0.1:11322  TLS, user testuser with the password testpass, with a
#                    certificate for localhost signed by generated/ca-cert.pem
#
# Both use the image and version documentation/index.adoc names.
#
# Usage:
#   ci/install/server.sh
#   php ci/install/round-trip.php   # with the extension loaded
#   docker rm -f infinispan infinispan-tls

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

attribute() {
  sed -n "s/^:$1: *//p" ../../documentation/index.adoc
}
IMAGE="$(attribute server_image):$(attribute server_version)"

mkdir -p generated
(
  cd generated
  openssl genrsa -out ca-key.pem 2048 2>/dev/null
  openssl req -x509 -new -nodes -key ca-key.pem -sha256 -days 30 \
    -out ca-cert.pem -subj "/CN=infinispan-php-ci"
  openssl genrsa -out server-key.pem 2048 2>/dev/null
  openssl req -new -key server-key.pem -out server.csr -subj "/CN=localhost"
  printf 'subjectAltName = DNS:localhost,IP:127.0.0.1\n' > server-ext.cnf
  openssl x509 -req -in server.csr -CA ca-cert.pem -CAkey ca-key.pem -CAcreateserial \
    -out server-cert.pem -days 30 -sha256 -extfile server-ext.cnf 2>/dev/null
  openssl pkcs12 -export -in server-cert.pem -inkey server-key.pem \
    -certfile ca-cert.pem -name server -out keystore.p12 -passout pass:secret123
  chmod 644 keystore.p12 ca-cert.pem
)

docker rm -f infinispan infinispan-tls >/dev/null 2>&1 || true
docker run -d --name infinispan -p 11222:11222 \
  -e USER="admin" -e PASS="password" \
  "$IMAGE" >/dev/null
docker run -d --name infinispan-tls -p 11322:11222 \
  -e USER=unused -e PASS=unused-but-required \
  -v "$PWD/infinispan-tls.xml:/opt/infinispan/server/conf/infinispan.xml:ro" \
  -v "$PWD/users.properties:/opt/infinispan/server/conf/users.properties:ro" \
  -v "$PWD/groups.properties:/opt/infinispan/server/conf/groups.properties:ro" \
  -v "$PWD/generated/keystore.p12:/opt/infinispan/server/conf/keystore.p12:ro" \
  "$IMAGE" >/dev/null

for name in infinispan infinispan-tls; do
  for attempt in $(seq 1 60); do
    if docker logs "$name" 2>&1 | grep -q ISPN080001; then
      break
    fi
    if [ "$attempt" = 60 ]; then
      echo "$name did not start:" >&2
      docker logs "$name" 2>&1 | tail -40 >&2
      exit 1
    fi
    sleep 2
  done
done
echo "Infinispan ($IMAGE) is up: plain on 11222, TLS on 11322"
