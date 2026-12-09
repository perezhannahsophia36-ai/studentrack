<?php
// ============================================================
//  Admin Dashboard — self-contained (DB + logic + UI)
// ============================================================

// ---- Session ----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Database connection ----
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

// ---- Ensure admin row exists & fetch fresh data ----
$adminEmail = 'stiiadmin@chiong';
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
$stmt->execute([$adminEmail]);
$admin = $stmt->fetch();

if (!$admin) {
    $pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,?,?)")
        ->execute(['Administrator', $adminEmail, password_hash('stiiadmin@chiong', PASSWORD_DEFAULT), 'admin', 'approved']);
    $stmt->execute([$adminEmail]);
    $admin = $stmt->fetch();
}

// ---- Handle profile update ----
$profileMsg  = '';
$profileErr  = '';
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

// ---- Handle approve / reject ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $id     = (int) $_POST['id'];
    $action = $_POST['action'];
    if (in_array($action, ['approve', 'reject'], true)) {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'teacher'")
            ->execute([$status, $id]);
    }
    $tab = $_POST['tab'] ?? 'pending';
    header('Location: admindashboard.php?tab=' . urlencode($tab));
    exit;
}

// ---- Current tab ----
$tab = $_GET['tab'] ?? 'pending';
if (!in_array($tab, ['pending', 'approved', 'all'], true)) {
    $tab = 'pending';
}

// ---- Counts ----
$countPending  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND status='pending'")->fetchColumn();
$countApproved = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND status='approved'")->fetchColumn();
$countAll      = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();

// ---- Data for the current tab ----
if ($tab === 'pending') {
    $rows = $pdo->query("SELECT * FROM users WHERE role='teacher' AND status='pending' ORDER BY created_at DESC")->fetchAll();
} elseif ($tab === 'approved') {
    $rows = $pdo->query("SELECT * FROM users WHERE role='teacher' AND status='approved' ORDER BY created_at DESC")->fetchAll();
} else {
    $rows = $pdo->query("SELECT * FROM users WHERE role='teacher' ORDER BY created_at DESC")->fetchAll();
}

