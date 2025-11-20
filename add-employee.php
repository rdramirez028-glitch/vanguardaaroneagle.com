<?php
include __DIR__ . '/../db.php'; // Fix path if needed

// Messages
$success = "";
$error = "";

// Get today's date (YYYY-MM-DD format)
$today = date('Y-m-d');

// Handle Add Employee
if (isset($_POST['add_employee'])) {
    $emp_name = trim($_POST['emp_name']);
    $emp_age = intval($_POST['emp_age']);
    $emp_number = trim($_POST['emp_number']);
    $emp_date_hire = $_POST['emp_date_hire'];
    $emp_position = trim($_POST['emp_position']);
    $detachment_id = intval($_POST['emp_detachment']);
    $emp_email = trim($_POST['emp_email']);
    $emp_contact = trim($_POST['emp_contact']);

    if (!empty($emp_name) && !empty($emp_email) && !empty($emp_number) && $detachment_id > 0) {
        $stmt = $conn->prepare("INSERT INTO employees (name, age, employee_number, date_of_hire, position, detachment_id, email, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisssiss", $emp_name, $emp_age, $emp_number, $emp_date_hire, $emp_position, $detachment_id, $emp_email, $emp_contact);
        if ($stmt->execute()) {
            $success = "✅ Employee added successfully!";
        } else {
            $error = "❌ Error adding employee. Employee Number or Email may already exist.";
        }
        $stmt->close();
    } else {
        $error = "❌ All fields are required.";
    }
}
?>

<h2>Add Employee</h2>

<?php if (!empty($success)): ?>
    <p class="success-msg"><?= $success ?></p>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <p class="error-msg"><?= $error ?></p>
<?php endif; ?>

<form method="POST" class="form-employee">
    <input type="text" name="emp_name" placeholder="Employee Name" required>
    <input type="number" name="emp_age" placeholder="Age" required>
    <input type="text" name="emp_number" placeholder="Employee Number" required>
    <input type="date" name="emp_date_hire" value="<?= $today ?>" required>
    
    <!-- Grouped Position Dropdown -->
    <select name="emp_position" required>
        <option value="">-- Select Position --</option>
        <optgroup label="Private Security Training Agency Personnel">
            <option value="Training Director">Training Director</option>
            <option value="Training Officer">Training Officer</option>
            <option value="Training Instructor">Training Instructor</option>
            <option value="Training Consultant">Training Consultant</option>
            <option value="Canine Trainers">Canine Trainers</option>
        </optgroup>
        <optgroup label="Private Security Agency Personnel">
            <option value="Watchmen">Watchmen</option>
            <option value="Security Guard">Security Guard</option>
            <option value="Canine Handlers">Canine Handlers</option>
            <option value="Security Systems Integrator">Security Systems Integrator</option>
            <option value="Bank and Armored Guard">Bank and Armored Guard</option>
            <option value="Protection Agent">Protection Agent</option>
            <option value="Private Detective">Private Detective</option>
            <option value="Security Officer">Security Officer</option>
            <option value="Kennel Master">Kennel Master</option>
            <option value="Security Manager">Security Manager</option>
            <option value="Security Consultant">Security Consultant</option>
        </optgroup>
    </select>
    
    <select name="emp_detachment" required>
        <option value="">-- Select Detachment --</option>
        <?php
        $detachment_result = $conn->query("SELECT id, name FROM detachments ORDER BY name ASC");
        while ($row = $detachment_result->fetch_assoc()):
        ?>
            <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></option>
        <?php endwhile; ?>
    </select>
    
    <input type="email" name="emp_email" placeholder="Email" required>
    <input type="text" name="emp_contact" placeholder="Contact Number" required>
    <button type="submit" name="add_employee">➕ Add Employee</button>
</form>

<style>
    h2 {
        margin-bottom: 15px;
        text-align: center;
        color: #2c3e50;
    }
    .form-employee {
        max-width: 500px;
        margin: auto;
        background: #f9f9f9;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 3px 6px rgba(0,0,0,0.1);
    }
    .form-employee input,
    .form-employee select,
    .form-employee button {
        width: 100%;
        padding: 10px;
        margin: 8px 0;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
        font-size: 14px;
    }
    .form-employee button {
        background-color: #3498db;
        color: white;
        border: none;
        cursor: pointer;
        font-weight: bold;
    }
    .form-employee button:hover {
        background-color: #2980b9;
    }
    .success-msg {
        color: green;
        margin-bottom: 10px;
        text-align: center;
    }
    .error-msg {
        color: red;
        margin-bottom: 10px;
        text-align: center;
    }
</style>
