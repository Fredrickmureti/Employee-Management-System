<?php
/**
 * Edit Employee Page
 * 
 * Provides a comprehensive form for editing employee information
 * with validation and modern UI.
 */

session_start();
require '../config/db.php';
require '../includes/database_check.php';
require '../config/auth.php';
require '../config/flash.php';

// Get current user info
$current_user = null;
try {
    $stmt = $pdo->prepare("SELECT u.*, CONCAT(u.first_name, ' ', u.last_name) as full_name FROM users u WHERE u.id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch();
} catch (PDOException $e) {
    // Handle error silently
}

// Get employee ID from URL
$employee_id = $_GET['id'] ?? null;
if (!$employee_id) {
    set_flash('error', 'Employee ID is required.');
    header('Location: employees.php');
    exit;
}

// Fetch employee data
$employee = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
} catch (PDOException $e) {
    set_flash('error', 'Error loading employee data: ' . $e->getMessage());
    header('Location: employees.php');
    exit;
}

if (!$employee) {
    set_flash('error', 'Employee not found.');
    header('Location: employees.php');
    exit;
}

// Get departments and positions for dropdowns
$departments = [];
$positions = [];

try {
    $departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $positions = $pdo->query("SELECT * FROM positions ORDER BY title")->fetchAll();
} catch (PDOException $e) {
    // Tables might not exist
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate and sanitize input
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $salary = floatval($_POST['salary'] ?? 0);
    $department_id = $_POST['department_id'] ?? null;
    $position_id = $_POST['position_id'] ?? null;
    $hire_date = $_POST['hire_date'] ?? null;
    $status = $_POST['status'] ?? 'active';
    $address = trim($_POST['address'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    
    // Validation
    if (empty($first_name)) {
        $errors[] = 'First name is required.';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Last name is required.';
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if ($salary < 0) {
        $errors[] = 'Salary must be a positive number.';
    }
    
    if (!empty($hire_date) && !strtotime($hire_date)) {
        $errors[] = 'Please enter a valid hire date.';
    }
    
    // Check if email already exists (excluding current employee)
    if (!empty($email)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = ? AND id != ?");
            $stmt->execute([$email, $employee_id]);
            if ($stmt->fetch()) {
                $errors[] = 'An employee with this email already exists.';
            }
        } catch (PDOException $e) {
            // Handle silently
        }
    }
    
    // If no errors, update the employee
    if (empty($errors)) {
        try {
            $employee_data = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
                'salary' => $salary,
                'department_id' => $department_id ?: null,
                'position_id' => $position_id ?: null,
                'hire_date' => $hire_date,
                'status' => $status,
                'address' => $address ?: null,
                'emergency_contact' => $emergency_contact ?: null,
                'emergency_phone' => $emergency_phone ?: null,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Handle backward compatibility - only include columns that exist
            $existing_columns = [];
            try {
                $stmt = $pdo->query("DESCRIBE employees");
                while ($row = $stmt->fetch()) {
                    $existing_columns[] = $row['Field'];
                }
            } catch (PDOException $e) {
                // Fallback to basic columns
                $existing_columns = ['id', 'name', 'salary'];
            }
            
            // Filter data to only include existing columns
            $filtered_data = [];
            foreach ($employee_data as $key => $value) {
                if (in_array($key, $existing_columns)) {
                    $filtered_data[$key] = $value;
                }
            }
            
            // Handle old 'name' column format if it exists
            if (in_array('name', $existing_columns) && !in_array('first_name', $existing_columns)) {
                $filtered_data['name'] = $first_name . ' ' . $last_name;
                unset($filtered_data['first_name'], $filtered_data['last_name']);
            }
            
            $set_clause = [];
            foreach (array_keys($filtered_data) as $column) {
                $set_clause[] = "$column = :$column";
            }
            $set_clause = implode(', ', $set_clause);
            
            $filtered_data['id'] = $employee_id;
            
            $stmt = $pdo->prepare("UPDATE employees SET $set_clause WHERE id = :id");
            $stmt->execute($filtered_data);
            
            // Log the change in history if table exists
            try {
                $stmt = $pdo->prepare("INSERT INTO employee_history (employee_id, action, created_by, created_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $employee_id, 
                    'Profile updated', 
                    $_SESSION['user_id'], 
                    date('Y-m-d H:i:s')
                ]);
            } catch (PDOException $e) {
                // History table might not exist
            }
            
            set_flash('success', 'Employee information updated successfully!');
            header("Location: view_employee.php?id=$employee_id");
            exit;
            
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
    
    // Display errors
    if (!empty($errors)) {
        foreach ($errors as $error) {
            set_flash('error', $error);
        }
    }
} else {
    // Pre-populate form with existing data
    $_POST = $employee;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?= htmlspecialchars(($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? '')) ?> - Employee Management System</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-section {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-2xl);
            margin-bottom: var(--space-xl);
            box-shadow: var(--shadow-sm);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-lg);
            padding-bottom: var(--space-sm);
            border-bottom: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: var(--space-sm);
        }
        
        .section-icon {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-md);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-lg);
            margin-bottom: var(--space-lg);
        }
        
        .form-row.single {
            grid-template-columns: 1fr;
        }
        
        .form-actions {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            display: flex;
            gap: var(--space-md);
            justify-content: flex-end;
            box-shadow: var(--shadow-sm);
            position: sticky;
            bottom: var(--space-md);
        }
        
        .salary-input {
            position: relative;
        }
        
        .salary-input::before {
            content: '$';
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            z-index: 1;
        }
        
        .salary-input input {
            padding-left: 24px;
        }
        
        .employee-header {
            background: var(--gradient-primary);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            color: white;
            margin-bottom: var(--space-xl);
            display: flex;
            align-items: center;
            gap: var(--space-lg);
        }
        
        .employee-avatar {
            width: 80px;
            height: 80px;
            border-radius: var(--radius-full);
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .employee-info h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: var(--space-xs);
        }
        
        .employee-info p {
            opacity: 0.9;
            margin: 0;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
                position: static;
            }
            
            .employee-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-layout">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="p-4">
                <div class="navbar-brand mb-4">
                    <i class="fas fa-building"></i>
                    EmployeeHub
                </div>
                
                <ul style="list-style: none; padding: 0;">
                    <li class="mb-2">
                        <a href="dashboard.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="employees.php" class="btn btn-primary" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-users"></i> Employees
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="departments.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-building"></i> Departments
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="reports.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    </li>
                    <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                    <li class="mb-2">
                        <a href="users.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-user-cog"></i> User Management
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="navbar">
                <div style="display: flex; align-items: center; gap: var(--space-md);">
                    <button class="btn btn-outline btn-sm sidebar-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 style="margin: 0; font-size: 1.5rem;">Edit Employee</h1>
                </div>
                
                <div style="display: flex; align-items: center; gap: var(--space-md);">
                    <!-- Theme Toggle -->
                    <div class="theme-toggle" title="Toggle Dark Mode"></div>
                    
                    <!-- User Menu -->
                    <div style="display: flex; align-items: center; gap: var(--space-sm);">
                        <div class="employee-avatar" style="width: 36px; height: 36px; font-size: 1rem;">
                            <?= strtoupper(substr($current_user['first_name'] ?? $_SESSION['username'], 0, 1)) ?>
                        </div>
                        <span style="color: var(--text-secondary);">
                            <?= htmlspecialchars($current_user['full_name'] ?? $_SESSION['username']) ?>
                        </span>
                        <a href="logout.php" class="btn btn-error btn-sm">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    </div>
                </div>
            </header>

            <div class="container form-container" style="padding-top: var(--space-xl);">
                <!-- Flash Messages -->
                <?php display_flash(); ?>

                <!-- Employee Header -->
                <div class="employee-header">
                    <div class="employee-avatar">
                        <?= strtoupper(substr($employee['first_name'] ?? '', 0, 1) . substr($employee['last_name'] ?? '', 0, 1)) ?>
                    </div>
                    <div class="employee-info">
                        <h1><?= htmlspecialchars(($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? '')) ?></h1>
                        <p>Employee ID: #<?= $employee['id'] ?> • Editing Profile Information</p>
                    </div>
                </div>

                <form method="POST">
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            Personal Information
                        </h2>
                        
                        <div class="form-row">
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
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-row single">
                            <div class="form-group">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="3" 
                                          placeholder="Street address, city, state, zip code"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Job Information -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            Job Information
                        </h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-control">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>" 
                                            <?= (($_POST['department_id'] ?? '') == $dept['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Position</label>
                                <select name="position_id" class="form-control">
                                    <option value="">Select Position</option>
                                    <?php foreach ($positions as $pos): ?>
                                    <option value="<?= $pos['id'] ?>" 
                                            <?= (($_POST['position_id'] ?? '') == $pos['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pos['title']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Annual Salary</label>
                                <div class="salary-input">
                                    <input type="number" name="salary" class="form-control" 
                                           min="0" step="1000" 
                                           value="<?= htmlspecialchars($_POST['salary'] ?? '') ?>" 
                                           placeholder="0">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Hire Date</label>
                                <input type="date" name="hire_date" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['hire_date'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Employment Status</label>
                                <select name="status" class="form-control">
                                    <option value="active" <?= (($_POST['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= (($_POST['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                    <option value="terminated" <?= (($_POST['status'] ?? '') === 'terminated') ? 'selected' : '' ?>>Terminated</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Emergency Contact -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            Emergency Contact
                        </h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Emergency Contact Name</label>
                                <input type="text" name="emergency_contact" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['emergency_contact'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Emergency Contact Phone</label>
                                <input type="tel" name="emergency_phone" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['emergency_phone'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="view_employee.php?id=<?= $employee['id'] ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <a href="employees.php" class="btn btn-secondary">
                            <i class="fas fa-list"></i> Back to List
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const salaryInput = document.querySelector('input[name="salary"]');
            
            // Format salary input with commas
            salaryInput.addEventListener('input', function() {
                let value = this.value.replace(/[^\d]/g, '');
                if (value) {
                    this.value = parseInt(value).toLocaleString();
                }
            });
            
            // Remove formatting on form submit
            form.addEventListener('submit', function() {
                const salary = salaryInput.value.replace(/[^\d]/g, '');
                salaryInput.value = salary;
            });
            
            // Confirmation before navigating away with unsaved changes
            let formChanged = false;
            const formInputs = form.querySelectorAll('input, select, textarea');
            
            formInputs.forEach(input => {
                input.addEventListener('change', () => {
                    formChanged = true;
                });
            });
            
            window.addEventListener('beforeunload', (e) => {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
            
            form.addEventListener('submit', () => {
                formChanged = false;
            });
        });
    </script>
</body>
</html>