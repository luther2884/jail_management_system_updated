<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account - Navotas Police Jail Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            padding: 40px 16px;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .admin-form-container {
            position: relative;
            width: 100%;
            max-width: 980px;
            background: rgba(25, 40, 70, 0.88);
            backdrop-filter: blur(12px);
            border: 1px solid #3a507b;
            border-radius: 20px;
            padding: 34px 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35), 0 0 25px rgba(255, 215, 0, 0.08);
            opacity: 0;
            transform: translateY(10px);
            animation: fadeUp .5s ease-out .05s forwards;
        }

        .admin-form-container::before {
            content: '';
            position: absolute;
            inset: -10px;
            border-radius: 24px;
            background: radial-gradient(600px 220px at 50% 0%, rgba(173, 190, 255, 0.15), rgba(173, 190, 255, 0));
            filter: blur(12px);
            z-index: -1;
        }

        .form-header { text-align: center; margin-bottom: 24px; }
        .form-header .brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 6px; }
        .form-header .brand img { height: 46px; width: 46px; }
        .form-header .brand .logo-pulse { animation: logoPulse 4s ease-in-out infinite; }
        @keyframes logoPulse { 0%,100%{filter:drop-shadow(0 0 0 rgba(241,198,68,0));transform:scale(1);} 50%{filter:drop-shadow(0 0 6px rgba(241,198,68,.35));transform:scale(1.03);} }

        .form-header h1 { color: #ffffff; font-size: 30px; font-weight: 800; margin: 4px 0 6px 0; text-shadow: 2px 2px 4px rgba(0,0,0,.4); }
        .form-header p { color: #cbd3ea; font-size: 14px; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 8px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-group label { font-size: .75rem; color: #c9d2ec; margin: 6px 2px 6px 2px; letter-spacing: .3px; }

        .input-box { display: flex; align-items: center; gap: 8px; background: rgba(15, 31, 68, 0.55); border: 1px solid #3a507b; border-radius: 10px; padding: 12px 14px; transition: all .2s ease; }
        .input-box:hover { border-color: #4b66a3; box-shadow: 0 0 0 3px rgba(103,132,200,0.15); }
        .input-box:focus-within { border-color: #7390e6; box-shadow: 0 0 0 3px rgba(115,144,230,0.25); }
        .input-box i { color: #b8c2df; }
        .input-box input, .input-box select { flex: 1; background: transparent; border: none; outline: none; color: #e8eeff; font-size: .95rem; }

        .paste-warning { position: absolute; left: 0; bottom: -20px; color: #ffd0d0; font-size: 12px; opacity: 0; transition: opacity .3s ease-in-out; pointer-events: none; display: flex; align-items: center; gap: 4px; }

        .photo-upload-section { grid-column: 1 / -1; border: 2px dashed #4a5f8e; border-radius: 14px; padding: 22px; text-align: center; background: rgba(10,18,38,.35); transition: all .25s ease; }
        .photo-upload-section:hover { border-color: #f1c644; box-shadow: 0 0 0 3px rgba(241,198,68,.18); }
        .photo-preview { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin: 0 auto 15px; display: none; border: 4px solid #7390e6; }
        .upload-icon { font-size: 44px; color: #b8c2df; margin-bottom: 12px; }
        .upload-text { color: #c0c9e2; margin-bottom: 12px; }
        .file-input { display: none; }
        .upload-btn { background: linear-gradient(135deg, #f1c644 0%, #e6b800 100%); color: #0f1f44; padding: 10px 18px; border: 1px solid #f1c644; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 14px; transition: all .25s ease; box-shadow: 0 6px 20px rgba(241,198,68,.3); }
        .upload-btn:hover { transform: translateY(-1px); background: linear-gradient(135deg, #f4d03f 0%, #f1c644 100%); box-shadow: 0 0 15px rgba(255,215,0,.3); }

        .form-actions { display: flex; gap: 15px; justify-content: center; margin-top: 22px; }
        .btn { padding: 12px 26px; border-radius: 10px; cursor: pointer; font-size: 15px; font-weight: 800; transition: transform .18s ease, box-shadow .25s ease, background .25s ease, color .25s ease; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { border: 1px solid #f1c644; color: #0f1f44; background: linear-gradient(135deg, #f1c644 0%, #e6b800 100%); box-shadow: 0 6px 20px rgba(241,198,68,.3); }
        .btn-primary:hover { transform: translateY(-2px) scale(1.01); background: linear-gradient(135deg, #f4d03f 0%, #f1c644 100%); box-shadow: 0 0 18px rgba(255,215,0,.35); }
        .btn-secondary { background: transparent; color: #ffffff; border: 1px solid #9aa9d2; }
        .btn-secondary:hover { color: #0f1f44; background: #ffffff; }

        .error-message { background: #e74c3c; color: white; padding: 10px 15px; border-radius: 8px; margin-bottom: 16px; display: none; }
        .success-message { background: #27ae60; color: white; padding: 10px 15px; border-radius: 8px; margin-bottom: 16px; display: none; }
        .required { color: #ffd1d1; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }

        @media (max-width: 900px) { .form-grid { grid-template-columns: 1fr; } }
        @media (max-width: 480px) { .admin-form-container { padding: 24px 18px; } .form-header h1 { font-size: 24px; } }
    </style>
</head>
<body>
    <div class="admin-form-container">
        <div class="form-header">
            <div class="brand"><img src="../Assets/images/navotas-logo.png" class="logo-pulse" alt="BJMP Logo"><span style="font-weight:700; color:#ffffff; font-size:1.05rem;">BJMP · Navotas</span></div>
            <h1><i class="fa-solid fa-user-shield"></i> Create Admin Account</h1>
            <p>Create a new administrator account with profile photo and tracking capabilities</p>
        </div>

        <div id="error-message" class="error-message"></div>
        <div id="success-message" class="success-message"></div>

        <form id="admin-form" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-regular fa-id-card"></i><input type="text" id="full_name" name="full_name" required placeholder="L_NAME, F_NAME, M_NAME" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase();"></div>
                </div>

                <div class="form-group">
                    <label for="badge_number">Badge Number <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-solid fa-hashtag"></i><input type="text" id="badge_number" name="badge_number" required placeholder="PNP-2025-XXXX"></div>
                </div>

                <div class="form-group">
                    <label for="rank">Rank / Position <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-solid fa-user-tie"></i><select id="rank" name="rank" required>
                        <option value="">Select Rank</option>
                        <option value="Police General">Police General</option>
                        <option value="Police Lieutenant General">Police Lieutenant General</option>
                        <option value="Police Major General">Police Major General</option>
                        <option value="Police Brigadier General">Police Brigadier General</option>
                        <option value="Police Colonel">Police Colonel</option>
                        <option value="Police Lieutenant Colonel">Police Lieutenant Colonel</option>
                        <option value="Police Major">Police Major</option>
                        <option value="Police Captain">Police Captain</option>
                        <option value="Police Lieutenant">Police Lieutenant</option>
                        <option value="Police Executive Master Sergeant">Police Executive Master Sergeant</option>
                        <option value="Police Chief Master Sergeant">Police Chief Master Sergeant</option>
                        <option value="Police Senior Master Sergeant">Police Senior Master Sergeant</option>
                        <option value="Police Master Sergeant">Police Master Sergeant</option>
                        <option value="Police Staff Sergeant">Police Staff Sergeant</option>
                        <option value="Police Corporal">Police Corporal</option>
                        <option value="Patrolman/Patrolwoman">Patrolman/Patrolwoman</option>
                    </select></div>
                </div>


                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-regular fa-envelope"></i><input type="email" id="email" name="email" required></div>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-solid fa-phone"></i><input type="tel" id="phone" name="phone" required placeholder="09123456789"></div>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-solid fa-lock"></i><input type="password" id="password" name="password" placeholder="Enter Password" required minlength="8"><i class="fa-regular fa-eye toggle-password" onclick="toggleVisibility('password', this)"></i></div>
                </div>

                <div class="form-group" style="position: relative;">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-solid fa-lock"></i><input type="password" id="confirm_password" name="confirm_password" placeholder="Re-type your password" required><i class="fa-regular fa-eye toggle-password" onclick="toggleVisibility('confirm_password', this)"></i></div>
                    <small id="pasteWarning" class="paste-warning">
                        ⚠️ <span>Pasting is disabled for security reasons</span>
                    </small>
                </div>

                <div class="form-group">
                    <label for="admin_key">Admin Key <span class="required">*</span></label>
                    <div class="input-box"><i class="fa-solid fa-key"></i><input type="password" id="admin_key" name="admin_key" required><i class="fa-regular fa-eye toggle-password" onclick="toggleVisibility('admin_key', this)"></i></div>
                </div>

                <div class="form-group full-width">
                    <label>Profile Photo</label>
                    <div class="photo-upload-section">
                        <img id="photo-preview" class="photo-preview" alt="Profile Photo Preview">
                        <div id="upload-placeholder">
                            <i class="fa-solid fa-camera upload-icon"></i>
                            <div class="upload-text">Click to upload profile photo</div>
                            <button type="button" class="upload-btn" onclick="document.getElementById('profile_photo').click()">
                                <i class="fa-solid fa-upload"></i> Choose Photo
                            </button>
                        </div>
                        <input type="file" id="profile_photo" name="profile_photo" class="file-input" accept="image/*">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='../Auth/admin_login.php'">
                    <i class="fa-solid fa-arrow-left"></i> Back to Login
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-user-plus"></i> Create Admin Account
                </button>
            </div>
        </form>
    </div>

    <script>
        // Block paste, copy, and cut on confirm password field
        const confirmPassword = document.getElementById('confirm_password');
        const pasteWarning = document.getElementById('pasteWarning');

        ['paste', 'copy', 'cut'].forEach(eventType => {
            confirmPassword.addEventListener(eventType, (e) => {
                e.preventDefault();
                pasteWarning.style.opacity = '1';
                clearTimeout(pasteWarning.timeout);
                pasteWarning.timeout = setTimeout(() => {
                    pasteWarning.style.opacity = '0';
                }, 3000);
            });
        });

        // Toggle password visibility (works with new input-box icons)
        function toggleVisibility(id, iconEl) {
            const input = document.getElementById(id);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (iconEl) { iconEl.classList.remove('fa-eye'); iconEl.classList.add('fa-eye-slash'); }
            } else {
                input.type = 'password';
                if (iconEl) { iconEl.classList.remove('fa-eye-slash'); iconEl.classList.add('fa-eye'); }
            }
        }

        // Photo preview functionality
        document.getElementById('profile_photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('photo-preview');
                    const placeholder = document.getElementById('upload-placeholder');
                    
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        });

        // Form submission
        document.getElementById('admin-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const errorDiv = document.getElementById('error-message');
            const successDiv = document.getElementById('success-message');
            
            // Hide previous messages
            errorDiv.style.display = 'none';
            successDiv.style.display = 'none';
            
            // Validate passwords match
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                errorDiv.textContent = 'Passwords do not match';
                errorDiv.style.display = 'block';
                return;
            }
            
            try {
                // Add the action parameter
                formData.append('action', 'create_admin');
                
                const response = await fetch('admin_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    successDiv.textContent = result.message;
                    successDiv.style.display = 'block';
                    this.reset();
                    document.getElementById('photo-preview').style.display = 'none';
                    document.getElementById('upload-placeholder').style.display = 'block';
                } else {
                    errorDiv.textContent = result.message;
                    errorDiv.style.display = 'block';
                }
            } catch (error) {
                errorDiv.textContent = 'Error creating admin account: ' + error.message;
                errorDiv.style.display = 'block';
            }
        });
    </script>
</body>
</html>
