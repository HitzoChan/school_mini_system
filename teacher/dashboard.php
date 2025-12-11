<?php
// teacher/dashboard.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('teacher');

$user = $_SESSION['user'];

// total students for this teacher (via classes -> students)
$stmt = $pdo->prepare("
  SELECT COUNT(s.id) 
  FROM students s
  WHERE s.class_id IN (SELECT id FROM classes WHERE teacher_id = ?)
");
$stmt->execute([$user['id']]);
$totalStudents = (int)$stmt->fetchColumn();

// classes count
$stmt = $pdo->prepare("SELECT id, class_name FROM classes WHERE teacher_id = ?");
$stmt->execute([$user['id']]);
$classes = $stmt->fetchAll();
$classesCount = count($classes);

// Per-class attendance for today
$classAttendance = [];
foreach ($classes as $class) {
  $classAttendance[$class['id']] = ['class_name' => $class['class_name'], 'present' => 0, 'absent' => 0, 'total' => 0];
}

// Attendance snapshot for today (latest row per student)
$presentToday = 0;
$absentToday = 0;
$dateCols = ['attend_date', 'attendance_date', 'date', 'created_at'];
$dateCol = null;
foreach ($dateCols as $col) {
  $c = $pdo->prepare("SHOW COLUMNS FROM attendance LIKE ?");
  $c->execute([$col]);
  if ($c->fetch()) { $dateCol = $col; break; }
}
if ($dateCol) {
  $dateExpr = $dateCol === 'created_at' ? "DATE($dateCol)" : $dateCol;
  $today = date('Y-m-d');
  $latestSql = "SELECT MAX(id) FROM attendance
                WHERE (teacher_id = ? OR class_id IN (SELECT id FROM classes WHERE teacher_id = ?))
                  AND $dateExpr = ?
                GROUP BY student_id";
  $sql = "SELECT class_id, status, COUNT(*) as cnt FROM attendance WHERE id IN ($latestSql) GROUP BY class_id, status";
  $s = $pdo->prepare($sql);
  $s->execute([$user['id'], $user['id'], $today]);
  foreach ($s->fetchAll() as $row) {
    $status = strtolower((string)$row['status']);
    $cid = (int)$row['class_id'];
    if (isset($classAttendance[$cid])) {
      if ($status === 'absent') {
        $absentToday += (int)$row['cnt'];
        $classAttendance[$cid]['absent'] += (int)$row['cnt'];
      } else {
        $presentToday += (int)$row['cnt'];
        $classAttendance[$cid]['present'] += (int)$row['cnt'];
      }
      $classAttendance[$cid]['total'] = $classAttendance[$cid]['present'] + $classAttendance[$cid]['absent'];
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Teacher Dashboard</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* Calm light palette for reduced eye strain */
:root { --accent:#2f6fa3; --accent-2:#1e3c72; --muted:#6b7280; --border:#dbe6f3; }
*{box-sizing:border-box}
body{
  margin:0;
  font-family:"Segoe UI",system-ui,-apple-system,sans-serif;
  background:linear-gradient(180deg,#e5f1ff 0%, #f3f7ff 60%, #f8fbff 100%);
  min-height:100vh;
  color:#0f172a;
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
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-bottom:18px;}
.stat-card{background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;padding:18px;box-shadow:0 10px 24px rgba(15,23,42,0.08);display:flex;justify-content:space-between;align-items:center;}
.stat-label{color:var(--muted);font-size:13px;}
.stat-value{font-size:30px;font-weight:800;}
.chip{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:#e0f2fe;color:#075985;font-weight:700;font-size:12px;}
.card{
  background:#ffffff;
  border:1px solid #e5e7eb;
  border-radius:16px;
  box-shadow:0 12px 28px rgba(15,23,42,0.1);
  padding:18px;
  margin-bottom:18px;
}
.card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
.chart-container{height:320px;}
.title{color:#0f172a;font-weight:800;letter-spacing:-0.4px;margin:0 0 4px;}
.subtitle{color:#4b5563;margin:0 0 12px;}
.class-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;}
.class-att-card{background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:14px;display:flex;align-items:center;gap:12px;transition:all .15s ease;}
.class-att-card:hover{background:#fff;box-shadow:0 4px 12px rgba(15,23,42,0.08);}
.class-chart{width:70px;height:70px;flex-shrink:0;}
.class-info{flex:1;min-width:0;}
.class-name{font-weight:700;font-size:14px;color:#0f172a;margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.class-stats{display:flex;gap:10px;font-size:12px;}
.class-stat{display:flex;align-items:center;gap:4px;}
.class-stat.present{color:#16a34a;}
.class-stat.absent{color:#ef4444;}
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
    <a class="active" href="/school_mini_system/teacher/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <a href="/school_mini_system/teacher/classes.php"><i class="fas fa-layer-group"></i> My Classes</a>
    <a href="/school_mini_system/teacher/attendance.php"><i class="fas fa-clipboard-list"></i> Attendance</a>
    <a href="/school_mini_system/teacher/grades.php"><i class="fas fa-star"></i> Grades</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="title">Welcome back, <?=htmlspecialchars($user['fullname'])?>! 👋</p>
        <p class="subtitle mb-0">Quick pulse on your classes today.</p>
      </div>
      <div style="display:flex;align-items:center;gap:14px;">
        <div class="search">
          <i class="fas fa-search" style="color:#9ca3af"></i>
          <input placeholder="Search students, classes..." style="border:none;outline:none;background:transparent;min-width:160px;">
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

    <div class="stat-grid">
      <div class="stat-card">
        <div>
          <div class="stat-label">Total Students</div>
          <div class="stat-value"><?=$totalStudents?></div>
        </div>
        <span class="chip"><i class="fas fa-users"></i> Roster</span>
      </div>
      <div class="stat-card">
        <div>
          <div class="stat-label">Your Classes</div>
          <div class="stat-value"><?=$classesCount?></div>
        </div>
        <span class="chip" style="background:#ecfeff;color:#0ea5e9"><i class="fas fa-chalkboard-teacher"></i> Active</span>
      </div>
      <div class="stat-card">
        <div>
          <div class="stat-label">Present Today</div>
          <div class="stat-value" style="color:#16a34a;"><?=$presentToday?></div>
        </div>
        <span class="chip" style="background:#dcfce7;color:#166534"><i class="fas fa-check-circle"></i> Present</span>
      </div>
      <div class="stat-card">
        <div>
          <div class="stat-label">Absent Today</div>
          <div class="stat-value" style="color:#ef4444;"><?=$absentToday?></div>
        </div>
        <span class="chip" style="background:#fee2e2;color:#b91c1c"><i class="fas fa-times-circle"></i> Absent</span>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h5 class="mb-0" style="font-weight:700;">Today's Attendance by Class</h5>
        <div class="chip"><i class="fas fa-layer-group"></i> Per Section</div>
      </div>
      <?php if (empty($classAttendance)): ?>
        <p class="text-center text-muted py-3">No classes available.</p>
      <?php else: ?>
        <div class="class-grid">
          <?php foreach($classAttendance as $cid => $data): ?>
          <div class="class-att-card">
            <div class="class-chart">
              <canvas id="classChart<?=$cid?>"></canvas>
            </div>
            <div class="class-info">
              <div class="class-name" title="<?=htmlspecialchars($data['class_name'])?>"><?=htmlspecialchars($data['class_name'])?></div>
              <div class="class-stats">
                <div class="class-stat present"><i class="fas fa-check-circle"></i> <?=$data['present']?></div>
                <div class="class-stat absent"><i class="fas fa-times-circle"></i> <?=$data['absent']?></div>
                <span style="color:var(--muted);">of <?=$data['total']?></span>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header">
        <h5 class="mb-0" style="font-weight:700;">Weekly Attendance Overview</h5>
        <div class="chip"><i class="fas fa-chart-column"></i> Live</div>
      </div>
      <div class="chart-container">
        <canvas id="attendanceChart"></canvas>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Per-class doughnut charts
const classData = <?=json_encode($classAttendance)?>;
for (const [classId, data] of Object.entries(classData)) {
  const ctx = document.getElementById(`classChart${classId}`);
  if (ctx) {
    new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: ['Present', 'Absent'],
        datasets: [{
          data: [data.present, data.absent],
          backgroundColor: ['#48bb78', '#f56565'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: { display: false },
          tooltip: { enabled: true }
        },
        cutout: '65%'
      }
    });
  }
}

// Weekly overview bar chart
fetch('/school_mini_system/teacher/attendance_data.php', { credentials: 'same-origin' })
  .then(async r => {
    if (!r.ok) throw new Error('Attendance data request failed: ' + r.status);
    return r.json();
  })
  .then(d => {
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    const totalStudents = <?=$totalStudents?>;
    const maxCount = Math.max(...d.present, ...d.absent, totalStudents, 1);
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: d.labels,
        datasets: [
          { label: 'Present', data: d.present, backgroundColor: '#48bb78', borderRadius: 8 },
          { label: 'Absent',  data: d.absent,  backgroundColor: '#f56565', borderRadius: 8 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            suggestedMax: maxCount + 1,
            ticks: { stepSize: 1, precision: 0 }
          }
        }
      }
    });
  })
  .catch(e => {
    console.error(e);
  });
</script>
</body>
</html>
