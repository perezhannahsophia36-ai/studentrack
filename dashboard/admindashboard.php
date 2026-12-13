<?php
// ============================================================
//  Admin Dashboard — dashboard/admindashboard.php
//  - No email field (login is password-only)
//  - Add / view / edit instructors in slide-in overlays
//  - Instructor ID + School ID hidden
//  - Everything editable after creation
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

// ---- Guard ----
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../loginpage/login.php');
    exit;
}

// One source of truth — must match loginpage/login.php
$adminEmail    = 'academicdean@stii';
$adminPassword = 'academicdean@stii';
$adminName     = 'Mrs. Chiong';

// ---- Ensure admin row exists & fetch fresh data ----
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$adminEmail]);
$admin = $stmt->fetch();

if (!$admin) {
    $pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,?)")
        ->execute([$adminName, $adminEmail, password_hash($adminPassword, PASSWORD_DEFAULT), 'admin', 'approved']);
    $stmt->execute([$adminEmail]);
    $admin = $stmt->fetch();
} elseif (!password_verify($adminPassword, $admin['password'])) {
    $pdo->prepare("UPDATE users SET password = ?, name = ? WHERE id = ?")
        ->execute([password_hash($adminPassword, PASSWORD_DEFAULT), $adminName, $admin['id']]);
    $stmt->execute([$adminEmail]);
    $admin = $stmt->fetch();
}

// ============================================================
//  Handle: Add instructor
// ============================================================
$addMsg      = '';
$addErr      = '';
$newTeacher  = null;
$addValues   = [];
$openAddForm = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'add_teacher') {

    $tName       = trim($_POST['t_name']       ?? '');
    $tPassword   = $_POST['t_password']        ?? '';
    $tDepartment = trim($_POST['t_department'] ?? '');
    $tSubject    = trim($_POST['t_subject']    ?? '');
    $tYear       = trim($_POST['t_year']       ?? '');
    $tSemester   = trim($_POST['t_semester']   ?? '');
    $tDay        = trim($_POST['t_day']        ?? '');
    $tTime       = trim($_POST['t_time']       ?? '');

    $addValues = compact('tName','tDepartment','tSubject','tYear','tSemester','tDay','tTime');

    if ($tName === '')              $addErr = 'Full name is required.';
    elseif (strlen($tPassword) < 6) $addErr = 'Password must be at least 6 characters.';
    elseif ($tDepartment === '')    $addErr = 'Department is required.';
    elseif ($tSubject === '')       $addErr = 'Subject is required.';
    else {
        $dup = $pdo->prepare("SELECT id FROM users WHERE plain_password = ? LIMIT 1");
        $dup->execute([$tPassword]);
        if ($dup->fetch()) {
            $addErr = 'That password is already used by another instructor. Please pick a different one.';
        } else {
            $schedule = trim(($tDay !== '' ? $tDay : '') . ($tDay && $tTime ? ' · ' : '') . ($tTime !== '' ? $tTime : ''));
            $placeholderEmail = 'instructor_' . bin2hex(random_bytes(6)) . '@local';

            $pdo->prepare("
                INSERT INTO users
                    (name, email, password, plain_password, role, status, department, subject, year_level, semester, schedule)
                VALUES
                    (?, ?, ?, ?, 'teacher', 'approved', ?, ?, ?, ?, ?)
            ")->execute([
                $tName,
                $placeholderEmail,
                password_hash($tPassword, PASSWORD_DEFAULT),
                $tPassword,
                $tDepartment,
                $tSubject,
                $tYear,
                $tSemester,
                $schedule,
            ]);

            $newTeacher = [
                'name'       => $tName,
                'password'   => $tPassword,
                'department' => $tDepartment,
                'subject'    => $tSubject,
                'year'       => $tYear,
                'semester'   => $tSemester,
                'schedule'   => $schedule,
            ];
            $addMsg = 'Instructor created successfully. Copy the password below and give it to the instructor.';
            $addValues = [];
        }
    }

    if ($addErr !== '' || $newTeacher !== null) {
        $openAddForm = true;
    }
}

// ============================================================
//  Handle: Edit instructor
// ============================================================
$editMsg     = '';
$editErr     = '';
$editValues  = null;    // preset values while editing
$openEdit    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'edit_teacher') {

    $editId      = (int) ($_POST['edit_id']       ?? 0);
    $eName       = trim($_POST['e_name']          ?? '');
    $ePassword   = $_POST['e_password']           ?? '';
    $eDepartment = trim($_POST['e_department']    ?? '');
    $eSubject    = trim($_POST['e_subject']       ?? '');
    $eYear       = trim($_POST['e_year']          ?? '');
    $eSemester   = trim($_POST['e_semester']      ?? '');
    $eDay        = trim($_POST['e_day']           ?? '');
    $eTime       = trim($_POST['e_time']          ?? '');

    $editValues = [
        'id'         => $editId,
        'name'       => $eName,
        'password'   => $ePassword,
        'department' => $eDepartment,
        'subject'    => $eSubject,
        'year'       => $eYear,
        'semester'   => $eSemester,
        'day'        => $eDay,
        'time'       => $eTime,
    ];

    if ($editId <= 0)                $editErr = 'Invalid instructor.';
    elseif ($eName === '')           $editErr = 'Full name is required.';
    elseif (strlen($ePassword) < 6)  $editErr = 'Password must be at least 6 characters.';
    elseif ($eDepartment === '')     $editErr = 'Department is required.';
    elseif ($eSubject === '')        $editErr = 'Subject is required.';
    else {
        // Check that no *other* instructor has the same password
        $dup = $pdo->prepare("SELECT id FROM users WHERE plain_password = ? AND id <> ? LIMIT 1");
        $dup->execute([$ePassword, $editId]);
        if ($dup->fetch()) {
            $editErr = 'That password is already used by another instructor. Please pick a different one.';
        } else {
            // Confirm the row exists and is a teacher
            $chk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'teacher'");
            $chk->execute([$editId]);
            if (!$chk->fetch()) {
                $editErr = 'Instructor not found.';
            } else {
                $eSchedule = trim(($eDay !== '' ? $eDay : '') . ($eDay && $eTime ? ' · ' : '') . ($eTime !== '' ? $eTime : ''));

                $pdo->prepare("
                    UPDATE users
                    SET name = ?, password = ?, plain_password = ?, department = ?, subject = ?, year_level = ?, semester = ?, schedule = ?
                    WHERE id = ? AND role = 'teacher'
                ")->execute([
                    $eName,
                    password_hash($ePassword, PASSWORD_DEFAULT),
                    $ePassword,
                    $eDepartment,
                    $eSubject,
                    $eYear,
                    $eSemester,
                    $eSchedule,
                    $editId,
                ]);

                $editMsg = 'Instructor updated successfully.';
                // Reload fresh values so the form reflects what's now stored
                $fresh = $pdo->prepare("SELECT name, plain_password, department, subject, year_level, semester, schedule FROM users WHERE id = ?");
                $fresh->execute([$editId]);
                $row = $fresh->fetch();
                if ($row) {
                    // Split schedule back into day/time if possible
                    $schedParts = array_map('trim', explode('·', $row['schedule'] ?? ''));
                    $editValues = [
                        'id'         => $editId,
                        'name'       => $row['name'],
                        'password'   => $row['plain_password'],
                        'department' => $row['department'],
                        'subject'    => $row['subject'],
                        'year'       => $row['year_level'],
                        'semester'   => $row['semester'],
                        'day'        => $schedParts[0] ?? '',
                        'time'       => $schedParts[1] ?? '',
                    ];
                }
                $openEdit = true;
            }
        }
    }

    if ($editErr !== '') {
        $openEdit = true;
    }
}

// ============================================================
//  Handle: Delete instructor
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id']) && $_POST['action'] === 'delete') {
    $id = (int) $_POST['id'];
    $row = $pdo->prepare("SELECT school_id_image FROM users WHERE id = ? AND role = 'teacher'");
    $row->execute([$id]);
    $img = $row->fetchColumn();
    if ($img && file_exists(__DIR__ . '/../' . $img)) {
        @unlink(__DIR__ . '/../' . $img);
    }
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'")->execute([$id]);
    header('Location: admindashboard.php?deleted=1');
    exit;
}

