<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('cashier');
$user = $_SESSION['user'];

// Fetch statistics
$todayPayments = $pdo->query("SELECT COUNT(*) FROM payments WHERE DATE(payment_date) = CURDATE()")->fetchColumn();
$todayTotal = (float)$pdo->query("SELECT SUM(amount) FROM payments WHERE DATE(payment_date) = CURDATE()")->fetchColumn();
$thisMonth = (float)$pdo->query("SELECT SUM(amount) FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

// Fetch payment type distribution for pie chart
$paymentTypes = $pdo->query("SELECT payment_type, SUM(amount) as total FROM payments GROUP BY payment_type ORDER BY total DESC")->fetchAll();
$typeLabels = json_encode(array_column($paymentTypes, 'payment_type'));
$typeAmounts = json_encode(array_column($paymentTypes, 'total'));

// Fetch last 7 days revenue for line chart
$last7Days = [];
$revenueData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $last7Days[] = date('M d', strtotime($date));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE(payment_date) = ?");
    $stmt->execute([$date]);
    $revenueData[] = (float)$stmt->fetchColumn();
}
$last7DaysLabels = json_encode($last7Days);
$last7DaysRevenue = json_encode($revenueData);

// Fetch recent payments
$recentPayments = $pdo->query("SELECT p.*, s.fullname as student_name, s.student_no FROM payments p LEFT JOIN students s ON p.student_id = s.id ORDER BY p.created_at DESC LIMIT 5")->fetchAll();

// Handle payment deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    if ($payment_id > 0) {
        $stmt = $pdo->prepare("SELECT reference_no FROM payments WHERE id = ?");
        $stmt->execute([$payment_id]);
        $payment = $stmt->fetch();
        
        if ($payment) {
            $pdo->prepare("DELETE FROM payments WHERE id = ?")->execute([$payment_id]);
            $_SESSION['flash_success'] = 'Payment (Reference: ' . htmlspecialchars($payment['reference_no']) . ') deleted successfully.';
            header('Location: dashboard.php');
            exit;
        }
    }
}

