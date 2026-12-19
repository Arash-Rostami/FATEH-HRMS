#!/bin/bash
LOG=/var/www/html/storage/logs/boot-setup.log
mkdir -p /var/www/html/storage/logs
nohup setsid bash -c 'for i in $(seq 1 60); do curl -s -o /dev/null -m 3 http://127.0.0.1/site.webmanifest && break; sleep 5; done; sleep 30; bash /var/www/html/scripts/boot-setup.sh' >> "$LOG" 2>&1 < /dev/null &
exit 0
