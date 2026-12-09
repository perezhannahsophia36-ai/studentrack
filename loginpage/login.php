<?php
// ============================================================
//  Studentrack Login — self-contained (DB + logic + UI)
// ============================================================

// ---- Session ----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Database connection ----
$DB_HOST = 'localhost';
$DB_NAME = 'studentrack';
$DB_USER = 'root';
$DB_PASS = '';   // XAMPP default: empty

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER, $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

// ---- Auto-seed admin if missing ----
$adminEmail = 'stiiadmin@chiong';
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$adminEmail]);
if (!$stmt->fetch()) {
    $pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,?)")
        ->execute([
            'Administrator',
            $adminEmail,
            password_hash('stiiadmin@chiong', PASSWORD_DEFAULT),
            'admin',
            'approved',
        ]);
}

// ---- Login logic ----
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 🔑 ADMIN-ONLY SHORTCUT
    if ($password === 'stiiadmin@chiong') {
        $_SESSION['user'] = [
            'id'   => 0,
            'name' => 'Administrator',
            'role' => 'admin',
        ];
        header('Location: ../dashboard/admindashboard.php');
        exit;
    }

    // Normal login (teachers)
    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['role'] === 'admin') {
            $_SESSION['user'] = ['id'=>$user['id'],'name'=>$user['name'],'role'=>'admin'];
            header('Location: ../dashboard/admindashboard.php');
            exit;
        } elseif ($user['status'] === 'approved') {
            $_SESSION['user'] = ['id'=>$user['id'],'name'=>$user['name'],'role'=>'teacher'];
            header('Location: ../dashboard/admindashboard.php');
            exit;
        } else {
            $error = 'Your account is pending admin approval.';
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
            <label for="email">Email</label>
            <input id="email" name="email" type="text" placeholder="you@example.com">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Enter your password" required>

            <button type="submit">Sign in</button>
        </form>

        <div class="divider">or</div>
        <a href="../register.php"><button type="button" class="register-btn">Create an account</button></a>
    </main>
</body>
</html>