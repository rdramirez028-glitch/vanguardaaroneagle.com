<?php
// transfer-employee.php module

include __DIR__ . '/../db.php';

// Get employee ID from query string
$employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

if ($employee_id <= 0) {
    echo "<p>Invalid employee ID.</p>";
    return;
}

// Fetch employee info
$stmt = $conn->prepare("SELECT id, name, detachment_id, employee_number FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

if (!$employee) {
    echo "<p>Employee not found.</p>";
    return;
}

// Fetch all detachments
$detachmentResult = $conn->query("SELECT id, name FROM detachments ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_detachment = intval($_POST['detachment_id']);
    $new_employee_number = trim($_POST['employee_number']);
    $reason = trim($_POST['reason']);
    $remarks = trim($_POST['remarks']);

    if ($new_detachment <= 0) {
        $error = "Please select a valid detachment.";
    } elseif (empty($new_employee_number)) {
        $error = "Please enter a new employee number.";
    } elseif (empty($reason)) {
        $error = "Please provide a reason for the transfer.";
    } else {
        $conn->begin_transaction();
        try {

            // Save to transfer history including employee numbers
            $historyStmt = $conn->prepare("
                INSERT INTO detachment_history 
                (employee_id, old_detachment_id, new_detachment_id,
                 old_employee_number, new_employee_number,
                 transferred_at, reason, remarks)
                VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)
            ");

            $historyStmt->bind_param(
                "iiissss",
                $employee_id,
                $employee['detachment_id'],
                $new_detachment,
                $employee['employee_number'], // OLD number
                $new_employee_number,         // NEW number
                $reason,
                $remarks
            );
            $historyStmt->execute();

            // Update employee record
            $updateStmt = $conn->prepare("
                UPDATE employees 
                SET detachment_id = ?, employee_number = ?
                WHERE id = ?
            ");
            $updateStmt->bind_param("isi", $new_detachment, $new_employee_number, $employee_id);
            $updateStmt->execute();

            $conn->commit();
            echo "<p style='color:green;'>Employee transferred successfully!</p>";

            // Update current values
            $employee['detachment_id'] = $new_detachment;
            $employee['employee_number'] = $new_employee_number;

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to transfer employee. Try again.";
        }
    }
}
?>

<h2>🔄 Transfer Employee: <?= htmlspecialchars($employee['name']) ?></h2>

<?php if (isset($error)): ?>
    <div style="color:red; margin-bottom:15px;"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" style="max-width:500px; display:flex; flex-direction:column; gap:12px;">

    <!-- Detachment Selection -->
    <div style="display:flex; flex-direction:column;">
        <label for="detachment_id">Select New Detachment:</label>
        <select name="detachment_id" id="detachment_id" required>
            <option value="">-- Choose Detachment --</option>
            <?php while ($det = $detachmentResult->fetch_assoc()): ?>
                <option value="<?= $det['id'] ?>">
                    <?= htmlspecialchars($det['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <!-- New Employee Number (EMPTY BY DEFAULT) -->
    <div style="display:flex; flex-direction:column;">
        <label for="employee_number">New Employee Number:</label>
        <input type="text" name="employee_number" id="employee_number" value="" required>
    </div>

    <!-- Reason -->
    <div style="display:flex; flex-direction:column;">
        <label for="reason">Reason for Transfer:</label>
        <textarea name="reason" id="reason" rows="3" required><?= isset($reason) ? htmlspecialchars($reason) : '' ?></textarea>
    </div>

    <!-- Remarks -->
    <div style="display:flex; flex-direction:column;">
        <label for="remarks">Remarks (optional):</label>
        <textarea name="remarks" id="remarks" rows="3"><?= isset($remarks) ? htmlspecialchars($remarks) : '' ?></textarea>
    </div>

    <!-- Submit -->
    <div>
        <button type="submit" style="
            background-color:#28a745;
            color:#fff;
            border:none;
            border-radius:4px;
            padding:10px 15px;
            cursor:pointer;
            font-size:16px;
        ">Transfer Employee</button>
    </div>

</form>
