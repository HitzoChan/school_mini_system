<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('cashier');
$user = $_SESSION['user'];

$search = $_GET['q'] ?? '';
$student = null;
$payments = [];
$totalPaid = 0;

if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_no LIKE ? OR fullname LIKE ? LIMIT 1");
    $stmt->execute(["%$search%", "%$search%"]);
    $student = $stmt->fetch();
    
    if ($student) {
        $paymentStmt = $pdo->prepare("SELECT p.*, u.fullname as cashier_name FROM payments p LEFT JOIN users u ON p.cashier_id = u.id WHERE p.student_id = ? ORDER BY p.payment_date DESC, p.created_at DESC");
        $paymentStmt->execute([$student['id']]);
        $payments = $paymentStmt->fetchAll();
        
        $totalStmt = $pdo->prepare("SELECT SUM(amount) as total FROM payments WHERE student_id = ?");
        $totalStmt->execute([$student['id']]);
        $totalPaid = (float)($totalStmt->fetchColumn() ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Inquiry - Cashier</title>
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
        .search-box{display:flex;align-items:center;gap:10px;}
        .form-control {
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 15px;
            transition: all 0.2s ease;
        }
        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(47, 111, 163, 0.1);
            outline: none;
        }
        .btn-gradient { 
            background:linear-gradient(120deg, var(--accent) 0%, var(--accent-2) 100%); 
            color:#fff; 
            border:none; 
            border-radius:10px; 
            padding:12px 24px; 
            font-weight:700;
            font-size:15px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(47, 111, 163, 0.3);
        }
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(47, 111, 163, 0.4);
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .info-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 20px;
        }
        .info-label {
            color: #0369a1;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .info-value {
            color: #0f172a;
            font-size: 18px;
            font-weight: 700;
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
            font-size:12px;
            display:inline-block;
        }
        .badge-success{background:linear-gradient(135deg,#d1fae5,#a7f3d0);color:#065f46;border:1px solid #6ee7b7;}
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
        <a class="active" href="/school_mini_system/cashier/student_inquiry.php"><i class="fas fa-search"></i> Student Inquiry</a>
        <a href="/school_mini_system/cashier/transactions.php"><i class="fas fa-file-invoice-dollar"></i> Transactions</a>
        <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <p class="card-title mb-1" style="font-size:20px;">Student Inquiry</p>
                <p class="muted mb-0">Search student payment records</p>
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
            <div class="card-header">
                <div>
                    <p class="muted mb-1">Find Student</p>
                    <h5 class="card-title">Search by Name or Student No.</h5>
                </div>
                <span class="chip"><i class="fas fa-search"></i> Inquiry</span>
            </div>
            <form method="GET" class="search-box">
                <input type="text" name="q" class="form-control" placeholder="Enter student name or student number..." value="<?=htmlspecialchars($search)?>" style="flex:1;">
                <button type="submit" class="btn-gradient"><i class="fas fa-search me-2"></i>Search</button>
                <?php if($search): ?>
                    <a href="?" class="btn btn-secondary" style="border-radius:10px;padding:12px 20px;font-weight:700;">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if($search && $student): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Student Information</h5>
                    <span class="badge badge-success">Active</span>
                </div>
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?=htmlspecialchars($student['fullname'])?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Student Number</div>
                        <div class="info-value"><?=htmlspecialchars($student['student_no'] ?: 'N/A')?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Gender</div>
                        <div class="info-value"><?=htmlspecialchars($student['gender'] ?: 'N/A')?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-label">Total Paid</div>
                        <div class="info-value" style="color:#10b981;">₱<?=number_format($totalPaid, 2)?></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Payment History</h5>
                    <span class="chip"><?=count($payments)?> Transactions</span>
                </div>
                <?php if(count($payments) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Payment Type</th>
                                <th>Amount</th>
                                <th>Reference</th>
                                <th>Cashier</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($payments as $p): ?>
                                <tr>
                                    <td><?=date('M d, Y', strtotime($p['payment_date']))?></td>
                                    <td><strong><?=htmlspecialchars($p['payment_type'])?></strong></td>
                                    <td><span style="color:#10b981;font-weight:700;">₱<?=number_format($p['amount'], 2)?></span></td>
                                    <td><?=htmlspecialchars($p['reference_no'] ?: '-')?></td>
                                    <td><?=htmlspecialchars($p['cashier_name'])?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <p><strong>No payment records found</strong></p>
                        <p class="muted">This student hasn't made any payments yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif($search): ?>
            <div class="card">
                <div class="empty-state">
                    <i class="fas fa-user-slash"></i>
                    <p><strong>No student found</strong></p>
                    <p class="muted">No student matches "<?=htmlspecialchars($search)?>"</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <p><strong>Enter search criteria</strong></p>
                    <p class="muted">Search by student name or student number to view payment records</p>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
