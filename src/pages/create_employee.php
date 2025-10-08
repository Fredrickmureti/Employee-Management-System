<?php
/**
 * Enhanced Employee Creation Form
 * 
 * Comprehensive form for adding new employees with all profile information,
 * department/position assignment, and modern UI components.
 */

require '../config/db.php';
require '../config/auth.php';
require '../config/flash.php';

// Check permissions
$current_user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch();
} catch (PDOException $e) {
    // Handle error
}

if (!in_array($current_user['role'] ?? 'employee', ['admin', 'hr', 'manager'])) {
    set_flash('error', 'Access denied. You do not have permission to create employees.');
    header('Location: employees.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $hire_date = $_POST['hire_date'] ?? '';
    $department_id = $_POST['department_id'] ?? null;
    $position_id = $_POST['position_id'] ?? null;
    $salary = $_POST['salary'] ?? '';
    $emergency_contact_name = trim($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_phone = trim($_POST['emergency_contact_phone'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($first_name)) {
        $errors[] = "First name is required.";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    if (empty($hire_date)) {
        $errors[] = "Hire date is required.";
    }
    
    if (empty($salary) || !is_numeric($salary) || $salary <= 0) {
        $errors[] = "Please enter a valid salary amount.";
    }
    
    // Check for duplicate email
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "An employee with this email already exists.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error occurred.";
        }
    }
    
    // Generate employee ID
    if (empty($errors)) {
        $employee_id = 'EMP' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Ensure unique employee ID
        try {
            do {
                $stmt = $pdo->prepare("SELECT id FROM employees WHERE employee_id = :employee_id");
                $stmt->execute([':employee_id' => $employee_id]);
                if ($stmt->fetch()) {
                    $employee_id = 'EMP' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                } else {
                    break;
                }
            } while (true);
        } catch (PDOException $e) {
            $errors[] = "Error generating employee ID.";
        }
    }
    
    // Insert employee if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO employees (
                    employee_id, first_name, last_name, email, phone, address, 
                    date_of_birth, hire_date, department_id, position_id, salary, 
                    emergency_contact_name, emergency_contact_phone, status
                ) VALUES (
                    :employee_id, :first_name, :last_name, :email, :phone, :address,
                    :date_of_birth, :hire_date, :department_id, :position_id, :salary,
                    :emergency_contact_name, :emergency_contact_phone, 'active'
                )
            ");
            
            $stmt->execute([
                ':employee_id' => $employee_id,
                ':first_name' => $first_name,
                ':last_name' => $last_name,
                ':email' => $email,
                ':phone' => $phone,
                ':address' => $address,
                ':date_of_birth' => $date_of_birth ?: null,
                ':hire_date' => $hire_date,
                ':department_id' => $department_id ?: null,
                ':position_id' => $position_id ?: null,
                ':salary' => $salary,
                ':emergency_contact_name' => $emergency_contact_name,
                ':emergency_contact_phone' => $emergency_contact_phone
            ]);
            
            set_flash('success', "Employee {$first_name} {$last_name} has been created successfully!");
            header('Location: employees.php');
            exit;
            
        } catch (PDOException $e) {
            $errors[] = "Error creating employee: " . $e->getMessage();
        }
    }
}

