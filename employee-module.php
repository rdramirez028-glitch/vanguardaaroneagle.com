<?php
session_start();
include 'db.php';

// Redirect if not logged in or not Admin/HR/Investigator
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['Admin', 'Human Resources', 'Investigator'])) {
    header("Location: index.php");
    exit();
}

// Prevent back button after logout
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

$profilePicture = !empty($user['profile_picture']) ? 'uploads/' . htmlspecialchars($user['profile_picture']) : 'uploads/default-profile.png';
$role = $_SESSION['role'];

// Dashboard link
$dashboardFile = strtolower($role) === 'human resources' ? 'hr-dashboard.php' : strtolower($role) . '-dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Employee Module - Vanguard</title>
    <style>
        body {
            margin: 0; 
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: #007bff;
            color: #fff;
            position: fixed;
            height: 100%;
            padding-top: 20px;
            transition: left 0.3s ease;
        }

        /* Profile Section */
        .profile-section {
            text-align: center;
            padding: 20px;
        }
        .profile-picture-wrapper {
            position: relative;
            width: 80px;
            height: 80px;
            margin: 0 auto;
        }
        .profile-picture {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
        }
        .edit-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            background-color: #2980b9;
            color: #fff;
            border-radius: 50%;
            padding: 3px 6px;
            text-decoration: none;
            font-size: 12px;
        }
        .profile-name, .profile-role {
            margin-top: 8px;
            font-size: 14px;
        }

        /* Navigation */
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a {
            display: block;
            padding: 12px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: background 0.3s, border-left 0.3s;
        }
        .nav-menu li a:hover, .nav-menu li a.active {
            background-color: #0056b3;
            border-left: 4px solid #fff;
        }
        .sub-menu { margin-left: 10px; }
        .sub-menu li a { font-size: 14px; color: #bdc3c7; }
        .sub-menu li a.active { color: #fff; }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }
        .content-card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        }

        /* Toggle Button */
        .toggle-btn {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            background-color: #007bff;
            border-radius: 6px;
            padding: 10px;
            color: white;
            z-index: 1101;
            cursor: pointer;
        }

        .toggle-btn div {
            width: 20px;
            height: 2px;
            background: white;
            margin: 4px 0;
        }

        /* Responsive Sidebar */
        @media (max-width: 768px) {
            .sidebar { left: -250px; }
            .sidebar.active { left: 0; }
            .main-content { margin-left: 0; }
            .toggle-btn { display: block; }
        }

        /* Responsive Table */
        .table-container {
            overflow-x: auto;
            margin-top: 15px;
            border-radius: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 10px 12px;
            border: 1px solid #ddd;
            text-align: left;
            white-space: nowrap;
        }
        th {
            background-color: #007bff;
            color: #fff;
        }
    </style>
</head>
<body>

<!-- Mobile Hamburger Button -->
<div class="toggle-btn" onclick="toggleSidebar()">
    <div></div>
    <div></div>
    <div></div>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="profile-section">
        <div class="profile-picture-wrapper">
            <img src="<?= $profilePicture ?>" alt="Profile Picture" class="profile-picture" />
            <a href="edit-profile.php" class="edit-btn">&#9998;</a>
        </div>
        <div class="profile-name"><?= htmlspecialchars($user['username']); ?></div>
        <div class="profile-role"><?= ucfirst(htmlspecialchars($user['role'])); ?></div>
    </div>

    <ul class="nav-menu">
        <li><a href="<?= $dashboardFile ?>">🏠 Dashboard</a></li>
        <li>
            <a href="employee-module.php" class="active">👥 Employee Module</a>
            <ul class="sub-menu">
                <li><a href="?page=add-detachment" class="<?= ($_GET['page'] ?? '') === 'add-detachment' ? 'active' : '' ?>">➕ Add Detachment</a></li>
                <li><a href="?page=manage-detachments" class="<?= ($_GET['page'] ?? '') === 'manage-detachments' ? 'active' : '' ?>">📂 Manage Detachments</a></li>
                <li><a href="?page=add-employee" class="<?= ($_GET['page'] ?? '') === 'add-employee' ? 'active' : '' ?>">➕ Add Employee</a></li>
                <li><a href="?page=manage-employees" class="<?= ($_GET['page'] ?? '') === 'manage-employees' ? 'active' : '' ?>">👥 Manage Employees</a></li>
            </ul>
        </li>
        <li><a href="logout.php">🚪 Log Out</a></li>
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="content-card">
        <?php
        $page = $_GET['page'] ?? 'manage-detachments';
        $file = __DIR__ . "/employee/{$page}.php";

        if (file_exists($file)) {
            include $file;
        } else {
            echo "<h2>Employee Module</h2><p>Page not found.</p>";
        }
        ?>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
}
</script>

</body>
</html>
