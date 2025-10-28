<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

$errorMessage = "";
$successMessage = "";
$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$isValidToken = false;
$userEmail = '';

// Ensure password_resets table exists (runtime safety)
$__createTableSql = "CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    UNIQUE KEY uniq_token (token),
    INDEX idx_expires_at (expires_at)
)";
$conn->query($__createTableSql);

// Verify token validity
if ($token) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        // Debug: Check if token exists at all (even expired)
        $debugStmt = $conn->prepare("SELECT email, expires_at, created_at FROM password_resets WHERE token = ?");
        $debugStmt->bind_param("s", $token);
        $debugStmt->execute();
        $debugResult = $debugStmt->get_result();
        
        if ($debugResult->num_rows > 0) {
            $debugData = $debugResult->fetch_assoc();
            $now = date('Y-m-d H:i:s');
            $expires = $debugData['expires_at'];
            
            // Check if token is expired
            if (strtotime($expires) > strtotime($now)) {
                $isValidToken = true;
                $userEmail = $debugData['email'];
            } else {
                $errorMessage = "Reset token has expired. Please request a new password reset link.";
            }
        } else {
            $errorMessage = "Invalid reset token. Please request a new password reset link.";
        }
        $debugStmt->close();
        
    } catch (Throwable $e) {
        error_log('[RESET_PASSWORD] Token validation error: ' . $e->getMessage());
        $errorMessage = "Invalid or expired reset token.";
    }
} else {
    $errorMessage = "No reset token provided.";
}

