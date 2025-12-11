<?php
// teacher/grades.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('teacher');

$user = $_SESSION['user'];
$msg = $err = '';

// teacher classes for dropdown
$stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE teacher_id = ?");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();

$class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : (isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0);
$students = [];
$grades = [];

// Schema detection for compatibility (created_at, teacher_id, term)
$hasCreatedAt = false;
$hasTeacherId = false;
$hasTerm = false;
$hasTitle = false;
$hasGrade = false;
try {
  $c1 = $pdo->query("SHOW COLUMNS FROM grades LIKE 'created_at'");
  $hasCreatedAt = (bool)$c1->fetch();
  $c2 = $pdo->query("SHOW COLUMNS FROM grades LIKE 'teacher_id'");
  $hasTeacherId = (bool)$c2->fetch();
  $c3 = $pdo->query("SHOW COLUMNS FROM grades LIKE 'term'");
  $hasTerm = (bool)$c3->fetch();
  $c4 = $pdo->query("SHOW COLUMNS FROM grades LIKE 'title'");
  $hasTitle = (bool)$c4->fetch();
  $c5 = $pdo->query("SHOW COLUMNS FROM grades LIKE 'grade'");
  $hasGrade = (bool)$c5->fetch();
} catch (Throwable $e) {
  $hasCreatedAt = false;
  $hasTeacherId = false;
  $hasTerm = false;
  $hasTitle = false;
  $hasGrade = false;
}

if ($class_id) {
    $stmt = $pdo->prepare("SELECT id, fullname FROM students WHERE class_id = ? ORDER BY fullname");
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grade'])) {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $grade_val = trim($_POST['grade'] ?? '');
        $term = trim($_POST['term'] ?? '');

        if ($student_id === 0) {
          $err = 'Student is required.';
        } elseif ($hasTitle && $title === '') {
          $err = 'Title is required.';
        } else {
          $gradeValue = $hasGrade ? ($grade_val !== '' ? $grade_val : null) : null;
          $termValue = $hasTerm ? ($term ?: null) : null;

          // Build dynamic insert based on available columns
          $cols = ['student_id','class_id'];
          $vals = [$student_id, $class_id];
          if ($hasTeacherId) { $cols[] = 'teacher_id'; $vals[] = $user['id']; }
          if ($hasTitle) { $cols[] = 'title'; $vals[] = $title; }
          if ($hasGrade) { $cols[] = 'grade'; $vals[] = $gradeValue; }
          if ($hasTerm) { $cols[] = 'term'; $vals[] = $termValue; }

          $placeholders = implode(',', array_fill(0, count($cols), '?'));
          $colList = implode(',', $cols);
          $sql = "INSERT INTO grades ($colList) VALUES ($placeholders)";
          $stmt = $pdo->prepare($sql);
          $stmt->execute($vals);
          $msg = 'Grade saved.';
        }
    }

        $orderClause = $hasCreatedAt ? 'g.created_at DESC' : 'g.id DESC';
        $stmt = $pdo->prepare("SELECT g.*, s.fullname FROM grades g JOIN students s ON g.student_id = s.id WHERE g.class_id = ? ORDER BY $orderClause");
        $stmt->execute([$class_id]);
    $grades = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Grades</title>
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
    <a href="/school_mini_system/teacher/attendance.php"><i class="fas fa-clipboard-list"></i> Attendance</a>
    <a class="active" href="/school_mini_system/teacher/grades.php"><i class="fas fa-star"></i> Grades</a>
    <a href="/school_mini_system/teacher/students.php"><i class="fas fa-users"></i> Students</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Grades</p>
        <p class="muted mb-0">Capture assessments in one calm view.</p>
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
          <p class="muted mb-1">Filter</p>
          <h5 class="card-title mb-0">Choose a class</h5>
        </div>
        <span class="chip"><i class="fas fa-chalkboard-teacher"></i> <?=count($classes)?> classes</span>
      </div>
      <form method="POST" class="row g-3 align-items-end">
        <div class="col-md-6">
          <label class="form-label">Class</label>
          <select name="class_id" class="form-select" onchange="this.form.submit()">
            <option value="">Select class...</option>
            <?php foreach($classes as $c): ?>
              <option value="<?=$c['id']?>" <?=($class_id==$c['id']?'selected':'')?>><?=htmlspecialchars($c['class_name'])?></option>
            <?php endforeach;?>
          </select>
        </div>
      </form>
    </div>

    <?php if ($class_id): ?>
    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Add Grade</p>
          <h5 class="card-title mb-0">Quick entry</h5>
        </div>
        <span class="chip"><i class="fas fa-users"></i> <?=count($students)?> students</span>
      </div>
      <form method="POST" class="row g-3 align-items-end mb-3">
        <input type="hidden" name="class_id" value="<?=$class_id?>">
        <div class="col-md-3">
          <label class="form-label">Student</label>
          <select name="student_id" class="form-select">
            <?php foreach($students as $s): ?><option value="<?=$s['id']?>"><?php echo htmlspecialchars($s['fullname'])?></option><?php endforeach;?>
          </select>
        </div>
        <?php if ($hasTitle): ?>
        <div class="col-md-3">
          <label class="form-label">Title</label>
          <input name="title" class="form-control" placeholder="e.g. Midterm Exam" required>
        </div>
        <?php endif; ?>
        <?php if ($hasGrade): ?>
        <div class="col-md-2">
          <label class="form-label">Grade</label>
          <input name="grade" class="form-control" placeholder="95">
        </div>
        <?php endif; ?>
        <div class="col-md-2">
          <label class="form-label">Term</label>
          <select name="term" class="form-select">
            <option value="">Select term...</option>
            <option value="Prelim">Prelim</option>
            <option value="Midterm">Midterm</option>
            <option value="Pre-Final">Pre-Final</option>
            <option value="Final">Final</option>
            <option value="Semester">Semester Grade</option>
          </select>
        </div>
        <div class="col-md-2 d-grid">
          <button name="save_grade" class="btn-gradient" type="submit">Save</button>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-modern align-middle mb-0">
          <thead><tr><th>Student</th><?php if ($hasTitle): ?><th>Title</th><?php endif; ?><?php if ($hasGrade): ?><th>Grade</th><?php endif; ?><?php if ($hasTerm): ?><th>Term</th><?php endif; ?><?php if ($hasCreatedAt): ?><th>Date</th><?php endif; ?></tr></thead>
          <tbody>
            <?php if (!$grades): ?>
              <tr><td colspan="<?= 1 + ($hasTitle ? 1 : 0) + ($hasGrade ? 1 : 0) + ($hasTerm ? 1 : 0) + ($hasCreatedAt ? 1 : 0) ?>" class="text-center text-muted py-4">No grades yet for this class.</td></tr>
            <?php else: foreach($grades as $g): ?>
            <tr>
              <td><?=htmlspecialchars($g['fullname'])?></td>
              <?php if ($hasTitle): ?><td><?=htmlspecialchars($g['title'])?></td><?php endif; ?>
              <?php if ($hasGrade): ?><td><?=htmlspecialchars($g['grade'])?></td><?php endif; ?>
              <?php if ($hasTerm): ?><td><?=htmlspecialchars($g['term'])?></td><?php endif; ?>
              <?php if ($hasCreatedAt): ?><td><?=htmlspecialchars($g['created_at'])?></td><?php endif; ?>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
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
  emptyRow.innerHTML = `<td colspan="${colspan}" class="text-center text-muted py-3">No matching grades.</td>`;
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
