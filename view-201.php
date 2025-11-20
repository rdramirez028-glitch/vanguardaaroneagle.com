<?php
session_start();
include __DIR__ . '/../db.php';

// Allowed roles
$allowed_roles = ['Admin', 'Human Resources', 'Investigator'];

// Redirect if not logged in or role not allowed
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: ../index.php");
    exit();
}

// Prevent back button caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Get user details
$userId = $_SESSION['user_id'];
$userQuery = $conn->prepare("SELECT username, role, profile_picture FROM users WHERE id = ?");
$userQuery->bind_param("i", $userId);
$userQuery->execute();
$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();
$userQuery->close();

// Profile picture
$profilePicture = !empty($user['profile_picture']) ? '../uploads/' . htmlspecialchars($user['profile_picture']) : '../uploads/default-profile.png';

// Dashboard link by role
$dashboard_link = match ($_SESSION['role']) {
    'Admin' => "../admin-dashboard.php",
    'Human Resources' => "../hr-dashboard.php",
    'Investigator' => "../investigator-dashboard.php",
    default => "../index.php",
};

// Get employee details
$employee_id = intval($_GET['employee_id'] ?? 0);
$stmt = $conn->prepare("
    SELECT employees.name, employees.employee_number, detachments.name AS detachment_name 
    FROM employees 
    LEFT JOIN detachments ON employees.detachment_id = detachments.id 
    WHERE employees.id = ?
");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    echo "<p style='color:red;'>❌ Employee not found.</p>";
    exit;
}

// Employee 201 folder
$detachmentFolder = preg_replace('/[^A-Za-z0-9_\-]/', '_', $employee['detachment_name']);
$emp_folder = "../detachments/{$detachmentFolder}/Employee_" . $employee['employee_number'];
if (!is_dir($emp_folder)) mkdir($emp_folder, 0755, true);

// Messages
$messages = [];

// File upload (Admin, HR, Investigator)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_201']) && in_array($_SESSION['role'], ['Admin', 'Human Resources', 'Investigator'])) {
    $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    foreach ($_FILES['file_201']['tmp_name'] as $key => $tmp_name) {
        $file_name = basename($_FILES['file_201']['name'][$key]);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_extensions)) {
            $messages[] = "<p class='error-msg'>❌ File type not allowed: $file_name</p>";
            continue;
        }

        $target = $emp_folder . '/' . $file_name;
        if (move_uploaded_file($tmp_name, $target)) {
            $messages[] = "<p class='success-msg'>✅ Uploaded: $file_name</p>";
        } else {
            $messages[] = "<p class='error-msg'>❌ Failed to upload: $file_name</p>";
        }
    }
}

// File delete (Admin & HR only)
if (isset($_GET['delete']) && in_array($_SESSION['role'], ['Admin', 'Human Resources'])) {
    $file_to_delete = basename($_GET['delete']);
    $file_path = $emp_folder . '/' . $file_to_delete;
    if (file_exists($file_path)) {
        unlink($file_path);
        $messages[] = "<p class='success-msg'>🗑️ Deleted: $file_to_delete</p>";
    } else {
        $messages[] = "<p class='error-msg'>❌ File not found: $file_to_delete</p>";
    }
}

