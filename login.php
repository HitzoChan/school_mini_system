<?php
require_once __DIR__ . '/db.php';
session_start();

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';

    if ($username === '' || $password === '' || $role === '') {
        $err = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("
            SELECT id, username, password_hash, fullname, role, status
            FROM users 
            WHERE username = ? AND role = ?
        ");
        $stmt->execute([$username, $role]);
        $user = $stmt->fetch();

        if (!$user) {
            $err = "Invalid login credentials.";
        } elseif ($user['status'] === 'pending') {
            $err = "Your account is pending approval by the registrar.";
        } elseif ($user['status'] === 'rejected') {
            $err = "Your account request was rejected.";
        } elseif (password_verify($password, $user['password_hash'])) {

            // Store clean session
            $_SESSION['user'] = [
                'id'       => $user['id'],
                'username' => $user['username'],
                'fullname' => $user['fullname'],
                'role'     => $user['role']
            ];

            // Redirect based on role (FIXED PATH)
            if ($role === 'teacher') {
                header("Location: /school_mini_system/teacher/dashboard.php");
            } elseif ($role === 'registrar') {
                header("Location: /school_mini_system/registrar/dashboard.php");
            } elseif ($role === 'cashier') {
                header("Location: /school_mini_system/cashier/dashboard.php");
            }
            exit;
        } else {
            $err = "Invalid login credentials.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EduManage School Portal Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* YOUR FULL ORIGINAL CSS — unchanged */
body {
    margin: 0;
    font-family: "Segoe UI", sans-serif;
    background: #e5f1ff;
    height: 100vh;
    overflow: hidden;
}

.wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    height: 100vh;
}

.left-panel {
    background: linear-gradient(135deg, #2f6fa3 0%, #1e3c72 100%);
    color: white;
    padding: 60px;
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
}

.left-panel h1 {
    font-size: 36px;
    font-weight: 800;
    margin-bottom: 25px;
    line-height: 44px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.left-panel p {
    font-size: 16px;
    opacity: 0.95;
    line-height: 24px;
    max-width: 450px;
}

.lottie-wrap {
    margin-top: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.emoji-illustration {
    font-size: 120px;
    filter: drop-shadow(0 8px 20px rgba(0,0,0,0.25));
}

.right-panel {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8fbff;
    padding: 40px;
}

.login-box {
    width: 100%;
    max-width: 420px;
    background: white;
    padding: 45px;
    border-radius: 20px;
    box-shadow: 0px 15px 50px rgba(0,0,0,0.15);
    animation: fadeIn .5s ease;
    border: 1px solid #f0f4f8;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}

.login-box h2 {
    text-align: center;
    font-size: 32px;
    font-weight: 800;
    margin-bottom: 10px;
    color: #1e293b;
    background: linear-gradient(135deg, #2f6fa3, #0f4c81);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.input-label {
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 8px;
    color: #334155;
    display: block;
}

.input-group-custom {
    position: relative;
    margin-bottom: 22px;
}

.input-group-custom i {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    font-size: 18px;
}

.form-control,
.form-select {
    height: 52px;
    padding-left: 50px;
    border-radius: 12px;
    border: 2px solid #e2e8f0;
    background: #f8fafc;
}

.btn-login {
    width: 100%;
    height: 52px;
    background: linear-gradient(135deg, #2f6fa3 0%, #1e3c72 100%);
    color: white;
    border-radius: 12px;
    font-size: 17px;
    font-weight: 700;
}
</style>

</head>
<body>

<div class="wrapper">

    <div class="left-panel">
        <h1>
            Welcome to EduManage<br>
            Your Official School Information Portal
        </h1>
        <p>
            Designed for Teachers, Registrars, and Cashiers to manage<br>
            academic and administrative tasks efficiently.
        </p>

        <div class="lottie-wrap">
            <div id="lottie-container" style="width:360px;height:360px;"></div>
            <div id="emoji" class="emoji-illustration" style="display:none;">🎓</div>
        </div>
    </div>

    <div class="right-panel">
        <div class="login-box">

            <h2>Login</h2>

            <?php if ($err): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <form method="POST">

                <label class="input-label">Select Role</label>
                <div class="input-group-custom">
                    <i class="fas fa-user-tag"></i>
                    <select name="role" class="form-select" required>
                        <option value="">Choose role...</option>
                        <option value="teacher">Teacher</option>
                        <option value="registrar">Registrar</option>
                        <option value="cashier">Cashier</option>
                    </select>
                </div>

                <label class="input-label">Username</label>
                <div class="input-group-custom">
                    <i class="fas fa-user"></i>
                    <input type="text" class="form-control" name="username" required>
                </div>

                <label class="input-label">Password</label>
                <div class="input-group-custom">
                    <i class="fas fa-lock"></i>
                    <input type="password" class="form-control" name="password" required>
                </div>

                <button type="submit" class="btn-login">Login</button>

                <div style="text-align:center;margin-top:20px;padding-top:20px;border-top:1px solid #e2e8f0;">
                    <p style="color:#64748b;margin-bottom:8px;font-size:14px;">Don't have an account?</p>
                    <a href="/school_mini_system/signup.php" style="color:#2f6fa3;text-decoration:none;font-weight:600;"><i class="fas fa-user-plus"></i> Create Account</a>
                </div>

            </form>

        </div>
    </div>

</div>

<!-- LOTTIE -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.10.1/lottie.min.js"></script>
<script>
(function(){
    const url = "https://assets1.lottiefiles.com/packages/lf20_tno6cg2w.json";

    try {
        const anim = lottie.loadAnimation({
            container: document.getElementById("lottie-container"),
            renderer: "svg",
            loop: true,
            autoplay: true,
            path: url
        });

        setTimeout(() => {
            if (!document.querySelector("#lottie-container svg")) {
                document.getElementById("lottie-container").style.display = "none";
                document.getElementById("emoji").style.display = "block";
            }
        }, 2500);

    } catch(err) {
        document.getElementById("lottie-container").style.display = "none";
        document.getElementById("emoji").style.display = "block";
    }
})();
</script>

</body>
</html>
