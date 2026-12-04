<?php
// dashboard.php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$user = require_auth();
redirect_to_role_dashboard($user['role']);
