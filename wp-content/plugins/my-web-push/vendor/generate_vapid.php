<?php
// Bật hiển thị tất cả lỗi (để debug)
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/autoload.php';
// ^^ CHÚ Ý đường dẫn này có thể thay đổi tuỳ vị trí file generate_vapid.php

use Minishlink\WebPush\VAPID;

$keys = VAPID::createVapidKeys();

echo "publicKey:  " . $keys['publicKey'] . PHP_EOL;
echo "privateKey: " . $keys['privateKey'] . PHP_EOL;
