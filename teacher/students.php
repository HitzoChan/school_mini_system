<?php
// teacher/students.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('teacher');

$user = $_SESSION['user'];
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$err = $msg = '';

// Detect if student_no column exists (graceful for older DBs)
$hasStudentNo = false;
try {
  $col = $pdo->query("SHOW COLUMNS FROM students LIKE 'student_no'");
  $hasStudentNo = (bool)$col->fetch();
} catch (Throwable $e) {
  $hasStudentNo = false;
}

// fetch teacher classes for assignment dropdown
$stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE teacher_id = ?");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();

// create student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $fullname = trim($_POST['fullname'] ?? '');
    $student_no = trim($_POST['student_no'] ?? '');
    $class_assign = (int)($_POST['class_id'] ?? 0);

    if ($fullname === '') {
      $err = 'Student name required.';
    } else {
      // Check for duplicate student_no
      if ($hasStudentNo && $student_no !== '') {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_no = ?");
        $checkStmt->execute([$student_no]);
        if ($checkStmt->fetchColumn() > 0) {
          $err = 'This Student ID / LRN already exists. Please use a unique ID.';
        }
      }

      // Check for duplicate fullname
      if ($err === '') {
        $checkNameStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE fullname = ?");
        $checkNameStmt->execute([$fullname]);
        if ($checkNameStmt->fetchColumn() > 0) {
          $err = 'A student with this name already exists in the system.';
        }
      }

      if ($err === '') {
        if ($hasStudentNo) {
          $stmt = $pdo->prepare("INSERT INTO students (fullname, student_no, class_id) VALUES (?, ?, ?)");
          $stmt->execute([$fullname, $student_no ? $student_no : null, $class_assign ? $class_assign : null]);
        } else {
          $stmt = $pdo->prepare("INSERT INTO students (fullname, class_id) VALUES (?, ?)");
          $stmt->execute([$fullname, $class_assign ? $class_assign : null]);
        }
        $msg = 'Student added.';
      }
    }
}

// delete
if (isset($_GET['delete'])) {
    $sid = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$sid]);
    header('Location: '.$_SERVER['PHP_SELF'] . ($class_id ? '?class_id='.$class_id : ''));
    exit;
}

