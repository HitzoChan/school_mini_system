<?php
require_once __DIR__ . '/db.php';
session_start();

$err = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $role = $_POST['role'] ?? '';
    $allowedRoles = ['teacher', 'cashier', 'registrar'];

    if ($username === '' || $password === '' || $fullname === '' || $role === '') {
        $err = 'Please fill in all fields.';
    } elseif (!in_array($role, $allowedRoles, true)) {
        $err = 'Invalid role selected.';
    } elseif ($password !== $confirm) {
        $err = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $err = 'Password must be at least 6 characters.';
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $err = 'Username already taken.';
        } else {
            // Create pending account
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, fullname, role, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$username, $hash, $fullname, $role]);
            $msg = 'Account request submitted! Please wait for registrar approval.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Account - EduManage</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
    margin: 0;
    font-family: "Segoe UI", sans-serif;
    background: #e5f1ff;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.signup-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 12px 40px rgba(0,0,0,0.12);
    max-width: 500px;
    width: 100%;
    padding: 40px;
}
.signup-card h2 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 5px;
    color: #0f172a;
    text-align: center;
}
.signup-card .subtitle {
    text-align: center;
    color: #64748b;
    margin-bottom: 30px;
}
.form-label {
    font-weight: 600;
    margin-bottom: 6px;
    color: #334155;
}
.form-control, .form-select {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 15px;
    font-size: 15px;
    transition: all 0.2s;
}
.form-control:focus, .form-select:focus {
    border-color: #2f6fa3;
    box-shadow: 0 0 0 3px rgba(47, 111, 163, 0.1);
}
.btn-primary {
    background: linear-gradient(135deg, #2f6fa3, #1e3c72);
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-weight: 700;
    font-size: 16px;
    width: 100%;
    transition: transform 0.2s;
}
.btn-primary:hover {
    transform: translateY(-2px);
}
.alert {
    border-radius: 10px;
    border: none;
}
.back-link {
    text-align: center;
    margin-top: 20px;
}
.back-link a {
    color: #2f6fa3;
    text-decoration: none;
    font-weight: 600;
}
.back-link a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>
<div class="signup-card">
    <h2><i class="fas fa-user-plus"></i> Create Account</h2>
    <p class="subtitle">Request access to EduManage system</p>

    <?php if ($err): ?>
        <div class="alert alert-danger"><?=htmlspecialchars($err)?></div>
    <?php endif; ?>
    <?php if ($msg): ?>
        <div class="alert alert-success"><?=htmlspecialchars($msg)?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="fullname" class="form-control" placeholder="Enter your full name" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Choose a username" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
                <option value="">Select your role...</option>
                <option value="teacher">Teacher</option>
                <option value="cashier">Cashier</option>
                <option value="registrar">Registrar</option>
            </select>
            <small class="text-muted">All account requests go to the registrar for approval</small>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-paper-plane me-2"></i>Submit Request
        </button>
    </form>

    <div class="back-link">
        <a href="/school_mini_system/login.php"><i class="fas fa-arrow-left me-1"></i>Back to Login</a>
    </div>
</div>
</body>
</html>