$flash = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cashier Dashboard - EduManage</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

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
        .stat-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 20px rgba(15,23,42,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(47,111,163,0.05), rgba(30,60,114,0.1));
            border-radius: 0 0 0 100%;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(47,111,163,0.15);
        }
        .stat-content {
            position: relative;
            z-index: 1;
        }
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .stat-label {
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .stat-value {
            color: #0f172a;
            font-size: 36px;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 8px;
        }
        .stat-trend {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            background: #ecfdf5;
            color: #059669;
        }
        .action-card {
            background: #ffffff;
            border: 1.5px solid #e5e7eb;
            border-radius: 14px;
            padding: 28px;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .action-card:hover {
            border-color: var(--accent);
            box-shadow: 0 8px 24px rgba(47,111,163,0.2);
            transform: translateY(-4px);
        }
        .action-card i {
            font-size: 38px;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 14px;
        }
        .action-card p {
            margin: 0;
            font-weight: 700;
            color: #0f172a;
            font-size: 16px;
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }
        .table{width:100%;margin-top:20px;border-collapse:separate;border-spacing:0 8px;}
        .table thead th{
            background:linear-gradient(135deg,#e5f1ff,#dbeafe);
            color:var(--accent);
            font-weight:700;
            padding:12px 14px;
            border:none;
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:0.5px;
        }
        .table thead th:first-child{border-radius:10px 0 0 10px;}
        .table thead th:last-child{border-radius:0 10px 10px 0;}
        .table tbody tr{background:#ffffff;box-shadow:0 2px 8px rgba(15,23,42,0.06);transition:all .2s ease;}
        .table tbody tr:hover{box-shadow:0 4px 16px rgba(47,111,163,0.15);transform:translateY(-2px);}
        .table tbody td{padding:12px 14px;border:none;vertical-align:middle;font-size:14px;}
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
        .btn-delete {
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-delete:hover {
            background: #dc2626;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        .toast { position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 340px; max-width: 450px; border-radius: 12px; border: 1px solid #e2e8f0; padding: 16px 20px; font-weight: 700; font-size: 15px; box-shadow: 0 10px 40px rgba(15,23,42,0.25); animation: slideIn 0.3s ease; }
        .toast.success { background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%); color: #0f172a; border-color: #a5f3fc; }
        .toast.error { background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); color: #991b1b; border-color: #fecdd3; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(400px); } to { opacity: 1; transform: translateX(0); } }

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
        <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="collect_fees.php"><i class="fas fa-coins"></i> Collect Fees</a>
        <a href="student_inquiry.php"><i class="fas fa-search"></i> Student Inquiry</a>
        <a href="transactions.php"><i class="fas fa-file-invoice-dollar"></i> Transactions</a>
        <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <p class="card-title mb-1" style="font-size:20px;">Dashboard</p>
                <p class="muted mb-0">Cashier Control Panel</p>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
                <div>
                    <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
                    <div style="color:#9ca3af;font-size:12px;">Cashier</div>
                </div>
            </div>
        </div>

        <?php if ($flash): ?><div class="toast success" id="toast-success"><?= $flash ?></div><?php endif; ?>

        <!-- STATISTICS CARDS -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-bottom:22px;">
            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#3b82f6,#2563eb);">
                        <i class="fas fa-calendar-day" style="color:white;"></i>
                    </div>
                    <div class="stat-label">Today's Payments</div>
                    <div class="stat-value"><?= $todayPayments ?></div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i> Active
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);">
                        <i class="fas fa-coins" style="color:white;"></i>
                    </div>
                    <div class="stat-label">Today's Total</div>
                    <div class="stat-value" style="color:#059669;">₱<?= number_format($todayTotal, 2) ?></div>
                    <div class="stat-trend">
                        <i class="fas fa-check-circle"></i> Collected
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706);">
                        <i class="fas fa-chart-line" style="color:white;"></i>
                    </div>
                    <div class="stat-label">This Month</div>
                    <div class="stat-value" style="color:#d97706;">₱<?= number_format($thisMonth, 2) ?></div>
                    <div class="stat-trend" style="background:#fef3c7;color:#d97706;">
                        <i class="fas fa-calendar-alt"></i> Monthly
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-content">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);">
                        <i class="fas fa-users" style="color:white;"></i>
                    </div>
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value" style="color:#7c3aed;"><?= $totalStudents ?></div>
                    <div class="stat-trend" style="background:#f3e8ff;color:#7c3aed;">
                        <i class="fas fa-graduation-cap"></i> Enrolled
                    </div>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Quick Actions</h5>
                <span class="chip"><i class="fas fa-bolt"></i> Shortcuts</span>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;">
                <a href="collect_fees.php" class="action-card">
                    <i class="fas fa-cash-register"></i>
                    <p>Collect Payment</p>
                </a>

                <a href="student_inquiry.php" class="action-card">
                    <i class="fas fa-search"></i>
                    <p>Student Balance Inquiry</p>
                </a>

                <a href="transactions.php" class="action-card">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <p>Transaction History</p>
                </a>
            </div>
        </div>

        <!-- CHARTS ROW -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:22px;">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Last 7 Days Revenue</h5>
                    <span class="chip"><i class="fas fa-chart-area"></i> Trend</span>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Payment Types Distribution</h5>
                    <span class="chip"><i class="fas fa-chart-pie"></i> Breakdown</span>
                </div>
                <div class="chart-container">
                    <canvas id="paymentTypeChart"></canvas>
                </div>
            </div>
        </div>

        <!-- RECENT PAYMENTS -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Recent Payments</h5>
                <span class="chip"><i class="fas fa-history"></i> Latest 5</span>
            </div>
            <?php if(count($recentPayments) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Reference</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentPayments as $p): ?>
                            <tr>
                                <td><?=date('M d, Y', strtotime($p['payment_date']))?></td>
                                <td>
                                    <strong><?=htmlspecialchars($p['student_name'])?></strong><br>
                                    <span class="muted" style="font-size:11px;"><?=htmlspecialchars($p['student_no'] ?: 'N/A')?></span>
                                </td>
                                <td><span class="badge badge-primary"><?=htmlspecialchars($p['payment_type'])?></span></td>
                                <td><span style="color:#10b981;font-weight:700;font-size:15px;">₱<?=number_format($p['amount'], 2)?></span></td>
                                <td><?=htmlspecialchars($p['reference_no'] ?: '-')?></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this payment? This action cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="payment_id" value="<?=$p['id']?>">
                                        <button type="submit" class="btn-delete"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align:center;padding:40px;color:var(--muted);">
                    <i class="fas fa-inbox" style="font-size:48px;opacity:0.3;margin-bottom:12px;display:block;"></i>
                    <p><strong>No recent payments</strong></p>
                    <p style="font-size:13px;">Payment records will appear here</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Revenue Chart (Line)
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?= $last7DaysLabels ?>,
        datasets: [{
            label: 'Daily Revenue (₱)',
            data: <?= $last7DaysRevenue ?>,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#3b82f6',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#0f172a',
                padding: 12,
                titleFont: { size: 13, weight: 'bold' },
                bodyFont: { size: 14 },
                callbacks: {
                    label: function(context) {
                        return '₱' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₱' + value.toLocaleString();
                    },
                    font: { size: 12 },
                    color: '#6b7280'
                },
                grid: { color: '#f1f5f9', drawBorder: false }
            },
            x: {
                ticks: { font: { size: 12 }, color: '#6b7280' },
                grid: { display: false, drawBorder: false }
            }
        }
    }
});

// Payment Type Chart (Doughnut)
const paymentTypeCtx = document.getElementById('paymentTypeChart').getContext('2d');
new Chart(paymentTypeCtx, {
    type: 'doughnut',
    data: {
        labels: <?= $typeLabels ?>,
        datasets: [{
            data: <?= $typeAmounts ?>,
            backgroundColor: [
                '#3b82f6',
                '#10b981',
                '#f59e0b',
                '#8b5cf6',
                '#ef4444',
                '#06b6d4'
            ],
            borderWidth: 0,
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    padding: 15,
                    font: { size: 13, weight: '600' },
                    color: '#0f172a',
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            },
            tooltip: {
                backgroundColor: '#0f172a',
                padding: 12,
                titleFont: { size: 13, weight: 'bold' },
                bodyFont: { size: 14 },
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                        return context.label + ': ₱' + context.parsed.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
</script>
</body>
</html>
