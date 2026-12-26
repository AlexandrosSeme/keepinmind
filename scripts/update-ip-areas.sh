#!/bin/sh
# Install or refresh the DB-IP Lite files outside the public directory.
set -eu
cd "$(dirname "$0")/../api"
mkdir -p storage/app/private/geoip
cd storage/app/private/geoip
stage=$(mktemp -d ./update.XXXXXXXX)
archive=$(npm pack @ip-location-db/dbip-city-mmdb@latest --ignore-scripts --silent --pack-destination "$stage")
tar -xzf "$stage/$archive" -C "$stage" --strip-components 1 package/dbip-city-ipv4.mmdb package/dbip-city-ipv6.mmdb package/DBIP-LICENSE
for file in "$stage"/*.mmdb; do
    php -r 'require "../../../../vendor/autoload.php"; (new MaxMind\Db\Reader($argv[1]))->close();' "$file"
done
mv "$stage"/*.mmdb "$stage/DBIP-LICENSE" .
unlink "$stage/$archive"
rmdir "$stage"
