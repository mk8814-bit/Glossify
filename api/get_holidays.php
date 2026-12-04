<?php
// api/get_holidays.php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/../config/app.php';

try {
    $stmt = db()->query("SELECT holiday_date, title, description FROM holidays ORDER BY holiday_date ASC");
    $holidays = $stmt->fetchAll();

    $dates = array_column($holidays, 'holiday_date');

    echo json_encode([
        'status' => 'success',
        'dates' => $dates,
        'details' => $holidays
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
