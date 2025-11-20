<?php
// ---------------- Security Session Settings ---------------- //
session_start([
    'cookie_httponly' => true,
    'cookie_secure'   => !empty($_SERVER['HTTPS']), // only secure if HTTPS is used
    'cookie_samesite' => 'Strict'
]);

include 'db.php';

// ---------------- CSRF Protection ---------------- //
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

// ---------------- Handle Login ---------------- //
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate CSRF Token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request. CSRF token mismatch.");
    }

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        // ✅ Allow login by username OR email
        $stmt = $conn->prepare("SELECT id, username, email, password, role, failed_attempts, lockout_until 
                                FROM users 
                                WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $userId        = $row['id'];
            $failedAttempts = (int)$row['failed_attempts'];
            $lockoutUntil   = $row['lockout_until'];

            // Check lockout
            if ($lockoutUntil && strtotime($lockoutUntil) > time()) {
                $error = "⛔ Account locked. Try again after " . date("H:i:s", strtotime($lockoutUntil));
            } else {
                // Verify password
                if (password_verify($password, $row['password'])) {
                    // Reset failed attempts
                    $conn->query("UPDATE users 
                                  SET failed_attempts = 0, lockout_until = NULL 
                                  WHERE id = $userId");

                    // Secure session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['role']    = $row['role'];
                    $_SESSION['username'] = $row['username'];

                    // Redirect based on role
                    switch ($row['role']) {
                        case 'Admin':
                            header("Location: admin-dashboard.php");
                            break;
                        case 'Investigator':
                            header("Location: investigator-dashboard.php");
                            break;
                        case 'Human Resources':
                            header("Location: hr-dashboard.php");
                            break;
                        case 'Client':
                            header("Location: client-dashboard.php");
                            break;
                        default:
                            $error = "Invalid role assigned. Contact admin.";
                    }
                    exit();
                } else {
                    // Wrong password → increase failed attempts
                    $failedAttempts++;
                    $lockoutTime = "NULL";

                    if ($failedAttempts >= 5) {
                        $lockoutUntilTime = date("Y-m-d H:i:s", strtotime("+15 minutes"));
                        $lockoutTime = "'$lockoutUntilTime'";
                        $error = "⛔ Too many failed attempts. Account locked until $lockoutUntilTime";
                    } else {
                        $error = "❌ Invalid username/email or password.";
                    }

                    $conn->query("UPDATE users 
                                  SET failed_attempts = $failedAttempts, lockout_until = $lockoutTime 
                                  WHERE id = $userId");

                    // Log attempt
                    error_log("Failed login for user: $username from IP: " . $_SERVER['REMOTE_ADDR'] . "\n", 3, "login_attempts.log");
                }
            }
        } else {
            $error = "❌ Invalid username/email or password.";
            error_log("Failed login attempt with unknown user: $username from IP: " . $_SERVER['REMOTE_ADDR'] . "\n", 3, "login_attempts.log");
        }
        $stmt->close();
    } else {
        $error = "⚠️ Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Vanguard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-section">
    <div class="login-container">
        <h1>Login</h1>
        <?php if (!empty($error)) echo "<p class='error-msg'>$error</p>"; ?>
        <form method="POST" action="">
            <div class="input-group">
                <label for="username">Username or Email</label>
                <input type="text" name="username" class="input-field" required>
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" name="password" class="input-field" required>
            </div>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <button type="submit" class="submit-button">Login</button>
        </form>

        <!-- 🔹 Forgot Password Link -->
        <div class="forgot-password-wrapper">
            <a href="forget-password.php">Forgot your password?</a>
        </div>
    </div>
</div>
</body>
</html>
