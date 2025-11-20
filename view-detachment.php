<?php
include __DIR__ . '/../db.php'; // Correct database path

// Get Detachment ID
$detachment_id = intval($_GET['id'] ?? 0);

// Fetch detachment details
$detachment_stmt = $conn->prepare("SELECT * FROM detachments WHERE id = ?");
$detachment_stmt->bind_param("i", $detachment_id);
$detachment_stmt->execute();
$detachment_result = $detachment_stmt->get_result();
$detachment = $detachment_result->fetch_assoc();
$detachment_stmt->close();

if (!$detachment) {
    echo "<p style='color:red;'>❌ Detachment not found.</p>";
    exit();
}

// Handle search
$searchQuery = trim($_GET['search'] ?? '');
$searchParam = "%{$searchQuery}%";

// Fetch employees assigned to this detachment (with transfer/dismissal flags)
if ($searchQuery) {
    $employee_stmt = $conn->prepare("
        SELECT e.*,
            EXISTS (SELECT 1 FROM dismissal_history dh WHERE dh.employee_id = e.id) AS is_dismissed,
            EXISTS (SELECT 1 FROM detachment_history th WHERE th.employee_id = e.id) AS is_transferred
        FROM employees e
        WHERE e.detachment_id = ?
        AND (
            e.name LIKE ? OR 
            e.employee_number LIKE ? OR 
            e.position LIKE ? OR 
            e.date_of_hire LIKE ? OR 
            e.contact_number LIKE ?
        )
        ORDER BY e.name ASC
    ");
    $employee_stmt->bind_param("isssss", $detachment_id, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
} else {
    $employee_stmt = $conn->prepare("
        SELECT e.*,
            EXISTS (SELECT 1 FROM dismissal_history dh WHERE dh.employee_id = e.id) AS is_dismissed,
            EXISTS (SELECT 1 FROM detachment_history th WHERE th.employee_id = e.id) AS is_transferred
        FROM employees e
        WHERE e.detachment_id = ?
        ORDER BY e.name ASC
    ");
    $employee_stmt->bind_param("i", $detachment_id);
}

$employee_stmt->execute();
$employees = $employee_stmt->get_result();
?>

<h2>📁 <?= htmlspecialchars($detachment['name']) ?></h2>

<div class="detachment-details">
    <p><strong>ID:</strong> <?= $detachment['id'] ?></p>
    <p><strong>Name:</strong> <?= htmlspecialchars($detachment['name']) ?></p>
    <p><strong>Location:</strong> <?= htmlspecialchars($detachment['location']) ?></p>
    <p><strong>Created On:</strong> <?= htmlspecialchars($detachment['created_at'] ?? 'N/A') ?></p>
</div>

<hr>

<!-- 🔍 Search Form -->
<form method="get" action="" style="margin-bottom:15px; text-align:right;">
    <input type="hidden" name="page" value="view-detachment">
    <input type="hidden" name="id" value="<?= $detachment_id ?>">
    <input type="text" name="search" placeholder="Search Name, Employee #, Position, Date, Contact"
           value="<?= htmlspecialchars($searchQuery) ?>" style="padding:5px; width:300px;">
    <button type="submit" class="btn">🔍 Search</button>

    <?php if ($searchQuery): ?>
        <a href="?page=view-detachment&id=<?= $detachment_id ?>" class="btn" style="background-color:#6c757d;">✖ Clear</a>
    <?php endif; ?>
</form>

<h3>👥 Employees in <?= htmlspecialchars($detachment['name']) ?></h3>

<?php if ($employees->num_rows > 0): ?>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <tr style="background-color:#007bff; color:#fff;">
            <th>ID</th>
            <th>Name</th>
            <th>Employee Number</th>
            <th>Position</th>
            <th>Date Hired</th>
            <th>Contact</th>
        </tr>

        <?php while ($emp = $employees->fetch_assoc()): ?>
        <tr style="
            background:
                <?= $emp['is_dismissed'] ? '#f8d7da' : ($emp['is_transferred'] ? '#fff3cd' : 'transparent') ?>;
        ">
            <td><?= $emp['id'] ?></td>

            <td>
                <a href="?page=view-employee&id=<?= $emp['id'] ?>" style="text-decoration:none; color:#007bff;">
                    <?= htmlspecialchars($emp['name']) ?>
                </a>

                <?php if ($emp['is_dismissed']): ?>
                    <span style="color:red; font-weight:bold;">(Dismissed)</span>
                <?php elseif ($emp['is_transferred']): ?>
                    <span style="color:#856404; font-weight:bold;">(Transferred)</span>
                <?php endif; ?>
            </td>

            <td><?= htmlspecialchars($emp['employee_number']) ?></td>
            <td><?= htmlspecialchars($emp['position']) ?></td>
            <td><?= htmlspecialchars($emp['date_of_hire']) ?></td>
            <td><?= htmlspecialchars($emp['contact_number']) ?></td>
        </tr>
        <?php endwhile; ?>

    </table>

<?php else: ?>
    <p style="color:gray;">
        No employees found<?= $searchQuery ? " matching '" . htmlspecialchars($searchQuery) . "'" : '' ?>.
    </p>
<?php endif; ?>

<hr>

<p>
    <a href="?page=add-employee&detachment_id=<?= $detachment_id ?>" class="btn">
        ➕ Add Employee to <?= htmlspecialchars($detachment['name']) ?>
    </a>
</p>
<p>
    <a href="?page=manage-detachments" class="btn">⬅️ Back to Manage Detachments</a>
</p>

<style>
.detachment-details {
    background: #f9f9f9;
    border: 1px solid #ccc;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}
table {
    margin-top: 15px;
}
.btn {
    display: inline-block;
    background-color: #007bff;
    color: #fff;
    padding: 8px 12px;
    border-radius: 5px;
    text-decoration: none;
    margin-left: 5px;
}
.btn:hover {
    background-color: #0056b3;
}
input[type=text] {
    border: 1px solid #ccc;
    border-radius: 4px;
}
</style>
