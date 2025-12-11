<?php
// registrar/student_registration.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('registrar');

$user = $_SESSION['user'];
$msg = '';
$err = '';

// Fetch all classes for dropdown
$stmt = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name");
$classes = $stmt->fetchAll();

// Ensure extended student info columns exist (no-op if already added)
$requiredColumns = [
  ['name' => 'first_name', 'sql' => "ADD COLUMN first_name VARCHAR(100) NULL AFTER fullname"],
  ['name' => 'middle_name', 'sql' => "ADD COLUMN middle_name VARCHAR(100) NULL AFTER first_name"],
  ['name' => 'last_name', 'sql' => "ADD COLUMN last_name VARCHAR(100) NULL AFTER middle_name"],
  ['name' => 'suffix', 'sql' => "ADD COLUMN suffix VARCHAR(20) NULL AFTER last_name"],
  ['name' => 'gender', 'sql' => "ADD COLUMN gender ENUM('Male','Female','Prefer not to say') NULL AFTER suffix"],
  ['name' => 'date_of_birth', 'sql' => "ADD COLUMN date_of_birth DATE NULL AFTER gender"],
  ['name' => 'age', 'sql' => "ADD COLUMN age INT NULL AFTER date_of_birth"],
  ['name' => 'place_of_birth', 'sql' => "ADD COLUMN place_of_birth VARCHAR(255) NULL AFTER age"],
];

foreach ($requiredColumns as $col) {
  try {
    $check = $pdo->prepare("SHOW COLUMNS FROM students LIKE ?");
    $check->execute([$col['name']]);
    if (!$check->fetch()) {
      $pdo->exec("ALTER TABLE students {$col['sql']}");
    }
  } catch (Throwable $e) {
    // Silent fail to avoid blocking UI; admin can run migration manually if needed.
  }
}

