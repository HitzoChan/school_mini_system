<?php
// teacher/attendance.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('teacher');
$user = $_SESSION['user'];
$msg = $err = '';

// Schema detection for attend_date and created_at
$hasAttendDate = false;
$hasCreatedAt = false;
try {
  $c1 = $pdo->query("SHOW COLUMNS FROM attendance LIKE 'attend_date'");
  $hasAttendDate = (bool)$c1->fetch();
  $c2 = $pdo->query("SHOW COLUMNS FROM attendance LIKE 'created_at'");
  $hasCreatedAt = (bool)$c2->fetch();
} catch (Throwable $e) {
  $hasAttendDate = false;
  $hasCreatedAt = false;
}

// teacher's classes
$stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE teacher_id = ?");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();

$class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : (isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0);
$att_date = $_POST['attend_date'] ?? date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
  $class_id = (int)$_POST['class_id'];
  $att_date = $_POST['attend_date'];
  $students_status = $_POST['status'] ?? [];

  foreach ($students_status as $student_id => $status) {
    $cols = ['student_id','class_id','teacher_id','status'];
    $vals = [(int)$student_id, $class_id, $user['id'], $status];
    if ($hasAttendDate) { $cols[] = 'attend_date'; $vals[] = $att_date; }

    $colList = implode(',', $cols);
    $placeholders = implode(',', array_fill(0, count($cols), '?'));
    $dupUpdates = 'status = VALUES(status)' . ($hasCreatedAt ? ', created_at = CURRENT_TIMESTAMP' : '');
    $sql = "INSERT INTO attendance ($colList) VALUES ($placeholders) ON DUPLICATE KEY UPDATE $dupUpdates";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($vals);
  }
  $msg = 'Attendance saved.';
}

$students = [];
$attMap = [];
if ($class_id) {
    $stmt = $pdo->prepare("SELECT id, fullname FROM students WHERE class_id = ? ORDER BY fullname");
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll();

    if ($hasAttendDate) {
      $stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE class_id = ? AND attend_date = ?");
      $stmt->execute([$class_id, $att_date]);
      foreach ($stmt->fetchAll() as $r) {
        $attMap[$r['student_id']] = $r['status'];
      }
    } else {
      // Fallback: use latest rows per student for this class
      $orderCol = $hasCreatedAt ? 'created_at' : 'id';
      $stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE class_id = ? ORDER BY $orderCol DESC");
      $stmt->execute([$class_id]);
      foreach ($stmt->fetchAll() as $r) {
        if (!isset($attMap[$r['student_id']])) {
          $attMap[$r['student_id']] = $r['status'];
        }
      }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Attendance</title>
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
      border-right:1px solid var(--border);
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
      border:1px solid var(--border);
      padding:12px 18px;
      border-radius:14px;
      box-shadow:0 8px 20px rgba(15,23,42,0.08);
      margin-bottom:22px;
    }
    .search{display:flex;align-items:center;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:8px 12px;}
    .avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent-2));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;}
    .card{
      background:#ffffff;
      border:1px solid var(--border);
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
    .toast { border-radius: 12px; border: 1px solid #e2e8f0; padding: 10px 14px; font-weight: 600; }
    .toast.success { background: #ecfeff; color: #0f172a; border-color: #a5f3fc; }
    .toast.error { background: #fef2f2; color: #991b1b; border-color: #fecdd3; }
    .chip{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:#e0f2fe;color:#075985;font-weight:700;font-size:12px;}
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
    <a href="/school_mini_system/teacher/classes.php"><i class="fas fa-layer-group"></i> My Classes</a>
    <a class="active" href="/school_mini_system/teacher/attendance.php"><i class="fas fa-clipboard-list"></i> Attendance</a>
    <a href="/school_mini_system/teacher/grades.php"><i class="fas fa-star"></i> Grades</a>
    <a href="/school_mini_system/teacher/students.php"><i class="fas fa-users"></i> Students</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Attendance</p>
        <p class="muted mb-0">Mark presence without leaving this page.</p>
      </div>
      <div style="display:flex;align-items:center;gap:14px;">
        <div class="search">
          <i class="fas fa-search" style="color:#9ca3af"></i>
          <input placeholder="Search..." style="border:none;outline:none;background:transparent;min-width:160px;">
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

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Filters</p>
          <h5 class="card-title mb-0">Select class and date</h5>
        </div>
        <span class="chip"><i class="fas fa-calendar-day"></i> <?=htmlspecialchars($att_date)?></span>
      </div>
      <form method="POST" class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label">Class</label>
          <select name="class_id" class="form-select" onchange="this.form.submit()">
            <option value="">Select class...</option>
            <?php foreach($classes as $c): ?>
              <option value="<?=$c['id']?>" <?=($class_id==$c['id']?'selected':'')?>><?=htmlspecialchars($c['class_name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Date</label>
          <input type="date" name="attend_date" class="form-control" value="<?=htmlspecialchars($att_date)?>" onchange="this.form.submit()">
        </div>
        <div class="col-md-3 d-grid">
          <button type="submit" class="btn-gradient">Refresh</button>
        </div>
      </form>
    </div>

    <?php if ($class_id): ?>
    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Roster</p>
          <h5 class="card-title mb-0">Students in class</h5>
        </div>
        <span class="chip"><i class="fas fa-users"></i> <?=count($students)?> students</span>
      </div>
      <form method="POST">
        <input type="hidden" name="class_id" value="<?=$class_id?>">
        <input type="hidden" name="attend_date" value="<?=htmlspecialchars($att_date)?>">
        <div class="table-responsive">
          <table class="table table-modern align-middle mb-3">
            <thead><tr><th style="width:70px">#</th><th>Student</th><th style="width:220px">Status</th></tr></thead>
            <tbody>
              <?php if (!$students): ?>
                <tr><td colspan="3" class="text-center text-muted py-4">No students in this class.</td></tr>
              <?php else: foreach($students as $s): 
                $cur = $attMap[$s['id']] ?? 'Present';
              ?>
              <tr>
                <td class="fw-semibold"><?=htmlspecialchars($s['id'])?></td>
                <td><?=htmlspecialchars($s['fullname'])?></td>
                <td>
                  <select name="status[<?=$s['id']?>]" class="form-select">
                    <option value="Present" <?= $cur==='Present' ? 'selected' : '' ?>>Present</option>
                    <option value="Absent" <?= $cur==='Absent' ? 'selected' : '' ?>>Absent</option>
                    <option value="Late" <?= $cur==='Late' ? 'selected' : '' ?>>Late</option>
                  </select>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <div class="d-flex justify-content-end">
          <button name="save_attendance" class="btn-gradient">Save Attendance</button>
        </div>
      </form>
    </div>
    <?php endif; ?>

  </main>
</div>
<script>
(function() {
  const input = document.querySelector('.topbar .search input');
  const table = document.querySelector('.table-modern');
  const tbody = table ? table.querySelector('tbody') : null;
  const thead = table ? table.querySelector('thead tr') : null;
  if (!input || !tbody || !thead) return;

  const rows = Array.from(tbody.querySelectorAll('tr'));
  const colspan = thead.children.length;
  const emptyRow = document.createElement('tr');
  emptyRow.innerHTML = `<td colspan="${colspan}" class="text-center text-muted py-3">No matching students.</td>`;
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
