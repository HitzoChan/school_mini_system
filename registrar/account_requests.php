<?php
// registrar/account_requests.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('registrar');

$user = $_SESSION['user'];
$msg = '';
$err = '';

// Handle approve/reject actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $msg = 'Account approved successfully.';
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $msg = 'Account request rejected.';
    }
}

// Fetch pending requests
$stmt = $pdo->query("SELECT id, username, fullname, role FROM users WHERE status = 'pending' ORDER BY id DESC");
$pending = $stmt->fetchAll();

// Fetch approved accounts
$stmt = $pdo->query("SELECT id, username, fullname, role FROM users WHERE status = 'approved' ORDER BY id DESC LIMIT 20");
$approved = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Account Requests</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root { --accent:#2f6fa3; --accent-2:#1e3c72; --muted:#6b7280; --border:#dbe6f3; }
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
      backdrop-filter: blur(8px);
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
      padding:18px;
      margin-bottom:18px;
    }
    .card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
    .card-title{margin:0;font-weight:700;color:#0f172a;}
    .muted{color:var(--muted);font-size:14px;}
    .chip{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:#e0f2fe;color:#075985;font-weight:700;font-size:12px;}
    .table-clean { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
    .table-clean thead th { background: transparent; border: none; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; padding: 8px 16px; font-weight: 600; }
    .table-clean tbody tr { background: #f8fafc; transition: all .15s ease; }
    .table-clean tbody tr:hover { background: #f1f5f9; }
    .table-clean tbody td { padding: 16px; border: none; vertical-align: middle; }
    .table-clean tbody tr td:first-child { border-radius: 12px 0 0 12px; }
    .table-clean tbody tr td:last-child { border-radius: 0 12px 12px 0; }
    .badge { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; }
    .badge-warning { background: #fef3c7; color: #854d0e; }
    .badge-success { background: #dcfce7; color: #166534; }
    .btn-sm { padding: 6px 12px; border-radius: 8px; font-size: 13px; font-weight: 600; border: none; cursor: pointer; transition: all .15s; }
    .btn-success { background: #16a34a; color: #fff; }
    .btn-success:hover { background: #15803d; }
    .btn-danger { background: #ef4444; color: #fff; }
    .btn-danger:hover { background: #dc2626; }
    .toast { border-radius: 12px; border: 1px solid #e2e8f0; padding: 10px 14px; font-weight: 600; }
    .toast.success { background: #ecfeff; color: #0f172a; border-color: #a5f3fc; }
    
    /* Enhanced table styling */
    .table-clean { 
      width: 100%; 
      border-collapse: separate; 
      border-spacing: 0 10px;
      margin-top: 10px;
    }
    .table-clean thead th { 
      background: transparent; 
      border: none; 
      color: var(--muted); 
      font-size: 11px; 
      text-transform: uppercase; 
      letter-spacing: 0.08em; 
      padding: 12px 16px; 
      font-weight: 700;
      border-bottom: 2px solid #e5e7eb;
    }
    .table-clean tbody tr { 
      background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
      transition: all 0.2s ease;
      border-left: 4px solid transparent;
    }
    .table-clean tbody tr:hover { 
      background: linear-gradient(135deg, #f0f9ff 0%, #e5f1ff 100%);
      border-left-color: var(--accent);
      box-shadow: 0 4px 12px rgba(47, 111, 163, 0.08);
      transform: translateY(-1px);
    }
    .table-clean tbody td { 
      padding: 18px 16px; 
      border: none; 
      vertical-align: middle;
      color: #111827;
    }
    .table-clean tbody td strong {
      font-weight: 600;
      font-size: 14px;
    }
    .table-clean tbody tr td:first-child { 
      border-radius: 12px 0 0 12px;
      font-weight: 600;
    }
    .table-clean tbody tr td:last-child { 
      border-radius: 0 12px 12px 0;
    }
    .badge { 
      padding: 8px 14px; 
      border-radius: 8px; 
      font-size: 12px; 
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .badge-warning { 
      background: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%);
      color: #854d0e;
      box-shadow: 0 2px 6px rgba(217, 119, 6, 0.15);
    }
    .badge-success { 
      background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
      color: #166534;
      box-shadow: 0 2px 6px rgba(34, 197, 94, 0.15);
    }
    .btn-sm { 
      padding: 8px 14px; 
      border-radius: 8px; 
      font-size: 13px; 
      font-weight: 600; 
      border: none; 
      cursor: pointer; 
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-success { 
      background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
      color: #fff;
      box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
    }
    .btn-success:hover { 
      background: linear-gradient(135deg, #15803d 0%, #166534 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(34, 197, 94, 0.4);
    }
    .btn-danger { 
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      color: #fff;
      box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
    }
    .btn-danger:hover { 
      background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(239, 68, 68, 0.4);
    }
    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 18px;
      padding-bottom: 16px;
      border-bottom: 1px solid #e5e7eb;
    }
    .empty-state {
      text-align: center;
      padding: 32px 16px;
      color: var(--muted);
    }
    .empty-state i {
      font-size: 48px;
      color: #d1d5db;
      margin-bottom: 12px;
      opacity: 0.5;
    }
  </style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="logo">
      <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
      <div>
        <div style="font-weight:800;">EduManage</div>
        <div style="font-size:12px;color:#6b7280">Registrar Portal</div>
      </div>
    </div>
    <a href="/school_mini_system/registrar/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="/school_mini_system/registrar/student_registration.php"><i class="fas fa-user-plus"></i> New Student</a>
    <a href="/school_mini_system/registrar/student_records.php"><i class="fas fa-folder-open"></i> Student Records</a>
    <a class="active" href="/school_mini_system/registrar/account_requests.php"><i class="fas fa-user-check"></i> Account Requests</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Account Requests</p>
        <p class="muted mb-0">Review and approve user account requests</p>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
        <div>
          <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
          <div style="color:#9ca3af;font-size:12px;">Registrar</div>
        </div>
      </div>
    </div>

    <?php if ($msg): ?><div class="toast success mb-3"><?=$msg?></div><?php endif; ?>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Pending Approval</p>
          <h5 class="card-title">Account Requests</h5>
        </div>
        <span class="chip" style="background:#fef3c7;color:#854d0e"><i class="fas fa-clock"></i> <?=count($pending)?> pending</span>
      </div>
      <?php if (!$pending): ?>
        <div class="empty-state">
          <i class="fas fa-inbox"></i>
          <p style="margin: 0; font-size: 15px;">No pending account requests</p>
          <p style="margin: 4px 0 0 0; font-size: 13px;">All requests have been reviewed</p>
        </div>
      <?php else: ?>
        <table class="table-clean">
          <thead>
            <tr>
              <th>Full Name</th>
              <th>Username</th>
              <th>Role</th>
              <th>Status</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($pending as $p): ?>
            <tr>
              <td><strong><?=htmlspecialchars($p['fullname'])?></strong></td>
              <td><?=htmlspecialchars($p['username'])?></td>
              <td><span class="badge badge-warning"><?=ucfirst($p['role'])?></span></td>
              <td style="font-size:13px;color:var(--muted);">Pending</td>
              <td style="text-align:right;">
                <a href="?action=approve&id=<?=$p['id']?>" class="btn-sm btn-success" onclick="return confirm('Approve this account?')">
                  <i class="fas fa-check"></i> Approve
                </a>
                <a href="?action=reject&id=<?=$p['id']?>" class="btn-sm btn-danger" onclick="return confirm('Reject this request?')">
                  <i class="fas fa-times"></i> Reject
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Recently Approved</p>
          <h5 class="card-title">Active Accounts</h5>
        </div>
        <span class="chip" style="background:#dcfce7;color:#166534"><i class="fas fa-check-circle"></i> <?=count($approved)?> approved</span>
      </div>
      <?php if (!$approved): ?>
        <div class="empty-state">
          <i class="fas fa-check-square"></i>
          <p style="margin: 0; font-size: 15px;">No approved accounts yet</p>
          <p style="margin: 4px 0 0 0; font-size: 13px;">Approve pending requests above to populate this list</p>
        </div>
      <?php else: ?>
        <table class="table-clean">
          <thead>
            <tr>
              <th>Full Name</th>
              <th>Username</th>
              <th>Role</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($approved as $a): ?>
            <tr>
              <td><strong><?=htmlspecialchars($a['fullname'])?></strong></td>
              <td><?=htmlspecialchars($a['username'])?></td>
              <td><span class="badge badge-success"><?=ucfirst($a['role'])?></span></td>
              <td style="font-size:13px;color:var(--muted);">Approved</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

  </main>
</div>
</body>
</html>
