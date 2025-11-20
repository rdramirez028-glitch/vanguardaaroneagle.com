<?php
include __DIR__ . '/../db.php';

// Get the search input from the query string
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';

// Base query to fetch all employees with optional filters
$sql = "
    SELECT e.id, e.name, e.employee_number, e.position, e.date_of_hire, 
           d.name AS detachment_name,
           (SELECT COUNT(*) FROM hr_violation_reports WHERE employee_number = e.employee_number) AS violations,
           (SELECT COUNT(*) FROM hr_duty_reports WHERE employee_number = e.employee_number) AS duty_reports,
           (SELECT COUNT(*) FROM hr_commendations WHERE employee_number = e.employee_number) AS commendations,
           EXISTS (SELECT 1 FROM detachment_history dh WHERE dh.employee_id = e.id) AS is_transferred,
           EXISTS (SELECT 1 FROM dismissal_history dh WHERE dh.employee_id = e.id) AS is_dismissed
    FROM employees e
    LEFT JOIN detachments d ON e.detachment_id = d.id
";

// Apply search filter if provided
if (!empty($searchTerm)) {
    $sql .= " WHERE 
                e.name LIKE ? OR
                e.employee_number LIKE ? OR
                e.position LIKE ? OR
                e.date_of_hire LIKE ? OR
                d.name LIKE ?";
}

// Add ORDER BY
$sql .= " ORDER BY d.name ASC, e.name ASC";

// Prepare statement
$stmt = $conn->prepare($sql);

// Bind parameters if searching
if (!empty($searchTerm)) {
    $searchParam = "%" . $searchTerm . "%";
    $stmt->bind_param('sssss', $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
}

// Execute
$stmt->execute();
$result = $stmt->get_result();

// Header colors for detachment headers
$headerColors = ['#007bff', '#28a745', '#ffc107', '#17a2b8', '#6f42c1', '#fd7e14', '#e83e8c'];
$colorIndex = 0;
?>

<h2>👥 Manage Employees</h2>

<!-- Success message for transfer -->
<?php if (isset($_GET['transfer']) && $_GET['transfer'] === 'success'): ?>
    <div style="background:#d4edda;color:#155724;padding:10px;border-radius:5px;margin:10px auto;width:90%;text-align:center;">
        ✅ Employee successfully transferred!
    </div>
<?php endif; ?>

<!-- Legend for transferred/dismissed employees -->
<div style="margin-bottom: 10px;">
    <span style="background:#fff3cd;padding:5px 10px;border-radius:4px;">Transferred Employee</span>
    <span style="background:#f8d7da;padding:5px 10px;border-radius:4px; margin-left:10px;">Dismissed Employee</span>
</div>

<!-- Search bar -->
<form method="GET" action="manage-employees.php">
    <input type="text" id="searchInput" name="search" placeholder="Search by Name, Employee Number, Position, Date Hired, or Detachment..." 
           value="<?= htmlspecialchars($searchTerm) ?>" 
           style="width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px;">
</form>

<?php
$current_detachment = '';
if ($result->num_rows > 0):
    while ($row = $result->fetch_assoc()):
        // New detachment header
        if ($current_detachment !== $row['detachment_name']):
            // Close previous table
            if ($current_detachment !== '') {
                echo "</table>";
            }
            $current_detachment = $row['detachment_name'];
            $headerColor = $headerColors[$colorIndex % count($headerColors)];
            $colorIndex++;
?>
            <!-- Detachment Header -->
            <h3 class="detachment-header" style="background-color: <?= $headerColor ?>; color: #fff; padding: 8px; border-radius: 4px;">
                🏢 Detachment: <?= htmlspecialchars($current_detachment ?? 'No Detachment') ?>
            </h3>

            <!-- Employee Table -->
            <table class="employee-table" border="1" cellpadding="8" cellspacing="0" 
                   style="width:100%; border-collapse: collapse; margin-bottom: 20px;">
                <tr style="background-color: <?= $headerColor ?>; color: #fff;">
                    <th>ID</th>
                    <th>Name</th>
                    <th>Employee Number</th>
                    <th>Position</th>
                    <th>Date Hired</th>
                    <th>Detachment</th>
                    <th>Violations</th>
                    <th>Duty Reports</th>
                    <th>Commendations</th>
                    <th>201 File</th>
                    <th>Transfer</th>
                    <th>Dismissal</th>
                </tr>
<?php
        endif; // end header check
?>
                <tr style="
                    background-color: 
                        <?= $row['is_dismissed'] ? '#f8d7da' : ($row['is_transferred'] ? '#fff3cd' : 'transparent') ?>;
                ">
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['employee_number']) ?></td>
                    <td><?= htmlspecialchars($row['position']) ?></td>
                    <td><?= htmlspecialchars($row['date_of_hire']) ?></td>
                    <td><?= htmlspecialchars($row['detachment_name'] ?? 'N/A') ?></td>
                    <td><?= $row['violations'] ?></td>
                    <td><?= $row['duty_reports'] ?></td>
                    <td><?= $row['commendations'] ?></td>
                    <td>
                        <a href="/vanguard/employee/view-201.php?employee_id=<?= $row['id'] ?>"
                           style="background: <?= $headerColor ?>; color: #fff; padding: 5px 10px; border-radius: 4px; text-decoration: none;">
                           📂 201 File
                        </a>
                    </td>
                    <td>
                        <a href="employee-module.php?page=transfer-employee&employee_id=<?= $row['id'] ?>"
                           style="background: #28a745; color: #fff; padding: 5px 10px; border-radius: 4px; text-decoration: none;">
                           🔄 Transfer
                        </a>
                        <a href="employee-module.php?page=transfer-history&employee_id=<?= $row['id'] ?>"
                           style="background: #17a2b8; color: #fff; padding: 5px 10px; border-radius: 4px; text-decoration: none;">
                           🕒 History
                        </a>
                    </td>
                    <td>
                        <a href="employee-module.php?page=dismiss-employee-form&employee_id=<?= $row['id'] ?>"
                           style="background: #dc3545; color: #fff; padding: 5px 10px; border-radius: 4px; text-decoration: none; margin-right:5px;">
                           ❌ Dismiss
                        </a>
                        <a href="employee-module.php?page=dismissal-history&employee_id=<?= $row['id'] ?>" 
                           style="background: #dc3545; color: #fff; padding: 5px 10px; border-radius: 4px; text-decoration: none; margin-right: 5px;">
                           📄 View Dismissal History
                        </a>
                    </td>
                </tr>
<?php
    endwhile;
    echo "</table>"; // Close last table
else:
    echo "<p>No employees found.</p>";
endif;
?>

<!-- JavaScript Search Filter -->
<script>
document.getElementById('searchInput').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const tables = document.querySelectorAll('.employee-table');
    const headers = document.querySelectorAll('.detachment-header');

    tables.forEach((table, index) => {
        let visibleRows = 0;
        const rows = table.querySelectorAll('tr:not(:first-child)');

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            if (text.includes(filter)) {
                row.style.display = '';
                visibleRows++;
            } else {
                row.style.display = 'none';
            }
        });

        if (visibleRows > 0) {
            table.style.display = '';
            headers[index].style.display = '';
        } else {
            table.style.display = 'none';
            headers[index].style.display = 'none';
        }
    });
});
</script>
