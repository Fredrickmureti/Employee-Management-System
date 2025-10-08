<?php
/**
 * Enhanced Login Page
 * 
 * Modern login interface with role-based authentication and beautiful UI.
 */

session_start();
require '../config/db.php';
require '../includes/database_check.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? '');
    $password = trim($_POST["password"] ?? '');
    $login_as = $_POST["login_as"] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Both username and password are required.";
    } else {
        try {
            // Fetch the user from the database
            $stmt = $pdo->prepare("SELECT u.*, CONCAT(u.first_name, ' ', u.last_name) as full_name FROM users u WHERE u.username = :username AND u.is_active = 1");
            $stmt->execute([":username" => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify the password
            if ($user && password_verify($password, $user['password'])) {
                // Check role if specific role login is requested
                if (!empty($login_as) && $user['role'] !== $login_as) {
                    $error = "Access denied. You don't have " . ucfirst($login_as) . " privileges.";
                } else {
                    // Create session variables
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["user_role"] = $user["role"];
                    $_SESSION["full_name"] = $user["full_name"];

                    // Update last login
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        $stmt->execute([$user["id"]]);
                    } catch (PDOException $e) {
                        // Ignore if last_login column doesn't exist
                    }

                    // Redirect to dashboard
                    header("Location: dashboard.php");
                    exit;
                }
            } else {
                $error = "Invalid username or password.";
            }
        } catch (PDOException $e) {
            $error = "Database connection error. Please try again.";
        }
    }
}