// Handle student registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $student_no = trim($_POST['student_no'] ?? '');
  $first_name = trim($_POST['first_name'] ?? '');
  $middle_name = trim($_POST['middle_name'] ?? '');
  $last_name = trim($_POST['last_name'] ?? '');
  $suffix = trim($_POST['suffix'] ?? '');
  $gender = $_POST['gender'] ?? '';
  $date_of_birth = $_POST['date_of_birth'] ?? '';
  $place_of_birth = trim($_POST['place_of_birth'] ?? '');
  $class_id = $_POST['class_id'] ?? null;

  if ($student_no === '') {
    $err = 'Student ID / LRN is required.';
  } elseif ($first_name === '' || $last_name === '') {
    $err = 'First and last name are required.';
  } elseif ($gender === '') {
    $err = 'Please select a gender option.';
  } elseif ($date_of_birth === '') {
    $err = 'Date of birth is required.';
    } else {
    // Compute age from DOB
    try {
      $dobObj = new DateTime($date_of_birth);
      $age = $dobObj->diff(new DateTime('today'))->y;
    } catch (Throwable $e) {
      $err = 'Invalid date of birth.';
    }
  }

  if ($err === '') {
    $fullnameParts = [$first_name];
    if ($middle_name) { $fullnameParts[] = $middle_name; }
    $fullnameParts[] = $last_name;
    if ($suffix) { $fullnameParts[] = $suffix; }
    $fullname = trim(implode(' ', $fullnameParts));

        // Check if student_no column exists
        $hasStudentNo = false;
        try {
            $c = $pdo->query("SHOW COLUMNS FROM students LIKE 'student_no'");
            $hasStudentNo = (bool)$c->fetch();
        } catch (Throwable $e) {}

    // Check for duplicate student_no
    if ($hasStudentNo && $student_no !== '') {
      $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_no = ?");
      $checkStmt->execute([$student_no]);
      if ($checkStmt->fetchColumn() > 0) {
        $err = 'This Student ID / LRN already exists. Please use a unique ID.';
      }
    }

    // Check for duplicate name (same first, middle, last name combination)
    if ($err === '') {
      $checkNameStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE first_name = ? AND last_name = ? AND (middle_name = ? OR (middle_name IS NULL AND ? IS NULL))");
      $checkNameStmt->execute([$first_name, $last_name, $middle_name ?: null, $middle_name ?: null]);
      if ($checkNameStmt->fetchColumn() > 0) {
        $err = 'A student with the same name already exists in the system.';
      }
    }

    if ($err === '') {
      $columns = ['fullname', 'class_id', 'first_name', 'middle_name', 'last_name', 'suffix', 'gender', 'date_of_birth', 'age', 'place_of_birth'];
      $placeholders = '?, ?, ?, ?, ?, ?, ?, ?, ?, ?';
      $values = [$fullname, $class_id ?: null, $first_name, $middle_name ?: null, $last_name, $suffix ?: null, $gender, $date_of_birth, $age ?? null, $place_of_birth ?: null];

      if ($hasStudentNo) {
        array_splice($columns, 1, 0, 'student_no');
        $placeholders = '?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?';
        array_splice($values, 1, 0, $student_no);
      }

      $stmt = $pdo->prepare(
        "INSERT INTO students (" . implode(',', $columns) . ") VALUES ($placeholders)"
      );
      $stmt->execute($values);
      $msg = 'Student registered successfully.';
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Student Registration</title>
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
    .toast { position: fixed; top: 18px; right: 18px; z-index: 1200; min-width: 320px; border-radius: 12px; border: 1px solid #e2e8f0; padding: 14px 18px; font-weight: 700; box-shadow: 0 10px 30px rgba(15,23,42,0.18); animation: fadeIn .25s ease; }
    .toast.success { background: #ecfeff; color: #0f172a; border-color: #a5f3fc; }
    .toast.error { background: #fef2f2; color: #991b1b; border-color: #fecdd3; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
    .form-label {
      font-weight: 600;
      color: #1f2937;
      margin-bottom: 10px;
      font-size: 14px;
      letter-spacing: 0.3px;
      display: block;
    }
    .form-control, .form-select {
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
    .form-control:focus, .form-select:focus {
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
    .form-control[readonly] {
      background-color: #f3f4f6;
      color: #6b7280;
      cursor: not-allowed;
    }
    input[type="date"]::-webkit-calendar-picker-indicator {
      cursor: pointer;
      border-radius: 4px;
      padding: 4px;
    }
    .row.g-3 > * {
      padding-top: 0;
      margin-bottom: 20px;
    }
    
    /* Form section styling */
    .form-section {
      background: #f8fafc;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 24px;
      border: 1px solid #e5e7eb;
    }
    .form-section-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--accent);
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
  </style>
</head>
<body>

  <script>
  // Auto-hide toast messages after a few seconds
  window.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.toast').forEach(t => {
      setTimeout(() => { t.style.opacity = '0'; t.style.pointerEvents = 'none'; }, 3200);
      setTimeout(() => { t.remove(); }, 3800);
    });
  });
  </script>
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
    <a class="active" href="/school_mini_system/registrar/student_registration.php"><i class="fas fa-user-plus"></i> New Student</a>
    <a href="/school_mini_system/registrar/student_records.php"><i class="fas fa-folder-open"></i> Student Records</a>
    <a href="/school_mini_system/registrar/enrollment.php"><i class="fas fa-id-card"></i> Enrollment</a>
    <a href="/school_mini_system/registrar/account_requests.php"><i class="fas fa-user-check"></i> Account Requests</a>
    <a href="/school_mini_system/logout.php" style="color:#f43f5e"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <p class="card-title mb-1" style="font-size:20px;">Student Registration</p>
        <p class="muted mb-0">Add new students to the system</p>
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
    <?php if ($msg): ?><div class="toast success mb-3" id="toast-success-reg"><?=$msg?></div><?php endif; ?>

    <div class="card">
      <div class="card-header">
        <div>
          <p class="muted mb-1">New Registration</p>
          <h5 class="card-title">Student Information</h5>
        </div>
        <span class="chip"><i class="fas fa-user-plus"></i> Register</span>
      </div>
      <form method="POST" class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Student ID / LRN / School ID Number <span style="color:#ef4444;">*</span></label>
          <input type="text" name="student_no" class="form-control" placeholder="Enter unique ID" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Gender <span style="color:#ef4444;">*</span></label>
          <select name="gender" class="form-select" required>
            <option value="">Select gender...</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Prefer not to say">Prefer not to say</option>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">First Name <span style="color:#ef4444;">*</span></label>
          <input type="text" name="first_name" class="form-control" placeholder="e.g. Juan" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Middle Name</label>
          <input type="text" name="middle_name" class="form-control" placeholder="Optional">
        </div>
        <div class="col-md-3">
          <label class="form-label">Last Name <span style="color:#ef4444;">*</span></label>
          <input type="text" name="last_name" class="form-control" placeholder="e.g. Dela Cruz" required>
        </div>
        <div class="col-md-1">
          <label class="form-label">Suffix</label>
          <input type="text" name="suffix" class="form-control" placeholder="Jr.">
        </div>

        <div class="col-md-4">
          <label class="form-label">Date of Birth <span style="color:#ef4444;">*</span></label>
          <input type="date" name="date_of_birth" id="dob" class="form-control" required>
        </div>
        <div class="col-md-2">
          <label class="form-label">Age</label>
          <input type="number" name="age_display" id="age" class="form-control" placeholder="Auto" readonly>
        </div>
        <div class="col-md-6">
          <label class="form-label">Place of Birth</label>
          <input type="text" name="place_of_birth" class="form-control" placeholder="City, Province">
        </div>

        <div class="col-md-6">
          <label class="form-label">Assign to Class</label>
          <select name="class_id" class="form-select">
            <option value="">-- No class assigned --</option>
            <?php foreach($classes as $c): ?>
              <option value="<?=$c['id']?>"><?=htmlspecialchars($c['class_name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <button type="submit" class="btn-gradient"><i class="fas fa-save me-2"></i>Register Student</button>
        </div>
      </form>
    </div>

  </main>
</div>
<script>
// Auto-calculate age from DOB on client side for convenience; server also validates
const dobInput = document.getElementById('dob');
const ageInput = document.getElementById('age');

dobInput?.addEventListener('change', () => {
  const dob = dobInput.value;
  if (!dob) { ageInput.value = ''; return; }
  const dobDate = new Date(dob);
  if (Number.isNaN(dobDate.getTime())) { ageInput.value = ''; return; }
  const today = new Date();
  let age = today.getFullYear() - dobDate.getFullYear();
  const m = today.getMonth() - dobDate.getMonth();
  if (m < 0 || (m === 0 && today.getDate() < dobDate.getDate())) {
    age--;
  }
  ageInput.value = age >= 0 ? age : '';
});
</script>
</body>
</html>
