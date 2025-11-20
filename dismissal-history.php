<?php
include __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure logged-in user
if (!isset($_SESSION['user_id'])) {
    die("Access denied.");
}

// Fetch dismissal history safely
$sql = "
    SELECT dh.id, 
           e.name AS employee_name, 
           COALESCE(u.username, 'N/A') AS dismissed_by_name, 
           dh.reason, 
           dh.remarks, 
           dh.dismissed_at
    FROM dismissal_history dh
    LEFT JOIN employees e ON dh.employee_id = e.id
    LEFT JOIN users u ON dh.dismissed_by = u.id
    ORDER BY dh.dismissed_at DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dismissal History</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #007bff; }
        tr:nth-child(even) { background: #f9f9f9; }
        a { text-decoration: none; color: #007bff; }
        .back-btn { display:inline-block; margin-bottom:10px; padding:5px 10px; background:#17a2b8; color:#fff; border-radius:4px; }
        .back-btn:hover { background:#138496; }
    </style>
</head>
<body>

<h2>📄 Dismissal History</h2>


<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Employee Name</th>
            <th>Dismissed By</th>
            <th>Reason</th>
            <th>Remarks</th>
            <th>Dismissed At</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php $count = 1; ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $count++ ?></td>
                    <td><?= htmlspecialchars($row['employee_name']) ?></td>
                    <td><?= htmlspecialchars($row['dismissed_by_name']) ?></td>
                    <td><?= htmlspecialchars($row['reason']) ?></td>
                    <td><?= htmlspecialchars($row['remarks']) ?></td>
                    <td><?= htmlspecialchars($row['dismissed_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;">No dismissal records found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
