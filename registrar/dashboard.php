<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
ensure_logged_in();
ensure_role('registrar');
$user = $_SESSION['user'];

// Fetch statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM students");
$totalStudents = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM classes");
$totalClasses = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'");
$pendingAccounts = (int)$stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'approved'");
$approvedAccounts = (int)$stmt->fetchColumn();

// Fetch gender distribution
$stmt = $pdo->query("
    SELECT gender, COUNT(*) as count 
    FROM students 
    WHERE gender IS NOT NULL 
    GROUP BY gender
");
$genderData = $stmt->fetchAll();
$genderLabels = [];
$genderCounts = [];
foreach ($genderData as $row) {
    $genderLabels[] = $row['gender'];
    $genderCounts[] = $row['count'];
}

// Fetch account status distribution
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM users 
    GROUP BY status
");
$statusData = $stmt->fetchAll();
$statusLabels = [];
$statusCounts = [];
foreach ($statusData as $row) {
    $statusLabels[] = ucfirst($row['status']);
    $statusCounts[] = $row['count'];
}

// Fetch daily student registrations (last 7 days)
$stmt = $pdo->query("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM students 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");
$trendData = $stmt->fetchAll();
$trendLabels = [];
$trendCounts = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('M d', strtotime("-$i days"));
    $trendLabels[] = $date;
    $trendCounts[] = 0;
}
foreach ($trendData as $row) {
    $key = array_search(date('M d', strtotime($row['date'])), $trendLabels);
    if ($key !== false) {
        $trendCounts[$key] = $row['count'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Dashboard - EduManage</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>

    <style>
        :root { --accent:#2f6fa3; --accent-2:#1e3c72; --pill:#e5f1ff; --muted:#64748b; }
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(180deg,#e5f1ff 0%, #f3f7ff 60%, #f8fbff 100%);
        }

        .sidebar {
            position: fixed;
            left: 0; top: 0;
            width: 260px;
            height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            box-shadow: 4px 0 20px rgba(15,23,42,0.06);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-icon i {
            color: white;
            font-size: 22px;
        }

        .logo-text h4 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .logo-text p {
            margin: 0;
            font-size: 12px;
            color: #64748b;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            padding: 12px 25px;
            color: #111827;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: 0.2s;
            font-weight: 600;
        }

        .menu-item:hover,
        .menu-item.active {
            background: var(--pill);
            color: var(--accent);
            border-left: 3px solid var(--accent);
        }

        .menu-item i {
            font-size: 18px;
            width: 25px;
        }

        /* TOP NAVBAR */
        .top-navbar {
            position: fixed;
            left: 260px;
            top: 0; right: 0;
            height: 70px;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            z-index: 999;
        }

        .search-bar {
            flex: 1;
            max-width: 400px;
            position: relative;
        }

        .search-bar input {
            width: 100%;
            padding: 10px 15px 10px 40px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f1f5f9;
        }

        .search-bar i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        .top-navbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .main-content {
            margin-left: 260px;
            margin-top: 70px;
            padding: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
        }

        .page-header p {
            color: #64748b;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            border: none;
        }

        .card-header-custom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
        }

        .action-btn {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
        }

        .action-btn:hover {
            border-color: var(--accent);
            box-shadow: 0 4px 12px rgba(47,111,163,0.2);
        }

        .action-btn i {
            color: #0ea5e9;
            font-size: 32px;
            margin-bottom: 10px;
        }

    </style>

</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="logo-text">
                    <h4>EduManage</h4>
                    <p>Registrar Portal</p>
                </div>
            </div>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active">
                <i class="fas fa-home"></i>Dashboard
            </a>
            <a href="student_registration.php" class="menu-item">
                <i class="fas fa-user-plus"></i>New Student
            </a>
            <a href="student_records.php" class="menu-item">
                <i class="fas fa-folder-open"></i>Student Records
            </a>
            <a href="enrollment.php" class="menu-item">
                <i class="fas fa-id-card"></i>Enrollment
            </a>
            <a href="account_requests.php" class="menu-item">
                <i class="fas fa-user-check"></i>Account Requests
            </a>
            <a href="/school_mini_system/logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i>Logout
            </a>
        </div>
    </div>

    <!-- TOP NAVBAR -->
    <div class="top-navbar">
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Search student, records...">
        </div>

        <div class="top-navbar-right">
            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr($user['fullname'], 0, 2)) ?>
                </div>
                <div>
                    <div style="font-weight:600;"><?= htmlspecialchars($user['fullname']) ?></div>
                    <div style="font-size:12px; color:#64748b;"><?= htmlspecialchars(ucfirst($user['role'])) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <div class="page-header">
            <h1>Welcome Back, <?= htmlspecialchars($user['fullname']) ?>! 👋</h1>
            <p>Registrar Control Panel</p>
        </div>

        <!-- STATS -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-bottom:25px;">
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <p style="color:#64748b;font-size:13px;margin-bottom:8px;">Total Students</p>
                        <h2 style="font-size:36px;font-weight:800;margin:0;"><?=$totalStudents?></h2>
                    </div>
                    <div style="width:60px;height:60px;background:var(--pill);border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-user-graduate" style="font-size:28px;color:var(--accent);"></i>
                    </div>
                </div>
            </div>
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <p style="color:#64748b;font-size:13px;margin-bottom:8px;">Total Classes</p>
                        <h2 style="font-size:36px;font-weight:800;margin:0;"><?=$totalClasses?></h2>
                    </div>
                    <div style="width:60px;height:60px;background:#dcfce7;border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-chalkboard" style="font-size:28px;color:#16a34a;"></i>
                    </div>
                </div>
            </div>
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <p style="color:#64748b;font-size:13px;margin-bottom:8px;">Pending Accounts</p>
                        <h2 style="font-size:36px;font-weight:800;margin:0;color:#f59e0b;"><?=$pendingAccounts?></h2>
                    </div>
                    <div style="width:60px;height:60px;background:#fef3c7;border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-clock" style="font-size:28px;color:#f59e0b;"></i>
                    </div>
                </div>
            </div>
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <p style="color:#64748b;font-size:13px;margin-bottom:8px;">Approved Users</p>
                        <h2 style="font-size:36px;font-weight:800;margin:0;"><?=$approvedAccounts?></h2>
                    </div>
                    <div style="width:60px;height:60px;background:#e0e7ff;border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-user-check" style="font-size:28px;color:#6366f1;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="card">
            <div class="card-header-custom">
                <h5>Quick Actions</h5>
            </div>

            <div class="quick-actions">
                <a href="student_registration.php" class="action-btn" style="text-decoration:none;color:inherit;">
                    <i class="fas fa-user-plus" style="color:var(--accent);"></i>
                    <p style="margin:0;font-weight:600;">Register Student</p>
                </a>

                <a href="enrollment.php" class="action-btn" style="text-decoration:none;color:inherit;">
                    <i class="fas fa-id-card" style="color:var(--accent);"></i>
                    <p style="margin:0;font-weight:600;">Enrollment Processing</p>
                </a>

                <a href="student_records.php" class="action-btn" style="text-decoration:none;color:inherit;">
                    <i class="fas fa-folder-open" style="color:var(--accent);"></i>
                    <p style="margin:0;font-weight:600;">View Student Record</p>
                </a>

                <a href="account_requests.php" class="action-btn" style="text-decoration:none;color:inherit;">
                    <i class="fas fa-user-check" style="color:var(--accent);"></i>
                    <p style="margin:0;font-weight:600;">Account Requests</p>
                </a>
            </div>
        </div>

        <!-- CHARTS SECTION -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(450px,1fr));gap:20px;margin-bottom:25px;">
            <!-- Student Distribution by Gender Chart -->
            <div class="card">
                <div class="card-header-custom">
                    <h5>Student Distribution by Gender</h5>
                </div>
                <canvas id="genderChart" style="max-height:300px;"></canvas>
            </div>

            <!-- Account Status Chart -->
            <div class="card">
                <div class="card-header-custom">
                    <h5>Account Status Overview</h5>
                </div>
                <canvas id="statusChart" style="max-height:300px;"></canvas>
            </div>
        </div>

        <!-- Enrollment Trend Chart -->
        <div class="card">
            <div class="card-header-custom">
                <h5>Student Registration Trend</h5>
            </div>
            <canvas id="trendChart" style="max-height:300px;"></canvas>
        </div>

    </div>

</body>
<script>
// Gender Distribution Chart
const genderCtx = document.getElementById('genderChart').getContext('2d');
new Chart(genderCtx, {
    type: 'doughnut',
    data: {
        labels: <?=json_encode($genderLabels)?>,
        datasets: [{
            data: <?=json_encode($genderCounts)?>,
            backgroundColor: ['#2f6fa3', '#f59e0b', '#8b5cf6'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// Account Status Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'pie',
    data: {
        labels: <?=json_encode($statusLabels)?>,
        datasets: [{
            data: <?=json_encode($statusCounts)?>,
            backgroundColor: ['#f59e0b', '#16a34a', '#ef4444'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// Trend Chart
const trendCtx = document.getElementById('trendChart').getContext('2d');
new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: <?=json_encode($trendLabels)?>,
        datasets: [{
            label: 'New Students',
            data: <?=json_encode($trendCounts)?>,
            borderColor: '#2f6fa3',
            backgroundColor: 'rgba(47, 111, 163, 0.1)',
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#2f6fa3',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: true, position: 'bottom' }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1 }
            }
        }
    }
});

// Search bar: redirect to Student Records with query
const searchInput = document.querySelector('.top-navbar .search-bar input');
if (searchInput) {
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const term = searchInput.value.trim();
            const url = term ? `student_records.php?q=${encodeURIComponent(term)}` : 'student_records.php';
            window.location.href = url;
        }
    });
}
</script>
</html>