// ---- Admin profile update ----
$profileMsg = '';
$profileErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'update_profile') {
    $newName = trim($_POST['admin_name'] ?? '');
    if ($newName === '') {
        $profileErr = 'Name cannot be empty.';
    } else {
        $newAvatar = $admin['avatar'] ?? null;
        if (!empty($_FILES['avatar']['name']) && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
            $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
            $mime    = mime_content_type($_FILES['avatar']['tmp_name']);
            $size    = $_FILES['avatar']['size'];
            if (!in_array($mime, $allowed, true)) {
                $profileErr = 'Please upload a JPG, PNG, WEBP, or GIF image.';
            } elseif ($size > 3 * 1024 * 1024) {
                $profileErr = 'Image must be 3 MB or smaller.';
            } else {
                $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime];
                $uploadsDir = __DIR__ . '/../uploads';
                if (!is_dir($uploadsDir)) { @mkdir($uploadsDir, 0775, true); }
                $filename = 'admin_' . $admin['id'] . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest     = $uploadsDir . '/' . $filename;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                    if (!empty($admin['avatar']) && file_exists(__DIR__ . '/../' . $admin['avatar'])) {
                        @unlink(__DIR__ . '/../' . $admin['avatar']);
                    }
                    $newAvatar = 'uploads/' . $filename;
                } else {
                    $profileErr = 'Could not save uploaded image.';
                }
            }
        }
        if ($profileErr === '') {
            $pdo->prepare("UPDATE users SET name = ?, avatar = ? WHERE id = ?")
                ->execute([$newName, $newAvatar, $admin['id']]);
            $stmt->execute([$adminEmail]);
            $admin = $stmt->fetch();
            $_SESSION['user']['name'] = $admin['name'];
            $profileMsg = 'Profile updated successfully.';
        }
    }
}