// Handle RESET PASSWORD form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reset']) && $isValidToken) {
    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);
    
    if ($newPassword && $confirmPassword) {
        if ($newPassword === $confirmPassword) {
            if (strlen($newPassword) >= 8) {
                try {
                    // Hash the new password
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    
                    // Update password in admins table first
                    $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = ?");
                    $stmt->bind_param("ss", $hashedPassword, $userEmail);
                    $adminUpdated = $stmt->execute();
                    $stmt->close();
                    
                    // Also update in users table as fallback
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                    $stmt->bind_param("ss", $hashedPassword, $userEmail);
                    $userUpdated = $stmt->execute();
                    $stmt->close();
                    
                    if ($adminUpdated || $userUpdated) {
                        // Delete the used token
                        $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                        $stmt->bind_param("s", $token);
                        $stmt->execute();
                        $stmt->close();
                        
                        $successMessage = "Password reset successfully. <a href='admin_login.php' style='color: #f1c644; font-weight: 700; text-decoration: underline;'>Login</a>";
                        $isValidToken = false; // Hide form after success
                    } else {
                        $errorMessage = "Failed to update password. Please try again.";
                    }
                } catch (Throwable $e) {
                    error_log('[RESET_PASSWORD] Password update error: ' . $e->getMessage());
                    $errorMessage = "Failed to update password. Please try again.";
                }
            } else {
                $errorMessage = "Password must be at least 8 characters long.";
            }
        } else {
            $errorMessage = "Passwords do not match.";
        }
    } else {
        $errorMessage = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Reset Password | Jail Management System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com"/>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet"/>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Poppins', 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #f2f4f8;
            min-height: 100vh;
            background:
                radial-gradient(1200px 600px at 50% 10%, rgba(255,255,255,0.06), rgba(255,255,255,0) 60%),
                linear-gradient(-45deg, #0f1f44, #1f3b6a, #142952, #203d73);
            background-size: 100% 100%, 400% 400%;
            animation: gradientShift 20s ease infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .auth-wrapper { width: 100%; max-width: 420px; }

        .auth-card {
            position: relative;
            background: rgba(25, 40, 70, 0.88);
            backdrop-filter: blur(12px);
            border: 1px solid #3a507b;
            border-radius: 14px;
            padding: 34px 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35), 0 0 25px rgba(255, 215, 0, 0.08);
            opacity: 0;
            transform: translateY(10px);
            animation: fadeUp .5s ease-out .05s forwards;
        }

        .auth-card::before {
            content: '';
            position: absolute;
            inset: -8px;
            border-radius: 18px;
            background: radial-gradient(500px 200px at 50% 0%, rgba(173, 190, 255, 0.15), rgba(173, 190, 255, 0));
            filter: blur(10px);
            z-index: -1;
        }

        .brand { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 12px; }
        .brand img { height: 46px; width: 46px; object-fit: contain; }
        .brand .logo-pulse { animation: logoPulse 4s ease-in-out infinite; }

        @keyframes logoPulse {
            0%, 100% { filter: drop-shadow(0 0 0 rgba(241, 198, 68, 0)); transform: scale(1); }
            50% { filter: drop-shadow(0 0 6px rgba(241, 198, 68, 0.35)); transform: scale(1.03); }
        }

        .title { text-align: center; font-weight: 800; font-size: 1.8rem; letter-spacing: .3px; margin: 6px 0 6px 0; color: #ffffff; text-shadow: 2px 2px 4px rgba(0,0,0,.4); }
        .subtitle { text-align: center; font-size: .9rem; color: #cbd3ea; margin-bottom: 20px; }

        label { display: block; font-size: .7rem; letter-spacing: .5px; color: #c9d2ec; margin: 10px 2px 6px 2px; }

        .input-box { display: flex; align-items: center; gap: 8px; background: rgba(15, 31, 68, 0.55); border: 1px solid #3a507b; border-radius: 10px; padding: 12px 14px; transition: all .2s ease; }
        .input-box:hover { border-color: #4b66a3; box-shadow: 0 0 0 3px rgba(103, 132, 200, 0.15); }
        .input-box:focus-within { border-color: #7390e6; box-shadow: 0 0 0 3px rgba(115, 144, 230, 0.25); }
        .input-box i { color: #b8c2df; }
        .input-box input { flex: 1; background: transparent; border: none; outline: none; color: #e8eeff; font-size: .95rem; }
        .toggle-password { cursor: pointer; }

        .login-btn { width: 100%; margin-top: 16px; border: 1px solid #f1c644; color: #0f1f44; background: linear-gradient(135deg, #f1c644 0%, #e6b800 100%); padding: 12px 16px; border-radius: 10px; font-weight: 800; cursor: pointer; transition: transform .18s ease, box-shadow .25s ease, background .25s ease; box-shadow: 0 6px 20px rgba(241, 198, 68, 0.3); }
        .login-btn:hover { transform: translateY(-2px) scale(1.01); background: linear-gradient(135deg, #f4d03f 0%, #f1c644 100%); box-shadow: 0 0 18px rgba(255, 215, 0, 0.35); }

        .forgot-password, .signup, .home { text-align: center; margin-top: 14px; }
        .forgot-password a, .signup a { color: #c0c9e2; text-decoration: none; }
        .forgot-password a:hover, .signup a:hover { color: #ffffff; text-decoration: underline; }
        .home .home-link { color: #c0c9e2; font-size: 1.1rem; }
        .signup { margin-top: 8px; }

        .error { color: #ff4d4d; background: #ffe6e6; padding: 8px; border-radius: 10px; font-size: 14px; margin-top: 10px; margin-bottom: 10px; text-align: center; }
        .success { color: #10b981; background: #d1fae5; padding: 8px; border-radius: 10px; font-size: 14px; margin-top: 10px; margin-bottom: 10px; text-align: center; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }

        @media (max-width: 480px) { .auth-card { padding: 24px 18px; } .title { font-size: 1.5rem; } }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" id="resetForm">
            <div class="brand">
                <img src="../Assets/images/navotas-logo.png" class="logo-pulse" alt="System Logo" />
                <span style="font-weight:700; font-size:1.05rem; color:#ffffff;">BJMP • Navotas</span>
            </div>
            <h1 class="title">Reset Password</h1>
            <p class="subtitle">Create a new secure password for your account</p>

            <?php if (!empty($errorMessage)): ?>
            <div class="error"><?php echo $errorMessage; ?></div>
            <?php endif; ?>

            <?php if (!empty($successMessage)): ?>
            <div class="success"><?php echo $successMessage; ?></div>
            <?php endif; ?>

            <?php if ($isValidToken): ?>
            <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="POST" autocomplete="off">
                <input type="hidden" name="reset" value="1">

                <label>NEW PASSWORD</label>
                <div class="input-box">
                    <i class='bx bx-lock-alt'></i>
                    <input type="password" name="new_password" id="newPassword" placeholder="Enter new password" required>
                    <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('newPassword', this)"></i>
                </div>

                <label>CONFIRM PASSWORD</label>
                <div class="input-box">
                    <i class='bx bx-lock-alt'></i>
                    <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm new password" required>
                    <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('confirmPassword', this)"></i>
                </div>

                <button type="submit" class="login-btn">Reset Password</button>
            </form>
            <?php endif; ?>

            <div class="forgot-password">
                <a href="admin_login.php">Back to Login</a>
            </div>

            <div class="home">
                <a href="admin_login.php" class="home-link" title="Back to Login"><i class="fa-solid fa-arrow-left"></i></a>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>