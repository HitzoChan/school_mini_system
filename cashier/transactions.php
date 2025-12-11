<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('cashier');
$user = $_SESSION['user'];

// Filters
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$paymentType = $_GET['payment_type'] ?? '';
$searchStudent = $_GET['student'] ?? '';

// Build query
$where = [];
$params = [];

if ($dateFrom) {
    $where[] = "p.payment_date >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where[] = "p.payment_date <= ?";
    $params[] = $dateTo;
}
if ($paymentType) {
    $where[] = "p.payment_type = ?";
    $params[] = $paymentType;
}
if ($searchStudent) {
    $where[] = "(s.fullname LIKE ? OR s.student_no LIKE ?)";
    $params[] = "%$searchStudent%";
    $params[] = "%$searchStudent%";
}

$sql = "SELECT p.*, s.fullname as student_name, s.student_no, u.fullname as cashier_name 
        FROM payments p 
        LEFT JOIN students s ON p.student_id = s.id 
        LEFT JOIN users u ON p.cashier_id = u.id";

if (count($where) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.payment_date DESC, p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$totalAmount = array_sum(array_column($transactions, 'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transactions - Cashier</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --accent:#2f6fa3; --accent-2:#1e3c72; --muted:#6b7280; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #0f172a;
            background: linear-gradient(180deg,#e5f1ff 0%, #f3f7ff 60%, #f8fbff 100%);
            min-height: 100vh;
        }
        .layout{display:flex;min-height:100vh;}
        .sidebar{
            width:260px;
            background:#ffffff;
            border-right:1px solid #e5e7eb;
            box-shadow:4px 0 20px rgba(15,23,42,0.06);
            position:fixed;top:0;bottom:0;left:0;
            padding:22px 18px;
        }
        .logo{display:flex;align-items:center;gap:12px;margin-bottom:22px;}
        .logo-icon{width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,var(--accent),var(--accent-2));display:flex;align-items:center;justify-content:center;color:#fff;box-shadow:0 8px 18px rgba(37,99,235,0.3);}    
        .sidebar a{
            display:flex;align-items:center;gap:12px;
            padding:12px 14px;
            border-radius:12px;
            color:#111827;
            text-decoration:none;
            margin-bottom:6px;
            font-weight:600;
            transition:all .15s ease;
        }
        .sidebar a.active, .sidebar a:hover{background:#e5f1ff;color:var(--accent);} 
        .main{
            margin-left:260px;
            width:calc(100% - 260px);
            padding:28px;
        }
        .topbar{
            display:flex;justify-content:space-between;align-items:center;
            background:#ffffff;
            border:1px solid #e5e7eb;
            padding:12px 18px;
            border-radius:14px;
            box-shadow:0 8px 20px rgba(15,23,42,0.08);
            margin-bottom:22px;
        }
        .avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent-2));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;}
        .card{
            background:#ffffff;
            border:1px solid #e5e7eb;
            border-radius:16px;
            box-shadow:0 12px 28px rgba(15,23,42,0.1);
            padding:28px;
            margin-bottom:18px;
        }
        .card-header{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:24px;
            padding-bottom:18px;
            border-bottom:2px solid #f1f5f9;
        }
        .card-title{margin:0;font-weight:700;color:#0f172a;font-size:22px;}
        .muted{color:var(--muted);font-size:14px;}
        .chip{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:8px 14px;
            border-radius:999px;
            background:linear-gradient(135deg, #e0f2fe 0%, #dbeafe 100%);
            color:var(--accent);
            font-weight:700;
            font-size:13px;
            border:1px solid rgba(47, 111, 163, 0.2);
        }
        .form-control, .form-select {
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(47, 111, 163, 0.1);
            outline: none;
        }
        .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%232f6fa3' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-position: right 12px center;
            background-repeat: no-repeat;
            background-size: 16px;
            padding-right: 40px;
            appearance: none;
        }
        .btn-gradient { 
            background:linear-gradient(120deg, var(--accent) 0%, var(--accent-2) 100%); 
            color:#fff; 
            border:none; 
            border-radius:10px; 
            padding:10px 20px; 
            font-weight:700;
            font-size:14px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(47, 111, 163, 0.3);
        }
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(47, 111, 163, 0.4);
        }
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .table{width:100%;margin-top:20px;border-collapse:separate;border-spacing:0 8px;}
        .table thead th{
            background:linear-gradient(135deg,#e5f1ff,#dbeafe);
            color:var(--accent);
            font-weight:700;
            padding:14px 16px;
            border:none;
            font-size:13px;
            text-transform:uppercase;
            letter-spacing:0.5px;
        }
        .table thead th:first-child{border-radius:10px 0 0 10px;}
        .table thead th:last-child{border-radius:0 10px 10px 0;}
        .table tbody tr{background:#ffffff;box-shadow:0 2px 8px rgba(15,23,42,0.06);transition:all .2s ease;}
        .table tbody tr:hover{box-shadow:0 4px 16px rgba(47,111,163,0.15);transform:translateY(-2px);}
        .table tbody td{padding:14px 16px;border:none;vertical-align:middle;}
        .table tbody tr td:first-child{border-radius:10px 0 0 10px;}
        .table tbody tr td:last-child{border-radius:0 10px 10px 0;}
        .badge{
            padding:6px 12px;
            border-radius:999px;
            font-weight:700;
            font-size:11px;
            display:inline-block;
        }
        .badge-primary{background:linear-gradient(135deg,#dbeafe,#bfdbfe);color:#1e40af;border:1px solid #93c5fd;}
        .badge-success{background:linear-gradient(135deg,#d1fae5,#a7f3d0);color:#065f46;border:1px solid #6ee7b7;}
        .badge-warning{background:linear-gradient(135deg,#fef3c7,#fde68a);color:#92400e;border:1px solid #fcd34d;}
        .stat-box {
            background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%);
            border: 1px solid #a5f3fc;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
        }
        .stat-label {
            color: #0e7490;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        .stat-value {
            color: #0f172a;
            font-size: 28px;
            font-weight: 800;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }
        .empty-state i {
            font-size: 64px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon"><i class="fas fa-cash-register"></i></div>
            <div>
                <div style="font-weight:800;">EduManage</div>
                <div style="font-size:12px;color:#6b7280">Cashier Portal</div>
            </div>
        </div>
        <a href="/school_mini_system/cashier/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="/school_mini_system/cashier/collect_fees.php"><i class="fas fa-coins"></i> Collect Fees</a>
        <a href="/school_mini_system/cashier/student_inquiry.php"><i class="fas fa-search"></i> Student Inquiry</a>
        <a class="active" href="/school_mini_system/cashier/transactions.php"><i class="fas fa-file-invoice-dollar"></i> Transactions</a>
        <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <p class="card-title mb-1" style="font-size:20px;">All Transactions</p>
                <p class="muted mb-0">View and filter payment records</p>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
                <div>
                    <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
                    <div style="color:#9ca3af;font-size:12px;">Cashier</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="stat-box">
                <div class="stat-label">Total Amount</div>
                <div class="stat-value" style="color:#10b981;">₱<?=number_format($totalAmount, 2)?></div>
                <div class="muted mt-2"><?=count($transactions)?> transactions</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Filter Transactions</h5>
                <span class="chip"><i class="fas fa-filter"></i> Filters</span>
            </div>
            <form method="GET">
                <div class="filter-grid">
                    <div>
                        <label style="font-weight:600;font-size:13px;margin-bottom:6px;display:block;color:#374151;">Date From</label>
                        <input type="date" name="date_from" class="form-control" value="<?=htmlspecialchars($dateFrom)?>">
                    </div>
                    <div>
                        <label style="font-weight:600;font-size:13px;margin-bottom:6px;display:block;color:#374151;">Date To</label>
                        <input type="date" name="date_to" class="form-control" value="<?=htmlspecialchars($dateTo)?>">
                    </div>
                    <div>
                        <label style="font-weight:600;font-size:13px;margin-bottom:6px;display:block;color:#374151;">Payment Type</label>
                        <select name="payment_type" class="form-select">
                            <option value="">All Types</option>
                            <option value="Tuition Fee" <?=$paymentType==='Tuition Fee'?'selected':''?>>Tuition Fee</option>
                            <option value="Miscellaneous Fee" <?=$paymentType==='Miscellaneous Fee'?'selected':''?>>Miscellaneous Fee</option>
                            <option value="Laboratory Fee" <?=$paymentType==='Laboratory Fee'?'selected':''?>>Laboratory Fee</option>
                            <option value="Library Fee" <?=$paymentType==='Library Fee'?'selected':''?>>Library Fee</option>
                            <option value="Other Fees" <?=$paymentType==='Other Fees'?'selected':''?>>Other Fees</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-weight:600;font-size:13px;margin-bottom:6px;display:block;color:#374151;">Student</label>
                        <input type="text" name="student" class="form-control" placeholder="Name or ID" value="<?=htmlspecialchars($searchStudent)?>">
                    </div>
                </div>
                <div style="display:flex;gap:10px;">
                    <button type="submit" class="btn-gradient"><i class="fas fa-filter me-2"></i>Apply Filters</button>
                    <a href="?" class="btn btn-secondary" style="border-radius:10px;padding:10px 20px;font-weight:700;">Clear All</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Transaction List</h5>
                <span class="chip"><?=count($transactions)?> Records</span>
            </div>
            <?php if(count($transactions) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Payment Type</th>
                            <th>Amount</th>
                            <th>Reference</th>
                            <th>Cashier</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($transactions as $t): ?>
                            <tr>
                                <td><?=date('M d, Y', strtotime($t['payment_date']))?></td>
                                <td>
                                    <strong><?=htmlspecialchars($t['student_name'])?></strong><br>
                                    <span class="muted" style="font-size:12px;"><?=htmlspecialchars($t['student_no'] ?: 'N/A')?></span>
                                </td>
                                <td><span class="badge badge-primary"><?=htmlspecialchars($t['payment_type'])?></span></td>
                                <td><span style="color:#10b981;font-weight:700;font-size:16px;">₱<?=number_format($t['amount'], 2)?></span></td>
                                <td><?=htmlspecialchars($t['reference_no'] ?: '-')?></td>
                                <td><?=htmlspecialchars($t['cashier_name'])?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p><strong>No transactions found</strong></p>
                    <p class="muted">Try adjusting your filters or record new payments</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
