<?php
session_start();
include 'db.php';

// Redirect if not Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

// Prevent back button after logout
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Get User Details
$userId = $_SESSION['user_id'];
$userQuery = $conn->prepare("SELECT username, role, profile_picture FROM users WHERE id = ?");
$userQuery->bind_param("i", $userId);
$userQuery->execute();
$userResult = $userQuery->get_result();
$user = $userResult->fetch_assoc();
$userQuery->close();

$profilePicture = !empty($user['profile_picture']) ? 'uploads/' . htmlspecialchars($user['profile_picture']) : 'uploads/default-profile.png';

// Count Pending Password Reset Requests
$pendingResets = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM password_resets WHERE status = 'pending'");
if ($row = $result->fetch_assoc()) {
    $pendingResets = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Admin Dashboard - Vanguard</title>
    <link rel="stylesheet" href="style.css" />
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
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
        /* Dropdown Styling */
        .dropdown-header {
            padding: 12px 20px;
            color: var(--sidebar-text);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .dropdown-header:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        .dropdown-menu {
            list-style: none;
            padding-left: 20px;
            margin: 0;
            display: none;
        }
        .dropdown-menu li a {
            padding: 10px 30px;
            font-size: 14px;
        }
        .dropdown-arrow {
            font-size: 12px;
            transition: transform 0.3s;
        }
        .dropdown-open {
            transform: rotate(180deg);
        }

        /* Mobile Sidebar Fixes */
           @media screen and (max-width: 1024px) {
  /* Sidebar collapses into a hidden drawer */
  .sidebar {
    position: fixed;
    top: 0;
    left: -250px;
    width: 250px;
    height: 100%;
    background-color: #007bff;
    color: #fff;
    z-index: 1000;
    transition: left 0.3s ease;
    overflow-y: auto;
  }

  .sidebar.active {
    left: 0;
  }

  /* Toggle button for sidebar */
  .toggle-btn {
    display: block;
    position: fixed;
    top: 15px;
    left: 15px;
    background-color: #007bff;
    color: #fff;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 22px;
    cursor: pointer;
    z-index: 1100;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
  }

        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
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

        <li><a href="admin-dashboard.php" class="active"><i data-lucide="home"></i> Home</a></li>

        <li><a href="employee-module.php"><i data-lucide="users"></i> Employee Profiles</a></li>

        <!-- INVESTIGATION DROPDOWN -->
        <li class="dropdown-header" onclick="toggleDropdown('investigationMenu')">
            <i data-lucide="folder-search"></i> Vanguard Employee
            <i class="dropdown-arrow" id="arrow-investigation">▼</i>
        </li>

        <ul class="dropdown-menu" id="investigationMenu">
            <li><a href="assign-personnel.php"><i data-lucide="user-check"></i> Assign Investigator / HR</a></li>
        </ul>

        <!-- REPORTS DROPDOWN -->
        <li class="dropdown-header" onclick="toggleDropdown('reportsMenu')">
            <i data-lucide="bar-chart-2"></i> Reports
            <i class="dropdown-arrow" id="arrow-reports">▼</i>
        </li>

        <ul class="dropdown-menu" id="reportsMenu">
            <li><a href="hr-violation-record.php"><i data-lucide="alert-triangle"></i> Violation Logs</a></li>
            <li><a href="hr-commendation-record.php"><i data-lucide="award"></i> Commendations</a></li>
        </ul>

        <li><a href="logout.php"><i data-lucide="log-out"></i> Log Out</a></li>
    </ul>
    <div class="toggle-btn" onclick="toggleSidebar()">☰</div>
    <div></div>
    <div></div>
    <div></div>
    <div></div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content" id="mainContent">
    <h1>Admin Dashboard</h1>
    <p>Welcome, <?= htmlspecialchars($user['username']); ?>!</p>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
}

/* Dropdown toggle */
function toggleDropdown(id) {
    let menu = document.getElementById(id);
    let arrow = document.getElementById("arrow-" + id.replace("Menu", ""));

    if (menu.style.display === "none" || menu.style.display === "") {
        menu.style.display = "block";
        arrow.classList.add("dropdown-open");
    } else {
        menu.style.display = "none";
        arrow.classList.remove("dropdown-open");
    }
}

lucide.createIcons();
</script>

</body>
</html>
