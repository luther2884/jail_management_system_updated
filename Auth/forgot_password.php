<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

$errorMessage = "";
$successMessage = "";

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

// Handle FORGOT PASSWORD form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['forgot'])) {
    $email = trim($_POST['email']);
    
    if ($email) {
        try {
            // Prefer exceptions for mysqli to catch cleanly
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

            // 1) Check if email exists in admins table first
            $stmt = $conn->prepare("SELECT id, full_name, email FROM admins WHERE email = ? AND status = 'active'");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();

            $emailExists = false;
            if ($result->num_rows === 1) {
                $emailExists = true;
            } else {
                // Fallback: check in users table
                $stmt = $conn->prepare("SELECT username, email FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $res2 = $stmt->get_result();
                $stmt->close();
                if ($res2->num_rows === 1) {
                    $emailExists = true;
                }
            }

            if (!$emailExists) {
                $errorMessage = "Email not found in our records.";
            } else {
                // 2) Generate token and expiry
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                // 3) Remove any existing token for this email to avoid duplicates
                $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $stmt->close();

                // 4) Insert new token
                $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $email, $token, $expires);
                $insertResult = $stmt->execute();
                $stmt->close();

                if ($insertResult) {
                    // 5) Prepare reset link (send via email in production)
                    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
                    $path = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                    $resetLink = $baseUrl . $path . "/reset_password.php?token=" . $token;

                    // TODO: sendPasswordResetEmail($email, $resetLink);
                    $successMessage = "Password reset link sent to your email. <br><small>For testing: <a href='" . htmlspecialchars($resetLink) . "' style='color: #f1c644;'>Click here to reset</a></small>";
                } else {
                    $errorMessage = "Failed to generate reset token. Please try again.";
                }
            }
        } catch (Throwable $e) {
            // Log actual error server-side and show friendly message
            error_log('[FORGOT_PASSWORD] ' . $e->getMessage());
            $errorMessage = "An unexpected error occurred. Please try again.";
        }
    } else {
        $errorMessage = "Please enter your email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Forgot Password | Jail Management System</title>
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
        @keyframes gradientShift { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        .auth-wrapper { width: 100%; max-width: 420px; }
        .auth-card { position: relative; background: rgba(25, 40, 70, 0.88); backdrop-filter: blur(12px); border: 1px solid #3a507b; border-radius: 14px; padding: 34px 30px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35), 0 0 25px rgba(255, 215, 0, 0.08); opacity: 0; transform: translateY(10px); animation: fadeUp .5s ease-out .05s forwards; }
        .auth-card::before { content: ''; position: absolute; inset: -8px; border-radius: 18px; background: radial-gradient(500px 200px at 50% 0%, rgba(173, 190, 255, 0.15), rgba(173, 190, 255, 0)); filter: blur(10px); z-index: -1; }
        .brand { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 12px; }
        .brand img { height: 46px; width: 46px; object-fit: contain; }
        .brand .logo-pulse { animation: logoPulse 4s ease-in-out infinite; }
        @keyframes logoPulse { 0%, 100% { filter: drop-shadow(0 0 0 rgba(241, 198, 68, 0)); transform: scale(1);} 50% { filter: drop-shadow(0 0 6px rgba(241, 198, 68, 0.35)); transform: scale(1.03);} }
        .title { text-align: center; font-weight: 800; font-size: 1.8rem; letter-spacing: .3px; margin: 6px 0 6px 0; color: #ffffff; text-shadow: 2px 2px 4px rgba(0,0,0,.4); }
        .subtitle { text-align: center; font-size: .9rem; color: #cbd3ea; margin-bottom: 20px; }
        label { display: block; font-size: .7rem; letter-spacing: .5px; color: #c9d2ec; margin: 10px 2px 6px 2px; }
        .input-box { display: flex; align-items: center; gap: 8px; background: rgba(15, 31, 68, 0.55); border: 1px solid #3a507b; border-radius: 10px; padding: 12px 14px; transition: all .2s ease; }
        .input-box:hover { border-color: #4b66a3; box-shadow: 0 0 0 3px rgba(103, 132, 200, 0.15); }
        .input-box:focus-within { border-color: #7390e6; box-shadow: 0 0 0 3px rgba(115, 144, 230, 0.25); }
        .input-box i { color: #b8c2df; }
        .input-box input { flex: 1; background: transparent; border: none; outline: none; color: #e8eeff; font-size: .95rem; }
        .login-btn { width: 100%; margin-top: 16px; border: 1px solid #f1c644; color: #0f1f44; background: linear-gradient(135deg, #f1c644 0%, #e6b800 100%); padding: 12px 16px; border-radius: 10px; font-weight: 800; cursor: pointer; transition: transform .18s ease, box-shadow .25s ease, background .25s ease; box-shadow: 0 6px 20px rgba(241, 198, 68, 0.3); }
        .login-btn:hover { transform: translateY(-2px) scale(1.01); background: linear-gradient(135deg, #f4d03f 0%, #f1c644 100%); box-shadow: 0 0 18px rgba(255, 215, 0, 0.35); }
        .forgot-password, .signup, .home { text-align: center; margin-top: 14px; }
        .forgot-password a { color: #c0c9e2; text-decoration: none; }
        .forgot-password a:hover { color: #ffffff; text-decoration: underline; }
        .home .home-link { color: #c0c9e2; font-size: 1.1rem; }
        .error { color: #ff4d4d; background: #ffe6e6; padding: 8px; border-radius: 10px; font-size: 14px; margin-top: 10px; margin-bottom: 10px; text-align: center; }
        .success { color: #10b981; background: #d1fae5; padding: 8px; border-radius: 10px; font-size: 14px; margin-top: 10px; margin-bottom: 10px; text-align: center; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }
        @media (max-width: 480px) { .auth-card { padding: 24px 18px; } .title { font-size: 1.5rem; } }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" id="forgotForm">
            <div class="brand">
                <img src="../Assets/images/navotas-logo.png" class="logo-pulse" alt="System Logo" />
                <span style="font-weight:700; font-size:1.05rem; color:#ffffff;">BJMP • Navotas</span>
            </div>
            <h1 class="title">Forgot Password</h1>
            <p class="subtitle">Enter your email to receive a password reset link</p>

            <form action="forgot_password.php" method="POST" autocomplete="off">
                <input type="hidden" name="forgot" value="1">

                <label>EMAIL ADDRESS</label>
                <div class="input-box">
                    <i class='bx bx-envelope'></i>
                    <input type="email" name="email" id="forgotEmail" placeholder="Enter your email address" required>
                </div>

                <?php if (!empty($errorMessage)): ?>
                <div class="error"><?php echo $errorMessage; ?></div>
                <?php endif; ?>

                <?php if (!empty($successMessage)): ?>
                <div class="success"><?php echo $successMessage; ?></div>
                <?php endif; ?>

                <button type="submit" class="login-btn">Send Reset Link</button>
            </form>

            <div class="forgot-password">
                Remembered your password? <a href="admin_login.php">Login</a>
            </div>

            <div class="home">
                <a href="admin_login.php" class="home-link" title="Back to Login"><i class="fa-solid fa-arrow-left"></i></a>
            </div>
        </div>
    </div>
</body>
</html>