// Get available roles for the role selector
$available_roles = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT role FROM users WHERE is_active = 1 ORDER BY role");
    $available_roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Default roles if query fails
    $available_roles = ['admin', 'hr', 'manager', 'employee'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Employee Management System</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --login-primary: #667eea;
            --login-secondary: #764ba2;
            --login-gradient: linear-gradient(135deg, var(--login-primary) 0%, var(--login-secondary) 100%);
        }
        
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--login-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%);
            animation: gradient 15s ease infinite;
        }
        
        @keyframes gradient {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
        
        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 450px;
            margin: 20px;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.1),
                0 8px 32px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: var(--login-gradient);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            color: white;
            font-size: 2rem;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .login-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1a202c;
            margin: 0 0 8px 0;
        }
        
        .login-subtitle {
            color: #64748b;
            font-size: 0.95rem;
            margin: 0;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #f0f9ff;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.875rem;
        }
        
        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.2s ease;
            background: white;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--login-primary);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.1rem;
        }
        
        .input-icon .form-control {
            padding-left: 48px;
        }
        
        .role-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .role-option {
            position: relative;
        }
        
        .role-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        
        .role-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: white;
            text-align: center;
        }
        
        .role-label:hover {
            border-color: var(--login-primary);
            background: #f8faff;
        }
        
        .role-option input[type="radio"]:checked + .role-label {
            border-color: var(--login-primary);
            background: var(--login-gradient);
            color: white;
        }
        
        .role-icon {
            font-size: 1.5rem;
            margin-bottom: 8px;
        }
        
        .role-name {
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .login-btn {
            width: 100%;
            padding: 16px;
            background: var(--login-gradient);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: 24px;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .login-btn:active {
            transform: translateY(0);
        }
        
        .login-footer {
            text-align: center;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }
        
        .footer-link {
            color: var(--login-primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .footer-link:hover {
            text-decoration: underline;
        }
        
        .demo-credentials {
            background: #f8faff;
            border: 1px solid #e0e7ff;
            border-radius: 12px;
            padding: 16px;
            margin-top: 24px;
        }
        
        .demo-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 12px;
            font-size: 0.875rem;
        }
        
        .demo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #e0e7ff;
            font-size: 0.8rem;
        }
        
        .demo-item:last-child {
            border-bottom: none;
        }
        
        .demo-role {
            font-weight: 500;
            color: var(--login-primary);
        }
        
        .demo-cred {
            color: #64748b;
            font-family: monospace;
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px;
                margin: 16px;
                border-radius: 20px;
            }
            
            .role-selector {
                grid-template-columns: 1fr;
            }
            
            .login-title {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-building"></i>
                </div>
                <h1 class="login-title">Welcome Back</h1>
                <p class="login-subtitle">Sign in to your Employee Management account</p>
            </div>

            <!-- Error/Success Messages -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="">
                <!-- Username -->
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" id="username" class="form-control" 
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                               placeholder="Enter your username" required autocomplete="username">
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" class="form-control" 
                               placeholder="Enter your password" required autocomplete="current-password">
                    </div>
                </div>

                <!-- Role Selection -->
                <div class="form-group">
                    <label class="form-label">Login As (Optional)</label>
                    <div class="role-selector">
                        <div class="role-option">
                            <input type="radio" name="login_as" value="" id="role_any" checked>
                            <label for="role_any" class="role-label">
                                <i class="fas fa-users role-icon"></i>
                                <span class="role-name">Any Role</span>
                            </label>
                        </div>
                        
                        <?php foreach ($available_roles as $role): ?>
                        <div class="role-option">
                            <input type="radio" name="login_as" value="<?= $role ?>" id="role_<?= $role ?>">
                            <label for="role_<?= $role ?>" class="role-label">
                                <i class="fas fa-<?= $role === 'admin' ? 'crown' : ($role === 'hr' ? 'user-tie' : ($role === 'manager' ? 'user-cog' : 'user')) ?> role-icon"></i>
                                <span class="role-name"><?= ucfirst($role) ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Login Button -->
                <button type="submit" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>

            <!-- Footer -->
            <div class="login-footer">
                <a href="register.php" class="footer-link">
                    Don't have an account? Register here
                </a>
            </div>

            <!-- Demo Credentials -->
            <div class="demo-credentials">
                <div class="demo-title">
                    <i class="fas fa-info-circle"></i>
                    Demo Credentials
                </div>
                <div class="demo-item">
                    <span class="demo-role">Admin</span>
                    <span class="demo-cred">admin / admin123</span>
                </div>
                <div class="demo-item">
                    <span class="demo-role">HR</span>
                    <span class="demo-cred">hr / hr123</span>
                </div>
                <div class="demo-item">
                    <span class="demo-role">Manager</span>
                    <span class="demo-cred">manager / manager123</span>
                </div>
                <div class="demo-item">
                    <span class="demo-role">Employee</span>
                    <span class="demo-cred">employee / employee123</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add some interactive enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus username field
            document.getElementById('username').focus();
            
            // Add loading state to login button
            const form = document.querySelector('form');
            const loginBtn = document.querySelector('.login-btn');
            const originalBtnText = loginBtn.innerHTML;
            
            form.addEventListener('submit', function() {
                loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
                loginBtn.disabled = true;
                
                // Reset button after 3 seconds if form hasn't redirected
                setTimeout(() => {
                    loginBtn.innerHTML = originalBtnText;
                    loginBtn.disabled = false;
                }, 3000);
            });
            
            // Demo credential quick fill
            document.querySelectorAll('.demo-item').forEach(item => {
                item.addEventListener('click', function() {
                    const credText = this.querySelector('.demo-cred').textContent;
                    const [username, password] = credText.split(' / ');
                    
                    document.getElementById('username').value = username;
                    document.getElementById('password').value = password;
                    
                    // Highlight the fields briefly
                    [document.getElementById('username'), document.getElementById('password')].forEach(field => {
                        field.style.borderColor = 'var(--login-primary)';
                        field.style.boxShadow = '0 0 0 4px rgba(102, 126, 234, 0.1)';
                        
                        setTimeout(() => {
                            field.style.borderColor = '';
                            field.style.boxShadow = '';
                        }, 1000);
                    });
                });
            });
        });
    </script>
</body>
</html>





















