<?php
// Correct path to db.php
include __DIR__ . '/../db.php'; // Goes up one level to find db.php

// Messages
$success = "";
$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_detachment'])) {
    $name = trim($_POST['detachment_name']);
    $location = trim($_POST['detachment_location']);

    if (!empty($name)) {
        // Insert detachment into DB
        $stmt = $conn->prepare("INSERT INTO detachments (name, location) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $location);
        try {
            if ($stmt->execute()) {
                // ✅ Create a folder for the detachment
                $folderName = __DIR__ . '/../detachments/' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $name);
                if (!is_dir($folderName)) {
                    mkdir($folderName, 0755, true);
                }
                $success = "✅ Detachment '$name' added successfully and folder created!";
            }
        } catch (mysqli_sql_exception $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                $error = "❌ Detachment '$name' already exists.";
            } else {
                $error = "❌ Error: " . $e->getMessage();
            }
        }
        $stmt->close();
    } else {
        $error = "❌ Detachment name is required.";
    }
}
?>

<h2>Add Detachment</h2>

<?php if (!empty($success)): ?>
    <p class="success-msg"><?= $success ?></p>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <p class="error-msg"><?= $error ?></p>
<?php endif; ?>

<form method="POST" class="form-detachment">
    <input type="text" name="detachment_name" placeholder="Detachment Name" required>
    <input type="text" name="detachment_location" placeholder="Location">
    <button type="submit" name="add_detachment">➕ Add Detachment</button>
</form>

<style>
    .success-msg { color: green; margin: 10px 0; }
    .error-msg { color: red; margin: 10px 0; }
    .form-detachment input, .form-detachment button {
        padding: 10px;
        margin: 5px 0;
        width: 100%;
        border: 1px solid #ccc;
        border-radius: 4px;
    }
    .form-detachment button {
        background-color: #007bff;
        color: white;
        border: none;
        cursor: pointer;
    }
    .form-detachment button:hover {
        background-color: #0056b3;
    }
    @media (max-width: 1024px) {
    body {
        padding: 15px;
    }
    .form-detachment {
        width: 90%;
        margin: 20px auto;
    }
}

/* Mobile View */
@media (max-width: 768px) {
    .form-detachment {
        width: 95%;
        padding: 15px;
    }
    h2 {
        font-size: 22px;
    }
    .form-detachment input,
    .form-detachment button {
        font-size: 15px;
        padding: 9px;
    }
}

/* Extra Small Devices */
@media (max-width: 480px) {
    body {
        padding: 10px;
    }
    .form-detachment {
        padding: 12px;
        width: 100%;
    }
    h2 {
        font-size: 20px;
    }
    .form-detachment button {
        font-size: 14px;
    }
}
</style>
