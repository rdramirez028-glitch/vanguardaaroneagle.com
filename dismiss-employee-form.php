<?php
include __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure logged-in user
if (!isset($_SESSION['user_id'])) {
    die("Access denied.");
}

// Get employee ID
$employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
if ($employee_id <= 0) die("Invalid employee ID.");

// Fetch employee info
$stmt = $conn->prepare("SELECT id, name FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
if (!$employee) die("Employee not found.");

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if (empty($reason)) {
        $error = "Please enter a reason for dismissal.";
    } else {
        // Check if employee has already been dismissed
        $stmtCheck = $conn->prepare("SELECT COUNT(*) as count FROM dismissal_history WHERE employee_id = ?");
        $stmtCheck->bind_param("i", $employee_id);
        $stmtCheck->execute();
        $countResult = $stmtCheck->get_result()->fetch_assoc();

        if ($countResult['count'] > 0) {
            $error = "Employee has already been dismissed.";
        } else {
            $conn->begin_transaction();
            try {
                // Insert dismissal record
                $stmt2 = $conn->prepare("INSERT INTO dismissal_history (employee_id, dismissed_by, reason, remarks) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param("iiss", $employee_id, $_SESSION['user_id'], $reason, $remarks);
                $stmt2->execute();

                $conn->commit();
                $success = "Employee dismissed successfully.";

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Failed to dismiss employee. Try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dismiss Employee - <?= htmlspecialchars($employee['name']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        textarea { width: 100%; padding: 8px; }
        button { background:#dc3545; color:#fff; padding:10px 20px; border:none; border-radius:4px; cursor:pointer; margin-top:10px; }
        a { text-decoration: none; color: #007bff; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<h2>❌ Dismiss Employee: <?= htmlspecialchars($employee['name']) ?></h2>


<?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if ($success): ?><p class="success"><?= htmlspecialchars($success) ?></p><?php endif; ?>

<form method="POST" onsubmit="return confirm('Are you sure you want to dismiss this employee?');">
    <label for="reason">Reason for Dismissal:</label>
    <textarea name="reason" id="reason" rows="4" required><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
    <br><br>
    
    <label for="remarks">Remarks (Optional):</label>
    <textarea name="remarks" id="remarks" rows="3"><?= htmlspecialchars($_POST['remarks'] ?? '') ?></textarea>
    <br>
    
    <button type="submit">Dismiss Employee</button>
</form>

</body>
</html>
