<?php
// ============================================================
//  Teacher Dashboard — dashboard/teachersdashboard.php
//  College students only — compact Excel/CSV grade upload
// ============================================================

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- DB ----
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

// ---- Resolve login target ----
$loginRel = '../loginpage/login.php';
$loginUrl = file_exists(__DIR__ . '/' . $loginRel) ? $loginRel : null;

// ---- Guard: must be logged-in teacher ----
if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'teacher') {
    if (!$loginUrl) {
        ob_end_clean();
        die('Cannot redirect to login page — no login file found at ' . htmlspecialchars($loginRel));
    }
    header('Location: ' . $loginUrl);
    ob_end_clean();
    exit;
}

// ---- Load fresh teacher row ----
$teacherId = (int) $_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
$stmt->execute([$teacherId]);
$teacher = $stmt->fetch();

if (!$teacher) {
    session_destroy();
    if (!$loginUrl) {
        ob_end_clean();
        die('Cannot redirect to login page — no login file found.');
    }
    header('Location: ' . $loginUrl);
    ob_end_clean();
    exit;
}

$pendingOnly = ($teacher['status'] !== 'approved');

// ---- Fetch admin (for the pop-up modal) ----
$adminInfo = $pdo->query(
    "SELECT name, avatar FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1"
)->fetch() ?: ['name' => "Ma'am Bella", 'avatar' => null];

$adminName      = $adminInfo['name'] ?: "Ma'am Bella";
$adminAvatarRel = $adminInfo['avatar'] ?? null;
$adminAvatarUrl = $adminAvatarRel ? '../' . $adminAvatarRel : null;
$adminInitials  = strtoupper(substr($adminName, 0, 1));

