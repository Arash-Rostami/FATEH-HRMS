#!/bin/bash
APP=/var/www/html
U=office-bms
PHPV=8.4
cd $APP
[ -f .env ] || { echo "FATAL: .env missing in $APP - create it first"; exit 1; }
sed -i 's/\r$//' .env
[ -n "$(tail -c1 .env)" ] && echo >> .env
as() { su -s /bin/bash $U -c "$*"; }
setkv() { grep -qE "^#? ?$2 " "$1" && sed -i -E "s|^#? ?$2 .*|$2 $3|" "$1" || echo "$2 $3" >> "$1"; }

for p in redis-server supervisor cron; do dpkg -s $p >/dev/null 2>&1 || { apt-get update -qq; apt-get install -y -qq $p; }; done

if [ -n "$REDIS_PASSWORD" ]; then
  sed -i '/^REDIS_PASSWORD=/d' .env
  echo "REDIS_PASSWORD=$REDIS_PASSWORD" >> .env
  echo "REDIS_PASSWORD found in the container environment: .env now follows it"
fi
RP=$(grep -E '^REDIS_PASSWORD=' .env | head -1 | cut -d= -f2- | tr -d '"')
if [ -z "$RP" ] || [ "$RP" = null ]; then
  RP=$(openssl rand -hex 16)
  sed -i '/^REDIS_PASSWORD=/d' .env
  echo "REDIS_PASSWORD=$RP" >> .env
  echo "REDIS_PASSWORD was blank or missing: generated a new one in .env"
fi
setkv /etc/redis/redis.conf requirepass "$RP"
setkv /etc/redis/redis.conf maxmemory 2500mb
setkv /etc/redis/redis.conf maxmemory-policy volatile-lru

