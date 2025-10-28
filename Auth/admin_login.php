<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

$errorMessage = "";

// Handle LOGIN form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $adminKey = trim($_POST['admin_key']);

    if ($email && $password && $adminKey) {
        // Validate admin key first
        if ($adminKey !== 'JMS_123456789') {
            $errorMessage = "Invalid Admin Key.";
        } else {
        // Try new enhanced admin system first
        $stmt = $conn->prepare("SELECT id, full_name, badge_number, rank, email, password, profile_photo, status FROM admins WHERE email = ? AND status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                // Store admin info in session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_badge'] = $admin['badge_number'];
                $_SESSION['admin_rank'] = $admin['rank'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_photo'] = $admin['profile_photo'];
                $_SESSION['admin_role'] = 'admin';
                $_SESSION['username'] = $admin['email']; // For compatibility
                $_SESSION['role'] = 'admin';
                
                      // Log login activity
                      require_once __DIR__ . '/../Admin/admin_api.php';
                      logActivity($admin['id'], $admin['full_name'], $admin['badge_number'], $admin['profile_photo'], 'Login', "Logged into the system", 'Auth', 0);
                
                header("Location: ../Dashboard/dashboard.php");
                exit();
            } else {
                $errorMessage = "Invalid email or password.";
            }
        } else {
            // Fallback to old system
            $stmt = $conn->prepare("SELECT password, role FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $email, $email);
            $stmt->execute();
            $stmt->bind_result($hashedPassword, $role);
            if ($stmt->fetch()) {
                if ($role === 'admin' || $role === 'officer') {
                    if (password_verify($password, $hashedPassword)) {
                        $_SESSION['username'] = $email;
                        $_SESSION['role'] = $role;
                        header("Location: ../Dashboard/dashboard.php");
                        exit();
                    } else {
                        $errorMessage = "Invalid email or password.";
                    }
                } else {
                    $errorMessage = "Access denied. Please use the user login page.";
                }
            } else {
                $errorMessage = "Invalid email or password.";
            }
        }
        $stmt->close();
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
    <title>Admin Login | Jail Management System</title>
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

        .terms-container { margin-top: 10px; }
        .terms-container label { display: inline-flex; align-items: center; gap: 8px; font-size: .72rem; color: #a9b4d6; }
        .terms-container a { color: #f1c644; text-decoration: none; }
        .terms-container a:hover { text-decoration: underline; }

        .login-btn { width: 100%; margin-top: 16px; border: 1px solid #f1c644; color: #0f1f44; background: linear-gradient(135deg, #f1c644 0%, #e6b800 100%); padding: 12px 16px; border-radius: 10px; font-weight: 800; cursor: pointer; transition: transform .18s ease, box-shadow .25s ease, background .25s ease; box-shadow: 0 6px 20px rgba(241, 198, 68, 0.3); }
        .login-btn:hover { transform: translateY(-2px) scale(1.01); background: linear-gradient(135deg, #f4d03f 0%, #f1c644 100%); box-shadow: 0 0 18px rgba(255, 215, 0, 0.35); }

        .forgot-password, .signup, .home { text-align: center; margin-top: 14px; }
        .forgot-password a, .signup a { color: #c0c9e2; text-decoration: none; }
        .forgot-password a:hover, .signup a:hover { color: #ffffff; text-decoration: underline; }
        .home .home-link { color: #c0c9e2; font-size: 1.1rem; }
        .signup { margin-top: 8px; }

        .error { color: #ff4d4d; background: #ffe6e6; padding: 8px; border-radius: 10px; font-size: 14px; margin-top: 10px; margin-bottom: 10px; text-align: center; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }

        @media (max-width: 480px) { .auth-card { padding: 24px 18px; } .title { font-size: 1.5rem; } }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" id="loginForm">
            <div class="brand">
                <img src="../Assets/images/navotas-logo.png" class="logo-pulse" alt="System Logo" />
                <span style="font-weight:700; font-size:1.05rem; color:#ffffff;">BJMP • Navotas</span>
            </div>
            <h1 class="title">Login</h1>
            <p class="subtitle">Welcome to Navotas Jail Management System</p>

            <form action="admin_login.php" method="POST" autocomplete="off">
                <input type="hidden" name="login" value="1">

                <label>EMAIL</label>
                <div class="input-box">
                    <i class='bx bx-user'></i>
                    <input type="email" name="email" id="loginEmail" placeholder="Enter Email" required>
                </div>

                <label>PASSWORD</label>
                <div class="input-box">
                    <i class='bx bx-lock-alt'></i>
                    <input type="password" name="password" id="loginPassword" placeholder="Enter Password" required>
                    <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('loginPassword', this)"></i>
                </div>

                <label>ADMIN KEY</label>
                <div class="input-box">
                    <i class='bx bx-key'></i>
                    <input type="password" name="admin_key" id="adminKey" placeholder="Enter Admin Key" required>
                    <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('adminKey', this)"></i>
                </div>

                <?php if (!empty($errorMessage)): ?>
                <div class="error"><?php echo $errorMessage; ?></div>
                <?php endif; ?>

                <div class="terms-container">
                    <label>
                        <input type="checkbox" required>
                        By logging in, you accept our <a href="terms.php">Terms & Conditions</a>
                    </label>
                </div>

                <button type="submit" class="login-btn">Login</button>
            </form>

            <div class="forgot-password">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>

            <div class="signup">
                Don't have an account? <a href="../Admin/create_admin_account.php">Sign Up</a>
            </div>

            <div class="home">
                <a href="../Homepage/index.php" class="home-link" title="Back to Home"><i class="fa-solid fa-house"></i></a>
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