// fetch students (optionally by class)
if ($class_id) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE class_id = ? ORDER BY fullname");
    $stmt->execute([$class_id]);
} else {
    // show students of teacher's classes
    $stmt = $pdo->prepare("SELECT s.* FROM students s JOIN classes c ON s.class_id = c.id WHERE c.teacher_id = ? ORDER BY s.fullname");
    $stmt->execute([$user['id']]);
}
$students = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Students</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root { --accent:#2f6fa3; --accent-2:#1e3c72; --muted:#6b7280; --border:#dbe6f3; }
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family:"Segoe UI",system-ui,-apple-system,sans-serif;
      color:#0f172a;
      background:linear-gradient(180deg,#e5f1ff 0%, #f3f7ff 60%, #f8fbff 100%);
      min-height:100vh;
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
    .btn-gradient{background:linear-gradient(120deg,var(--accent) 0%,var(--accent-2) 100%);color:#fff;border:none;border-radius:12px;padding:10px 16px;font-weight:700;box-shadow:0 10px 24px rgba(37,99,235,0.2);transition:transform .15s ease, box-shadow .15s ease;}
    .btn-gradient:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(37,99,235,0.26);}
    .table-modern thead th{border:none;background:#f8fafc;color:#475569;text-transform:uppercase;font-size:12px;letter-spacing:0.04em;}
    .table-modern tbody tr:hover{background:#f1f5f9;}
    .toast{position:fixed;top:18px;right:18px;z-index:1200;min-width:320px;border-radius:12px;border:1px solid #e2e8f0;padding:14px 18px;font-weight:700;box-shadow:0 10px 30px rgba(15,23,42,0.18);animation:fadeIn .25s ease;}
    .toast.success{background:#ecfeff;color:#0f172a;border-color:#a5f3fc;}
    .toast.error{background:#fef2f2;color:#991b1b;border-color:#fecdd3;}
    @keyframes fadeIn{from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:translateY(0);}}
    .chip{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:#e0f2fe;color:#075985;font-weight:700;font-size:12px;}
    .ghost-btn { border:1px solid #e2e8f0; background:#fff; color:#111827; border-radius:10px; padding:9px 12px; font-weight:600; }
    .ghost-btn:hover { border-color: var(--accent); color: var(--accent); }
  </style>
</head>
<body>
  <script>
  window.addEventListener('DOMContentLoaded', ()=>{
    document.querySelectorAll('.toast').forEach(t=>{
      setTimeout(()=>{t.style.opacity='0';t.style.pointerEvents='none';},3200);
      setTimeout(()=>{t.remove();},3800);
    });
  });
  </script>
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
    <a href="/school_mini_system/teacher/attendance.php"><i class="fas fa-clipboard-list"></i> Attendance</a>
    <a href="/school_mini_system/teacher/grades.php"><i class="fas fa-star"></i> Grades</a>
    <a class="active" href="/school_mini_system/teacher/students.php"><i class="fas fa-users"></i> Students</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Students <?= $class_id ? '— ' . htmlspecialchars((array_values(array_filter($classes, fn($c)=>$c['id']==$class_id))[0]['class_name'] ?? '')) : '' ?></p>
        <p class="muted mb-0">Add learners and manage rosters without leaving this view.</p>
      </div>
      <div style="display:flex;align-items:center;gap:14px;">
        <div class="search">
          <i class="fas fa-search" style="color:#9ca3af"></i>
          <input placeholder="Search students..." style="border:none;outline:none;background:transparent;min-width:160px;">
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
    <?php if ($msg): ?><div class="toast success mb-3" id="toast-success-teacher"><?=$msg?></div><?php endif; ?>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Add</p>
          <h5 class="card-title mb-0">New Student</h5>
        </div>
        <span class="chip"><i class="fas fa-users"></i> <?=count($students)?> listed</span>
      </div>
      <form method="POST" class="row g-3 align-items-end">
        <input type="hidden" name="action" value="create">
        <div class="col-md-4"><label class="form-label">Student name</label><input name="fullname" class="form-control" placeholder="Full name" required></div>
        <?php if ($hasStudentNo): ?>
          <div class="col-md-3"><label class="form-label">Student No</label><input name="student_no" class="form-control" placeholder="Optional"></div>
        <?php endif; ?>
        <div class="col-md-3">
          <label class="form-label">Assign to class</label>
          <select name="class_id" class="form-select">
            <option value="">No class (optional)</option>
            <?php foreach($classes as $c): ?>
              <option value="<?=$c['id']?>" <?=($class_id && $class_id==$c['id'])?'selected':''?>><?=htmlspecialchars($c['class_name'])?></option>
            <?php endforeach;?>
          </select>
        </div>
        <div class="col-md-<?= $hasStudentNo ? '2' : '3' ?> d-grid"><button class="btn-gradient" type="submit"><i class="fas fa-plus me-1"></i> Add</button></div>
      </form>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Roster</p>
          <h5 class="card-title mb-0">Students list</h5>
        </div>
        <?php if ($class_id): ?><span class="chip"><i class="fas fa-layer-group"></i> Filtered</span><?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="table table-modern align-middle mb-0">
          <thead><tr><th style="width:70px">#</th><th>Name</th><?php if ($hasStudentNo): ?><th>Student No</th><?php endif; ?><th>Class</th><th style="width:120px">Action</th></tr></thead>
          <tbody>
            <?php foreach($students as $s): ?>
            <tr>
              <td class="fw-semibold"><?=htmlspecialchars($s['id'])?></td>
              <td><?=htmlspecialchars($s['fullname'])?></td>
              <?php if ($hasStudentNo): ?><td><?=htmlspecialchars($s['student_no'])?></td><?php endif; ?>
              <td>
                <?php
                  if ($s['class_id']) {
                      $c = $pdo->prepare("SELECT class_name FROM classes WHERE id = ?");
                      $c->execute([$s['class_id']]);
                      echo htmlspecialchars($c->fetchColumn());
                  } else echo '-';
                ?>
              </td>
              <td>
                <a href="?delete=<?=$s['id']?>" class="ghost-btn text-danger" onclick="return confirm('Delete student?')"><i class="fas fa-trash"></i></a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>
<script>
(function() {
  const input = document.querySelector('.topbar .search input');
  const tbody = document.querySelector('table.table-modern tbody');
  const thead = document.querySelector('table.table-modern thead tr');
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
