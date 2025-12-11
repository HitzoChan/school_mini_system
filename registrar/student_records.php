<?php
// registrar/student_records.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('registrar');

$user = $_SESSION['user'];
$msg = '';
$search = trim($_GET['q'] ?? '');

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: student_records.php');
    exit;
}

// Fetch all students with optional search filter
$sql = "SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id";
$params = [];
if ($search !== '') {
  $sql .= " WHERE s.fullname LIKE ? OR s.student_no LIKE ? OR c.class_name LIKE ?";
  $like = "%{$search}%";
  $params = [$like, $like, $like];
}
$sql .= " ORDER BY s.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Student Records</title>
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
    .badge { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #075985; }
    .action-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; text-decoration: none; font-size: 13px; font-weight: 600; transition: all .15s ease; border: 1px solid #e2e8f0; background: #fff; color: #111827; }
    .action-btn:hover { border-color: var(--accent); color: var(--accent); background: #f8fafc; }
    .action-btn.danger:hover { border-color: #ef4444; color: #ef4444; background: #fef2f2; }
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
    <a class="active" href="/school_mini_system/registrar/student_records.php"><i class="fas fa-folder-open"></i> Student Records</a>
    <a href="/school_mini_system/registrar/enrollment.php"><i class="fas fa-id-card"></i> Enrollment</a>
    <a href="/school_mini_system/registrar/account_requests.php"><i class="fas fa-user-check"></i> Account Requests</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Student Records</p>
        <p class="muted mb-0">View and manage all student records</p>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <form method="get" style="display:flex;align-items:center;gap:8px;">
          <div class="search" style="display:flex;align-items:center;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:8px 12px;">
            <i class="fas fa-search" style="color:#9ca3af"></i>
            <input name="q" value="<?=htmlspecialchars($search)?>" placeholder="Search students, classes..." style="border:none;outline:none;background:transparent;min-width:200px;">
          </div>
          <button class="btn btn-sm btn-primary" type="submit" style="padding:8px 12px;border-radius:10px;border:none;background:linear-gradient(120deg,#2f6fa3,#1e3c72);font-weight:700;">Search</button>
          <?php if ($search !== ''): ?>
            <a href="student_records.php" style="font-size:13px;color:#64748b;text-decoration:none;">Clear</a>
          <?php endif; ?>
        </form>
        <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
        <div>
          <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
          <div style="color:#9ca3af;font-size:12px;">Registrar</div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Database</p>
          <h5 class="card-title">All Students</h5>
        </div>
        <span class="chip"><i class="fas fa-users"></i> <?=count($students)?> total</span>
      </div>
      <?php if (!$students): ?>
        <p class="text-center text-muted py-4">No students registered yet.</p>
      <?php else: ?>
        <table class="table-clean">
          <thead>
            <tr>
              <th>ID</th>
              <th>Student Name</th>
              <th>Student No</th>
              <th>Class</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($students as $s): ?>
            <tr>
              <td><strong><?=$s['id']?></strong></td>
              <td><?=htmlspecialchars($s['fullname'])?></td>
              <td><?=htmlspecialchars($s['student_no'] ?? '-')?></td>
              <td><?=$s['class_name'] ? '<span class="badge">'.htmlspecialchars($s['class_name']).'</span>' : '<span style="color:var(--muted);font-size:13px;">No class</span>'?></td>
              <td style="text-align:right;">
                <a href="enrollment.php?student_id=<?=$s['id']?>" class="action-btn">
                  <i class="fas fa-edit"></i> Enroll
                </a>
                <a href="?delete=<?=$s['id']?>" class="action-btn danger" onclick="return confirm('Delete this student?')">
                  <i class="fas fa-trash"></i>
                </a>
              </td>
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
