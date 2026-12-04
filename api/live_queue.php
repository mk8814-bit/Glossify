<?php
// api/live_queue.php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/../config/app.php';

try {
    $today = date('Y-m-d');
    
    // Fetch active queues for today
    $stmt = db()->prepare("
        SELECT 
            q.id as queue_id,
            q.queue_number,
            q.queue_code,
            q.bay_number,
            q.status as queue_status,
            q.current_step,
            q.progress_percent,
            q.estimated_start_time,
            q.estimated_finish_time,
            q.actual_start_time,
            q.notes as queue_notes,
            b.booking_code,
            b.vehicle_name,
            b.vehicle_plate,
            b.vehicle_type,
            b.vehicle_size,
            b.booking_time,
            p.name as package_name,
            p.code as package_code,
            u.name as customer_name,
            tech.name as technician_name
        FROM queues q
        JOIN bookings b ON q.booking_id = b.id
        JOIN coating_packages p ON b.package_id = p.id
        JOIN users u ON b.user_id = u.id
        LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
        WHERE q.queue_date = ?
        ORDER BY 
            CASE q.status 
                WHEN 'Proses Coating' THEN 1 
                WHEN 'Finishing' THEN 2 
                WHEN 'Menunggu' THEN 3 
                WHEN 'Selesai' THEN 4 
                ELSE 5 
            END,
            q.queue_number ASC
    ");
    $stmt->execute([$today]);
    $queues = $stmt->fetchAll();

    // Enrich with relative ETA strings
    foreach ($queues as &$q) {
        $q['eta_human'] = get_relative_eta($q['estimated_finish_time']);
        $q['est_finish_formatted'] = $q['estimated_finish_time'] ? format_time_id($q['estimated_finish_time']) : '-';
        $q['est_start_formatted'] = $q['estimated_start_time'] ? format_time_id($q['estimated_start_time']) : '-';
        // Mask customer name slightly for public privacy if requested (e.g. "Budi P***")
        $parts = explode(' ', $q['customer_name']);
        if (count($parts) > 1) {
            $q['customer_display'] = $parts[0] . ' ' . substr($parts[1], 0, 1) . '***';
        } else {
            $q['customer_display'] = substr($q['customer_name'], 0, 3) . '***';
        }
    }

    // Quick summary
    $summary = [
        'total_today' => count($queues),
        'in_progress' => count(array_filter($queues, fn($x) => in_array($x['queue_status'], ['Proses Coating', 'Finishing']))),
        'waiting' => count(array_filter($queues, fn($x) => $x['queue_status'] === 'Menunggu')),
        'completed' => count(array_filter($queues, fn($x) => $x['queue_status'] === 'Selesai')),
    ];

    echo json_encode([
        'status' => 'success',
        'date' => $today,
        'summary' => $summary,
        'data' => $queues
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
