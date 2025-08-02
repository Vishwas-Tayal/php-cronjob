<?php
require_once __DIR__ . '/functions.php';

sendXKCDUpdatesToSubscribers();

echo "Cron ran successfully at " . date('Y-m-d H:i:s') . "\n";