// ============================================================
//  Fetch instructors, group by department / subject / schedule
// ============================================================
$allTeachers = $pdo->query("
    SELECT id, name, plain_password, department, subject, year_level, semester, schedule,
           status, created_at
    FROM users
    WHERE role = 'teacher'
    ORDER BY department ASC, subject ASC, schedule ASC, name ASC
")->fetchAll();

$grouped = [];
foreach ($allTeachers as $t) {
    $dept     = trim($t['department'] ?? '') !== '' ? $t['department'] : 'Unassigned department';
    $subject  = trim($t['subject']    ?? '') !== '' ? $t['subject']    : 'No subject';
    $schedule = trim($t['schedule']   ?? '') !== '' ? $t['schedule']   : 'No schedule';
    $grouped[$dept][$subject][$schedule][] = $t;
}

$countAll = count($allTeachers);

// ---- Admin display helpers ----
$adminName = $admin['name'] ?? 'Administrator';
$adminInitials = strtoupper(substr($adminName, 0, 1) . (strstr($adminName, ' ') ? substr(strstr($adminName, ' '), 1, 1) : ''));
$adminInitials = $adminInitials ?: 'A';
$adminAvatarUrl = !empty($admin['avatar']) ? '../' . $admin['avatar'] . '?v=' . filemtime(__DIR__ . '/../' . $admin['avatar']) : null;

function deptColor(string $name): string {
    $palette = ['#4f63e8', '#8b6cf6', '#0d9488', '#d97706', '#db2777', '#0284c7', '#65a30d', '#dc2626'];
    return $palette[abs(crc32($name)) % count($palette)];
}

// Split schedule into day/time
function splitSchedule(string $schedule): array {
    $parts = array_map('trim', explode('·', $schedule));
    return ['day' => $parts[0] ?? '', 'time' => $parts[1] ?? ''];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7fb">
    <title>Admin dashboard · Studentrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{
            --ink:#1a1d2e;--muted:#7a7f96;--purple:#4f63e8;--purple-2:#8b6cf6;
            --line:#e6e8f2;--bg:#f5f6fb;
            --green:#16a34a;--green-bg:#ecfdf5;--green-bd:#a7f3d0;
            --rose:#dc2626;--rose-bg:#fef2f2;--rose-bd:#fecaca;
            --amber:#a16207;--amber-bg:#fef9ec;--amber-bd:#fde68a;
        }
        *{box-sizing:border-box}
        html,body{height:100%}
        body{
            margin:0;color:var(--ink);font:14px 'DM Sans',sans-serif;
            background:
                radial-gradient(900px 500px at 10% -10%, rgba(123,108,246,.14), transparent 60%),
                radial-gradient(800px 500px at 100% 0%, rgba(79,99,232,.12), transparent 60%),
                radial-gradient(800px 500px at 50% 110%, rgba(64,196,160,.10), transparent 60%),
                #f5f6fb;
            background-attachment:fixed;
        }
        body::before{
            content:'';position:fixed;inset:0;pointer-events:none;z-index:0;
            background-image:
                linear-gradient(rgba(20,30,60,.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(20,30,60,.025) 1px, transparent 1px);
            background-size:48px 48px;
            mask-image:radial-gradient(ellipse 80% 60% at 50% 30%, #000 40%, transparent 90%);
            -webkit-mask-image:radial-gradient(ellipse 80% 60% at 50% 30%, #000 40%, transparent 90%);
        }
        a{color:inherit;text-decoration:none}
        button{font:inherit;cursor:pointer}

        .sidebar{
            position:fixed;top:0;left:0;bottom:0;width:250px;
            background:linear-gradient(180deg, #ffffff 0%, #fbfbff 100%);
            border-right:1px solid var(--line);
            display:flex;flex-direction:column;padding:22px 16px;
            z-index:20;
        }
        .brand{display:flex;align-items:center;gap:10px;font:800 19px Manrope,sans-serif;letter-spacing:-.6px;padding:0 6px 22px}
        .mark{
            width:34px;height:34px;border-radius:10px;
            background:linear-gradient(135deg,#4f63e8,#8b6cf6);
            color:#fff;display:grid;place-items:center;font:800 16px Manrope,sans-serif;
            box-shadow:0 8px 18px rgba(79,99,232,.35);
        }
        .admin-chip{
            display:flex;align-items:center;gap:12px;
            padding:10px;background:linear-gradient(135deg,#f4f2ff,#eef1ff);
            border:1px solid #e5e0fb;
            border-radius:12px;width:100%;text-align:left;margin-bottom:20px;
            transition:all .15s ease;
        }
        .admin-chip:hover{border-color:#c9c3f7;transform:translateY(-1px);box-shadow:0 6px 14px rgba(79,99,232,.14)}
        .admin-avatar{
            width:40px;height:40px;border-radius:50%;flex:none;
            background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
            display:grid;place-items:center;font-size:13px;font-weight:700;
            overflow:hidden;
        }
        .admin-avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .admin-chip-info{min-width:0;flex:1}
        .admin-chip-info b{display:block;font-size:13px;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .admin-chip-info small{display:block;color:var(--muted);font-size:10px;margin-top:2px}
        .edit-hint{font-size:10px;color:var(--purple);font-weight:700;margin-top:3px;display:flex;align-items:center;gap:4px}

        .side-nav{display:flex;flex-direction:column;gap:4px;margin-top:4px}
        .side-nav a{height:40px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:9px;color:#6c728a;font-weight:600;font-size:13px;transition:all .15s ease}
        .side-nav a:hover{background:#f4f2ff;color:var(--purple)}
        .side-nav a.active{background:linear-gradient(135deg,#eef0ff,#f3eeff);color:var(--purple);box-shadow:inset 0 0 0 1px #e0dafd}
        .side-nav svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;flex:none}

        .side-bottom{margin-top:auto;padding-top:16px;border-top:1px solid var(--line)}
        .logout{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:11px 14px;border-radius:10px;border:1px solid #fecaca;background:#fef2f2;color:#b91c1c;font-weight:700;font-size:13px;transition:all .15s ease}
        .logout:hover{background:#fee2e2}

        .main{margin-left:250px;position:relative;z-index:1}
        .topbar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:22px 32px 0;flex-wrap:wrap}
        .crumb{font-size:12px;color:var(--muted)}
        .crumb b{color:var(--ink)}
        .date-pill{
            padding:9px 14px;background:#fff;border:1px solid var(--line);
            border-radius:9px;font-size:12px;color:var(--muted);
            box-shadow:0 2px 6px rgba(20,30,60,.04);
        }

        .wrap{padding:22px 32px 48px;max-width:1140px}
        .page-head{margin-bottom:20px}
        .page-head h1{font:800 28px Manrope,sans-serif;letter-spacing:-1px;margin:0 0 6px}
        .page-head p{color:var(--muted);font-size:13px;margin:0}

        .hero-panel{
            position:relative;overflow:hidden;
            background:linear-gradient(135deg, #4f63e8 0%, #7b6cf6 45%, #8b6cf6 100%);
            border-radius:18px;padding:26px 28px;margin-bottom:22px;
            color:#fff;
            box-shadow:0 20px 40px rgba(79,99,232,.28);
        }
        .hero-panel::before{
            content:'';position:absolute;inset:auto -40px -60px auto;
            width:280px;height:280px;border-radius:50%;
            background:radial-gradient(circle, rgba(255,255,255,.15), transparent 70%);
        }
        .hero-panel::after{
            content:'';position:absolute;top:-60px;left:-40px;
            width:220px;height:220px;border-radius:50%;
            background:radial-gradient(circle, rgba(255,255,255,.12), transparent 70%);
        }
        .hero-inner{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
        .hero-text h2{font:800 22px Manrope,sans-serif;letter-spacing:-.5px;margin:0 0 4px}
        .hero-text p{font-size:12px;margin:0;color:rgba(255,255,255,.85)}
        .hero-actions{display:flex;gap:10px;flex-wrap:wrap}
        .hero-btn{
            display:inline-flex;align-items:center;gap:10px;
            padding:14px 22px;border:0;border-radius:12px;
            background:#fff;color:var(--purple);
            font:800 14px Manrope,sans-serif;cursor:pointer;
            box-shadow:0 10px 22px rgba(0,0,0,.18);
            transition:transform .15s,box-shadow .2s;
        }
        .hero-btn:hover{transform:translateY(-2px);box-shadow:0 14px 26px rgba(0,0,0,.22)}
        .hero-btn.ghost{
            background:rgba(255,255,255,.16);color:#fff;
            border:1px solid rgba(255,255,255,.45);
        }
        .hero-btn.ghost:hover{background:rgba(255,255,255,.26)}
        .hero-btn .badge-count{
            display:inline-flex;align-items:center;justify-content:center;
            min-width:26px;height:24px;padding:0 9px;border-radius:999px;
            background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
            font:700 11px Manrope,sans-serif;
        }
        .hero-btn.ghost .badge-count{background:rgba(255,255,255,.35)}
        .hero-btn svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        .profile-overlay{
            position:fixed;inset:0;z-index:200;
            background:rgba(15,20,35,.55);
            backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);
            display:none;
        }
        .profile-overlay.open{display:block;animation:fadeIn .15s ease}
        .profile-overlay-inner{
            position:absolute;top:0;right:0;bottom:0;
            width:min(680px, 100%);
            background:
                radial-gradient(700px 400px at 100% 0%, rgba(123,108,246,.14), transparent 60%),
                radial-gradient(600px 300px at 0% 100%, rgba(79,99,232,.10), transparent 60%),
                #f6f7fb;
            overflow-y:auto;
            box-shadow:-24px 0 60px rgba(15,20,35,.25);
            animation:slideIn .22s ease;
            padding:24px 24px 32px;
        }
        @keyframes slideIn{from{transform:translateX(30px);opacity:0}to{transform:translateX(0);opacity:1}}
        @keyframes fadeIn{from{opacity:0}to{opacity:1}}

        .overlay-head{
            display:flex;align-items:flex-start;justify-content:space-between;gap:16px;
            margin-bottom:18px;
        }
        .overlay-back{
            display:inline-flex;align-items:center;gap:8px;
            padding:9px 14px;border-radius:10px;border:1px solid var(--line);
            background:#fff;color:#4a5168;font-weight:700;font-size:12px;cursor:pointer;
            transition:all .15s ease;
        }
        .overlay-back:hover{background:#f4f2ff;color:var(--purple);border-color:#c9c3f7}
        .overlay-back svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        .overlay-close{
            width:34px;height:34px;border-radius:10px;border:1px solid var(--line);
            background:#fff;color:#4a5168;cursor:pointer;font-size:18px;line-height:1;
            display:grid;place-items:center;transition:all .15s ease;
        }
        .overlay-close:hover{background:#fee2e2;border-color:#fca5a5;color:#b91c1c}

        .overlay-card{
            background:#fff;border:1px solid var(--line);border-radius:16px;
            box-shadow:0 4px 14px rgba(20,30,60,.05);
            padding:22px;margin-bottom:18px;
        }
        .overlay-card h2{
            display:flex;align-items:center;gap:10px;
            font:800 17px Manrope,sans-serif;letter-spacing:-.3px;margin:0 0 4px;
        }
        .overlay-card h2 .pill{
            font:700 10px Manrope,sans-serif;
            padding:4px 9px;border-radius:999px;
            background:linear-gradient(135deg,#eef0ff,#f3eeff);color:#4f63e8;
            letter-spacing:.4px;
        }
        .overlay-card > p{color:var(--muted);font-size:12px;margin:0 0 18px}

        .overlay-hero{
            display:flex;align-items:center;gap:16px;
            padding:18px;border-radius:14px;
            background:linear-gradient(135deg,#4f63e8,#7b6cf6);
            color:#fff;margin-bottom:18px;
            box-shadow:0 16px 32px rgba(79,99,232,.28);
        }
        .overlay-hero .avatar{
            width:64px;height:64px;border-radius:18px;flex:none;
            background:rgba(255,255,255,.22);
            border:2px solid rgba(255,255,255,.35);
            display:grid;place-items:center;
            font:800 22px Manrope,sans-serif;overflow:hidden;
        }
        .overlay-hero .avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .overlay-hero .info{min-width:0;flex:1}
        .overlay-hero .info h3{font:800 20px Manrope,sans-serif;letter-spacing:-.4px;margin:0 0 2px}
        .overlay-hero .info p{font-size:12px;margin:0;color:rgba(255,255,255,.85)}
        .overlay-hero .info .status-chip{
            display:inline-flex;align-items:center;gap:6px;
            margin-top:8px;padding:4px 10px;border-radius:999px;
            background:rgba(255,255,255,.22);font-size:11px;font-weight:700;
            border:1px solid rgba(255,255,255,.35);
        }
        .overlay-hero .info .status-chip:before{content:'';width:6px;height:6px;border-radius:50%;background:#a7f3d0}

        .ov-info-row{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:11px 0;border-top:1px solid #f0f1f5}
        .ov-info-row:first-child{border-top:0}
        .ov-label{font-size:11px;text-transform:uppercase;letter-spacing:.6px;color:#a0a4b4;font-weight:700}
        .ov-value{font-size:13px;color:var(--ink);font-weight:600;text-align:right;word-break:break-word}

        .ov-pw-block{
            margin-top:14px;padding:14px;border-radius:12px;
            background:var(--amber-bg);
            border:1px solid var(--amber-bd);
        }
        .ov-pw-block h4{
            font:700 11px Manrope,sans-serif;text-transform:uppercase;letter-spacing:.6px;
            color:var(--amber);margin:0 0 10px;display:flex;align-items:center;gap:6px;
        }
        .ov-pw-block h4 svg{width:14px;height:14px;stroke:var(--amber);fill:none;stroke-width:2}
        .ov-pw-wrap{display:flex;gap:8px;align-items:center}
        .ov-pw-value{
            flex:1;padding:10px 12px;border-radius:9px;
            background:#fff;border:1px dashed #fbbf24;
            font-family:'SF Mono',Consolas,monospace;font-size:14px;font-weight:700;color:#78350f;
            letter-spacing:.5px;
        }
        .ov-pw-btn{
            padding:8px 12px;border-radius:8px;border:1px solid #fbbf24;
            background:#fff;color:var(--amber);font-size:11px;font-weight:700;cursor:pointer;
            transition:background .15s;
        }
        .ov-pw-btn:hover{background:#fef3c7}
        .ov-pw-hint{font-size:11px;color:var(--amber);margin:8px 0 0;opacity:.85}

        .ov-actions-row{
            display:flex;gap:10px;margin-top:16px;
        }
        .btn-edit{
            flex:1;padding:11px 14px;border-radius:9px;
            border:1px solid #c9c3f7;background:linear-gradient(135deg,#eef0ff,#f3eeff);color:var(--purple);
            font-size:13px;font-weight:700;cursor:pointer;
            display:flex;align-items:center;justify-content:center;gap:8px;
            transition:all .15s ease;
        }
        .btn-edit:hover{background:#e4e7ff}
        .btn-edit svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        .ov-delete-wrap{
            margin-top:14px;padding:14px;border-radius:12px;
            background:var(--rose-bg);border:1px solid var(--rose-bd);
        }
        .ov-delete-wrap h4{
            font:700 11px Manrope,sans-serif;text-transform:uppercase;letter-spacing:.6px;
            color:#b91c1c;margin:0 0 10px;
        }
        .ov-delete-form{display:flex;gap:10px;align-items:center;margin:0}
        .ov-delete-btn{
            flex:1;padding:11px 14px;border-radius:9px;
            border:1px solid #fca5a5;background:#fff;color:#b91c1c;
            font-size:13px;font-weight:700;cursor:pointer;
            display:flex;align-items:center;justify-content:center;gap:8px;
            transition:all .15s ease;
        }
        .ov-delete-btn:hover{background:#fee2e2}
        .ov-delete-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        #instructorList{display:none}
        #instructorList.open{display:block;animation:fadeIn .2s ease}

        .panel{
            background:#fff;border:1px solid var(--line);border-radius:16px;
            box-shadow:0 4px 14px rgba(20,30,60,.05);
            padding:24px;
        }
        .panel-head{margin-bottom:20px}
        .panel-head h2{font:800 17px Manrope,sans-serif;margin:0 0 4px;letter-spacing:-.3px}
        .panel-head p{color:var(--muted);font-size:12px;margin:0}

        .dept-block{margin-bottom:26px}
        .dept-block:last-child{margin-bottom:0}
        .dept-title{
            display:flex;align-items:center;gap:12px;
            font:800 17px Manrope,sans-serif;letter-spacing:-.4px;
            margin:0 0 14px;color:var(--ink);
            padding-left:14px;position:relative;
        }
        .dept-title::before{
            content:'';position:absolute;left:0;top:4px;bottom:4px;width:5px;border-radius:3px;
            background:var(--dept-accent, #4f63e8);
        }
        .dept-title .dept-badge{
            font:700 11px Manrope,sans-serif;
            padding:4px 10px;border-radius:999px;
            background:#f0efff;color:var(--dept-accent, #4f63e8);
            letter-spacing:.4px;
            border:1px solid rgba(79,99,232,.14);
        }

        .subject-block{
            margin:0 0 18px 6px;
            padding:16px 18px;
            background:linear-gradient(135deg,#fbfbff,#f6f4ff);
            border:1px solid #eef0f7;border-radius:14px;
        }
        .subject-title{
            display:flex;align-items:center;justify-content:space-between;
            font:800 14px Manrope,sans-serif;margin:0 0 12px;color:#3d4160;
            letter-spacing:-.2px;
        }
        .subject-title .subj-count{
            font:700 11px Manrope,sans-serif;
            padding:3px 10px;border-radius:999px;
            background:#fff;color:#6a6480;border:1px solid #eef0f7;
        }
        .schedule-block{margin:0 0 12px}
        .schedule-block:last-child{margin-bottom:0}
        .schedule-title{
            display:flex;align-items:center;gap:8px;
            font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;
            color:#7c83a0;margin:0 0 8px;
        }
        .schedule-title svg{width:13px;height:13px;stroke:#7c83a0;fill:none;stroke-width:2}

        .teacher-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px}
        .teacher-card{
            display:flex;align-items:center;gap:12px;
            padding:12px 14px;background:#fff;border:1px solid #eef0f7;
            border-radius:12px;text-align:left;width:100%;font:inherit;color:inherit;
            transition:all .15s ease;cursor:pointer;position:relative;
        }
        .teacher-card:hover{
            border-color:#c9c3f7;background:linear-gradient(135deg,#f6f4ff,#eef1ff);
            transform:translateY(-1px);box-shadow:0 8px 20px rgba(79,99,232,.12);
        }
        .teacher-card .avatar{
            width:44px;height:44px;border-radius:12px;
            background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
            display:grid;place-items:center;font-size:13px;font-weight:700;flex:none;
            overflow:hidden;
            box-shadow:0 4px 12px rgba(79,99,232,.28);
        }
        .teacher-card .avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .teacher-card .info{min-width:0;flex:1}
        .teacher-card .name{display:block;font-weight:700;color:var(--ink);font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .teacher-card:hover .name{color:var(--purple)}
        .teacher-card .meta{display:flex;align-items:center;gap:6px;margin-top:3px;font-size:11px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .teacher-card .dot{width:6px;height:6px;border-radius:50%;flex:none;background:var(--green)}

        .trash-btn{
            flex:none;width:32px;height:32px;border-radius:8px;
            background:var(--rose-bg);color:#b91c1c;border:1px solid var(--rose-bd);
            display:flex;align-items:center;justify-content:center;
            font-size:16px;line-height:1;cursor:pointer;
            transition:all .15s ease;padding:0;
        }
        .trash-btn:hover{background:#fee2e2;border-color:#fca5a5;color:#991b1b;transform:scale(1.05)}
        .trash-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        .empty{padding:32px;text-align:center;color:var(--muted);font-size:13px;background:#fafbff;border-radius:12px}

        .teacher-form{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
        .teacher-form .field{display:flex;flex-direction:column;gap:6px}
        .teacher-form .field.full{grid-column:1 / -1}
        .teacher-form label{font-size:12px;font-weight:700;color:#334155}
        .teacher-form input,
        .teacher-form select{
            width:100%;height:42px;padding:0 12px;
            border:1px solid #dfe3ee;border-radius:9px;font:inherit;font-size:13px;background:#fff;
            transition:border-color .15s, box-shadow .15s;
        }
        .teacher-form input:focus,
        .teacher-form select:focus{
            outline:none;border-color:#6857e8;box-shadow:0 0 0 3px rgba(104,87,232,.14);
        }

        .password-field{display:flex;gap:8px}
        .password-field input{flex:1;font-family:'SF Mono',Consolas,monospace;letter-spacing:.5px}
        .password-field .gen-btn{
            flex:none;padding:0 14px;height:42px;border-radius:9px;border:1px solid #e0dafd;
            background:#f2f0ff;color:#6857e8;font-weight:700;font-size:12px;cursor:pointer;
            white-space:nowrap;transition:background .15s;
        }
        .password-field .gen-btn:hover{background:#e8e4ff}

        .teacher-form .actions{grid-column:1 / -1;display:flex;justify-content:flex-end;gap:10px;margin-top:6px}
        .teacher-form .submit-btn{
            padding:12px 22px;border:0;border-radius:10px;
            background:linear-gradient(135deg,#4f63e8,#7b6cf6);color:#fff;
            font-weight:700;font-size:13px;cursor:pointer;
            box-shadow:0 10px 22px rgba(79,99,232,.28);
            transition:transform .15s,opacity .2s;
        }
        .teacher-form .submit-btn:hover{transform:translateY(-1px);opacity:.95}

        .form-msg{padding:10px 12px;border-radius:9px;font-size:12px;margin-bottom:14px}
        .form-msg.err{background:var(--rose-bg);color:#b91c1c;border:1px solid var(--rose-bd)}
        .form-msg.ok{background:var(--green-bg);color:#065f46;border:1px solid var(--green-bd)}

        .credential-card{
            margin:16px 0 0;padding:18px;border-radius:14px;
            background:linear-gradient(135deg,#f0fbf6,#eaf7f1);
            border:1px solid #c5eadb;
            box-shadow:0 6px 18px rgba(22,163,74,.08);
        }
        .credential-card h3{margin:0 0 4px;font:800 15px Manrope,sans-serif;color:#1f6f52}
        .credential-card p{margin:0 0 12px;font-size:12px;color:#2d8a68}
        .cred-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:9px 0;border-top:1px solid #d9efe4}
        .cred-row:first-of-type{border-top:0}
        .cred-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#5c9b83}
        .cred-value{font-family:'SF Mono',Consolas,monospace;font-size:13px;font-weight:700;color:#155e42;word-break:break-all}
        .copy-btn{
            padding:6px 12px;border:1px solid #9fd6bd;border-radius:8px;
            background:#fff;color:#1f6f52;font-size:11px;font-weight:700;cursor:pointer;
        }
        .copy-btn:hover{background:#effaf5}

        .modal-backdrop{position:fixed;inset:0;background:rgba(15,20,35,.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);display:none;align-items:center;justify-content:center;padding:20px;z-index:300}
        .modal-backdrop.open{display:flex;animation:fadeIn .15s ease}
        .modal{width:100%;max-width:500px;background:#fff;border-radius:20px;box-shadow:0 30px 80px rgba(20,30,60,.4);overflow:hidden;animation:pop .2s ease;max-height:92vh;overflow-y:auto}
        @keyframes pop{from{transform:scale(.96);opacity:0}to{transform:scale(1);opacity:1}}
        .modal-hero{
            padding:30px 24px 22px;text-align:center;position:relative;
            background:linear-gradient(135deg, #4f63e8 0%, #7b6cf6 60%, #8b6cf6 100%);
            color:#fff;
        }
        .modal-close{
            position:absolute;top:12px;right:12px;width:32px;height:32px;border-radius:50%;
            background:rgba(255,255,255,.22);border:1px solid rgba(255,255,255,.35);
            color:#fff;display:grid;place-items:center;cursor:pointer;font-size:18px;line-height:1;
            transition:background .15s;
        }
        .modal-close:hover{background:rgba(255,255,255,.35)}
        .modal-avatar{
            width:80px;height:80px;border-radius:24px;margin:0 auto 14px;
            background:rgba(255,255,255,.2);color:#fff;
            display:grid;place-items:center;font:800 28px Manrope,sans-serif;
            box-shadow:0 10px 28px rgba(0,0,0,.2);overflow:hidden;
            border:2px solid rgba(255,255,255,.35);
        }
        .modal-avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .modal-hero h3{font:800 21px Manrope,sans-serif;letter-spacing:-.5px;margin:0 0 4px;color:#fff}
        .modal-hero .subject{font-size:12px;color:rgba(255,255,255,.85);margin:0 0 12px}

        .modal-body{padding:22px 24px 24px}
        .profile-form{display:grid;gap:14px}
        .profile-form label{font-size:12px;font-weight:700;color:#334155;display:block;margin-bottom:6px}
        .profile-form input[type="text"]{width:100%;height:44px;padding:0 14px;border:1px solid #dfe3ee;border-radius:10px;font:inherit;font-size:14px}
        .profile-form input[type="text"]:focus{outline:none;border-color:#6857e8;box-shadow:0 0 0 3px rgba(104,87,232,.14)}

        .avatar-editor{display:flex;align-items:center;gap:16px;margin-bottom:6px}
        .avatar-preview{
            width:80px;height:80px;border-radius:20px;flex:none;
            background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
            display:grid;place-items:center;font:800 26px Manrope,sans-serif;overflow:hidden;
            box-shadow:0 10px 22px rgba(79,99,232,.28);
        }
        .avatar-preview img{width:100%;height:100%;object-fit:cover;display:block}
        .avatar-actions{display:flex;flex-direction:column;gap:6px;font-size:12px;color:var(--muted)}
        .file-btn{display:inline-block;padding:8px 12px;border-radius:9px;background:#f2f0ff;color:#6857e8;font-weight:700;font-size:12px;cursor:pointer;border:1px solid #e0dafd;text-align:center}
        .file-btn:hover{background:#e8e4ff}
        .file-btn input{display:none}
        .file-hint{font-size:11px;color:#a0a4b4}

        .profile-msg{padding:10px 12px;border-radius:9px;font-size:12px;margin-bottom:12px}
        .profile-msg.err{background:var(--rose-bg);color:#b91c1c;border:1px solid var(--rose-bd)}
        .profile-msg.ok{background:var(--green-bg);color:#065f46;border:1px solid var(--green-bd)}

        .profile-submit{width:100%;padding:12px 14px;border-radius:10px;border:0;background:linear-gradient(135deg,#4f63e8,#7b6cf6);color:#fff;font-weight:700;font-size:14px;cursor:pointer;box-shadow:0 10px 22px rgba(79,99,232,.28)}
        .profile-submit:hover{transform:translateY(-1px);opacity:.95}

        @media(max-width:900px){ .teacher-form{grid-template-columns:1fr 1fr} }
        @media(max-width:760px){
            .sidebar{position:static;width:100%;height:auto;padding:14px 16px;flex-direction:row;align-items:center;flex-wrap:wrap;gap:10px;border-right:0;border-bottom:1px solid var(--line)}
            .brand{padding:0;flex:1;min-width:160px}
            .admin-chip{margin-bottom:0;width:auto;padding:6px 10px 6px 6px}
            .admin-chip-info{display:none}
            .side-nav{display:none}
            .side-bottom{margin:0;padding:0;border:0;width:auto}
            .logout{padding:8px 12px;font-size:12px}
            .main{margin-left:0}
            .topbar{padding:16px 16px 0}
            .wrap{padding:16px 16px 40px}
            .page-head h1{font-size:23px}
            .panel{padding:16px}
            .teacher-grid{grid-template-columns:1fr}
            .teacher-form{grid-template-columns:1fr}
            .hero-panel{padding:20px}
            .hero-inner{flex-direction:column;align-items:flex-start}
            .hero-actions{width:100%}
            .hero-btn{flex:1;justify-content:center}
            .profile-overlay-inner{width:100%;padding:16px 16px 24px}
            .overlay-hero{flex-direction:column;text-align:center}
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <a href="admindashboard.php" class="brand"><span class="mark">S</span> studentrack</a>

    <button class="admin-chip" type="button" onclick="openEditProfile()">
        <span class="admin-avatar">
            <?php if ($adminAvatarUrl): ?>
                <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="Admin avatar">
            <?php else: ?>
                <?= htmlspecialchars($adminInitials) ?>
            <?php endif; ?>
        </span>
        <div class="admin-chip-info">
            <b><?= htmlspecialchars($adminName) ?></b>
            <small><?= htmlspecialchars($adminEmail) ?></small>
            <span class="edit-hint">✎ Edit profile</span>
        </div>
    </button>

    <nav class="side-nav">
        <a class="active" href="admindashboard.php">
            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Instructors
        </a>
    </nav>

    <div class="side-bottom">
        <a class="logout" href="../loginpage/logout.php">Log out</a>
    </div>
</aside>

<main class="main">
    <div class="topbar">
        <div class="crumb">Admin <span style="padding:0 6px;color:#c1c4cf">/</span> <b>Instructors</b></div>
        <div class="date-pill"><?= htmlspecialchars(date('l, F j, Y')) ?></div>
    </div>

    <div class="wrap">
        <div class="page-head">
            <h1>Manage instructors</h1>
            <p>Add or edit instructors in slide-in panels. Login is password-only.</p>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="profile-msg ok" style="margin-bottom:18px;">Instructor account deleted successfully.</div>
        <?php endif; ?>

        <section class="hero-panel">
            <div class="hero-inner">
                <div class="hero-text">
                    <h2>Instructors</h2>
                    <p><?= $countAll ?> instructor<?= $countAll === 1 ? '' : 's' ?> on record — grouped by department, subject, and schedule.</p>
                </div>
                <div class="hero-actions">
                    <button type="button" class="hero-btn" id="toggleInstructorsBtn" onclick="toggleInstructorList()" aria-expanded="false">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span id="toggleInstructorsLabel">Show all instructors</span>
                        <span class="badge-count"><?= $countAll ?></span>
                    </button>
                    <button type="button" class="hero-btn ghost" onclick="openAddInstructor()">
                        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Add new instructor
                    </button>
                </div>
            </div>
        </section>

        <section class="panel" id="instructorList" style="margin-bottom:22px;">
            <div class="panel-head">
                <h2>All instructors</h2>
                <p><?= $countAll ?> instructor<?= $countAll === 1 ? '' : 's' ?> — grouped by department, then subject, then schedule.</p>
            </div>

            <?php if ($countAll === 0): ?>
                <div class="empty">No instructors yet. Click <b>Add new instructor</b> to get started.</div>
            <?php else: ?>
                <?php foreach ($grouped as $department => $subjects): ?>
                    <?php $accent = deptColor($department); ?>
                    <div class="dept-block" style="--dept-accent: <?= htmlspecialchars($accent) ?>">
                        <h3 class="dept-title">
                            <?= htmlspecialchars($department) ?>
                            <span class="dept-badge">
                                <?= array_sum(array_map(function($s){
                                    return array_sum(array_map('count', $s));
                                }, $subjects)) ?> instructor(s)
                            </span>
                        </h3>

                        <?php foreach ($subjects as $subject => $schedules): ?>
                            <?php
                                $subjectTotal = 0;
                                foreach ($schedules as $__list) { $subjectTotal += count($__list); }
                            ?>
                            <div class="subject-block">
                                <h4 class="subject-title">
                                    <?= htmlspecialchars($subject) ?>
                                    <span class="subj-count"><?= $subjectTotal ?></span>
                                </h4>

                                <?php foreach ($schedules as $schedule => $teachers): ?>
                                    <div class="schedule-block">
                                        <p class="schedule-title">
                                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                            <?= htmlspecialchars($schedule) ?>
                                        </p>

                                        <div class="teacher-grid">
                                            <?php foreach ($teachers as $t): ?>
                                                <?php
                                                    $initials = strtoupper(substr($t['name'], 0, 1) . (strstr($t['name'], ' ') ? substr(strstr($t['name'], ' '), 1, 1) : ''));
                                                    $initials = $initials ?: strtoupper(substr($t['name'], 0, 2));
                                                    $schedSplit = splitSchedule($t['schedule'] ?? '');
                                                ?>
                                                <div class="teacher-card"
                                                    data-id="<?= (int)$t['id'] ?>"
                                                    data-name="<?= htmlspecialchars($t['name'], ENT_QUOTES) ?>"
                                                    data-password="<?= htmlspecialchars($t['plain_password'] ?? '', ENT_QUOTES) ?>"
                                                    data-department="<?= htmlspecialchars($t['department'] ?? '—', ENT_QUOTES) ?>"
                                                    data-subject="<?= htmlspecialchars($t['subject'] ?? '—', ENT_QUOTES) ?>"
                                                    data-year="<?= htmlspecialchars($t['year_level'] ?? '—', ENT_QUOTES) ?>"
                                                    data-semester="<?= htmlspecialchars($t['semester'] ?? '—', ENT_QUOTES) ?>"
                                                    data-schedule="<?= htmlspecialchars($t['schedule'] ?? '—', ENT_QUOTES) ?>"
                                                    data-day="<?= htmlspecialchars($schedSplit['day'], ENT_QUOTES) ?>"
                                                    data-time="<?= htmlspecialchars($schedSplit['time'], ENT_QUOTES) ?>"
                                                    data-date="<?= htmlspecialchars(date('F j, Y', strtotime($t['created_at'])), ENT_QUOTES) ?>"
                                                    data-initials="<?= htmlspecialchars($initials, ENT_QUOTES) ?>"
                                                    onclick="openProfile(this)">
                                                    <span class="avatar"><?= htmlspecialchars($initials) ?></span>
                                                    <div class="info">
                                                        <span class="name"><?= htmlspecialchars($t['name']) ?></span>
                                                        <span class="meta">
                                                            <span class="dot"></span>
                                                            <?php if ($t['year_level']): ?><?= htmlspecialchars($t['year_level']) ?> · <?php endif; ?>
                                                            <?php if ($t['semester']): ?><?= htmlspecialchars($t['semester']) ?><?php endif; ?>
                                                            <?php if (!$t['year_level'] && !$t['semester']): ?>Approved<?php endif; ?>
                                                        </span>
                                                    </div>
                                                    <form method="post" style="margin:0;" onsubmit="return confirm('Delete instructor &quot;<?= htmlspecialchars($t['name'], ENT_QUOTES) ?>&quot;? This cannot be undone.');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                        <button class="trash-btn" type="submit" title="Delete instructor account" onclick="event.stopPropagation();">
                                                            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</main>

<!-- ADD INSTRUCTOR OVERLAY -->
<div class="profile-overlay <?= $openAddForm ? 'open' : '' ?>" id="addInstructorOverlay">
    <div class="profile-overlay-inner" role="dialog" aria-modal="true">

        <div class="overlay-head">
            <button type="button" class="overlay-back" onclick="closeAddInstructor()">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Back to dashboard
            </button>
            <button type="button" class="overlay-close" aria-label="Close" onclick="closeAddInstructor()">×</button>
        </div>

        <div class="overlay-card">
            <h2>Add a new instructor <span class="pill">NEW</span></h2>
            <p>Fill in the details. The password is used to log in — keep it unique so two instructors never share the same login.</p>

            <?php if ($addErr): ?>
                <div class="form-msg err"><?= htmlspecialchars($addErr) ?></div>
            <?php endif; ?>
            <?php if ($addMsg && !$newTeacher): ?>
                <div class="form-msg ok"><?= htmlspecialchars($addMsg) ?></div>
            <?php endif; ?>

            <?php if ($newTeacher): ?>
                <div class="credential-card">
                    <h3>✅ Instructor created — save these credentials now</h3>
                    <p>You can also find this password later by clicking the instructor's card and pressing <b>Show password</b>.</p>

                    <div class="cred-row">
                        <span class="cred-label">Name</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['name']) ?></span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Password (login)</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['password']) ?></span>
                        <button type="button" class="copy-btn" onclick="copyCredential(this, '<?= htmlspecialchars($newTeacher['password'], ENT_QUOTES) ?>')">Copy</button>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Department</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['department']) ?></span>
                    </div>
                    <div class="cred-row">
                        <span class="cred-label">Subject</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['subject']) ?></span>
                    </div>
                    <?php if ($newTeacher['year']): ?>
                    <div class="cred-row">
                        <span class="cred-label">Year level</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['year']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($newTeacher['semester']): ?>
                    <div class="cred-row">
                        <span class="cred-label">Semester</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['semester']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($newTeacher['schedule']): ?>
                    <div class="cred-row">
                        <span class="cred-label">Schedule</span>
                        <span class="cred-value"><?= htmlspecialchars($newTeacher['schedule']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form class="teacher-form" method="post" autocomplete="off" style="margin-top:18px;">
                <input type="hidden" name="form" value="add_teacher">

                <div class="field full">
                    <label for="t_name">Full name</label>
                    <input id="t_name" name="t_name" type="text" maxlength="120"
                           value="<?= htmlspecialchars($addValues['tName'] ?? '') ?>"
                           placeholder="e.g. Maria Santos" required>
                </div>

                <div class="field">
                    <label for="t_password">Password (used to log in)</label>
                    <div class="password-field">
                        <input id="t_password" name="t_password" type="text" maxlength="64"
                               minlength="6" required
                               placeholder="At least 6 characters">
                        <button type="button" class="gen-btn" onclick="generatePassword('t_password')">Generate</button>
                    </div>
                </div>

                <div class="field">
                    <label for="t_department">Department</label>
                    <input id="t_department" name="t_department" type="text" maxlength="120"
                           value="<?= htmlspecialchars($addValues['tDepartment'] ?? '') ?>"
                           placeholder="e.g. College of Education" required>
                </div>

                <div class="field">
                    <label for="t_subject">Subject</label>
                    <input id="t_subject" name="t_subject" type="text" maxlength="120"
                           value="<?= htmlspecialchars($addValues['tSubject'] ?? '') ?>"
                           placeholder="e.g. Mathematics in the Modern World" required>
                </div>

                <div class="field">
                    <label for="t_year">Year level</label>
                    <select id="t_year" name="t_year">
                        <option value="">— Select —</option>
                        <?php foreach (['1st Year','2nd Year','3rd Year','4th Year'] as $y): ?>
                            <option value="<?= htmlspecialchars($y, ENT_QUOTES) ?>"
                                <?= ($addValues['tYear'] ?? '') === $y ? 'selected' : '' ?>>
                                <?= htmlspecialchars($y) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="t_semester">Semester</label>
                    <select id="t_semester" name="t_semester">
                        <option value="">— Select —</option>
                        <?php foreach (['1st Semester','2nd Semester','Summer'] as $sem): ?>
                            <option value="<?= htmlspecialchars($sem, ENT_QUOTES) ?>"
                                <?= ($addValues['tSemester'] ?? '') === $sem ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sem) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="t_day">Schedule day</label>
                    <select id="t_day" name="t_day">
                        <option value="">— Select —</option>
                        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day): ?>
                            <option value="<?= htmlspecialchars($day, ENT_QUOTES) ?>"
                                <?= ($addValues['tDay'] ?? '') === $day ? 'selected' : '' ?>>
                                <?= htmlspecialchars($day) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="t_time">Schedule time</label>
                    <input id="t_time" name="t_time" type="text" maxlength="40"
                           value="<?= htmlspecialchars($addValues['tTime'] ?? '') ?>"
                           placeholder="e.g. 9:00 AM – 10:30 AM">
                </div>

                <div class="actions">
                    <button type="button" class="submit-btn" style="background:#fff;color:#4a5168;box-shadow:none;border:1px solid var(--line);" onclick="closeAddInstructor()">Cancel</button>
                    <button type="submit" class="submit-btn">Create instructor</button>
                </div>
            </form>
        </div>

        <div style="text-align:center;font-size:11px;color:#a0a4b4;margin-top:10px;">
            Press <b>Esc</b> or click outside to close.
        </div>
    </div>
</div>

<!-- INSTRUCTOR PROFILE OVERLAY (view) -->
<div class="profile-overlay" id="profileOverlay">
    <div class="profile-overlay-inner" role="dialog" aria-modal="true">

        <div class="overlay-head">
            <button type="button" class="overlay-back" onclick="closeProfile()">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Back to dashboard
            </button>
            <button type="button" class="overlay-close" aria-label="Close" onclick="closeProfile()">×</button>
        </div>

        <div class="overlay-hero">
            <div class="avatar" id="ovAvatar">?</div>
            <div class="info">
                <h3 id="ovName">Instructor name</h3>
                <p id="ovDepartment">—</p>
                <span class="status-chip">Approved</span>
            </div>
        </div>

        <div class="overlay-card">
            <h2>Instructor details <span class="pill">INFO</span></h2>
            <p>All registered information. Click <b>Edit</b> to fix any mistakes.</p>

            <div class="ov-info-row">
                <span class="ov-label">Department</span>
                <span class="ov-value" id="ovDepartment2">—</span>
            </div>
            <div class="ov-info-row">
                <span class="ov-label">Subject</span>
                <span class="ov-value" id="ovSubject">—</span>
            </div>
            <div class="ov-info-row">
                <span class="ov-label">Year level</span>
                <span class="ov-value" id="ovYear">—</span>
            </div>
            <div class="ov-info-row">
                <span class="ov-label">Semester</span>
                <span class="ov-value" id="ovSemester">—</span>
            </div>
            <div class="ov-info-row">
                <span class="ov-label">Schedule</span>
                <span class="ov-value" id="ovSchedule">—</span>
            </div>
            <div class="ov-info-row">
                <span class="ov-label">Registered</span>
                <span class="ov-value" id="ovDate">—</span>
            </div>

            <div class="ov-pw-block">
                <h4>
                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Instructor password (login)
                </h4>
                <div class="ov-pw-wrap">
                    <div class="ov-pw-value" id="ovPassword">••••••••</div>
                    <button type="button" class="ov-pw-btn" id="ovPwToggle" onclick="toggleOverlayPassword()">Show</button>
                    <button type="button" class="ov-pw-btn" onclick="copyOverlayPassword(this)">Copy</button>
                </div>
                <p class="ov-pw-hint">Only the admin can see this. Use it if the instructor forgets their password.</p>
            </div>

            <div class="ov-actions-row">
                <button type="button" class="btn-edit" id="ovEditBtn" onclick="editCurrentInstructor()">
                    <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    Edit this instructor
                </button>
            </div>

            <div class="ov-delete-wrap">
                <h4>Danger zone</h4>
                <form method="post" class="ov-delete-form" id="ovDeleteForm" onsubmit="return confirm('Delete this instructor account? This cannot be undone.');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="ovDeleteId" value="0">
                    <button class="ov-delete-btn" type="submit">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                        Delete instructor account
                    </button>
                </form>
            </div>
        </div>

        <div style="text-align:center;font-size:11px;color:#a0a4b4;margin-top:10px;">
            Press <b>Esc</b> or click outside to close.
        </div>
    </div>
</div>

<!-- EDIT INSTRUCTOR OVERLAY -->
<div class="profile-overlay <?= $openEdit ? 'open' : '' ?>" id="editInstructorOverlay">
    <div class="profile-overlay-inner" role="dialog" aria-modal="true">

        <div class="overlay-head">
            <button type="button" class="overlay-back" onclick="closeEditInstructor()">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Back
            </button>
            <button type="button" class="overlay-close" aria-label="Close" onclick="closeEditInstructor()">×</button>
        </div>

        <div class="overlay-card">
            <h2>Edit instructor <span class="pill">EDIT</span></h2>
            <p>Fix any incorrect information. Changing the password updates the login immediately.</p>

            <?php if ($editErr): ?>
                <div class="form-msg err"><?= htmlspecialchars($editErr) ?></div>
            <?php endif; ?>
            <?php if ($editMsg && !$editErr): ?>
                <div class="form-msg ok"><?= htmlspecialchars($editMsg) ?></div>
            <?php endif; ?>

            <form class="teacher-form" method="post" autocomplete="off" style="margin-top:14px;" id="editInstructorForm">
                <input type="hidden" name="form" value="edit_teacher">
                <input type="hidden" name="edit_id" id="edit_id" value="<?= (int)($editValues['id'] ?? 0) ?>">

                <div class="field full">
                    <label for="e_name">Full name</label>
                    <input id="e_name" name="e_name" type="text" maxlength="120"
                           value="<?= htmlspecialchars($editValues['name'] ?? '') ?>"
                           required>
                </div>

                <div class="field">
                    <label for="e_password">Password (used to log in)</label>
                    <div class="password-field">
                        <input id="e_password" name="e_password" type="text" maxlength="64"
                               minlength="6" required
                               value="<?= htmlspecialchars($editValues['password'] ?? '') ?>">
                        <button type="button" class="gen-btn" onclick="generatePassword('e_password')">Generate</button>
                    </div>
                </div>

                <div class="field">
                    <label for="e_department">Department</label>
                    <input id="e_department" name="e_department" type="text" maxlength="120"
                           value="<?= htmlspecialchars($editValues['department'] ?? '') ?>"
                           required>
                </div>

                <div class="field">
                    <label for="e_subject">Subject</label>
                    <input id="e_subject" name="e_subject" type="text" maxlength="120"
                           value="<?= htmlspecialchars($editValues['subject'] ?? '') ?>"
                           required>
                </div>

                <div class="field">
                    <label for="e_year">Year level</label>
                    <select id="e_year" name="e_year">
                        <option value="">— Select —</option>
                        <?php foreach (['1st Year','2nd Year','3rd Year','4th Year'] as $y): ?>
                            <option value="<?= htmlspecialchars($y, ENT_QUOTES) ?>"
                                <?= ($editValues['year'] ?? '') === $y ? 'selected' : '' ?>>
                                <?= htmlspecialchars($y) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="e_semester">Semester</label>
                    <select id="e_semester" name="e_semester">
                        <option value="">— Select —</option>
                        <?php foreach (['1st Semester','2nd Semester','Summer'] as $sem): ?>
                            <option value="<?= htmlspecialchars($sem, ENT_QUOTES) ?>"
                                <?= ($editValues['semester'] ?? '') === $sem ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sem) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="e_day">Schedule day</label>
                    <select id="e_day" name="e_day">
                        <option value="">— Select —</option>
                        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day): ?>
                            <option value="<?= htmlspecialchars($day, ENT_QUOTES) ?>"
                                <?= ($editValues['day'] ?? '') === $day ? 'selected' : '' ?>>
                                <?= htmlspecialchars($day) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="e_time">Schedule time</label>
                    <input id="e_time" name="e_time" type="text" maxlength="40"
                           value="<?= htmlspecialchars($editValues['time'] ?? '') ?>"
                           placeholder="e.g. 9:00 AM – 10:30 AM">
                </div>

                <div class="actions">
                    <button type="button" class="submit-btn" style="background:#fff;color:#4a5168;box-shadow:none;border:1px solid var(--line);" onclick="closeEditInstructor()">Cancel</button>
                    <button type="submit" class="submit-btn">Save changes</button>
                </div>
            </form>
        </div>

        <div style="text-align:center;font-size:11px;color:#a0a4b4;margin-top:10px;">
            Press <b>Esc</b> or click outside to close.
        </div>
    </div>
</div>

<!-- ADMIN EDIT-PROFILE MODAL -->
<div class="modal-backdrop <?= ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'update_profile') ? 'open' : '' ?>" id="editProfileModal">
    <div class="modal" role="dialog" aria-modal="true">
        <div class="modal-hero">
            <button class="modal-close" type="button" aria-label="Close" onclick="closeEditProfile()">×</button>
            <div class="modal-avatar">
                <?php if ($adminAvatarUrl): ?>
                    <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="Admin avatar" id="headerAvatarPreview">
                <?php else: ?>
                    <span id="headerAvatarPreview"><?= htmlspecialchars($adminInitials) ?></span>
                <?php endif; ?>
            </div>
            <h3>Edit profile</h3>
            <p class="subject">Update your photo and display name</p>
        </div>
        <div class="modal-body">
            <?php if ($profileErr): ?><div class="profile-msg err"><?= htmlspecialchars($profileErr) ?></div><?php endif; ?>
            <?php if ($profileMsg): ?><div class="profile-msg ok"><?= htmlspecialchars($profileMsg) ?></div><?php endif; ?>

            <form class="profile-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="form" value="update_profile">

                <div>
                    <label>Profile picture</label>
                    <div class="avatar-editor">
                        <div class="avatar-preview" id="formAvatarPreview">
                            <?php if ($adminAvatarUrl): ?>
                                <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="Admin avatar">
                            <?php else: ?>
                                <?= htmlspecialchars($adminInitials) ?>
                            <?php endif; ?>
                        </div>
                        <div class="avatar-actions">
                            <label class="file-btn">
                                Choose image
                                <input type="file" name="avatar" accept="image/*" onchange="previewAvatar(this)">
                            </label>
                            <span class="file-hint">JPG, PNG, WEBP or GIF · max 3 MB</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="adminNameInput">Display name</label>
                    <input id="adminNameInput" type="text" name="admin_name" maxlength="80"
                        value="<?= htmlspecialchars($adminName) ?>" required>
                </div>

                <button type="submit" class="profile-submit">Save changes</button>
            </form>
        </div>
    </div>
</div>

<script>
    const addOverlay     = document.getElementById('addInstructorOverlay');
    const profileOverlay = document.getElementById('profileOverlay');
    const editInstructorOverlay = document.getElementById('editInstructorOverlay');
    const editModal      = document.getElementById('editProfileModal');

    let currentPassword = '';
    let passwordVisible = false;
    let currentInstructorData = null;

    function openAddInstructor() {
        addOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';
        addOverlay.querySelector('.profile-overlay-inner').scrollTop = 0;
        const nameInput = document.getElementById('t_name');
        if (nameInput) setTimeout(() => nameInput.focus(), 120);
    }
    function closeAddInstructor() {
        addOverlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    function openProfile(card) {
        const d = card.dataset;
        currentInstructorData = d;

        const avatarEl = document.getElementById('ovAvatar');
        avatarEl.textContent = d.initials || '?';

        document.getElementById('ovName').textContent        = d.name;
        document.getElementById('ovDepartment').textContent  = d.department;

        document.getElementById('ovDepartment2').textContent  = d.department;
        document.getElementById('ovSubject').textContent      = d.subject;
        document.getElementById('ovYear').textContent         = d.year;
        document.getElementById('ovSemester').textContent     = d.semester;
        document.getElementById('ovSchedule').textContent     = d.schedule;
        document.getElementById('ovDate').textContent         = d.date;

        currentPassword = d.password || '';
        passwordVisible = false;
        const pwEl = document.getElementById('ovPassword');
        const pwToggle = document.getElementById('ovPwToggle');
        if (currentPassword) {
            pwEl.textContent = '••••••••';
            pwEl.style.letterSpacing = '3px';
            pwToggle.textContent = 'Show';
            pwToggle.disabled = false;
        } else {
            pwEl.textContent = '— not on record —';
            pwEl.style.letterSpacing = '0';
            pwToggle.textContent = 'Show';
            pwToggle.disabled = true;
        }

        document.getElementById('ovDeleteId').value = d.id;

        profileOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';
        profileOverlay.querySelector('.profile-overlay-inner').scrollTop = 0;
    }
    function closeProfile() {
        profileOverlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    function toggleOverlayPassword() {
        const pwEl = document.getElementById('ovPassword');
        const btn  = document.getElementById('ovPwToggle');
        if (!currentPassword) return;
        passwordVisible = !passwordVisible;
        if (passwordVisible) {
            pwEl.textContent = currentPassword;
            pwEl.style.letterSpacing = '0.5px';
            btn.textContent = 'Hide';
        } else {
            pwEl.textContent = '••••••••';
            pwEl.style.letterSpacing = '3px';
            btn.textContent = 'Show';
        }
    }

    function copyOverlayPassword(btn) {
        if (!currentPassword) return;
        const finish = () => {
            const original = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = original; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(currentPassword).then(finish);
        } else {
            const ta = document.createElement('textarea');
            ta.value = currentPassword;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            finish();
        }
    }

    // Open the edit overlay and pre-fill it with the currently-viewed instructor
    function editCurrentInstructor() {
        const d = currentInstructorData;
        if (!d) return;

        document.getElementById('edit_id').value         = d.id;
        document.getElementById('e_name').value          = d.name;
        document.getElementById('e_password').value      = d.password || '';
        document.getElementById('e_department').value    = d.department === '—' ? '' : d.department;
        document.getElementById('e_subject').value       = d.subject === '—' ? '' : d.subject;
        document.getElementById('e_time').value          = d.time || '';

        // Reset year / semester / day selects
        const ySel = document.getElementById('e_year');
        ySel.value = d.year === '—' ? '' : d.year;

        const sSel = document.getElementById('e_semester');
        sSel.value = d.semester === '—' ? '' : d.semester;

        const dSel = document.getElementById('e_day');
        dSel.value = d.day || '';

        closeProfile();
        editInstructorOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';
        editInstructorOverlay.querySelector('.profile-overlay-inner').scrollTop = 0;
    }

    function closeEditInstructor() {
        editInstructorOverlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    function openEditProfile() {
        editModal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeEditProfile() {
        editModal.classList.remove('open');
        document.body.style.overflow = '';
    }

    function previewAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const url = URL.createObjectURL(input.files[0]);
        document.getElementById('formAvatarPreview').innerHTML = '<img src="' + url + '" alt="Preview">';

        const headerPreview = document.getElementById('headerAvatarPreview');
        if (headerPreview && headerPreview.tagName !== 'IMG') {
            headerPreview.outerHTML = '<img id="headerAvatarPreview" src="' + url + '" alt="Preview">';
        } else if (headerPreview) {
            headerPreview.src = url;
        }
    }

    function copyCredential(btn, text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                const original = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = original; }, 1500);
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = 'Copy'; }, 1500);
        }
    }

    function generatePassword(targetId) {
        const alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let out = '';
        for (let i = 0; i < 10; i++) {
            out += alphabet[Math.floor(Math.random() * alphabet.length)];
        }
        const el = document.getElementById(targetId || 't_password');
        if (el) el.value = out;
    }

    function toggleInstructorList() {
        const list = document.getElementById('instructorList');
        const btn  = document.getElementById('toggleInstructorsBtn');
        const lbl  = document.getElementById('toggleInstructorsLabel');
        const isOpen = list.classList.toggle('open');
        btn.classList.toggle('open', isOpen);
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        lbl.textContent = isOpen ? 'Hide instructors' : 'Show all instructors';
        if (isOpen) {
            list.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.querySelectorAll('.teacher-card').forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('form') || e.target.closest('.trash-btn')) return;
            openProfile(card);
        });
    });

    addOverlay.addEventListener('click', e => {
        if (e.target === addOverlay) closeAddInstructor();
    });
    profileOverlay.addEventListener('click', e => {
        if (e.target === profileOverlay) closeProfile();
    });
    editInstructorOverlay.addEventListener('click', e => {
        if (e.target === editInstructorOverlay) closeEditInstructor();
    });
    editModal.addEventListener('click', e => {
        if (e.target === editModal) closeEditProfile();
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            closeAddInstructor();
            closeProfile();
            closeEditInstructor();
            closeEditProfile();
        }
    });

    <?php if ($openAddForm): ?>
    document.addEventListener('DOMContentLoaded', () => {
        addOverlay.classList.add('open');
        document.body.style.overflow = 'hidden';
    });
    <?php endif; ?>
</script>

</body>
</html>