// Get departments and positions for dropdowns
try {
    $departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $positions = $pdo->query("SELECT p.*, d.name as department_name FROM positions p LEFT JOIN departments d ON p.department_id = d.id ORDER BY d.name, p.title")->fetchAll();
} catch (PDOException $e) {
    $departments = [];
    $positions = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Employee</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-section {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            margin-bottom: var(--space-xl);
            box-shadow: var(--shadow-sm);
        }
        
        .form-section h3 {
            margin-bottom: var(--space-lg);
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: var(--space-sm);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-lg);
        }
        
        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-lg);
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
            font-weight: 600;
        }
        
        .salary-input input {
            padding-left: 28px;
        }
        
        .position-info {
            background: var(--surface);
            border-radius: var(--radius-md);
            padding: var(--space-md);
            margin-top: var(--space-sm);
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        @media (max-width: 768px) {
            .form-grid-2 {
                grid-template-columns: 1fr;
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Add New Employee</h1>
                </div>
                
                <div style="display: flex; align-items: center; gap: var(--space-md);">
                    <div class="theme-toggle" title="Toggle Dark Mode"></div>
                    <span style="color: var(--text-secondary);">
                        <?= htmlspecialchars($current_user['username'] ?? $_SESSION['username']) ?>
                    </span>
                    <a href="logout.php" class="btn btn-error btn-sm">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </header>

            <div class="container" style="padding-top: var(--space-xl);">
                <!-- Flash Messages -->
                <?php display_flash(); ?>
                
                <!-- Error Messages -->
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

                <form method="POST" enctype="multipart/form-data">
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-user"></i>
                            Personal Information
                        </h3>
                        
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
                            
                            <div class="form-group">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="3" 
                                      placeholder="Full address including city, state, and zip code"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Employment Information -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-briefcase"></i>
                            Employment Information
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-control form-select" id="departmentSelect">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>" 
                                            <?= ($_POST['department_id'] ?? '') == $dept['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Position</label>
                                <select name="position_id" class="form-control form-select" id="positionSelect">
                                    <option value="">Select Position</option>
                                    <?php foreach ($positions as $pos): ?>
                                    <option value="<?= $pos['id'] ?>" 
                                            data-department="<?= $pos['department_id'] ?>"
                                            data-min-salary="<?= $pos['min_salary'] ?>"
                                            data-max-salary="<?= $pos['max_salary'] ?>"
                                            <?= ($_POST['position_id'] ?? '') == $pos['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pos['title']) ?>
                                        <?php if ($pos['department_name']): ?>
                                            (<?= htmlspecialchars($pos['department_name']) ?>)
                                        <?php endif; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="positionInfo" class="position-info" style="display: none;"></div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Hire Date *</label>
                                <input type="date" name="hire_date" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['hire_date'] ?? date('Y-m-d')) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Annual Salary *</label>
                                <div class="salary-input">
                                    <input type="number" name="salary" class="form-control" 
                                           placeholder="0.00" step="0.01" min="0"
                                           value="<?= htmlspecialchars($_POST['salary'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Emergency Contact -->
                    <div class="form-section">
                        <h3>
                            <i class="fas fa-phone-alt"></i>
                            Emergency Contact
                        </h3>
                        
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label class="form-label">Contact Name</label>
                                <input type="text" name="emergency_contact_name" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['emergency_contact_name'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Contact Phone</label>
                                <input type="tel" name="emergency_contact_phone" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['emergency_contact_phone'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div style="display: flex; gap: var(--space-md); justify-content: flex-end;">
                        <a href="employees.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Employee
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        // Position and department filtering
        document.getElementById('departmentSelect').addEventListener('change', function() {
            const selectedDept = this.value;
            const positionSelect = document.getElementById('positionSelect');
            const options = positionSelect.getElementsByTagName('option');
            
            for (let i = 1; i < options.length; i++) {
                const option = options[i];
                const optionDept = option.getAttribute('data-department');
                
                if (!selectedDept || optionDept === selectedDept) {
                    option.style.display = '';
                } else {
                    option.style.display = 'none';
                }
            }
            
            // Clear position selection if department changed
            if (positionSelect.value) {
                const selectedOption = positionSelect.querySelector(`option[value="${positionSelect.value}"]`);
                if (selectedOption && selectedOption.getAttribute('data-department') !== selectedDept) {
                    positionSelect.value = '';
                    updatePositionInfo();
                }
            }
        });
        
        document.getElementById('positionSelect').addEventListener('change', updatePositionInfo);
        
        function updatePositionInfo() {
            const positionSelect = document.getElementById('positionSelect');
            const positionInfo = document.getElementById('positionInfo');
            const salaryInput = document.querySelector('input[name="salary"]');
            
            if (positionSelect.value) {
                const option = positionSelect.querySelector(`option[value="${positionSelect.value}"]`);
                const minSalary = option.getAttribute('data-min-salary');
                const maxSalary = option.getAttribute('data-max-salary');
                
                if (minSalary && maxSalary) {
                    positionInfo.innerHTML = `
                        <i class="fas fa-info-circle"></i>
                        Salary range for this position: $${parseInt(minSalary).toLocaleString()} - $${parseInt(maxSalary).toLocaleString()}
                    `;
                    positionInfo.style.display = 'block';
                    
                    // Suggest average salary if field is empty
                    if (!salaryInput.value) {
                        const avgSalary = (parseInt(minSalary) + parseInt(maxSalary)) / 2;
                        salaryInput.value = Math.round(avgSalary);
                    }
                } else {
                    positionInfo.style.display = 'none';
                }
            } else {
                positionInfo.style.display = 'none';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updatePositionInfo();
        });
    </script>
</body>
</html>