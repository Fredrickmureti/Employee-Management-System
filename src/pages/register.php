<?php 
/**
 * Enhanced User Registration
 * 
 * Supports the new user table structure with additional profile fields
 * and role assignment capabilities.
 */

require '../config/db.php';
require '../includes/notifications.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $first_name = trim($_POST["first_name"]);
    $last_name = trim($_POST["last_name"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    $role = $_POST["role"] ?? 'employee';

    // Validation
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username is required.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    if (empty($first_name)) {
        $errors[] = "First name is required.";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    // Validate role
    if (!in_array($role, ['admin', 'hr', 'manager', 'employee'])) {
        $role = 'employee';
    }

    // Check for existing username/email
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
            $stmt->execute([':username' => $username, ':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "Username or email already exists.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error occurred.";
        }
    }

    if (empty($errors)) {
        // Hash the password before storing
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Insert new user with enhanced fields
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, first_name, last_name, role, is_active) 
                VALUES (:username, :email, :password, :first_name, :last_name, :role, 1)
            ");
            
            $stmt->execute([
                ":username" => $username,
                ":email" => $email,
                ":password" => $hashedPassword,
                ":first_name" => $first_name,
                ":last_name" => $last_name,
                ":role" => $role
            ]);
            
            // Get the new user ID for notifications
            $user_id = $pdo->lastInsertId();
            
            // Send welcome notification (in development, this will be logged)
            try {
                $notification_service = getNotificationService($pdo);
                $notification_service->queueNotification('user_welcome', $email, [
                    'user_id' => $user_id,
                    'username' => $username,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'role' => $role
                ]);
            } catch (Exception $e) {
                // Don't fail registration if notification fails
            }
            
            $success = "User registered successfully! You can now log in with your credentials.";
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = "Username or email already exists.";
            } else {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Employee Management System</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-md);
        }
        
        .register-container {
            background: var(--surface-elevated);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: var(--space-2xl);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .register-header {
            text-align: center;
            margin-bottom: var(--space-2xl);
        }
        
        .register-header h1 {
            color: var(--text-primary);
            margin-bottom: var(--space-sm);
        }
        
        .register-header p {
            color: var(--text-secondary);
            margin: 0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-lg);
        }
        
        .form-group-full {
            grid-column: 1 / -1;
        }
        
        .password-strength {
            margin-top: var(--space-sm);
            font-size: 0.875rem;
        }
        
        .password-strength-bar {
            height: 4px;
            background: var(--border);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin-top: var(--space-xs);
        }
        
        .password-strength-fill {
            height: 100%;
            transition: width var(--transition-normal), background var(--transition-normal);
        }
        
        .strength-weak { background: var(--error-color); }
        .strength-medium { background: var(--warning-color); }
        .strength-strong { background: var(--success-color); }
        
        .role-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: var(--space-sm);
            margin-top: var(--space-sm);
        }
        
        .role-option {
            position: relative;
        }
        
        .role-option input {
            position: absolute;
            opacity: 0;
        }
        
        .role-option label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: var(--space-md);
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            cursor: pointer;
            transition: all var(--transition-fast);
            text-align: center;
        }
        
        .role-option input:checked + label {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.1);
        }
        
        .role-icon {
            font-size: 1.5rem;
            margin-bottom: var(--space-sm);
            color: var(--primary-color);
        }
        
        .auth-links {
            text-align: center;
            margin-top: var(--space-xl);
            padding-top: var(--space-lg);
            border-top: 1px solid var(--border);
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .register-container {
                padding: var(--space-lg);
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1><i class="fas fa-user-plus"></i> Create Account</h1>
            <p>Join the Employee Management System</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <strong>Please correct the following errors:</strong>
                <ul style="margin: var(--space-sm) 0 0 var(--space-lg);">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="registerForm">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">First Name *</label>
                    <input type="text" name="first_name" class="form-control" 
                           value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Last Name *</label>
                    <input type="text" name="last_name" class="form-control" 
                           value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control" 
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Username *</label>
                <input type="text" name="username" class="form-control" 
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control" 
                       id="password" required minlength="6">
                <div class="password-strength" id="passwordStrength" style="display: none;">
                    <div class="password-strength-bar">
                        <div class="password-strength-fill" id="strengthBar"></div>
                    </div>
                    <span id="strengthText"></span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Confirm Password *</label>
                <input type="password" name="confirm_password" class="form-control" 
                       id="confirmPassword" required>
                <div id="passwordMatch" style="font-size: 0.875rem; margin-top: var(--space-xs);"></div>
            </div>

            <div class="form-group">
                <label class="form-label">Role</label>
                <div class="role-selector">
                    <div class="role-option">
                        <input type="radio" name="role" value="employee" id="role_employee" 
                               <?= ($_POST['role'] ?? 'employee') === 'employee' ? 'checked' : '' ?>>
                        <label for="role_employee">
                            <i class="fas fa-user role-icon"></i>
                            <span>Employee</span>
                        </label>
                    </div>
                    
                    <div class="role-option">
                        <input type="radio" name="role" value="manager" id="role_manager"
                               <?= ($_POST['role'] ?? '') === 'manager' ? 'checked' : '' ?>>
                        <label for="role_manager">
                            <i class="fas fa-users-cog role-icon"></i>
                            <span>Manager</span>
                        </label>
                    </div>
                    
                    <div class="role-option">
                        <input type="radio" name="role" value="hr" id="role_hr"
                               <?= ($_POST['role'] ?? '') === 'hr' ? 'checked' : '' ?>>
                        <label for="role_hr">
                            <i class="fas fa-user-tie role-icon"></i>
                            <span>HR</span>
                        </label>
                    </div>
                    
                    <div class="role-option">
                        <input type="radio" name="role" value="admin" id="role_admin"
                               <?= ($_POST['role'] ?? '') === 'admin' ? 'checked' : '' ?>>
                        <label for="role_admin">
                            <i class="fas fa-crown role-icon"></i>
                            <span>Admin</span>
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: var(--space-lg);">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="auth-links">
            <p>Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthIndicator = document.getElementById('passwordStrength');
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
            if (password.length === 0) {
                strengthIndicator.style.display = 'none';
                return;
            }
            
            strengthIndicator.style.display = 'block';
            
            let strength = 0;
            let feedback = [];
            
            // Length check
            if (password.length >= 8) strength++;
            else feedback.push('at least 8 characters');
            
            // Uppercase check
            if (/[A-Z]/.test(password)) strength++;
            else feedback.push('uppercase letter');
            
            // Lowercase check
            if (/[a-z]/.test(password)) strength++;
            else feedback.push('lowercase letter');
            
            // Number check
            if (/\d/.test(password)) strength++;
            else feedback.push('number');
            
            // Special character check
            if (/[!@#$%^&*]/.test(password)) strength++;
            else feedback.push('special character');
            
            let strengthLevel, strengthClass, strengthWidth;
            
            if (strength < 2) {
                strengthLevel = 'Weak';
                strengthClass = 'strength-weak';
                strengthWidth = '25%';
            } else if (strength < 4) {
                strengthLevel = 'Medium';
                strengthClass = 'strength-medium';
                strengthWidth = '50%';
            } else if (strength < 5) {
                strengthLevel = 'Strong';
                strengthClass = 'strength-strong';
                strengthWidth = '75%';
            } else {
                strengthLevel = 'Very Strong';
                strengthClass = 'strength-strong';
                strengthWidth = '100%';
            }
            
            strengthBar.className = `password-strength-fill ${strengthClass}`;
            strengthBar.style.width = strengthWidth;
            
            if (feedback.length > 0 && strength < 4) {
                strengthText.textContent = `${strengthLevel} - Add: ${feedback.slice(0, 2).join(', ')}`;
            } else {
                strengthText.textContent = strengthLevel;
            }
        });
        
        // Password confirmation checker
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const matchIndicator = document.getElementById('passwordMatch');
            
            if (confirmPassword.length === 0) {
                matchIndicator.textContent = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchIndicator.textContent = '✓ Passwords match';
                matchIndicator.style.color = 'var(--success-color)';
            } else {
                matchIndicator.textContent = '✗ Passwords do not match';
                matchIndicator.style.color = 'var(--error-color)';
            }
        });
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
    </script>
</body>
</html>