// ---- Ensure grade tables exist ----
$pdo->exec("
CREATE TABLE IF NOT EXISTS grade_batches (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id    INT NOT NULL,
  subject       VARCHAR(120) NOT NULL DEFAULT 'College Grades',
  section       VARCHAR(120) DEFAULT NULL,
  school_year   VARCHAR(20)  DEFAULT NULL,
  term          VARCHAR(40)  DEFAULT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_path   VARCHAR(255) NOT NULL,
  row_count     INT NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$pdo->exec("
CREATE TABLE IF NOT EXISTS grades (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  batch_id     INT NOT NULL,
  teacher_id   INT NOT NULL,
  student_no   VARCHAR(60)  DEFAULT NULL,
  student_name VARCHAR(160) NOT NULL,
  grade        DECIMAL(6,2) DEFAULT NULL,
  remarks      VARCHAR(60)  DEFAULT NULL,
  INDEX (batch_id),
  INDEX (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// ---- Load Composer autoloader if present (for .xlsx/.xls) ----
$autoload = __DIR__ . '/../vendor/autoload.php';
$hasPhpSpreadsheet = false;
if (file_exists($autoload)) {
    require_once $autoload;
    $hasPhpSpreadsheet = class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory');
}

// ---- Helpers ----
function normalizeHeader(string $h): string {
    $h = strtolower(trim($h));
    $h = preg_replace('/[^a-z0-9]+/', ' ', $h);
    return trim($h);
}

function parseUploadedGradeFile(string $tmpPath, string $origName, bool $hasSpreadsheet): array {
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $rawRows = [];

    if ($ext === 'csv') {
        $fh = fopen($tmpPath, 'r');
        if (!$fh) throw new RuntimeException('Could not open CSV file.');
        $firstLine = fgets($fh);
        rewind($fh);
        $delims = [',' => 0, ';' => 0, "\t" => 0];
        foreach ($delims as $d => $_) { $delims[$d] = substr_count($firstLine, $d); }
        arsort($delims);
        $delim = array_key_first($delims) ?: ',';
        while (($row = fgetcsv($fh, 0, $delim)) !== false) {
            $rawRows[] = $row;
        }
        fclose($fh);
    } else {
        if (!$hasSpreadsheet) {
            throw new RuntimeException('Excel parsing not available. Please upload a .csv file, or install phpoffice/phpspreadsheet via Composer.');
        }
        if (!in_array($ext, ['xlsx','xls'], true)) {
            throw new RuntimeException('Unsupported file type. Use .xlsx, .xls, or .csv.');
        }
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tmpPath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($tmpPath);
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($sheet->toArray(null, true, true, false) as $row) {
            $rawRows[] = $row;
        }
    }

    if (!$rawRows) throw new RuntimeException('The file appears to be empty.');

    $headerRow = null;
    $headerIdx = 0;
    foreach ($rawRows as $i => $r) {
        $joined = trim(implode('', array_map('strval', $r)));
        if ($joined !== '') { $headerRow = $r; $headerIdx = $i; break; }
    }
    if (!$headerRow) throw new RuntimeException('Could not find a header row.');

    $map = [];
    foreach ($headerRow as $colIdx => $cell) {
        $key = normalizeHeader((string)$cell);
        if ($key === '') continue;

        if (str_contains($key, 'student no') || $key === 'studentno' || $key === 'id' || $key === 'student id') {
            $map['student_no'] = $colIdx;
        } elseif (str_contains($key, 'name') && !str_contains($key, 'no')) {
            $map['student_name'] = $colIdx;
        } elseif ($key === 'grade' || $key === 'rating' || $key === 'score' || $key === 'final grade') {
            $map['grade'] = $colIdx;
        } elseif (str_contains($key, 'remark')) {
            $map['remarks'] = $colIdx;
        }
    }

    if (!isset($map['student_name'])) {
        throw new RuntimeException('Missing required column: "Student Name". Please add a header row with at least "Student Name".');
    }

    $out = [];
    foreach (array_slice($rawRows, $headerIdx + 1) as $row) {
        $joined = trim(implode('', array_map(fn($v) => is_scalar($v) ? (string)$v : '', $row)));
        if ($joined === '') continue;

        $name = trim((string)($row[$map['student_name']] ?? ''));
        if ($name === '') continue;

        $gradeVal = isset($map['grade']) ? trim((string)($row[$map['grade']] ?? '')) : '';
        $gradeNum = null;
        if ($gradeVal !== '') {
            $clean = preg_replace('/[^0-9.\-]/', '', $gradeVal);
            if ($clean !== '' && is_numeric($clean)) {
                $gradeNum = (float) $clean;
            } else {
                throw new RuntimeException("Invalid grade value for student \"{$name}\": \"{$gradeVal}\"");
            }
        }

        $out[] = [
            'student_no'   => isset($map['student_no']) ? trim((string)($row[$map['student_no']] ?? '')) : null,
            'student_name' => $name,
            'grade'        => $gradeNum,
            'remarks'      => isset($map['remarks']) ? trim((string)($row[$map['remarks']] ?? '')) : null,
        ];
    }

    if (!$out) throw new RuntimeException('No student rows found under the header.');

    return $out;
}

// ---- Handle "download template" ----
if (($_GET['action'] ?? '') === 'template') {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="college_grades_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student No', 'Student Name', 'Grade', 'Remarks']);
    fputcsv($out, ['2024-0001', 'Juan Dela Cruz', '88.5', 'Passed']);
    fputcsv($out, ['2024-0002', 'Maria Santos',   '91',   'Passed']);
    fclose($out);
    exit;
}

// ---- Handle delete of a batch ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'delete_batch') {
    if ($pendingOnly) {
        ob_end_clean();
        header('Location: teachersdashboard.php');
        exit;
    }

    $batchId = (int)($_POST['batch_id'] ?? 0);
    $own = $pdo->prepare("SELECT * FROM grade_batches WHERE id = ? AND teacher_id = ?");
    $own->execute([$batchId, $teacherId]);
    $batch = $own->fetch();
    if ($batch) {
        if ($batch['stored_path'] && file_exists(__DIR__ . '/../' . $batch['stored_path'])) {
            @unlink(__DIR__ . '/../' . $batch['stored_path']);
        }
        $pdo->prepare("DELETE FROM grades WHERE batch_id = ?")->execute([$batchId]);
        $pdo->prepare("DELETE FROM grade_batches WHERE id = ? AND teacher_id = ?")->execute([$batchId, $teacherId]);
        ob_end_clean();
        header('Location: teachersdashboard.php?deleted=1');
        exit;
    }
    ob_end_clean();
    header('Location: teachersdashboard.php');
    exit;
}

// ---- Handle upload (compact, no subject/section fields) ----
$uploadMsg = '';
$uploadErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'upload_grades') {
    if ($pendingOnly) {
        $uploadErr = 'Your account is still pending admin approval. You can upload once approved.';
    } else {
        $file = $_FILES['grade_file'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $uploadErr = 'Please choose an Excel or CSV file to upload.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $uploadErr = 'File must be 5 MB or smaller.';
        } else {
            try {
                $parsed = parseUploadedGradeFile($file['tmp_name'], $file['name'], $hasPhpSpreadsheet);

                if (count($parsed) > 5000) {
                    throw new RuntimeException('Too many student rows (max 5000 per upload).');
                }

                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['xlsx','xls','csv'], true)) $ext = 'csv';
                $dir = __DIR__ . '/../uploads/grades/' . $teacherId;
                if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
                $storedName  = 'college_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $destAbs     = $dir . '/' . $storedName;
                $destRel     = 'uploads/grades/' . $teacherId . '/' . $storedName;

                if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
                    throw new RuntimeException('Could not save the uploaded file.');
                }

                $pdo->beginTransaction();
                $insBatch = $pdo->prepare("
                    INSERT INTO grade_batches
                        (teacher_id, subject, section, school_year, term, original_name, stored_path, row_count)
                    VALUES (?, 'College Grades', NULL, NULL, NULL, ?, ?, ?)
                ");
                $insBatch->execute([
                    $teacherId,
                    $file['name'], $destRel, count($parsed),
                ]);
                $batchId = (int)$pdo->lastInsertId();

                $insRow = $pdo->prepare("
                    INSERT INTO grades (batch_id, teacher_id, student_no, student_name, grade, remarks)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                foreach ($parsed as $r) {
                    $insRow->execute([
                        $batchId, $teacherId,
                        $r['student_no'] ?: null,
                        $r['student_name'],
                        $r['grade'],
                        $r['remarks'] ?: null,
                    ]);
                }
                $pdo->commit();

                $uploadMsg = 'Uploaded successfully — ' . count($parsed) . ' college student(s) saved.';
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $uploadErr = $ex->getMessage();
            }
        }
    }
}

// ---- Load teacher's batches ----
$batchStmt = $pdo->prepare("SELECT * FROM grade_batches WHERE teacher_id = ? ORDER BY created_at DESC");
$batchStmt->execute([$teacherId]);
$batches = $batchStmt->fetchAll();

// ---- Load rows for a selected batch ----
$viewBatch = null;
$viewRows  = [];
if (!$pendingOnly && isset($_GET['batch'])) {
    $bid = (int) $_GET['batch'];
    $own = $pdo->prepare("SELECT * FROM grade_batches WHERE id = ? AND teacher_id = ?");
    $own->execute([$bid, $teacherId]);
    $viewBatch = $own->fetch();
    if ($viewBatch) {
        $rs = $pdo->prepare("SELECT * FROM grades WHERE batch_id = ? ORDER BY student_name");
        $rs->execute([$bid]);
        $viewRows = $rs->fetchAll();
    }
}

// ---- Teacher display helpers ----
$teacherName      = $teacher['name'] ?? 'Teacher';
$teacherInitials  = strtoupper(substr($teacherName, 0, 1) . (strstr($teacherName, ' ') ? substr(strstr($teacherName, ' '), 1, 1) : ''));
$teacherInitials  = $teacherInitials ?: 'T';
$teacherAvatarUrl = !empty($teacher['avatar']) ? '../' . $teacher['avatar'] : null;
$teacherDept      = $teacher['department'] ?? '—';

// ---- Approval modal visibility ----
if ($pendingOnly) {
    $showApprovalModal = true;
} else {
    $showApprovalModal = (!empty($_GET['welcome']) && $_GET['welcome'] === '1')
                       && empty($_SESSION['welcomed_shown']);
    if ($showApprovalModal) {
        $_SESSION['welcomed_shown'] = true;
    }
}

ob_end_flush();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7fb">
    <title>College Grades · Studentrack</title>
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
        a{color:inherit;text-decoration:none}
        button{font:inherit;cursor:pointer}

        .sidebar{
            position:fixed;top:0;left:0;bottom:0;width:250px;background:#fff;
            border-right:1px solid var(--line);display:flex;flex-direction:column;
            padding:22px 16px;z-index:20;
        }
        .brand{display:flex;align-items:center;gap:10px;font:800 19px Manrope,sans-serif;letter-spacing:-.6px;padding:0 6px 22px}
        .mark{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;display:grid;place-items:center;font:800 16px Manrope,sans-serif}

        .teacher-chip{display:flex;align-items:center;gap:12px;padding:10px;background:#f7f6ff;border:1px solid #eceafd;border-radius:12px;width:100%;text-align:left;margin-bottom:20px}
        .teacher-avatar{width:40px;height:40px;border-radius:50%;flex:none;background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;display:grid;place-items:center;font-size:13px;font-weight:700;overflow:hidden}
        .teacher-avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .teacher-chip-info{min-width:0;flex:1}
        .teacher-chip-info b{display:block;font-size:13px;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .teacher-chip-info small{display:block;color:var(--muted);font-size:10px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

        .status-pill{display:inline-block;padding:3px 8px;border-radius:999px;font-size:10px;font-weight:700;margin-top:4px}
        .status-pill.approved{background:#eaf7f1;color:#339573}
        .status-pill.pending{background:#fff7e5;color:#c49432}
        .status-pill.rejected{background:#fff0ed;color:#df7867}

        .side-nav{display:flex;flex-direction:column;gap:4px;margin-top:4px}
        .side-nav a{height:40px;display:flex;align-items:center;gap:10px;padding:0 12px;border-radius:9px;color:#6c728a;font-weight:600;font-size:13px;transition:all .15s ease}
        .side-nav a:hover{background:#f4f2ff;color:var(--purple)}
        .side-nav a.active{background:#f0efff;color:var(--purple)}
        .side-nav svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;flex:none}

        .side-bottom{margin-top:auto;padding-top:16px;border-top:1px solid var(--line)}
        .logout{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:11px 14px;border-radius:10px;border:0;background:#fff0ed;color:#df7867;font-weight:700;font-size:13px}
        .logout:hover{background:#ffe3dd}

        .main{margin-left:250px}
        .topbar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:22px 32px 0;flex-wrap:wrap}
        .crumb{font-size:12px;color:var(--muted)}
        .crumb b{color:var(--ink)}
        .date-pill{padding:9px 14px;background:#fff;border:1px solid var(--line);border-radius:9px;font-size:12px;color:var(--muted)}

        .wrap{padding:22px 32px 48px;max-width:1140px}
        .page-head{margin-bottom:22px}
        .page-head h1{font:800 28px Manrope,sans-serif;letter-spacing:-1px;margin:0 0 6px}
        .page-head p{color:var(--muted);font-size:13px;margin:0}

        .panel{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 2px 10px rgba(37,48,84,.04);padding:22px;margin-bottom:22px}
        .panel-head{margin-bottom:16px}
        .panel-head h2{font:700 15px Manrope,sans-serif;margin:0 0 4px}
        .panel-head p{color:var(--muted);font-size:12px;margin:0}

        .msg{padding:11px 14px;border-radius:10px;font-size:13px;margin-bottom:16px}
        .msg.err{background:#fff0ed;color:#c0432f;border:1px solid #f7c8bf}
        .msg.ok{background:#eaf7f1;color:#2d8a68;border:1px solid #c5eadb}

        .waiting-card{
            padding:26px;border-radius:14px;text-align:center;
            background:linear-gradient(135deg,#fff7e5,#fff1d0);border:1px solid #f6dcae;
            color:#8a6a1c;margin-bottom:22px;
        }
        .waiting-card h3{margin:0 0 6px;font:800 18px Manrope,sans-serif;color:#6a4d11}
        .waiting-card p{margin:0;font-size:13px}

        /* ===== Compact upload toolbar ===== */
        .upload-toolbar{
            display:flex;align-items:center;gap:12px;flex-wrap:wrap;
            padding:14px 16px;border-radius:12px;
            background:#f7f8ff;border:1px dashed #c9c3f7;
        }
        .btn-sm{
            display:inline-flex;align-items:center;justify-content:center;gap:7px;
            padding:9px 16px;border-radius:9px;border:0;
            font-weight:700;font-size:13px;cursor:pointer;
            transition:transform .15s,opacity .2s,background .15s;
            white-space:nowrap;
        }
        .btn-sm svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
        .btn-sm:disabled{opacity:.5;cursor:not-allowed;transform:none}

        .btn-pick{
            background:#fff;color:var(--purple);
            border:1.5px solid #d7d0fb;
        }
        .btn-pick:hover:not(:disabled){background:#f2f0ff;border-color:#c9c3f7}

        .btn-go{
            background:linear-gradient(135deg,#2d8a68,#22a07c);color:#fff;
            box-shadow:0 6px 16px rgba(45,138,104,.28);
        }
        .btn-go:hover:not(:disabled){transform:translateY(-1px);opacity:.95}

        .file-chip{
            display:none;align-items:center;gap:8px;padding:7px 12px;
            background:#fff;border:1px solid #dfe3ee;border-radius:999px;
            font-size:12px;color:#5a6175;max-width:100%;
        }
        .file-chip.show{display:inline-flex}
        .file-chip b{color:var(--ink);font-weight:700;max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .file-chip .rm{
            width:20px;height:20px;border-radius:50%;border:0;
            background:#fff0ed;color:#c0432f;font-weight:800;cursor:pointer;
            display:grid;place-items:center;line-height:1;font-size:12px;
        }
        .file-chip .rm:hover{background:#ffe3dd}

        .template-link{
            margin-left:auto;font-size:12px;color:var(--muted);
            white-space:nowrap;
        }
        .template-link a{color:var(--purple);font-weight:700}
        .template-link a:hover{text-decoration:underline}

        .format-note{
            width:100%;font-size:11px;color:#a0a4b4;margin-top:2px;
        }
        .format-note strong{color:#b45309}

        /* ===== Batch list (now the star of the page) ===== */
        .batch-row{
            display:flex;align-items:center;gap:12px;
            padding:14px 16px;border:1px solid #eef0f7;border-radius:12px;
            margin-bottom:10px;background:#fff;transition:all .15s ease;
        }
        .batch-row:hover{border-color:#c9c3f7;background:#faf9ff;box-shadow:0 4px 12px rgba(79,99,232,.08)}
        .batch-row .meta{flex:1;min-width:0}
        .batch-row .name{
            font-weight:700;color:var(--ink);font-size:14px;display:block;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        .batch-row .sub{font-size:11px;color:var(--muted);margin-top:4px}
        .batch-actions{display:flex;gap:6px;align-items:center}
        .icon-btn{
            width:34px;height:34px;border-radius:8px;border:1px solid #e5e7f0;
            background:#fff;color:#5a6175;display:grid;place-items:center;
            cursor:pointer;transition:all .15s ease;
        }
        .icon-btn:hover{background:#f2f0ff;border-color:#c9c3f7;color:#6857e8}
        .icon-btn.danger{color:#df7867;border-color:#f7d5cf;background:#fff8f6}
        .icon-btn.danger:hover{background:#ffe3dd;border-color:#efb5aa;color:#c0432f}
        .icon-btn svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

        table.data{width:100%;border-collapse:collapse;font-size:13px}
        table.data th, table.data td{padding:10px 12px;text-align:left;border-bottom:1px solid #eef0f7}
        table.data th{font-size:11px;text-transform:uppercase;letter-spacing:.6px;color:#a0a4b4;font-weight:700;background:#fbfbff}
        table.data tr:hover td{background:#fafbff}

        .empty{padding:26px;text-align:center;color:var(--muted);font-size:13px;background:#fafbff;border-radius:12px}

        .grade-good{color:#157347;font-weight:700}
        .grade-warn{color:#b45309;font-weight:700}
        .grade-bad{color:#c0432f;font-weight:700}
        .grade-none{color:#a0a4b4}

        /* ===== Approval pop-up modal ===== */
        .appr-backdrop{
            position:fixed;inset:0;background:rgba(15,20,35,.6);
            backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);
            display:none;align-items:center;justify-content:center;
            padding:20px;z-index:200;
        }
        .appr-backdrop.open{display:flex;animation:fadeIn .18s ease}
        @keyframes fadeIn{from{opacity:0}to{opacity:1}}
        @keyframes popIn{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
        .appr-modal{
            width:100%;max-width:440px;background:#fff;border-radius:20px;
            box-shadow:0 30px 80px rgba(20,30,60,.4);overflow:hidden;
            animation:popIn .22s ease;text-align:center;
        }
        .appr-hero{padding:34px 26px 22px;position:relative}
        .appr-hero.pending{background:linear-gradient(135deg,#fff7e5,#ffeecb)}
        .appr-hero.approved{background:linear-gradient(135deg,#eaf7f1,#d5f2e4)}
        .appr-avatar{
            width:96px;height:96px;border-radius:50%;margin:0 auto 16px;
            background:linear-gradient(135deg,#4f63e8,#8b6cf6);color:#fff;
            display:grid;place-items:center;font:800 32px Manrope,sans-serif;
            box-shadow:0 12px 28px rgba(79,99,232,.35);overflow:hidden;
            border:4px solid #fff;
        }
        .appr-avatar img{width:100%;height:100%;object-fit:cover;display:block}
        .appr-hero h3{margin:0 0 6px;font:800 20px Manrope,sans-serif;letter-spacing:-.4px;color:#23243a}
        .appr-hero .role-tag{
            display:inline-block;font-size:11px;font-weight:700;
            padding:3px 10px;border-radius:999px;background:rgba(255,255,255,.7);
            color:#5a6175;margin-bottom:14px;
        }
        .appr-hero.pending .role-tag{color:#8a6a1c}
        .appr-hero.approved .role-tag{color:#157347}

        .appr-body{padding:22px 26px 0;font-size:14px;color:#3a4058;line-height:1.55}
        .appr-body p{margin:0 0 12px}
        .appr-body p:last-of-type{margin-bottom:0}
        .appr-body strong{color:#23243a}

        .appr-btn{
            margin-top:20px;width:100%;padding:13px 16px;border-radius:11px;border:0;
            font-weight:700;font-size:14px;cursor:pointer;
            display:inline-flex;align-items:center;justify-content:center;gap:8px;
            transition:transform .15s,opacity .2s;
        }
        .appr-btn:hover{transform:translateY(-1px);opacity:.95}
        .appr-btn.pending{background:linear-gradient(135deg,#f0ad2c,#e08a1a);color:#fff;box-shadow:0 10px 22px rgba(224,138,26,.35)}
        .appr-btn.approved{background:linear-gradient(135deg,#2d8a68,#22a07c);color:#fff;box-shadow:0 10px 22px rgba(45,138,104,.35)}
        .appr-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
        .appr-pad{padding:0 26px 26px}

        @media(max-width:760px){
            .sidebar{position:static;width:100%;height:auto;padding:14px 16px;flex-direction:row;align-items:center;flex-wrap:wrap;gap:10px;border-right:0;border-bottom:1px solid var(--line)}
            .brand{padding:0;flex:1;min-width:160px}
            .teacher-chip{margin:0;width:auto;padding:6px 10px 6px 6px}
            .teacher-chip-info{display:none}
            .side-nav{display:none}
            .side-bottom{margin:0;padding:0;border:0;width:auto}
            .logout{padding:8px 12px;font-size:12px}
            .main{margin-left:0}
            .topbar{padding:16px 16px 0}
            .wrap{padding:16px 16px 40px}
            .page-head h1{font-size:23px}
            .panel{padding:14px}
            .template-link{margin-left:0}
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <a href="teachersdashboard.php" class="brand"><span class="mark">S</span> studentrack</a>

    <div class="teacher-chip">
        <span class="teacher-avatar">
            <?php if ($teacherAvatarUrl): ?>
                <img src="<?= htmlspecialchars($teacherAvatarUrl) ?>" alt="">
            <?php else: ?>
                <?= htmlspecialchars($teacherInitials) ?>
            <?php endif; ?>
        </span>
        <div class="teacher-chip-info">
            <b><?= htmlspecialchars($teacherName) ?></b>
            <small><?= htmlspecialchars($teacherDept) ?></small>
            <span class="status-pill <?= htmlspecialchars($teacher['status']) ?>"><?= htmlspecialchars(ucfirst($teacher['status'])) ?></span>
        </div>
    </div>

    <nav class="side-nav">
        <a class="active" href="teachersdashboard.php">
            <svg viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
            Students grades
        </a>
    </nav>

    <div class="side-bottom">
        <a class="logout" href="../loginpage/logout.php">Log out</a>
    </div>
</aside>

<main class="main">
    <div class="topbar">
        <div class="crumb">Teacher <span style="padding:0 6px;color:#c1c4cf">/</span> <b>Students grades</b></div>
        <div class="date-pill"><?= htmlspecialchars(date('l, F j, Y')) ?></div>
    </div>

    <div class="wrap">
        <div class="page-head">
            <h1>Students grades</h1>
            <p>Upload one Excel or CSV file of your college students' grades.</p>
        </div>

        <?php if ($pendingOnly): ?>
            <div class="waiting-card">
                <h3>⏳ Waiting for admin approval</h3>
                <p>Your account is pending. You can upload grades as soon as <?= htmlspecialchars($adminName) ?> approves you.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="msg ok">Grade batch deleted.</div>
        <?php endif; ?>
        <?php if ($uploadErr): ?><div class="msg err"><?= htmlspecialchars($uploadErr) ?></div><?php endif; ?>
        <?php if ($uploadMsg): ?><div class="msg ok"><?= htmlspecialchars($uploadMsg) ?></div><?php endif; ?>

        <!-- ================= COMPACT UPLOAD TOOLBAR ================= -->
        <section class="panel">
            <div class="panel-head">
                <h2>Upload a new file</h2>
                <p>Excel (.xlsx, .xls) or CSV · max 5 MB · first row must be the header row.</p>
            </div>

            <form method="post" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="form" value="upload_grades">
                <input type="file" id="gradeFile" name="grade_file"
                       accept=".xlsx,.xls,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                       required style="display:none"
                       <?= $pendingOnly ? 'disabled' : '' ?>>

                <div class="upload-toolbar">
                    <button type="button" class="btn-sm btn-pick" id="pickBtn"
                            <?= $pendingOnly ? 'disabled' : '' ?>>
                        <svg viewBox="0 0 24 24"><path d="M12 16V4"/><path d="M6 10l6-6 6 6"/><path d="M4 20h16"/></svg>
                        Choose file
                    </button>

                    <div class="file-chip" id="fileChip">
                        <span>📄</span>
                        <b id="fileName">—</b>
                        <button type="button" class="rm" id="removeFile" title="Remove file">×</button>
                    </div>

                    <button type="submit" class="btn-sm btn-go" id="submitBtn"
                            style="display:none" <?= $pendingOnly ? 'disabled' : '' ?>>
                        <svg viewBox="0 0 24 24"><polyline points="4 12 10 18 20 6"/></svg>
                        Upload
                    </button>

                    <div class="template-link">
                        <a href="?action=template">Download CSV template</a>
                    </div>

                    <?php if (!$hasPhpSpreadsheet): ?>
                        <div class="format-note">
                            <strong>Note:</strong> Excel parsing isn't installed — only <code>.csv</code> will work until you run <code>composer require phpoffice/phpspreadsheet</code>.
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- ================= PREVIOUS BATCHES (bigger emphasis) ================= -->
        <section class="panel">
            <div class="panel-head">
                <h2>Your uploaded files</h2>
                <p>Click a file to see all student grades.</p>
            </div>

            <?php if (!$batches): ?>
                <div class="empty">You haven't uploaded any grades yet.</div>
            <?php else: ?>
                <?php foreach ($batches as $b): ?>
                    <div class="batch-row">
                        <div class="meta">
                            <span class="name"><?= htmlspecialchars($b['original_name']) ?></span>
                            <div class="sub">
                                <?= $b['row_count'] ?> students ·
                                <?= htmlspecialchars(date('M j, Y g:ia', strtotime($b['created_at']))) ?>
                            </div>
                        </div>
                        <div class="batch-actions">
                            <a class="icon-btn" href="?batch=<?= (int)$b['id'] ?>" title="View grades">
                                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            <form method="post" style="margin:0" onsubmit="return confirm('Delete this file and all its grades?');">
                                <input type="hidden" name="form" value="delete_batch">
                                <input type="hidden" name="batch_id" value="<?= (int)$b['id'] ?>">
                                <button type="submit" class="icon-btn danger" title="Delete file">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- ================= VIEW SELECTED BATCH ================= -->
        <?php if ($viewBatch): ?>
            <section class="panel">
                <div class="panel-head">
                    <h2><?= htmlspecialchars($viewBatch['original_name']) ?> — students</h2>
                    <p>
                        <?= count($viewRows) ?> student(s) ·
                        uploaded <?= htmlspecialchars(date('M j, Y g:ia', strtotime($viewBatch['created_at']))) ?>
                    </p>
                </div>

                <?php if (!$viewRows): ?>
                    <div class="empty">No student rows in this file.</div>
                <?php else: ?>
                    <div style="overflow-x:auto">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student No</th>
                                    <th>Student Name</th>
                                    <th style="text-align:right">Grade</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($viewRows as $i => $r):
                                $g = $r['grade'];
                                if ($g === null || $g === '') {
                                    $cls = 'grade-none'; $txt = '—';
                                } elseif ($g >= 90) { $cls = 'grade-good'; $txt = number_format((float)$g, 2);
                                } elseif ($g >= 75) { $cls = 'grade-warn'; $txt = number_format((float)$g, 2);
                                } else { $cls = 'grade-bad'; $txt = number_format((float)$g, 2); }
                            ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($r['student_no'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($r['student_name']) ?></td>
                                    <td style="text-align:right" class="<?= $cls ?>"><?= $txt ?></td>
                                    <td><?= htmlspecialchars($r['remarks'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

    </div>
</main>

<!-- ===== Approval status pop-up ===== -->
<div class="appr-backdrop <?= $showApprovalModal ? 'open' : '' ?>" id="approvalModal">
    <div class="appr-modal" role="dialog" aria-modal="true" aria-labelledby="apprTitle">
        <?php if ($pendingOnly): ?>
            <div class="appr-hero pending">
                <div class="appr-avatar">
                    <?php if ($adminAvatarUrl): ?>
                        <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($adminName) ?>">
                    <?php else: ?>
                        <?= htmlspecialchars($adminInitials) ?>
                    <?php endif; ?>
                </div>
                <h3 id="apprTitle">Hello, <?= htmlspecialchars($teacherName) ?> 👋</h3>
                <span class="role-tag"><?= htmlspecialchars($adminName) ?> · Administrator</span>
                <div class="appr-body">
                    <p><strong>Your account is still pending.</strong></p>
                    <p>You cannot use the dashboard yet. Please wait until <strong><?= htmlspecialchars($adminName) ?></strong> approves your account.</p>
                </div>
                <div class="appr-pad">
                    <button class="appr-btn pending" type="button" onclick="closeApproval()">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Okay, I'll wait
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="appr-hero approved">
                <div class="appr-avatar">
                    <?php if ($adminAvatarUrl): ?>
                        <img src="<?= htmlspecialchars($adminAvatarUrl) ?>" alt="<?= htmlspecialchars($adminName) ?>">
                    <?php else: ?>
                        <?= htmlspecialchars($adminInitials) ?>
                    <?php endif; ?>
                </div>
                <h3 id="apprTitle">Welcome, <?= htmlspecialchars($teacherName) ?>! 🎉</h3>
                <span class="role-tag"><?= htmlspecialchars($adminName) ?> · Administrator</span>
                <div class="appr-body">
                    <p><strong>You can now use your dashboard</strong> because <strong><?= htmlspecialchars($adminName) ?></strong> has approved your account.</p>
                    <p>Upload your student grades whenever you're ready.</p>
                </div>
                <div class="appr-pad">
                    <button class="appr-btn approved" type="button" onclick="closeApproval()">
                        <svg viewBox="0 0 24 24"><polyline points="4 12 10 18 20 6"/></svg>
                        Start using my dashboard
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // ---- File picker UX ----
    const fileInput   = document.getElementById('gradeFile');
    const pickBtn     = document.getElementById('pickBtn');
    const submitBtn   = document.getElementById('submitBtn');
    const fileChip    = document.getElementById('fileChip');
    const fileNameEl  = document.getElementById('fileName');
    const removeBtn   = document.getElementById('removeFile');

    pickBtn.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            fileNameEl.textContent = fileInput.files[0].name;
            fileChip.classList.add('show');
            pickBtn.style.display = 'none';
            submitBtn.style.display = 'inline-flex';
        }
    });

    removeBtn.addEventListener('click', () => {
        fileInput.value = '';
        fileChip.classList.remove('show');
        pickBtn.style.display = 'inline-flex';
        submitBtn.style.display = 'none';
    });

    // ---- Approval modal ----
    function closeApproval() {
        document.getElementById('approvalModal').classList.remove('open');
        if (window.location.search.includes('welcome=1')) {
            const url = new URL(window.location.href);
            url.searchParams.delete('welcome');
            window.history.replaceState({}, '', url.toString());
        }
    }
</script>

</body>
</html>