POOL=/etc/php/$PHPV/fpm/pool.d/www.conf
[ -f "$POOL" ] || POOL=$(ls /etc/php/$PHPV/fpm/pool.d/*.conf | head -1)
cat > "$POOL" << 'EOF'
[www]
user = office-bms
group = office-bms
listen = /run/php/php8.4-fpm.sock
listen.owner = office-bms
listen.group = office-bms
pm = dynamic
pm.max_children = 45
pm.start_servers = 10
pm.min_spare_servers = 8
pm.max_spare_servers = 15
pm.max_requests = 1000
pm.status_path = /fpm-status
request_terminate_timeout = 120
clear_env = no
EOF

cat > /etc/php/$PHPV/fpm/conf.d/99-tuning.ini << 'EOF'
opcache.enable=1
opcache.memory_consumption=512
opcache.interned_strings_buffer=32
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.jit=off
realpath_cache_size=4M
realpath_cache_ttl=600
upload_max_filesize=250M
post_max_size=250M
memory_limit=512M
max_input_vars=5000
max_file_uploads=60
max_input_time=300
max_execution_time=120
EOF
cp /etc/php/$PHPV/fpm/conf.d/99-tuning.ini $APP/chabok-php.ini
for d in fpm cli; do echo 'pcov.enabled=0' > /etc/php/$PHPV/$d/conf.d/99-pcov.ini; done

cat > /etc/supervisor/conf.d/laravel-worker.conf << 'EOF'
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=2
user=office-bms
stopwaitsecs=60
redirect_stderr=true
stdout_logfile=/var/www/html/storage/logs/worker.log
EOF

cat > /usr/local/bin/fateh-watchdog.sh << 'EOF'
#!/bin/bash
export PATH=/usr/sbin:/usr/bin:/sbin:/bin
exec </dev/null >/dev/null 2>&1
LOG=/var/log/fateh-watchdog.log
LOCK=/run/fateh-maint.lock
ask() { curl -s -o /dev/null --noproxy '*' --connect-timeout 2 -m 8 "http://127.0.0.1$1"; }
web() { ask /site.webmanifest; }
up() { ask /up; }
if [ "$1" = "--recover" ]; then
  web && up && exit 76
  timeout -k 5 20 php-fpm8.4 -t || exit 1
  timeout -k 5 60 service php8.4-fpm restart
  if ! web; then
    timeout -k 5 20 apache2ctl configtest || exit 1
    timeout -k 5 60 service apache2 restart || web || { pkill -9 -x apache2; timeout 30 service apache2 start; }
  fi
  exit 0
fi
n=0
good=0
sleep 60
while sleep 30; do
  if web && up; then
    good=$((good + 1))
    [ $good -ge 20 ] && n=0
    continue
  fi
  good=0
  sleep 10
  web && up && continue
  io=$(tr '\n' ' ' < /proc/pressure/io)
  flock -n -E 75 -o $LOCK "$0" --recover
  rc=$?
  [ $rc = 75 ] || [ $rc = 76 ] && continue
  n=$((n+1))
  sleep 20
  if web && up; then r=recovered; else r="STILL DOWN"; fi
  ( echo "$(date '+%F %T') site hung, restart $n: $r. io: $io" >> $LOG ) &
  if [ $n -ge 3 ]; then sleep 600; else sleep 70; fi
done
EOF
chmod 755 /usr/local/bin/fateh-watchdog.sh
cat > /etc/supervisor/conf.d/watchdog.conf << 'EOF'
[program:watchdog]
command=/usr/local/bin/fateh-watchdog.sh
autostart=true
autorestart=true
user=root
redirect_stderr=true
stdout_logfile=/dev/null
stdout_logfile_maxbytes=0
EOF

if grep -qs '^BROADCAST_CONNECTION=reverb' .env; then
cat > /etc/supervisor/conf.d/reverb.conf << 'EOF'
[program:reverb]
command=/bin/bash -c "ulimit -n 10000 && exec php /var/www/html/artisan reverb:start --host=127.0.0.1 --port=8080"
autostart=true
autorestart=true
user=office-bms
stopwaitsecs=10
redirect_stderr=true
stdout_logfile=/var/www/html/storage/logs/reverb.log
EOF
cat > /etc/apache2/conf-available/reverb-proxy.conf << 'EOF'
ProxyPass "/app/" "ws://127.0.0.1:8080/app/"
ProxyPassReverse "/app/" "ws://127.0.0.1:8080/app/"
ProxyPass "/apps/" "http://127.0.0.1:8080/apps/"
ProxyPassReverse "/apps/" "http://127.0.0.1:8080/apps/"
EOF
a2enmod -q proxy proxy_http proxy_wstunnel >/dev/null
a2enconf -q reverb-proxy >/dev/null
fi

crontab -l 2>/dev/null | grep -q schedule:run && crontab -l | grep -v schedule:run | crontab -
crontab -u $U -l 2>/dev/null | grep -q schedule:run || (crontab -u $U -l 2>/dev/null; echo "* * * * * cd $APP && php artisan schedule:run >> /dev/null 2>&1") | crontab -u $U -

echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf
cat > /etc/apache2/conf-available/perf.conf << 'EOF'
<LocationMatch "^/build/assets/.*\.(css|js|svg|ttf)$">
    SetOutputFilter DEFLATE
    Header set Cache-Control "public, max-age=31536000, immutable"
</LocationMatch>
<LocationMatch "^/build/assets/.*\.(woff|woff2|png|jpg|jpeg|gif|ico)$">
    Header set Cache-Control "public, max-age=31536000, immutable"
</LocationMatch>
<LocationMatch "^/(sw\.js|sw\.mjs|registerSW\.js|build/manifest\.webmanifest)$">
    SetOutputFilter DEFLATE
    Header set Cache-Control "no-cache"
</LocationMatch>
<LocationMatch "^/audio/">
    Header set Cache-Control "public, max-age=604800"
</LocationMatch>
<LocationMatch "^/storage/media/">
    Header set Cache-Control "public, max-age=31536000, immutable"
</LocationMatch>
<LocationMatch "^/module-features\.json$">
    Header set Cache-Control "public, max-age=300"
    Header set Access-Control-Allow-Origin "*"
</LocationMatch>
AddOutputFilterByType DEFLATE text/html application/json
RequestReadTimeout header=20-60,minrate=250 body=30,minrate=250
EOF
cat > /etc/apache2/conf-available/zz-fateh-workers.conf << 'EOF'
<IfModule mpm_event_module>
ServerLimit 12
StartServers 2
ThreadsPerChild 25
MinSpareThreads 25
MaxSpareThreads 250
MaxRequestWorkers 200
MaxConnectionsPerChild 0
</IfModule>
EOF
a2enmod -q deflate headers expires >/dev/null
a2enconf -q servername perf zz-fateh-workers >/dev/null
mkdir -p /var/log/apache2
if [ -L /var/log/apache2/error.log ]; then rm -f /var/log/apache2/error.log; fi
[ -e /var/log/apache2/error.log ] || install -m 640 -o root -g adm /dev/null /var/log/apache2/error.log
for f in access other_vhosts_access; do ln -sfn /dev/null /var/log/apache2/$f.log; done

sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/; s/^LOG_LEVEL=.*/LOG_LEVEL=warning/' .env

mkdir -p storage/app/public storage/app/livewire-tmp storage/app/mpdf-tmp storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
[ -f public/build/manifest.json ] || { npm ci && npm run build; }
chown -R $U:$U storage bootstrap/cache public/build public/audio 2>/dev/null
find storage bootstrap/cache -type d -exec chmod 775 {} + -o -type f -exec chmod 664 {} +
find storage bootstrap/cache -type d -exec chmod g+s {} +
[ -d public/audio ] && find public/audio -type d -exec chmod 755 {} + -o -type f -exec chmod 644 {} +
[ -L public/storage ] || as 'php artisan storage:link'
[ -f public/.htaccess ] && { grep -qF 'RewriteRule ^storage/dms/' public/.htaccess || sed -i '/RewriteEngine On/a\    RewriteRule ^storage/dms/(.*)$ https://%{HTTP_HOST}/authorized/dms/$1 [R=302,L,NE]' public/.htaccess; }
[ -f public/.htaccess ] && { grep -qF 'RewriteRule ^storage/launchpad/' public/.htaccess || sed -i '/RewriteEngine On/a\    RewriteRule ^storage/launchpad/(.*)$ https://%{HTTP_HOST}/launchpad [R=302,L,NE]' public/.htaccess; }

service redis-server stop; pkill -x redis-server; sleep 1; service redis-server start
for i in $(seq 1 10); do redis-cli -a "$RP" ping 2>/dev/null | grep -q PONG && break; sleep 1; done

as 'php artisan optimize:clear && php artisan optimize'

pgrep -x supervisord >/dev/null || service supervisor start
pgrep -x cron >/dev/null || service cron start
mkdir -p /run
exec 9>>/run/fateh-maint.lock
flock -w 180 9 || { echo "FATAL: a restart is already running (lock /run/fateh-maint.lock), wait 2 min and run again"; exit 1; }
if [ -f "$APP/scripts/fix-workers.sh" ]; then bash "$APP/scripts/fix-workers.sh" 9>&-; fi
php-fpm$PHPV -t 9>&- && apache2ctl configtest 9>&- || { echo "FATAL: config test failed, nothing was restarted"; exit 1; }
service php$PHPV-fpm restart 9>&-
service apache2 restart 9>&- || apache2ctl start 9>&-
sleep 2
curl -s -o /dev/null --max-time 8 http://localhost/ || { a2disconf -q zz-fateh-workers; apache2ctl configtest 9>&- && { service apache2 restart 9>&- || apache2ctl start 9>&-; }; echo "WARN: Apache did not answer; zz-fateh-workers disabled"; }
flock -u 9
supervisorctl reread >/dev/null; supervisorctl update >/dev/null; supervisorctl restart all

echo "=== VERIFY ==="
redis-cli -a "$RP" config get maxmemory-policy 2>/dev/null | tail -1
supervisorctl status
crontab -u $U -l | grep schedule:run
as 'touch storage/logs/t && rm storage/logs/t' && echo WRITE_OK
as 'touch storage/app/mpdf-tmp/t && rm storage/app/mpdf-tmp/t' && echo MPDF_TMP_OK || echo "MPDF_TMP_FAIL: storage/app/mpdf-tmp must be writable by $U (web and queue workers)"
CODE=$(curl -s -o /dev/null -w "%{http_code}" http://localhost)
echo "HTTP $CODE"
if [ "$CODE" != 302 ] || ! supervisorctl status | grep -q RUNNING; then
  echo "=== FAILURE REPORT (paste this block) ==="
  echo "-- last app errors"; grep "production.ERROR" storage/logs/laravel.log | tail -3 | cut -c1-300 | sed -E 's/(PASSWORD|password)=[^ ]*/\1=<hidden>/g'
  echo "-- worker log"; tail -n 8 storage/logs/worker.log | cut -c1-300 | sed -E 's/(PASSWORD|password)=[^ ]*/\1=<hidden>/g'
  echo "-- redis"; redis-cli -a "$RP" ping 2>/dev/null
  echo "-- database"; as "php artisan tinker --execute='echo DB::table(\"users\")->count();'" 2>&1 | tail -2 | cut -c1-300
fi

if grep -qs '^BROADCAST_CONNECTION=reverb' .env; then
  echo "=== SOCKET SERVER ==="
  supervisorctl status reverb
  echo "REMINDER: before enabling CHAT_SOCKET_CONTACT for users, run the 30-minute hold test from your PC and from phone data: temp/chbkn/socket-hold-test.ps1 -HostName <domain> -Key <REVERB_APP_KEY>. GO = enable it, NO-GO = leave it false (the pulse still works)."
fi
