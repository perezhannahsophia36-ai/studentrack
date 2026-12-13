<?php
// ============================================================
//  Studentrack — Teacher Registration
//  loginpage/signup.php
// ============================================================

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', '1');
error_reporting(E_ALL);

$DB_HOST = 'localhost';
$DB_NAME = 'studentrack';
$DB_USER = 'root';
$DB_PASS = '';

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

// ---- Resolve the teacher dashboard path (single canonical file) ----
$dashboardRel = '../dashboard/teachersdashboard.php';
$dashboardUrl = file_exists(__DIR__ . '/' . $dashboardRel) ? $dashboardRel : null;

// ---- Redirect if already logged in (role + status aware) ----
// Pending teachers are NOT redirected away from this page, which is what
// was causing the infinite redirect loop with the dashboard.
if (!empty($_SESSION['user'])) {
    $role   = $_SESSION['user']['role']   ?? '';
    $status = $_SESSION['user']['status'] ?? '';

    if ($role === 'admin') {
        header('Location: ../dashboard/admindashboard.php');
        ob_end_clean();
        exit;
    }

    if ($role === 'teacher' && $status === 'approved' && $dashboardUrl) {
        header('Location: ' . $dashboardUrl);
        ob_end_clean();
        exit;
    }
    // Pending teacher: fall through and show the registration form.
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname   = trim($_POST['fullname'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm'] ?? '';

    // ---- Strong password validation ----
    $pwErrors = [];
    if (strlen($password) < 8)            $pwErrors[] = 'at least 8 characters';
    if (!preg_match('/[A-Z]/', $password)) $pwErrors[] = 'one uppercase letter';
    if (!preg_match('/[a-z]/', $password)) $pwErrors[] = 'one lowercase letter';
    if (!preg_match('/[0-9]/', $password)) $pwErrors[] = 'one number';
    if (!preg_match('/[^A-Za-z0-9]/', $password)) $pwErrors[] = 'one special character';

    if ($fullname === '' || $department === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif ($pwErrors) {
        $error = 'Password must contain: ' . implode(', ', $pwErrors) . '.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (empty($_FILES['school_id_image']['name']) || $_FILES['school_id_image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a photo of your Teacher / School ID.';
    } else {
        try {
            // ---- Validate & save the ID image ----
            $file     = $_FILES['school_id_image'];
            $allowed  = ['image/jpeg','image/png','image/webp'];
            $mime     = mime_content_type($file['tmp_name']);
            $size     = $file['size'];
            $idImagePath = null;

            if (!in_array($mime, $allowed, true)) {
                $error = 'ID image must be JPG, PNG, or WEBP.';
            } elseif ($size > 5 * 1024 * 1024) {
                $error = 'ID image must be 5 MB or smaller.';
            } else {
                $ext        = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime];
                $uploadsDir = __DIR__ . '/../uploads/ids';
                if (!is_dir($uploadsDir)) { @mkdir($uploadsDir, 0775, true); }

                $safeName  = preg_replace('/[^A-Za-z0-9_-]/', '_', $fullname);
                $safeName  = $safeName !== '' ? $safeName : 'teacher';
                $filename  = 'id_' . $safeName . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest      = $uploadsDir . '/' . $filename;

                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    $error = 'Could not save the uploaded ID image.';
                } else {
                    $idImagePath = 'uploads/ids/' . $filename;
                }
            }

            // ---- Insert (only if everything passed) ----
            if ($error === '') {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, school_id_image, department, password, role, status)
                     VALUES (?, ?, ?, ?, 'teacher', 'pending')"
                );
                $stmt->execute([
                    $fullname,
                    $idImagePath,
                    $department,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);

                // ---- Auto-login the newly registered teacher ----
                $_SESSION['user'] = [
                    'id'         => (int) $pdo->lastInsertId(),
                    'name'       => $fullname,
                    'department' => $department,
                    'role'       => 'teacher',
                    'status'     => 'pending',
                ];

                // ---- Redirect to the dashboard (no ?welcome=1 needed) ----
                if (!$dashboardUrl) {
                    $error = 'Registration succeeded, but the dashboard file was not found at '
                           . htmlspecialchars($dashboardRel);
                } else {
                    header('Location: ' . $dashboardUrl);
                    ob_end_clean();
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error = 'Registration failed: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration — StudentRack</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #eaf3ff, #f7faff);
            padding: 24px;
        }
        .register-card {
            width: min(460px, 100%); padding: 36px;
            background: #fff; border-radius: 14px;
            box-shadow: 0 12px 35px rgba(37, 99, 235, 0.15);
        }
        h1 { margin: 0 0 8px; color: #1e293b; font-size: 26px; }
        .subtitle { margin: 0 0 24px; color: #64748b; }
        .error-box, .success-box {
            margin: 0 0 16px; padding: 10px 14px;
            border-radius: 8px; font-size: 13px;
        }
        .error-box { background: #fff0ed; color: #c0432f; border: 1px solid #f7c8bf; }
        .success-box { background: #ecfdf3; color: #157347; border: 1px solid #b7e4c7; }
        label { display: block; margin-bottom: 8px; color: #334155; font-weight: 600; }
        input[type="text"], input[type="password"], input[type="file"] {
            width: 100%; height: 46px; margin-bottom: 6px; padding: 0 14px;
            border: 1px solid #cbd5e1; border-radius: 8px; font-size: 16px;
            background: #fff;
        }
        input[type="file"] {
            height: auto; padding: 10px 14px; font-size: 14px;
        }
        input:focus {
            outline: none; border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .field-hint {
            display: block; margin: 0 0 18px;
            font-size: 11px; color: #94a3b8; line-height: 1.4;
        }

        .id-preview-wrap {
            margin: 10px 0 18px; display: flex; align-items: center; gap: 14px;
        }
        .id-preview {
            width: 100px; height: 100px; border-radius: 12px;
            background: #f1f5ff; border: 2px dashed #c7d2fe;
            display: grid; place-items: center; overflow: hidden;
            color: #94a3b8; font-size: 11px; text-align: center; flex: none;
        }
        .id-preview img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .id-remove {
            border: 0; background: #fff0ed; color: #c0432f;
            padding: 8px 12px; border-radius: 8px; font-size: 12px;
            font-weight: 700; cursor: pointer;
        }
        .id-remove:hover { background: #ffe3dd; }

        .pw-meter {
            height: 6px; border-radius: 999px; background: #e5e7eb;
            overflow: hidden; margin: 6px 0 8px;
        }
        .pw-meter > span {
            display: block; height: 100%; width: 0%;
            background: #ef4444; transition: width .2s, background .2s;
        }
        .pw-rules {
            list-style: none; padding: 0; margin: 0 0 18px;
            font-size: 12px; color: #64748b; display: grid; gap: 4px;
        }
        .pw-rules li { display: flex; align-items: center; gap: 6px; }
        .pw-rules li::before { content: '○'; color: #cbd5e1; font-weight: 700; }
        .pw-rules li.ok { color: #157347; }
        .pw-rules li.ok::before { content: '✓'; color: #157347; }

        button[type="submit"] {
            width: 100%; height: 46px; border: 0; border-radius: 8px;
            background: #2563eb; color: #fff; font-size: 16px;
            font-weight: 700; cursor: pointer;
        }
        button[type="submit"]:hover { background: #1d4ed8; }
        .login-btn {
            margin-top: 14px; background: #fff; color: #2563eb;
            border: 1.5px solid #2563eb; width: 100%; height: 46px;
            border-radius: 8px; font-size: 16px; font-weight: 700; cursor: pointer;
        }
        .login-btn:hover { background: #eff4ff; }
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
    <main class="register-card">
        <h1>Teacher Registration</h1>
        <p class="subtitle">Create your StudentRack account</p>

        <?php if ($error): ?>
            <div class="error-box"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-box"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form action="" method="post" autocomplete="off" enctype="multipart/form-data">
            <label for="fullname">Full Name</label>
            <input id="fullname" name="fullname" type="text"
                   placeholder="e.g. Juan Dela Cruz" required>
            <span class="field-hint">Your complete name as shown on your school ID.</span>

            <label for="department">Department / Course Handled</label>
            <input id="department" name="department" type="text"
                   list="departmentOptions"
                   placeholder="e.g. BS Information Technology, Mathematics, Registrar"
                   required>
            <datalist id="departmentOptions">
                <option value="College of Information Technology">
                <option value="BS Information Technology">
                <option value="BS Computer Science">
                <option value="College of Education">
                <option value="Bachelor of Elementary Education">
                <option value="Bachelor of Secondary Education">
                <option value="College of Business Administration">
                <option value="BS Business Administration">
                <option value="BS Accountancy">
                <option value="College of Engineering">
                <option value="BS Civil Engineering">
                <option value="BS Electrical Engineering">
                <option value="College of Nursing">
                <option value="College of Arts and Sciences">
                <option value="BS Psychology">
                <option value="BS Biology">
                <option value="College of Criminology">
                <option value="College of Hospitality Management">
                <option value="BS Hospitality Management">
                <option value="Mathematics">
                <option value="English">
                <option value="Science">
                <option value="Filipino">
                <option value="Social Studies">
                <option value="Physical Education">
                <option value="Computer Education">
                <option value="Registrar">
                <option value="Guidance Office">
                <option value="Library">
                <option value="Administration">
            </datalist>
            <span class="field-hint">
                Type the college department or the course/subject you handle — you can type your own answer or pick a suggestion.
            </span>

            <label for="school_id_image">Upload your Teacher / School ID</label>
            <input id="school_id_image" name="school_id_image" type="file"
                   accept="image/jpeg,image/png,image/webp" required
                   onchange="previewId(this)">
            <span class="field-hint">Upload a clear photo of your ID. JPG, PNG, or WEBP — max 5 MB.</span>

            <div class="id-preview-wrap" id="idPreviewWrap" style="display:none">
                <div class="id-preview" id="idPreview"></div>
                <button type="button" class="id-remove" onclick="removeId()">Remove image</button>
            </div>

            <label for="password">Password</label>
            <input id="password" name="password" type="password"
                   placeholder="Create a strong password" required
                   oninput="checkPassword(this.value)">

            <div class="pw-meter"><span id="pwBar"></span></div>
            <ul class="pw-rules" id="pwRules">
                <li data-rule="len">At least 8 characters</li>
                <li data-rule="upper">One uppercase letter</li>
                <li data-rule="lower">One lowercase letter</li>
                <li data-rule="num">One number</li>
                <li data-rule="sym">One special character (!@#$…)</li>
            </ul>

            <label for="confirm">Confirm Password</label>
            <input id="confirm" name="confirm" type="password"
                   placeholder="Re-enter your password" required>

            <button type="submit">Register</button>
        </form>

        <div class="divider">already have an account?</div>
        <a href="login.php">
            <button type="button" class="login-btn">Back to Sign in</button>
        </a>
    </main>

    <script>
        let currentIdFile = null;

        function previewId(input) {
            const wrap = document.getElementById('idPreviewWrap');
            const box  = document.getElementById('idPreview');

            if (!input.files || !input.files[0]) {
                wrap.style.display = 'none';
                box.innerHTML = '';
                return;
            }
            currentIdFile = input.files[0];
            const url = URL.createObjectURL(currentIdFile);
            box.innerHTML = '<img src="' + url + '" alt="ID preview">';
            wrap.style.display = 'flex';
        }

        function removeId() {
            document.getElementById('school_id_image').value = '';
            document.getElementById('idPreviewWrap').style.display = 'none';
            document.getElementById('idPreview').innerHTML = '';
            currentIdFile = null;
        }

        function checkPassword(pw) {
            const rules = {
                len:   pw.length >= 8,
                upper: /[A-Z]/.test(pw),
                lower: /[a-z]/.test(pw),
                num:   /[0-9]/.test(pw),
                sym:   /[^A-Za-z0-9]/.test(pw),
            };

            document.querySelectorAll('#pwRules li').forEach(li => {
                li.classList.toggle('ok', !!rules[li.dataset.rule]);
            });

            const passed = Object.values(rules).filter(Boolean).length;
            const bar = document.getElementById('pwBar');
            bar.style.width = (passed * 20) + '%';
            bar.style.background =
                passed <= 2 ? '#ef4444' :
                passed === 3 ? '#f59e0b' :
                passed === 4 ? '#3b82f6' : '#10b981';
        }
    </script>
</body>
</html>