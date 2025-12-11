<?php
// registrar/enrollment.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('registrar');

$user = $_SESSION['user'];
$msg = '';
$err = '';

// Get selected class from form or URL
$selected_class = isset($_POST['class_id']) ? (int)$_POST['class_id'] : (isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0);

// Fetch all students and classes
$stmt = $pdo->query("SELECT id, fullname, class_id FROM students ORDER BY fullname");
$allStudents = $stmt->fetchAll();

$stmt = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name");
$classes = $stmt->fetchAll();

// Pre-select student if coming from student_records
$selected_student = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Handle enrollment update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id'])) {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $class_id = $_POST['class_id'] ?? null;

    if ($student_id === 0) {
        $err = 'Please select a student.';
    } elseif (!$class_id) {
        $err = 'Please select a class.';
    } else {
        // Check if student is already enrolled in the same class
        $checkStmt = $pdo->prepare("SELECT class_id FROM students WHERE id = ?");
        $checkStmt->execute([$student_id]);
        $currentClass = $checkStmt->fetchColumn();
        
        if ($currentClass == $class_id) {
          $err = 'This student is already enrolled in the selected class.';
        } else {
          // fetch names for notice
          $studentName = $pdo->prepare("SELECT fullname FROM students WHERE id = ?");
          $studentName->execute([$student_id]);
          $studentFullname = $studentName->fetchColumn();

          $className = $pdo->prepare("SELECT class_name FROM classes WHERE id = ?");
          $className->execute([$class_id]);
          $selectedClassName = $className->fetchColumn();

          $stmt = $pdo->prepare("UPDATE students SET class_id = ? WHERE id = ?");
          $stmt->execute([$class_id, $student_id]);

          $msg = $studentFullname && $selectedClassName
            ? $studentFullname . ' was successfully enrolled in ' . $selectedClassName . '.'
            : 'Student successfully enrolled in the class.';
          // Keep the selected class after submission
          $selected_class = $class_id;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Enrollment</title>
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
    .btn-gradient { background:linear-gradient(120deg, var(--accent) 0%, var(--accent-2) 100%); color:#fff; border:none; border-radius:12px; padding:10px 16px; font-weight:700; }
    .toast { border-radius: 12px; border: 1px solid #e2e8f0; padding: 10px 14px; font-weight: 600; }
    .toast.success { background: #ecfeff; color: #0f172a; border-color: #a5f3fc; }
    .toast.error { background: #fef2f2; color: #991b1b; border-color: #fecdd3; }
    
    /* Enhanced form styling */
    .form-label {
      font-weight: 600;
      color: #1f2937;
      margin-bottom: 8px;
      font-size: 14px;
      letter-spacing: 0.3px;
    }
    .form-control, .form-select {
      border: 1.5px solid #d1d5db;
      border-radius: 10px;
      padding: 11px 14px;
      font-size: 14px;
      transition: all 0.2s ease;
      background-color: #ffffff;
      color: #111827;
    }
    .form-control::placeholder {
      color: #9ca3af;
    }
    .form-control:focus, .form-select:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(47, 111, 163, 0.1);
      outline: none;
      background-color: #ffffff;
    }
    .form-select {
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%232f6fa3' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
      background-position: right 10px center;
      background-repeat: no-repeat;
      background-size: 16px;
      padding-right: 36px;
      appearance: none;
    }
    
    /* Enhanced stat cards */
    .stat-card {
      background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
      border-radius: 14px;
      padding: 22px;
      text-align: center;
      border: 1px solid #e5e7eb;
      transition: all 0.3s ease;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
    }
    .stat-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 24px rgba(47, 111, 163, 0.12);
      border-color: rgba(47, 111, 163, 0.2);
    }
    .stat-card .stat-label {
      font-size: 13px;
      color: var(--muted);
      margin-bottom: 10px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    .stat-card .stat-value {
      font-size: 32px;
      font-weight: 800;
      color: var(--accent);
      line-height: 1;
    }
    .stat-card .stat-icon {
      font-size: 28px;
      margin-bottom: 12px;
      opacity: 0.7;
    }
    .stat-card.success .stat-value {
      color: #16a34a;
    }
    .stat-card.success .stat-icon {
      color: #16a34a;
    }
    .stat-card.danger .stat-value {
      color: #ef4444;
    }
    .stat-card.danger .stat-icon {
      color: #ef4444;
    }
    .stat-card.info .stat-value {
      color: var(--accent);
    }
    .stat-card.info .stat-icon {
      color: var(--accent);
    }
    .stat-card.warning .stat-value {
      color: #f59e0b;
    }
    .stat-card.warning .stat-icon {
      color: #f59e0b;
    }
    
    /* Enhanced step process styling */
    .step-container {
      background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
      border: 2px dashed #d1d5db;
      border-radius: 14px;
      padding: 20px;
      margin-bottom: 20px;
      transition: all 0.3s ease;
    }
    .step-container.active {
      border-color: var(--accent);
      border-style: solid;
      background: linear-gradient(135deg, #e5f1ff 0%, #ffffff 100%);
      box-shadow: 0 4px 16px rgba(47, 111, 163, 0.1);
    }
    .step-label {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: linear-gradient(135deg, var(--accent), var(--accent-2));
      color: white;
      padding: 6px 14px;
      border-radius: 20px;
      font-weight: 700;
      font-size: 13px;
      margin-bottom: 14px;
      box-shadow: 0 4px 12px rgba(47, 111, 163, 0.3);
    }
    .step-label i {
      font-size: 14px;
    }
    .step-divider {
      display: flex;
      align-items: center;
      margin: 25px 0;
      gap: 15px;
    }
    .step-divider::before,
    .step-divider::after {
      content: '';
      flex: 1;
      height: 2px;
      background: linear-gradient(90deg, transparent, #d1d5db, transparent);
    }
    .step-divider-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--accent), var(--accent-2));
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 18px;
      box-shadow: 0 4px 12px rgba(47, 111, 163, 0.3);
    }
    .empty-prompt {
      text-align: center;
      padding: 40px 20px;
      color: var(--muted);
      background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%);
      border-radius: 14px;
      border: 2px dashed #e5e7eb;
    }
    .empty-prompt i {
      font-size: 48px;
      margin-bottom: 16px;
      opacity: 0.4;
      color: var(--accent);
    }
    .empty-prompt p {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
    }
    select.form-select option {
      padding: 10px;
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
    <a class="active" href="/school_mini_system/registrar/enrollment.php"><i class="fas fa-id-card"></i> Enrollment</a>
    <a href="/school_mini_system/registrar/account_requests.php"><i class="fas fa-user-check"></i> Account Requests</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Enrollment Management</p>
        <p class="muted mb-0">Assign students to classes</p>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        <div class="avatar"><?=htmlspecialchars(substr($user['fullname'],0,2))?></div>
        <div>
          <div style="font-weight:700;"><?=htmlspecialchars($user['fullname'])?></div>
          <div style="color:#9ca3af;font-size:12px;">Registrar</div>
        </div>
      </div>
    </div>

    <?php if ($err): ?><div class="toast error mb-3"><?=$err?></div><?php endif; ?>
    <?php if ($msg): ?><div class="toast success mb-3"><?=$msg?></div><?php endif; ?>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Class Assignment</p>
          <h5 class="card-title">Enroll Student</h5>
        </div>
        <span class="chip"><i class="fas fa-id-card"></i> Two-Step Process</span>
      </div>
      
      <!-- Step 1: Select Class -->
      <div class="step-container <?=$selected_class ? '' : 'active'?>">
        <div class="step-label">
          <i class="fas fa-layer-group"></i>
          <span>STEP 1: SELECT CLASS</span>
        </div>
        <form method="POST" class="row g-3">
          <div class="col-md-10">
            <label class="form-label">Choose the class to enroll students into <span style="color:#ef4444;">*</span></label>
            <select name="class_id" class="form-select" onchange="this.form.submit()">
              <option value="">-- Select a class --</option>
              <?php foreach($classes as $c): ?>
                <option value="<?=$c['id']?>" <?=($selected_class === $c['id'] ? 'selected' : '')?>><?=htmlspecialchars($c['class_name'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2" style="display:flex;align-items:flex-end;">
            <button type="submit" class="btn-gradient" style="width:100%;"><i class="fas fa-arrow-right me-2"></i>Next</button>
          </div>
        </form>
      </div>

      <?php if ($selected_class): ?>
      <div class="step-divider">
        <div class="step-divider-icon">
          <i class="fas fa-arrow-down"></i>
        </div>
      </div>
      
      <!-- Step 2: Select Student -->
      <div class="step-container active">
        <div class="step-label">
          <i class="fas fa-user-plus"></i>
          <span>STEP 2: SELECT STUDENT</span>
        </div>
        <?php 
          // Filter students: exclude those already in the selected class
          $availableStudents = array_filter($allStudents, function($s) use ($selected_class) {
            return $s['class_id'] != $selected_class;
          });
        ?>
        <?php if (!empty($availableStudents)): ?>
        <form method="POST" class="row g-3">
          <input type="hidden" name="class_id" value="<?=$selected_class?>">
          <div class="col-md-10">
            <label class="form-label">Choose student to enroll <span style="color:#ef4444;">*</span></label>
            <select name="student_id" class="form-select" required>
              <option value="">-- Select a student --</option>
              <?php foreach($availableStudents as $s): 
                $currentClassInfo = '';
                if ($s['class_id']) {
                  $classStmt = $pdo->prepare("SELECT class_name FROM classes WHERE id = ?");
                  $classStmt->execute([$s['class_id']]);
                  $className = $classStmt->fetchColumn();
                  $currentClassInfo = $className ? ' 📍 Currently in: ' . htmlspecialchars($className) : '';
                } else {
                  $currentClassInfo = ' ⭕ Not enrolled';
                }
              ?>
                <option value="<?=$s['id']?>"><?=htmlspecialchars($s['fullname'])?><?=$currentClassInfo?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2" style="display:flex;align-items:flex-end;">
            <button type="submit" class="btn-gradient" style="width:100%;"><i class="fas fa-check me-2"></i>Enroll</button>
          </div>
        </form>
        <?php else: ?>
        <div class="empty-prompt">
          <i class="fas fa-check-double"></i>
          <p>All students are already enrolled in this class</p>
          <small style="display: block; margin-top: 8px; font-size: 13px;">Please select a different class above</small>
        </div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <div class="empty-prompt">
        <i class="fas fa-hand-pointer"></i>
        <p>Please select a class above to continue</p>
        <small style="display: block; margin-top: 8px; font-size: 13px;">Choose the class you want to enroll students into</small>
      </div>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">Current Status</p>
          <h5 class="card-title">Enrollment Overview</h5>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;">
        <div class="stat-card info">
          <div class="stat-icon"><i class="fas fa-users"></i></div>
          <div class="stat-label">Total Students</div>
          <div class="stat-value"><?=count($allStudents)?></div>
        </div>
        <div class="stat-card warning">
          <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
          <div class="stat-label">Available Classes</div>
          <div class="stat-value"><?=count($classes)?></div>
        </div>
        <div class="stat-card success">
          <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
          <div class="stat-label">Enrolled</div>
          <div class="stat-value">
            <?php
            $enrolled = 0;
            foreach($allStudents as $s) if ($s['class_id']) $enrolled++;
            echo $enrolled;
            ?>
          </div>
        </div>
        <div class="stat-card danger">
          <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
          <div class="stat-label">Not Enrolled</div>
          <div class="stat-value">
            <?=count($allStudents) - $enrolled?>
          </div>
        </div>
      </div>
    </div>

  </main>
</div>
</body>
</html>
