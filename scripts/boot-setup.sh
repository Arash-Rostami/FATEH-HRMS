#!/bin/bash
cd /var/www/html || exit 0
mkdir -p /run
exec 8>>/run/fateh-boot.lock
flock -n 8 || { echo "another boot-setup is running, skipping"; exit 0; }
date
M=public/build/manifest.json
H=storage/app/.build-src-hash
NOW=$(find resources public/js package.json package-lock.json vite.config.mjs -type f -printf '%p %s %T@\n' 2>/dev/null | sort | md5sum | cut -d' ' -f1)
if [ ! -f $M ] || [ "$NOW" != "$(cat $H 2>/dev/null)" ]; then
  if [ ! -d node_modules ] || [ package-lock.json -nt node_modules ]; then npm ci || npm ci --registry=https://registry.npmjs.org; fi
  npm run build
  chown -R office-bms:office-bms public/build
  [ -f $M ] && echo "$NOW" > $H
fi
[ -f public/build/manifest.json ] && [ -d vendor ] && bash scripts/setup-container.sh
