<?php

require_once __DIR__ . '/../controller/conn.php';
// ============================================================
//  Studentrack Login — self-contained (DB + logic + UI)
//  loginpage/login.php
//  Password-only login for BOTH admin and instructors.
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Database connection ----

// ---- Resolve dashboard targets ----
$adminDashRel   = '../dashboard/admindashboard.php';
$teacherDashRel = '../dashboard/teachersdashboard.php';

$adminDashUrl   = file_exists(__DIR__ . '/' . $adminDashRel)   ? $adminDashRel   : null;
$teacherDashUrl = file_exists(__DIR__ . '/' . $teacherDashRel) ? $teacherDashRel : null;

// ---- Redirect if already logged in ----
if (!empty($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'admin' && $adminDashUrl)   { header('Location: ' . $adminDashUrl);   exit; }
    if ($role === 'teacher' && $teacherDashUrl){ header('Location: ' . $teacherDashUrl); exit; }
}

// One source of truth — must match dashboard/admindashboard.php
$adminEmail    = 'academicdean@stii';
$adminPassword = 'academicdean@stii';
$adminName     = 'Mrs. Chiong';

// ---- Ensure the canonical admin row exists AND has the right hash ----
$stmt = $pdo->prepare("SELECT id, password FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$adminEmail]);
$adminRow = $stmt->fetch();

if (!$adminRow) {
    $pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,?)")
        ->execute([$adminName, $adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT), 'admin', 'approved']);
} elseif (!password_verify($adminPassword, $adminRow['password'])) {
    $pdo->prepare("UPDATE users SET password = ?, name = ? WHERE id = ?")
        ->execute([password_hash($adminPassword, PASSWORD_DEFAULT), $adminName, $adminRow['id']]);
}

// ---- Login logic ----
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    // 🔑 ADMIN SHORTCUT
    if ($password === $adminPassword) {
        $adminRow = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $adminRow->execute([$adminEmail]);
        $admin = $adminRow->fetch() ?: ['id' => 0, 'name' => $adminName];

        $_SESSION['user'] = [
            'id'     => (int) $admin['id'],
            'name'   => $admin['name'],
            'role'   => 'admin',
            'status' => 'approved',
        ];
        if ($adminDashUrl) {
            header('Location: ' . $adminDashUrl);
            exit;
        }
        $error = 'Admin dashboard file not found at ' . htmlspecialchars($adminDashRel);
    } elseif ($password === '') {
        $error = 'Please enter your password.';
    } else {
        // Password-only match: walk the teacher rows.
        // We only consider *approved* teachers so pending accounts can't sneak in.
        $stmt = $pdo->query("
            SELECT id, name, department, status, password
            FROM users
            WHERE role = 'teacher' AND status = 'approved'
        ");
        $user = null;
        foreach ($stmt as $row) {
            if (password_verify($password, $row['password'])) {
                $user = $row;
                break;
            }
        }

        if (!$user) {
            $error = 'Invalid password, or your account is still pending approval.';
        } elseif ($user['role'] ?? 'teacher' === 'teacher') {
            $_SESSION['user'] = [
                'id'         => (int) $user['id'],
                'name'       => $user['name'],
                'department' => $user['department'] ?? null,
                'role'       => 'teacher',
                'status'     => $user['status'],
            ];
            if ($teacherDashUrl) {
                header('Location: ' . $teacherDashUrl);
                exit;
            }
            $error = 'Teacher dashboard file not found at ' . htmlspecialchars($teacherDashRel);
        } else {
            $error = 'Unknown account role.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentRack Login</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #eaf3ff, #f7faff);
        }
        .login-card {
            width: min(380px, calc(100% - 32px)); padding: 36px;
            background: #fff; border-radius: 14px;
            box-shadow: 0 12px 35px rgba(37, 99, 235, 0.15);
        }
        h1 { margin: 0 0 8px; color: #1e293b; font-size: 28px; }
        .subtitle { margin: 0 0 28px; color: #64748b; }
        .error-box {
            margin: 0 0 16px; padding: 10px 14px;
            background: #fff0ed; color: #c0432f;
            border: 1px solid #f7c8bf; border-radius: 8px; font-size: 13px;
        }
        label { display: block; margin-bottom: 8px; color: #334155; font-weight: 600; }
        input {
            width: 100%; height: 46px; margin-bottom: 18px; padding: 0 14px;
            border: 1px solid #cbd5e1; border-radius: 8px; font-size: 16px;
        }
        input:focus {
            outline: none; border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        button {
            width: 100%; height: 46px; border: 0; border-radius: 8px;
            background: #2563eb; color: #fff; font-size: 16px;
            font-weight: 700; cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
        .register-btn {
            margin-top: 14px; background: #fff; color: #2563eb;
            border: 1.5px solid #2563eb;
        }
        .register-btn:hover { background: #eff4ff; }
        .divider {
            display: flex; align-items: center; gap: 12px;
            margin: 20px 0 14px; color: #94a3b8; font-size: 12px;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1; height: 1px; background: #e2e8f0;
        }
    </style>
</head>
<body>
    <main class="login-card">
        <h1>Welcome back</h1>
        <p class="subtitle">Sign in to StudentRack</p>

        <?php if ($error): ?>
            <div class="error-box"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="post">
            <label for="password">Password</label>
            <input id="password" name="password" type="password"
                   placeholder="Enter your password" required autofocus>

            <button type="submit">Sign in</button>
        </form>

        <div class="divider">or</div>
        <a href="signup.php">
            <button type="button" class="register-btn">Create an account</button>
        </a>
    </main>
</body>
</html>