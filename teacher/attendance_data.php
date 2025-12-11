<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('teacher');
$user = $_SESSION['user'];

// Detect available date column (prefer specific to attendance)
$dateCols = ['attend_date', 'attendance_date', 'date', 'created_at'];
$dateCol = null;
try {
    foreach ($dateCols as $col) {
        $c = $pdo->prepare("SHOW COLUMNS FROM attendance LIKE ?");
        $c->execute([$col]);
        if ($c->fetch()) { $dateCol = $col; break; }
    }
} catch (Throwable $e) {
    $dateCol = null;
}

header('Content-Type: application/json');

// Build a 7-day window ending today
$labels = [];
$present = [];
$absent = [];
$start = new DateTime('today -6 days');
$end = new DateTime('today');

// Pre-fill arrays with zeros for each day
$cursor = clone $start;
while ($cursor <= $end) {
    $key = $cursor->format('Y-m-d');
    $labels[] = $cursor->format('M j');
    $present[$key] = 0;
    $absent[$key] = 0;
    $cursor->modify('+1 day');
}

// Fetch attendance counts per day for this teacher (or their classes) on the chosen date column
$stmt = null;
if ($dateCol) {
        $dateExpr = $dateCol === 'created_at' ? "DATE($dateCol)" : $dateCol;
        // Use the latest row per student/day to avoid double-counting repeated saves
        $latestSql = "SELECT MAX(id) FROM attendance
                                    WHERE (teacher_id = ? OR class_id IN (SELECT id FROM classes WHERE teacher_id = ?))
                                        AND $dateExpr BETWEEN ? AND ?
                                    GROUP BY student_id, $dateExpr";
        $sql = "SELECT $dateExpr as d, status, COUNT(*) as cnt
                        FROM attendance
                        WHERE id IN ($latestSql)
                        GROUP BY d, status";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user['id'], $user['id'], $start->format('Y-m-d'), $end->format('Y-m-d')]);
}

if ($stmt) {
    foreach ($stmt->fetchAll() as $row) {
        $d = $row['d'];
        if (!isset($present[$d])) continue;
        $status = strtolower((string)$row['status']);
        if ($status === 'absent') {
            $absent[$d] = (int)$row['cnt'];
        } else {
            // Treat Present/Late/others as present for this chart
            $present[$d] = (int)$row['cnt'];
        }
    }
}

// Return aligned arrays
$presentData = [];
$absentData = [];
$cursor = clone $start;
while ($cursor <= $end) {
    $key = $cursor->format('Y-m-d');
    $presentData[] = $present[$key];
    $absentData[] = $absent[$key];
    $cursor->modify('+1 day');
}

echo json_encode([
    'labels' => $labels,
    'present' => $presentData,
    'absent' => $absentData,
]);
