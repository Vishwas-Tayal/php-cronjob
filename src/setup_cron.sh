#!/bin/bash

CRON_JOB="0 0 * * * /usr/bin/php $(pwd)/cron.php"

(crontab -l | grep -Fv "$(pwd)/cron.php"; echo "$CRON_JOB") | crontab -

echo "Cron job set to run every 24 hours for $(pwd)/cron.php"