// List files
$files = array_diff(scandir($emp_folder), ['.', '..']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>201 File - <?= htmlspecialchars($employee['name']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
/* (Keep all your existing styles here) */
body { font-family: Arial, sans-serif; margin:0; background:#f4f6f9; color:#333; }
.sidebar { width: 250px; background:#007bff; color:#fff; position: fixed; height:100%; padding-top:20px; left:0; transition: left 0.3s ease; z-index:1000; }
.sidebar.hidden { left: -250px; }
.profile-section { text-align:center; margin-bottom:20px; }
.profile-picture { width:80px; height:80px; border-radius:50%; border:3px solid #fff; object-fit:cover; margin-bottom:10px; }
.nav-menu { list-style:none; padding:0; }
.nav-menu li a { display:block; padding:12px 20px; color:#ecf0f1; text-decoration:none; transition:background 0.3s, border-left 0.3s; }
.nav-menu li a:hover, .nav-menu li a.active { background:#0056b3; border-left:4px solid #fff; }
.main-content { margin-left:250px; padding:30px; transition: margin-left 0.3s ease; }
.toggle-btn { display:none; position:fixed; top:15px; left:15px; background:#007bff; border-radius:6px; padding:10px; color:white; z-index:1101; cursor:pointer; }
.toggle-btn div { width:20px; height:2px; background:white; margin:4px 0; }
@media(max-width:768px){ .sidebar{ left:-250px; } .sidebar.active{ left:0; } .main-content{ margin-left:0; } .toggle-btn{ display:block; } }
.btn{ background:#3498db; color:#fff; border:none; padding:8px 15px; border-radius:4px; text-decoration:none; margin-right:10px; display:inline-block; transition:background 0.3s; }
.btn:hover{ background:#2980b9; }
.form-upload{ background:#fff; padding:20px; border-radius:8px; box-shadow:0 3px 6px rgba(0,0,0,0.1); margin-bottom:30px; }
table{ width:100%; border-collapse:collapse; background:#fff; box-shadow:0 2px 5px rgba(0,0,0,0.1); }
table th, table td{ padding:12px; text-align:left; border-bottom:1px solid #ddd; }
table th{ background:#007bff; color:#fff; }
table tr:hover{ background:#f1f1f1; }
.action-btn{ padding:6px 12px; text-decoration:none; border-radius:4px; color:#fff; margin-right:5px; }
.btn-download{ background:#28a745; } .btn-download:hover{ background:#218838; }
.btn-delete{ background:#dc3545; } .btn-delete:hover{ background:#c82333; }
.success-msg{ color:green; margin:10px 0; } .error-msg{ color:red; margin:10px 0; }
</style>
</head>
<body>

<div class="toggle-btn" onclick="toggleSidebar()"><div></div><div></div><div></div></div>

<div id="sidebar" class="sidebar">
    <div class="profile-section">
        <img src="<?= $profilePicture ?>" alt="Profile" class="profile-picture">
        <p><?= htmlspecialchars($user['username']); ?><br><small><?= ucfirst(htmlspecialchars($user['role'])); ?></small></p>
    </div>
    <ul class="nav-menu">
        <li><a href="<?= $dashboard_link ?>">🏠 Dashboard</a></li>
        <li><a href="../employee-module.php" class="active">👥 Employee Module</a></li>
        <li><a href="../logout.php">🚪 Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="top-bar">
        <a href="../employee-module.php?page=manage-employees" class="btn">👥 Back to Manage Employees</a>
        <a href="<?= $dashboard_link ?>" class="btn">🏠 Back to Dashboard</a>
    </div>

    <h2>📂 201 File for <?= htmlspecialchars($employee['name']) ?> (<?= $employee['employee_number'] ?>)</h2>

    <?php foreach($messages as $msg) echo $msg; ?>

    <?php if(in_array($_SESSION['role'], ['Admin', 'Human Resources', 'Investigator'])): ?>
    <div class="form-upload">
        <form method="POST" enctype="multipart/form-data">
            <label><strong>Upload Files:</strong></label><br>
            <input type="file" name="file_201[]" multiple required>
            <p style="font-size:0.9em; color:#555; margin-top:5px;">
                You may upload documents related to the employee’s 201 file, such as:<br>
                - Employment contracts<br>
                - Performance evaluations<br>
                - Training certificates<br>
                - Disciplinary records<br>
                - Any other HR-related documents<br>
                - file must be (docs),(pdf),(exl),(jpeg),(png)<br>
                - Up to (25mb)
            </p>
            <br>
            <button type="submit" class="btn">Upload Files</button>
        </form>
    </div>
    <?php endif; ?>

    <h3>📋 Uploaded Files</h3>
    <?php if(count($files) > 0): ?>
    <table>
        <tr><th>#</th><th>File Name</th><th>Actions</th></tr>
        <?php $count = 1; foreach($files as $file): ?>
        <tr>
            <td><?= $count++ ?></td>
            <td><?= htmlspecialchars($file) ?></td>
            <td>
                <a href="<?= $emp_folder . '/' . rawurlencode($file) ?>" target="_blank" class="action-btn btn-download">🔽 Download</a>
                <?php if(in_array($_SESSION['role'], ['Admin', 'Human Resources'])): ?>
                <a href="?employee_id=<?= $employee_id ?>&delete=<?= rawurlencode($file) ?>" 
                   class="action-btn btn-delete" 
                   onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars($file) ?>?');">🗑️ Delete</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p>No files uploaded yet.</p>
    <?php endif; ?>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
}
</script>

</body>
</html>