// ---- Admin display helpers ----
$adminName = $admin['name'] ?? 'Administrator';
$adminInitials = strtoupper(substr($adminName, 0, 1) . (strstr($adminName, ' ') ? substr(strstr($adminName, ' '), 1, 1) : ''));
$adminInitials = $adminInitials ?: 'A';
$adminAvatarUrl = !empty($admin['avatar']) ? '../' . $admin['avatar'] . '?v=' . filemtime(__DIR__ . '/../' . $admin['avatar']) : null;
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
		:root{--ink:#23243a;--muted:#898da1;--purple:#6857e8;--line:#eceef4;--bg:#f6f7fb;--green:#298c6b}
		*{box-sizing:border-box}
		html,body{height:100%}
		body{
			margin:0;color:var(--ink);font:14px 'DM Sans',sans-serif;
			background:
				radial-gradient(900px 500px at 10% -10%, rgba(123,108,246,.14), transparent 60%),
				radial-gradient(800px 500px at 100% 0%, rgba(79,99,232,.12), transparent 60%),
				radial-gradient(800px 500px at 50% 110%, rgba(64,196,160,.10), transparent 60%),
				#f6f7fb;
			background-attachment:fixed;
		}
		/* Subtle grid overlay */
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

		/* ===== Sidebar ===== */
		.sidebar{
			position:fixed;top:0;left:0;bottom:0;width:250px;
			background:#fff;border-right:1px solid var(--line);
			display:flex;flex-direction:column;padding:22px 16px;
			z-index:20;
		}
		.brand{display:flex;align-items:center;gap:10px;font:800 19px Manrope,sans-serif;letter-spacing:-.6px;padding:0 6px 22px}
		.mark{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;display:grid;place-items:center;font:800 16px Manrope,sans-serif}

		/* Admin chip in sidebar */
		.admin-chip{
			display:flex;align-items:center;gap:12px;
			padding:10px;background:#f7f6ff;border:1px solid #eceafd;
			border-radius:12px;width:100%;text-align:left;margin-bottom:20px;
			transition:all .15s ease;
		}
		.admin-chip:hover{border-color:#c9c3f7;background:#f2f0ff;transform:translateY(-1px)}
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
		.edit-hint{
			font-size:10px;color:var(--purple);font-weight:700;margin-top:3px;
			display:flex;align-items:center;gap:4px;
		}

		.side-nav{display:flex;flex-direction:column;gap:4px;margin-top:4px}
		.side-nav a{
			height:40px;display:flex;align-items:center;gap:10px;
			padding:0 12px;border-radius:9px;color:#6c728a;
			font-weight:600;font-size:13px;transition:all .15s ease;
		}
		.side-nav a:hover{background:#f4f2ff;color:var(--purple)}
		.side-nav a.active{background:#f0efff;color:var(--purple)}
		.side-nav svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;flex:none}

		.side-bottom{margin-top:auto;padding-top:16px;border-top:1px solid var(--line)}
		.logout{
			display:flex;align-items:center;justify-content:center;gap:8px;
			width:100%;padding:11px 14px;border-radius:10px;border:0;
			background:#fff0ed;color:#df7867;font-weight:700;font-size:13px;
			transition:all .15s ease;
		}
		.logout:hover{background:#ffe3dd}

		/* ===== Main ===== */
		.main{margin-left:250px;position:relative;z-index:1}
		.topbar{
			display:flex;align-items:center;justify-content:space-between;gap:16px;
			padding:22px 32px 0;flex-wrap:wrap;
		}
		.crumb{font-size:12px;color:var(--muted)}
		.crumb b{color:var(--ink)}
		.date-pill{padding:9px 14px;background:#fff;border:1px solid var(--line);border-radius:9px;font-size:12px;color:var(--muted)}

		.wrap{padding:22px 32px 48px;max-width:1140px}
		.page-head{margin-bottom:22px}
		.page-head h1{font:800 28px Manrope,sans-serif;letter-spacing:-1px;margin:0 0 6px}
		.page-head p{color:var(--muted);font-size:13px;margin:0}

		.tabs{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px}
		.tab{display:inline-flex;align-items:center;gap:10px;padding:12px 18px;border-radius:12px;background:#fff;border:1px solid var(--line);color:#4a5168;font-size:13px;font-weight:600;transition:all .15s ease}
		.tab:hover{border-color:#c9c3f7;color:var(--purple)}
		.tab .count{display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:22px;padding:0 8px;border-radius:999px;background:#f2f1fa;color:#6a6480;font-size:11px;font-weight:700}
		.tab.active{background:linear-gradient(135deg,#4f63e8,#7b6cf6);border-color:transparent;color:#fff;box-shadow:0 8px 20px rgba(79,99,232,.28)}
		.tab.active .count{background:rgba(255,255,255,.22);color:#fff}

		.panel{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 2px 10px rgba(37,48,84,.04);padding:22px}
		.panel-head{margin-bottom:18px}
		.panel-head h2{font:700 15px Manrope,sans-serif;margin:0 0 4px}
		.panel-head p{color:var(--muted);font-size:12px;margin:0}

		/* Teacher grid (name + avatar only) */
		.teacher-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}
		.teacher-card{
			display:flex;align-items:center;gap:12px;
			padding:12px 14px;background:#fbfbff;border:1px solid #eef0f7;
			border-radius:12px;text-align:left;width:100%;font:inherit;color:inherit;
			transition:all .15s ease;cursor:pointer;
		}
		.teacher-card:hover{border-color:#c9c3f7;background:#f6f4ff;transform:translateY(-1px);box-shadow:0 6px 16px rgba(79,99,232,.1)}
		.teacher-card .avatar{
			width:44px;height:44px;border-radius:12px;
			background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
			display:grid;place-items:center;font-size:13px;font-weight:700;flex:none;
			overflow:hidden;
		}
		.teacher-card .avatar img{width:100%;height:100%;object-fit:cover;display:block}
		.teacher-card .info{min-width:0;flex:1}
		.teacher-card .name{display:block;font-weight:700;color:var(--ink);font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
		.teacher-card:hover .name{color:var(--purple)}
		.teacher-card .meta{display:flex;align-items:center;gap:6px;margin-top:3px;font-size:11px;color:var(--muted)}
		.teacher-card .dot{width:6px;height:6px;border-radius:50%;flex:none}
		.dot.pending{background:#c49432}
		.dot.approved{background:#339573}
		.dot.rejected{background:#df7867}

		.empty{padding:28px;text-align:center;color:var(--muted);font-size:13px;background:#fafbff;border-radius:12px}

		/* ===== Modals ===== */
		.modal-backdrop{position:fixed;inset:0;background:rgba(15,20,35,.55);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;padding:20px;z-index:100}
		.modal-backdrop.open{display:flex;animation:fadeIn .15s ease}
		@keyframes fadeIn{from{opacity:0}to{opacity:1}}
		.modal{width:100%;max-width:460px;background:#fff;border-radius:18px;box-shadow:0 30px 80px rgba(20,30,60,.35);overflow:hidden;animation:pop .2s ease}
		@keyframes pop{from{transform:scale(.96);opacity:0}to{transform:scale(1);opacity:1}}
		.modal-hero{padding:28px 24px 20px;text-align:center;background:linear-gradient(135deg,#f4f2ff,#eef1ff);border-bottom:1px solid #edeafd;position:relative}
		.modal-close{position:absolute;top:12px;right:12px;width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.7);border:1px solid #e5e0fb;color:#6857e8;display:grid;place-items:center;cursor:pointer;font-size:18px;line-height:1}
		.modal-close:hover{background:#fff}
		.modal-avatar{width:74px;height:74px;border-radius:22px;margin:0 auto 14px;background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;display:grid;place-items:center;font:800 26px Manrope,sans-serif;box-shadow:0 10px 24px rgba(79,99,232,.32);overflow:hidden}
		.modal-avatar img{width:100%;height:100%;object-fit:cover;display:block}
		.modal-hero h3{font:800 20px Manrope,sans-serif;letter-spacing:-.5px;margin:0 0 4px;color:var(--ink)}
		.modal-hero .subject{font-size:12px;color:#6b7590;margin:0 0 12px}
		.modal-hero .badge{margin-top:2px}

		.modal-body{padding:22px 24px 24px}
		.info-row{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:11px 0;border-top:1px solid #f0f1f5}
		.info-row:first-child{border-top:0}
		.info-label{font-size:11px;text-transform:uppercase;letter-spacing:.6px;color:#a0a4b4;font-weight:700}
		.info-value{font-size:13px;color:var(--ink);font-weight:600;text-align:right;word-break:break-word}
		.info-value.mono{font-family:'SF Mono',Consolas,monospace;font-weight:500;color:#4a5168}

		.badge{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;font-size:11px;font-weight:700}
		.badge:before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
		.badge.pending{background:#fff7e5;color:#c49432}
		.badge.approved{background:#eaf7f1;color:#339573}
		.badge.rejected{background:#fff0ed;color:#df7867}

		.modal-actions{display:flex;gap:10px;margin-top:18px}
		.modal-actions form{flex:1;margin:0}
		.btn{border:0;border-radius:9px;font-size:12px;font-weight:700;padding:9px 14px;transition:transform .15s,opacity .2s}
		.btn:hover{transform:translateY(-1px);opacity:.9}
		.btn.approve{background:#eaf7f1;color:#2d8a68}
		.btn.reject{background:#fff0ed;color:#df7867}
		.modal-actions .btn{width:100%;padding:11px 14px;font-size:13px}
		.modal-actions .btn.approve{background:linear-gradient(135deg,#eaf7f1,#d6f2e6);color:#2d8a68}
		.modal-actions .btn.reject{background:linear-gradient(135deg,#fff0ed,#ffe3dd);color:#df7867}

		/* Admin profile editor */
		.profile-form{display:grid;gap:14px}
		.profile-form label{font-size:12px;font-weight:700;color:#334155;display:block;margin-bottom:6px}
		.profile-form input[type="text"]{
			width:100%;height:44px;padding:0 14px;border:1px solid #dfe3ee;
			border-radius:10px;font:inherit;font-size:14px;
		}
		.profile-form input[type="text"]:focus{outline:none;border-color:#6857e8;box-shadow:0 0 0 3px rgba(104,87,232,.14)}

		.avatar-editor{display:flex;align-items:center;gap:16px;margin-bottom:6px}
		.avatar-preview{
			width:76px;height:76px;border-radius:20px;flex:none;
			background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
			display:grid;place-items:center;font:800 26px Manrope,sans-serif;
			overflow:hidden;box-shadow:0 10px 22px rgba(79,99,232,.28);
		}
		.avatar-preview img{width:100%;height:100%;object-fit:cover;display:block}
		.avatar-actions{display:flex;flex-direction:column;gap:6px;font-size:12px;color:var(--muted)}
		.file-btn{
			display:inline-block;padding:8px 12px;border-radius:9px;
			background:#f2f0ff;color:#6857e8;font-weight:700;
			font-size:12px;cursor:pointer;border:1px solid #e0dafd;text-align:center;
		}
		.file-btn:hover{background:#e8e4ff}
		.file-btn input{display:none}
		.file-hint{font-size:11px;color:#a0a4b4}

		.profile-msg{padding:10px 12px;border-radius:9px;font-size:12px;margin-bottom:12px}
		.profile-msg.err{background:#fff0ed;color:#c0432f;border:1px solid #f7c8bf}
		.profile-msg.ok{background:#eaf7f1;color:#2d8a68;border:1px solid #c5eadb}

		.profile-submit{
			width:100%;padding:12px 14px;border-radius:10px;border:0;
			background:linear-gradient(135deg,#4f63e8,#7b6cf6);color:#fff;
			font-weight:700;font-size:14px;cursor:pointer;
			box-shadow:0 10px 22px rgba(79,99,232,.28);
		}
		.profile-submit:hover{transform:translateY(-1px);opacity:.95}

		/* ===== Responsive ===== */
		@media(max-width:900px){
			.tab{flex:1;justify-content:center;padding:11px 12px}
		}
		@media(max-width:760px){
			.sidebar{
				position:static;width:100%;height:auto;padding:14px 16px;
				flex-direction:row;align-items:center;flex-wrap:wrap;gap:10px;
				border-right:0;border-bottom:1px solid var(--line);
			}
			.brand{padding:0 0 0 0;flex:1;min-width:160px}
			.admin-chip{margin-bottom:0;width:auto;padding:6px 10px 6px 6px}
			.admin-chip-info{display:none}
			.side-nav{display:none}
			.side-bottom{margin:0;padding:0;border:0;width:auto}
			.logout{padding:8px 12px;font-size:12px}
			.main{margin-left:0}
			.topbar{padding:16px 16px 0}
			.wrap{padding:16px 16px 40px}
			.page-head h1{font-size:23px}
			.panel{padding:14px}
			.tabs{gap:6px}
			.tab{padding:10px 8px;font-size:11px;gap:6px}
			.tab .count{min-width:22px;height:20px;font-size:10px}
			.teacher-grid{grid-template-columns:1fr}
			.modal-body{padding:18px}
			.modal-actions{flex-direction:column}
		}
	</style>
</head>
<body>

<!-- ===== Sidebar ===== -->
<aside class="sidebar">
	<a href="admindashboard.php" class="brand"><span class="mark">S</span> studentrack</a>

	<!-- Admin profile chip: click to edit -->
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
			<small>stiiadmin@chiong</small>
			<span class="edit-hint">✎ Edit profile</span>
		</div>
	</button>

	<nav class="side-nav">
		<a class="active" href="admindashboard.php?tab=pending">
			<svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
			Teachers
		</a>
	</nav>

	<div class="side-bottom">
		<a class="logout" href="../logout.php">Log out</a>
	</div>
</aside>

<!-- ===== Main ===== -->
<main class="main">
	<div class="topbar">
		<div class="crumb">Admin <span style="padding:0 6px;color:#c1c4cf">/</span> <b>Teacher approvals</b></div>
		<div class="date-pill"><?= htmlspecialchars(date('l, F j, Y')) ?></div>
	</div>

	<div class="wrap">
		<div class="page-head">
			<h1>Manage teachers</h1>
			<p>Click a teacher to see their full profile and approve or reject.</p>
		</div>

		<div class="tabs">
			<a class="tab <?= $tab === 'pending' ? 'active' : '' ?>" href="admindashboard.php?tab=pending">
				Pending approvals <span class="count"><?= $countPending ?></span>
			</a>
			<a class="tab <?= $tab === 'approved' ? 'active' : '' ?>" href="admindashboard.php?tab=approved">
				Approved teachers <span class="count"><?= $countApproved ?></span>
			</a>
			<a class="tab <?= $tab === 'all' ? 'active' : '' ?>" href="admindashboard.php?tab=all">
				All teachers <span class="count"><?= $countAll ?></span>
			</a>
		</div>

		<section class="panel">
			<div class="panel-head">
				<?php if ($tab === 'pending'): ?>
					<h2>Pending approvals</h2>
					<p>Approve or reject teachers who want to join your school.</p>
				<?php elseif ($tab === 'approved'): ?>
					<h2>Approved teachers</h2>
					<p>Teachers who have been approved and can sign in.</p>
				<?php else: ?>
					<h2>All teachers</h2>
					<p>Full list of registered teachers and their status.</p>
				<?php endif; ?>
			</div>

			<?php if (empty($rows)): ?>
				<div class="empty">
					<?= $tab === 'pending' ? 'No pending registrations right now.' : ($tab === 'approved' ? 'No approved teachers yet.' : 'No teachers registered yet.') ?>
				</div>
			<?php else: ?>
			<div class="teacher-grid">
				<?php foreach ($rows as $t): ?>
					<?php
						$initials = strtoupper(substr($t['name'], 0, 1) . (strstr($t['name'], ' ') ? substr(strstr($t['name'], ' '), 1, 1) : ''));
						$initials = $initials ?: strtoupper(substr($t['name'], 0, 2));
					?>
					<button class="teacher-card"
						type="button"
						data-name="<?= htmlspecialchars($t['name'], ENT_QUOTES) ?>"
						data-email="<?= htmlspecialchars($t['email'], ENT_QUOTES) ?>"
						data-subject="<?= htmlspecialchars($t['subject'] ?: '—', ENT_QUOTES) ?>"
						data-date="<?= htmlspecialchars(date('F j, Y', strtotime($t['created_at'])), ENT_QUOTES) ?>"
						data-status="<?= htmlspecialchars($t['status'], ENT_QUOTES) ?>"
						data-id="<?= (int)$t['id'] ?>"
						data-initials="<?= htmlspecialchars($initials, ENT_QUOTES) ?>">
						<span class="avatar"><?= htmlspecialchars($initials) ?></span>
						<div class="info">
							<span class="name"><?= htmlspecialchars($t['name']) ?></span>
							<span class="meta">
								<span class="dot <?= htmlspecialchars($t['status']) ?>"></span>
								<?= htmlspecialchars(ucfirst($t['status'])) ?>
							</span>
						</div>
					</button>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</section>
	</div>
</main>

<!-- ===== Teacher profile modal ===== -->
<div class="modal-backdrop" id="profileModal">
	<div class="modal" role="dialog" aria-modal="true">
		<div class="modal-hero">
			<button class="modal-close" type="button" aria-label="Close" onclick="closeProfile()">×</button>
			<div class="modal-avatar" id="modalAvatar">?</div>
			<h3 id="modalName">Teacher name</h3>
			<p class="subject" id="modalSubject">—</p>
			<span class="badge pending" id="modalStatus">Pending</span>
		</div>
		<div class="modal-body">
			<div class="info-row">
				<span class="info-label">Email</span>
				<span class="info-value" id="modalEmail">—</span>
			</div>
			<div class="info-row">
				<span class="info-label">Subject</span>
				<span class="info-value" id="modalSubject2">—</span>
			</div>
			<div class="info-row">
				<span class="info-label">Registered</span>
				<span class="info-value" id="modalDate">—</span>
			</div>
			<div class="info-row">
				<span class="info-label">Teacher ID</span>
				<span class="info-value mono" id="modalId">—</span>
			</div>
			<div class="modal-actions" id="modalActions" style="display:none">
				<form method="post">
					<input type="hidden" name="id" id="actionId" value="0">
					<input type="hidden" name="tab" value="pending">
					<button class="btn approve" type="submit" name="action" value="approve">Approve</button>
				</form>
				<form method="post">
					<input type="hidden" name="id" id="actionIdReject" value="0">
					<input type="hidden" name="tab" value="pending">
					<button class="btn reject" type="submit" name="action" value="reject">Reject</button>
				</form>
			</div>
		</div>
	</div>
</div>

<!-- ===== Admin edit profile modal ===== -->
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
	const profileModal = document.getElementById('profileModal');
	const editModal    = document.getElementById('editProfileModal');

	/* ---- Teacher profile ---- */
	function openProfile(btn) {
		const d = btn.dataset;
		document.getElementById('modalAvatar').textContent  = d.initials || '?';
		document.getElementById('modalName').textContent    = d.name;
		document.getElementById('modalSubject').textContent = d.subject;
		document.getElementById('modalEmail').textContent   = d.email;
		document.getElementById('modalSubject2').textContent = d.subject;
		document.getElementById('modalDate').textContent    = d.date;
		document.getElementById('modalId').textContent      = '#' + d.id;

		const status = document.getElementById('modalStatus');
		status.textContent = d.status.charAt(0).toUpperCase() + d.status.slice(1);
		status.className = 'badge ' + d.status;

		const actions = document.getElementById('modalActions');
		if (d.status === 'pending') {
			actions.style.display = 'flex';
			document.getElementById('actionId').value = d.id;
			document.getElementById('actionIdReject').value = d.id;
		} else {
			actions.style.display = 'none';
		}

		profileModal.classList.add('open');
		document.body.style.overflow = 'hidden';
	}
	function closeProfile() {
		profileModal.classList.remove('open');
		document.body.style.overflow = '';
	}

	/* ---- Admin edit profile ---- */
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
		const file = input.files[0];
		const url  = URL.createObjectURL(file);

		const preview = document.getElementById('formAvatarPreview');
		preview.innerHTML = '<img src="' + url + '" alt="Preview">';

		const headerPreview = document.getElementById('headerAvatarPreview');
		if (headerPreview && headerPreview.tagName !== 'IMG') {
			headerPreview.outerHTML = '<img id="headerAvatarPreview" src="' + url + '" alt="Preview">';
		} else if (headerPreview) {
			headerPreview.src = url;
		}
	}

	/* ---- Wire up ---- */
	document.querySelectorAll('.teacher-card').forEach(btn => {
		btn.addEventListener('click', () => openProfile(btn));
	});

	profileModal.addEventListener('click', e => { if (e.target === profileModal) closeProfile(); });
	editModal.addEventListener('click',    e => { if (e.target === editModal)    closeEditProfile(); });

	document.addEventListener('keydown', e => {
		if (e.key === 'Escape') { closeProfile(); closeEditProfile(); }
	});
</script>

</body>
</html>