<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('cashier');
$user = $_SESSION['user'];
$msg = '';
$err = '';
$flash = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// Create payments table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_type VARCHAR(100) NOT NULL,
        reference_no VARCHAR(100) NULL,
        payment_date DATE NOT NULL,
        cashier_id INT NOT NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_payments_reference_no (reference_no),
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE CASCADE
    )");
} catch (Throwable $e) {}

// Fetch all students
$students = $pdo->query("SELECT id, fullname, student_no FROM students ORDER BY fullname")->fetchAll();

// Generate unique reference based on date
$generateRef = function($pdo, $date) {
    $prefix = 'OR-' . date('Ymd', strtotime($date)) . '-';
    $num = 1;
    while (true) {
        $candidate = $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
        $check = $pdo->prepare("SELECT 1 FROM payments WHERE reference_no = ? LIMIT 1");
        $check->execute([$candidate]);
        if (!$check->fetchColumn()) {
            return $candidate;
        }
        $num++;
    }
};

$generatedRef = $generateRef($pdo, date('Y-m-d'));

// Handle payment collection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $amount = trim($_POST['amount'] ?? '');
    $payment_type = trim($_POST['payment_type'] ?? '');
    $reference_no = trim($_POST['reference_no'] ?? '');
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    // Auto-generate reference if not provided (should be provided by default in form)
    if ($reference_no === '') {
        $reference_no = $generateRef($pdo, $payment_date);
    }

    if ($student_id === 0) {
        $err = 'Please select a student.';
    } elseif ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $err = 'Please enter a valid amount.';
    } elseif ($payment_type === '') {
        $err = 'Please select payment type.';
    } else {
        // Duplicate checks: reference number uniqueness and exact duplicate payment
        if ($reference_no !== '') {
            $dupRef = $pdo->prepare("SELECT 1 FROM payments WHERE reference_no = ? LIMIT 1");
            $dupRef->execute([$reference_no]);
            if ($dupRef->fetchColumn()) {
                $err = 'Reference/OR number already exists. Please use a unique reference.';
            }
        }

        if (!$err) {
            $dupExact = $pdo->prepare("SELECT 1 FROM payments WHERE student_id = ? AND payment_date = ? AND amount = ? AND payment_type = ? LIMIT 1");
            $dupExact->execute([$student_id, $payment_date, $amount, $payment_type]);
            if ($dupExact->fetchColumn()) {
                $err = 'A payment with the same student, date, amount, and type already exists.';
            }
        }

        if (!$err) {
            // If reference already exists due to race, regenerate once
            try {
                $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_type, reference_no, payment_date, cashier_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$student_id, $amount, $payment_type, $reference_no ?: null, $payment_date, $user['id'], $notes ?: null]);
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'uq_payments_reference_no') !== false) {
                    $reference_no = $generateRef($pdo, $payment_date);
                    $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_type, reference_no, payment_date, cashier_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$student_id, $amount, $payment_type, $reference_no ?: null, $payment_date, $user['id'], $notes ?: null]);
                } else {
                    throw $e;
                }
            }
            
            $studentName = $pdo->prepare("SELECT fullname FROM students WHERE id = ?");
            $studentName->execute([$student_id]);
            $name = $studentName->fetchColumn();
            
            $_SESSION['flash_success'] = 'Payment of ₱' . number_format($amount, 2) . ' from ' . htmlspecialchars($name) . ' collected successfully.';
            header('Location: collect_fees.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collect Fees - Cashier</title>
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
        .toast { position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 340px; max-width: 450px; border-radius: 12px; border: 1px solid #e2e8f0; padding: 16px 20px; font-weight: 700; font-size: 15px; box-shadow: 0 10px 40px rgba(15,23,42,0.25); animation: slideIn 0.3s ease; }
        .toast.success { background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%); color: #0f172a; border-color: #a5f3fc; }
        .toast.error { background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); color: #991b1b; border-color: #fecdd3; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(400px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
        .form-label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 10px;
            font-size: 14px;
            letter-spacing: 0.3px;
            display: block;
        }
        .form-control, .form-select, textarea.form-control {
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 15px;
            transition: all 0.2s ease;
            background-color: #ffffff;
            color: #111827;
            width: 100%;
        }
        .form-control::placeholder {
            color: #9ca3af;
            font-size: 14px;
        }
        .form-control:focus, .form-select:focus, textarea.form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(47, 111, 163, 0.1);
            outline: none;
            background-color: #ffffff;
        }
        .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%232f6fa3' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-position: right 12px center;
            background-repeat: no-repeat;
            background-size: 16px;
            padding-right: 40px;
            appearance: none;
        }
        .row.g-3 > * {
            padding-top: 0;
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
        <a class="active" href="/school_mini_system/cashier/collect_fees.php"><i class="fas fa-coins"></i> Collect Fees</a>
        <a href="/school_mini_system/cashier/student_inquiry.php"><i class="fas fa-search"></i> Student Inquiry</a>
        <a href="/school_mini_system/cashier/transactions.php"><i class="fas fa-file-invoice-dollar"></i> Transactions</a>
        <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <p class="card-title mb-1" style="font-size:20px;">Collect Fees</p>
                <p class="muted mb-0">Record student payments</p>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
                <div>
                    <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
                    <div style="color:#9ca3af;font-size:12px;">Cashier</div>
                </div>
            </div>
        </div>

        <?php if ($err): ?><div class="toast error"><?=$err?></div><?php endif; ?>
        <?php if ($flash): ?><div class="toast success"><?= $flash ?></div><?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div>
                    <p class="muted mb-1">Payment Entry</p>
                    <h5 class="card-title">New Payment</h5>
                </div>
                <span class="chip"><i class="fas fa-coins"></i> Collect</span>
            </div>
            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Select Student <span style="color:#ef4444;">*</span></label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Choose student --</option>
                        <?php foreach($students as $s): ?>
                            <option value="<?=$s['id']?>"><?=htmlspecialchars($s['fullname'])?> <?=$s['student_no'] ? '(' . htmlspecialchars($s['student_no']) . ')' : ''?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Payment Type <span style="color:#ef4444;">*</span></label>
                    <select name="payment_type" class="form-select" required>
                        <option value="">-- Select type --</option>
                        <option value="Tuition Fee">Tuition Fee</option>
                        <option value="Miscellaneous Fee">Miscellaneous Fee</option>
                        <option value="Laboratory Fee">Laboratory Fee</option>
                        <option value="Library Fee">Library Fee</option>
                        <option value="Other Fees">Other Fees</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Amount (₱) <span style="color:#ef4444;">*</span></label>
                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Reference No.</label>
                    <input type="text" name="reference_no" class="form-control" value="<?=htmlspecialchars($generatedRef)?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Payment Date <span style="color:#ef4444;">*</span></label>
                    <input type="date" name="payment_date" class="form-control" value="<?=date('Y-m-d')?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes or remarks..."></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn-gradient"><i class="fas fa-check me-2"></i>Record Payment</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
<script>
// Auto-hide success/error toasts after a delay
document.addEventListener('DOMContentLoaded', function() {
    const toasts = document.querySelectorAll('.toast');
    toasts.forEach(t => {
        setTimeout(() => { 
            t.style.transition = 'opacity 0.3s ease';
            t.style.opacity = '0'; 
            t.style.pointerEvents = 'none'; 
        }, 3500);
        setTimeout(() => { 
            if (t.parentNode) t.parentNode.removeChild(t); 
        }, 3800);
    });
});
</script>
</html>
