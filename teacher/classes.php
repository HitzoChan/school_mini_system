<?php
// teacher/classes.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('teacher');

$user = $_SESSION['user'];
$err = '';
$msg = '';

// handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $year = trim($_POST['year_level'] ?? '');
    $section = trim($_POST['section'] ?? '');
    if ($year === '' || $section === '') { $err = 'Year level and section required.'; }
    else {
        $name = "Grade $year - $section";
        // Check for duplicate
        $check = $pdo->prepare("SELECT id FROM classes WHERE class_name = ? AND teacher_id = ?");
        $check->execute([$name, $user['id']]);
        if ($check->fetch()) {
            $err = 'This class already exists.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO classes (class_name, teacher_id) VALUES (?, ?)");
            $stmt->execute([$name, $user['id']]);
            $msg = 'Class created.';
        }
    }
}

// handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$id, $user['id']]);
    header('Location: /school_mini_system/teacher/classes.php');
    exit;
}

// fetch classes with student counts
$stmt = $pdo->prepare("
  SELECT c.*, COUNT(s.id) as student_count
  FROM classes c
  LEFT JOIN students s ON s.class_id = c.id
  WHERE c.teacher_id = ?
  GROUP BY c.id
  ORDER BY c.id DESC
");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();

// total students across all classes
$stmt = $pdo->prepare("
  SELECT COUNT(s.id)
  FROM students s
  WHERE s.class_id IN (SELECT id FROM classes WHERE teacher_id = ?)
");
$stmt->execute([$user['id']]);
$totalStudents = (int)$stmt->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Your Classes</title>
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
    .search{display:flex;align-items:center;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:8px 12px;}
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
    .btn-gradient { background:linear-gradient(120deg, var(--accent) 0%, var(--accent-2) 100%); color:#fff; border:none; border-radius:12px; padding:10px 16px; font-weight:700; box-shadow:0 10px 24px rgba(37,99,235,0.2); transition:transform .15s ease, box-shadow .15s ease; }
    .btn-gradient:hover { transform:translateY(-2px); box-shadow:0 12px 28px rgba(37,99,235,0.26); }
    .table-modern thead th { border:none; background:#f8fafc; color:#475569; text-transform:uppercase; font-size:12px; letter-spacing:0.04em; }
    .table-modern tbody tr:hover { background:#f1f5f9; }
    .chip{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:#e0f2fe;color:#075985;font-weight:700;font-size:12px;}
    .ghost-btn { border:1px solid #e2e8f0; background:#fff; color:#111827; border-radius:10px; padding:9px 12px; font-weight:600; }
    .ghost-btn:hover { border-color: var(--accent); color: var(--accent); }
    .toast { border-radius: 12px; border: 1px solid #e2e8f0; padding: 10px 14px; font-weight: 600; }
    .toast.success { background: #ecfeff; color: #0f172a; border-color: #a5f3fc; }
    .toast.error { background: #fef2f2; color: #991b1b; border-color: #fecdd3; }
    .stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:18px;}
    .stat-card{background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;padding:18px;box-shadow:0 10px 24px rgba(15,23,42,0.08);display:flex;justify-content:space-between;align-items:center;}
    .stat-label{color:var(--muted);font-size:13px;}
    .stat-value{font-size:30px;font-weight:800;}
    .table-clean { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
    .table-clean thead th { background: transparent; border: none; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; padding: 8px 16px; font-weight: 600; }
    .table-clean tbody tr { background: #f8fafc; transition: all .15s ease; }
    .table-clean tbody tr:hover { background: #f1f5f9; transform: translateX(2px); }
    .table-clean tbody td { padding: 16px; border: none; vertical-align: middle; }
    .table-clean tbody tr td:first-child { border-radius: 12px 0 0 12px; }
    .table-clean tbody tr td:last-child { border-radius: 0 12px 12px 0; }
    .badge-count { display: inline-flex; align-items: center; gap: 6px; background: #e0f2fe; color: #075985; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: 600; }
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
        <div style="font-size:12px;color:#6b7280">Teacher Portal</div>
      </div>
    </div>
    <a href="/school_mini_system/teacher/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a class="active" href="/school_mini_system/teacher/classes.php"><i class="fas fa-layer-group"></i> My Classes</a>
    <a href="/school_mini_system/teacher/attendance.php"><i class="fas fa-clipboard-list"></i> Attendance</a>
    <a href="/school_mini_system/teacher/grades.php"><i class="fas fa-star"></i> Grades</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Classes</p>
        <p class="muted mb-0">Create and manage your class list without leaving this view.</p>
      </div>
      <div style="display:flex;align-items:center;gap:14px;">
        <div class="search">
          <i class="fas fa-search" style="color:#9ca3af"></i>
          <input placeholder="Search classes..." style="border:none;outline:none;background:transparent;min-width:160px;">
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
          <div>
            <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
            <div style="color:#9ca3af;font-size:12px;">Teacher</div>
          </div>
        </div>
      </div>
    </div>

    <?php if ($err): ?><div class="toast error mb-3"><?=$err?></div><?php endif; ?>
    <?php if ($msg): ?><div class="toast success mb-3"><?=$msg?></div><?php endif; ?>

    <div class="stat-grid">
      <div class="stat-card">
        <div>
          <div class="stat-label">Total Classes</div>
          <div class="stat-value"><?=count($classes)?></div>
        </div>
        <span class="chip"><i class="fas fa-layer-group"></i> Active</span>
      </div>
      <div class="stat-card">
        <div>
          <div class="stat-label">Total Students</div>
          <div class="stat-value"><?=$totalStudents?></div>
        </div>
        <span class="chip" style="background:#dcfce7;color:#166534"><i class="fas fa-users"></i> Enrolled</span>
      </div>
      <div class="stat-card">
        <div>
          <div class="stat-label">Avg Class Size</div>
          <div class="stat-value"><?=count($classes) ? round($totalStudents / count($classes), 1) : 0?></div>
        </div>
        <span class="chip" style="background:#fef3c7;color:#854d0e"><i class="fas fa-chart-line"></i> Ratio</span>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Create</p>
          <h5 class="card-title">New Class</h5>
        </div>
        <span class="chip"><i class="fas fa-layer-group"></i> <?=count($classes)?> total</span>
      </div>
      <form method="POST" class="row g-3 align-items-end">
        <input type="hidden" name="action" value="create">
        <div class="col-md-4">
          <label class="form-label">Year Level</label>
          <input name="year_level" class="form-control" placeholder="e.g. 10" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Section</label>
          <input name="section" class="form-control" placeholder="e.g. A or Science" required>
        </div>
        <div class="col-md-4 d-grid">
          <button class="btn-gradient" type="submit"><i class="fas fa-plus me-1"></i> Create</button>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Overview</p>
          <h5 class="card-title">Your Classes</h5>
        </div>
        <span class="chip"><i class="fas fa-list"></i> List View</span>
      </div>
      <?php if (!$classes): ?>
        <div class="text-center text-muted py-5">
          <i class="fas fa-layer-group" style="font-size:48px;opacity:0.3;margin-bottom:12px;"></i>
          <p style="font-weight:600;">No classes yet</p>
          <p style="font-size:14px;">Create your first class using the form above.</p>
        </div>
      <?php else: ?>
        <table class="table-clean">
          <thead>
            <tr>
              <th>Class Name</th>
              <th>Students</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($classes as $c): ?>
            <tr>
              <td>
                <div style="font-weight:700;color:#0f172a;margin-bottom:4px;"><?=htmlspecialchars($c['class_name'])?></div>
                <div style="font-size:12px;color:var(--muted);">ID: <?=$c['id']?></div>
              </td>
              <td>
                <span class="badge-count">
                  <i class="fas fa-users"></i>
                  <?=(int)$c['student_count']?> student<?=(int)$c['student_count'] !== 1 ? 's' : ''?>
                </span>
              </td>
              <td style="text-align:right;">
                <div style="display:inline-flex;gap:8px;">
                  <a href="/school_mini_system/teacher/students.php?class_id=<?=$c['id']?>" class="action-btn">
                    <i class="fas fa-users"></i> Students
                  </a>
                  <a href="/school_mini_system/teacher/attendance.php?class_id=<?=$c['id']?>" class="action-btn">
                    <i class="fas fa-clipboard-check"></i> Attendance
                  </a>
                  <a href="/school_mini_system/teacher/classes.php?delete=<?=$c['id']?>" class="action-btn danger" onclick="return confirm('Delete <?=htmlspecialchars($c['class_name'])?>?')">
                    <i class="fas fa-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

  </main>
</div>
<script>
(function() {
  const input = document.querySelector('.topbar .search input');
  const tbody = document.querySelector('.table-clean tbody');
  const thead = document.querySelector('.table-clean thead tr');
  if (!input || !tbody || !thead) return;

  const rows = Array.from(tbody.querySelectorAll('tr'));
  const colspan = thead.children.length;
  const emptyRow = document.createElement('tr');
  emptyRow.innerHTML = `<td colspan="${colspan}" class="text-center text-muted py-3">No matching classes.</td>`;
  emptyRow.style.display = 'none';
  tbody.appendChild(emptyRow);

  input.addEventListener('input', () => {
    const term = input.value.trim().toLowerCase();
    let visible = 0;
    rows.forEach(row => {
      const match = row.innerText.toLowerCase().includes(term);
      row.style.display = match ? '' : 'none';
      if (match) visible++;
    });
    emptyRow.style.display = visible === 0 ? 'table-row' : 'none';
  });
})();
</script>
</body>
</html>
