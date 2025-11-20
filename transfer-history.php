<?php
include __DIR__ . '/../db.php';

// Get employee ID
$employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

if ($employee_id <= 0) {
    die("Invalid employee ID.");
}

// Fetch employee info
$stmt = $conn->prepare("SELECT name, employee_number FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    die("Employee not found.");
}

// Fetch transfer history with additional fields
$historyStmt = $conn->prepare("
    SELECT dh.old_detachment_id, dh.new_detachment_id, dh.transferred_at,
           dh.old_employee_number, dh.new_employee_number,
           dh.reason, dh.remarks,
           d_old.name AS old_detachment, d_new.name AS new_detachment
    FROM detachment_history dh
    LEFT JOIN detachments d_old ON dh.old_detachment_id = d_old.id
    LEFT JOIN detachments d_new ON dh.new_detachment_id = d_new.id
    WHERE dh.employee_id = ?
    ORDER BY dh.transferred_at ASC
");
$historyStmt->bind_param("i", $employee_id);
$historyStmt->execute();
$history = $historyStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transfer History - <?= htmlspecialchars($employee['name']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #007bff; color: #fff; }
        a { text-decoration: none; color: #007bff; }
    </style>
</head>
<body>

<h2>📜 Transfer History: <?= htmlspecialchars($employee['name']) ?> (<?= htmlspecialchars($employee['employee_number']) ?>)</h2>

<?php if ($history->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Old Detachment</th>
                <th>New Detachment</th>
                <th>Old Employee Number</th>
                <th>New Employee Number</th>
                <th>Reason</th>
                <th>Remarks</th>
                <th>Transferred At</th>
            </tr>
        </thead>
        <tbody>
            <?php $i=1; while ($row = $history->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['old_detachment'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['new_detachment']) ?></td>
                    <td><?= htmlspecialchars($row['old_employee_number'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($row['new_employee_number']) ?></td>
                    <td><?= htmlspecialchars($row['reason'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['remarks'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['transferred_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>No transfer history for this employee.</p>
<?php endif; ?>

</body>
</html>
