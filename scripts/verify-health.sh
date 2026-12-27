#!/bin/bash
cd /var/www/html
DOMAIN=https://team.bmsflow.org
U=office-bms
PHPV=8.4
as() { su -s /bin/bash $U -c "$*"; }
ok() { echo "[OK]   $*"; }
bad() { echo "[FAIL] $*"; }
chk() { if eval "$2" >/dev/null 2>&1; then ok "$1"; else bad "$1"; fi; }
RP=$(grep ^REDIS_PASSWORD .env | cut -d= -f2)
R() { redis-cli -a "$RP" "$@" 2>/dev/null; }

echo "== SERVICES =="
chk "apache running" "pgrep -x apache2"
chk "php-fpm running" "pgrep -f 'php-fpm: master'"
chk "redis running" "[ \"\$(R ping)\" = PONG ]"
chk "supervisord running" "pgrep -x supervisord"
chk "cron running" "pgrep -x cron"
chk "apache config valid" "apache2ctl configtest"
chk "php-fpm config valid" "php-fpm$PHPV -t"

echo "== APACHE (modules + cache conf) =="
apache2ctl -M 2>/dev/null | grep -iE 'deflate|headers|expires' | sed 's/^/module: /'
a2query -c perf 2>/dev/null; a2query -c servername 2>/dev/null

echo "== PHP-FPM / OPCACHE (effective config) =="
php-fpm$PHPV -tt 2>&1 | grep -E 'pm\.(max_children|start_servers|min_spare_servers|max_spare_servers|max_requests)|request_terminate_timeout' | sed 's/.*NOTICE: *//'
LOGF=$(ls /var/log/php$PHPV-fpm.log 2>/dev/null)
[ -n "$LOGF" ] && { c=$(grep -c 'reached pm.max_children setting' $LOGF); [ "$c" = 0 ] && ok "max_children never reached" || bad "max_children reached $c times: raise it or check slow requests"; }
php-fpm$PHPV -i 2>/dev/null | grep -E '^(opcache\.(enable|memory_consumption|validate_timestamps|max_accelerated_files|jit) |upload_max_filesize|post_max_size|max_file_uploads|memory_limit|max_execution_time)'

echo "== OPCACHE (live FPM memory usage — self-deleting probe, not the static config above) =="
cat > public/_opcache-probe.php << 'EOF'
<?php
header('Content-Type: application/json');
echo json_encode(opcache_get_status(false));
EOF
chown $U:$U public/_opcache-probe.php
curl -s $DOMAIN/_opcache-probe.php -o /tmp/ops.json
rm -f public/_opcache-probe.php
php -r '$s=json_decode(file_get_contents("/tmp/ops.json"),true); if($s) printf("used: %.1f MB / free: %.1f MB / wasted: %.1f MB (%.1f%% wasted) / cached scripts: %d / hit rate: %.2f%%\n", $s["memory_usage"]["used_memory"]/1048576, $s["memory_usage"]["free_memory"]/1048576, $s["memory_usage"]["wasted_memory"]/1048576, $s["memory_usage"]["current_wasted_percentage"], $s["opcache_statistics"]["num_cached_scripts"], $s["opcache_statistics"]["opcache_hit_rate"]); else print("probe failed — check DOMAIN is reachable\n");'
rm -f /tmp/ops.json

echo "== REDIS =="
R config get maxmemory | tail -1 | awk '{printf "maxmemory: %d MB\n", $1/1048576}'
echo "policy: $(R config get maxmemory-policy | tail -1)"
R info memory | grep -E '^used_memory_human'
echo "$(R info stats | grep -E '^evicted_keys')"
echo "queue length: $(R llen queues:default)"

echo "== WORKERS / SCHEDULER =="
supervisorctl status
echo "failed jobs: $(as 'php artisan queue:failed' | grep -cE '^\s*[0-9a-f-]{8,}')"
tail -n 5 storage/logs/worker.log
crontab -u $U -l 2>/dev/null | grep -q schedule:run && ok "scheduler cron present for $U" || bad "scheduler cron missing"
as 'php artisan schedule:list' | head -12

