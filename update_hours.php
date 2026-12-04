<?php
require_once __DIR__ . '/config/app.php';

db()->exec("UPDATE system_settings SET setting_value = '09:00' WHERE setting_key = 'shop_open_hour'");
db()->exec("UPDATE system_settings SET setting_value = '17:30' WHERE setting_key = 'shop_close_hour'");
echo "Success updating system_settings!\n";
