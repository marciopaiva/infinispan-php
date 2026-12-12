#!/bin/sh
# Builds the user guide in documentation/ into dist/docs/index.html,
# with the stylesheet and script of the table of contents next to it,
# as the Infinispan Go and .NET clients do. Any Asciidoctor warning,
# such as a broken include or reference, fails the build.
#
# With --zip, it also packages the guide as dist/docs.zip, which each
# release attaches.
#
# Usage: ci/build-docs.sh [--zip]
set -eu

root="$(cd "$(dirname "$0")/.." && pwd)"
out="$root/dist/docs"

rm -rf "$out"
mkdir -p "$out"
asciidoctor --failure-level WARN -o "$out/index.html" "$root/documentation/index.adoc"
cp -r "$root/documentation/css" "$root/documentation/js" "$out/"

if [ "${1:-}" = "--zip" ]; then
    rm -f "$root/dist/docs.zip"
    (cd "$out" && zip -qr "$root/dist/docs.zip" .)
    echo "Documentation packaged in $root/dist/docs.zip"
else
    echo "Documentation built in $out"
fi