echo "== PERMISSIONS / UPLOADS =="
as 'touch storage/app/public/t storage/app/livewire-tmp/t storage/framework/cache/t bootstrap/cache/t && rm storage/app/public/t storage/app/livewire-tmp/t storage/framework/cache/t bootstrap/cache/t' && ok "office-bms can write storage, cache, Livewire uploads" || bad "write test failed: see paas-setup.md section 5"
as 'mkdir -p storage/app/mpdf-tmp && touch storage/app/mpdf-tmp/t && rm storage/app/mpdf-tmp/t' && ok "office-bms can write storage/app/mpdf-tmp (letter PDFs: web and queue workers)" || bad "storage/app/mpdf-tmp not writable: PDF letters will fail, see paas-setup.md section 5"
[ -f public/build/manifest.json ] && ok "vite manifest present" || bad "vite manifest missing: npm run build"
[ -d public/build/assets/fonts/vazirmatn ] && ok "letterhead fonts built (public/build/assets/fonts/vazirmatn)" || bad "letterhead fonts missing from the build: npm run build"
for f in public/js/prefs-manager.js public/js/mode-manager.js public/js/correspondence-link.js resources/assets/fonts/Yekan.ttf; do
  [ -f "$f" ] && ok "hand-placed file present: $f" || bad "hand-placed file MISSING: $f (upload it, see paas-setup.md section 5)"
done
find storage bootstrap/cache public/build ! -user $U 2>/dev/null | head -3 | sed 's/^/[WARN] not owned by office-bms: /'
grep -qF 'RewriteRule ^storage/dms/' public/.htaccess 2>/dev/null && ok "DMS guard rule present in public/.htaccess" || bad "DMS guard rule MISSING in public/.htaccess: direct /storage/dms/ links are open (run scripts/setup-container.sh, see paas-setup.md section 5)"
DMSF=$(ls public/storage/dms 2>/dev/null | head -1)
[ -n "$DMSF" ] && { c=$(curl -s -o /dev/null -w '%{http_code}' -H "Host: ${DOMAIN#https://}" "http://localhost/storage/dms/$DMSF"); [ "$c" = 302 ] && ok "direct /storage/dms/ URL is redirected (302)" || bad "direct /storage/dms/ URL returned $c (expect 302): the DMS guard is not working"; }
grep -qF 'RewriteRule ^storage/launchpad/' public/.htaccess 2>/dev/null && ok "Launchpad guard rule present in public/.htaccess" || bad "Launchpad guard rule MISSING in public/.htaccess: direct /storage/launchpad/ links are open (run scripts/setup-container.sh, see paas-setup.md section 5)"
LPF=$(ls public/storage/launchpad/files 2>/dev/null | head -1)
LPN=$(ls "public/storage/launchpad/files/$LPF" 2>/dev/null | head -1)
[ -n "$LPF" ] && [ -n "$LPN" ] && { c=$(curl -s -o /dev/null -w '%{http_code}' -H "Host: ${DOMAIN#https://}" "http://localhost/storage/launchpad/files/$LPF/$LPN"); [ "$c" = 302 ] && ok "direct /storage/launchpad/ URL is redirected (302)" || bad "direct /storage/launchpad/ URL returned $c (expect 302): the Launchpad guard is not working"; }

echo "== APP =="
echo "local HTTP: $(curl -s -o /dev/null -w '%{http_code}' http://localhost)  (expect 302 - / always redirects to dashboard)"
grep -E '^(APP_ENV|APP_DEBUG|LOG_LEVEL)=' .env | tr '\n' ' '; echo
echo "shell env APP_DEBUG: ${APP_DEBUG}  (must be blank or false)"
su -s /bin/bash office-bms -c 'php artisan about' | grep -i debug
CSS=$(ls public/build/assets/app-*.css 2>/dev/null | head -1 | xargs -r basename)
[ -n "$CSS" ] && curl -s -o /dev/null -D - -H 'Accept-Encoding: gzip' -w 'size: %{size_download}\n' "$DOMAIN/build/assets/$CSS" | grep -iE '^HTTP|content-encoding|cache-control|^size' | tr -d '\r'
echo "sw.js: $(curl -sI $DOMAIN/sw.js | grep -i cache-control | tr -d '\r')"
WEBP=$(find public/build/assets/img -name '*.webp' 2>/dev/null | head -1)
if [ -n "$WEBP" ]; then
  if curl -sI "$DOMAIN/${WEBP#public/}" | grep -qi '^cache-control'; then ok "webp images are cached"; else bad "webp has no cache header - add 'AddType image/webp .webp' to public/.htaccess"; fi
fi
echo "errors in laravel.log (last 200 lines): $(tail -n 200 storage/logs/laravel.log 2>/dev/null | grep -c '\.ERROR')"

echo "== RESOURCES =="
if MEM=$(cat /sys/fs/cgroup/memory.current 2>/dev/null) && [ -n "$MEM" ]; then
  echo "memory: $(( MEM / 1048576 )) MB of $(( $(cat /sys/fs/cgroup/memory.max 2>/dev/null || echo 0) / 1048576 )) MB"
else
  echo "memory: $(ps -eo rss= | awk '{s+=$1} END {print int(s/1024)}') MB used by all processes (container limit: see the PaaS dashboard)"
fi
df -h /var/www/html 2>/dev/null | tail -1 || echo "disk: df blocked in this container, skipped"
