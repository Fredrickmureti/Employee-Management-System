<?php
/**
 * Department Management Page
 * 
 * Provides comprehensive department management including listing, 
 * adding, editing departments with employee statistics.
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_department':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                
                if (empty($name)) {
                    set_flash('error', 'Department name is required.');
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
                        $stmt->execute([$name, $description]);
                        set_flash('success', 'Department added successfully!');
                        header("Location: departments.php");
                        exit;
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            set_flash('error', 'Department name already exists.');
                        } else {
                            set_flash('error', 'Error adding department: ' . $e->getMessage());
                        }
                    }
                }
                break;
                
            case 'edit_department':
                $id = $_POST['department_id'];
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                
                if (empty($name)) {
                    set_flash('error', 'Department name is required.');
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE departments SET name = ?, description = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $id]);
                        set_flash('success', 'Department updated successfully!');
                        header("Location: departments.php");
                        exit;
                    } catch (PDOException $e) {
                        set_flash('error', 'Error updating department: ' . $e->getMessage());
                    }
                }
                break;
                
            case 'delete_department':
                $id = $_POST['department_id'];
                try {
                    // Check if department has employees
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE department_id = ?");
                    $stmt->execute([$id]);
                    $employeeCount = $stmt->fetchColumn();
                    
                    if ($employeeCount > 0) {
                        set_flash('error', "Cannot delete department. It has $employeeCount employees assigned to it.");
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
                        $stmt->execute([$id]);
                        set_flash('success', 'Department deleted successfully!');
                    }
                } catch (PDOException $e) {
                    set_flash('error', 'Error deleting department: ' . $e->getMessage());
                }
                break;
        }
    }
}

// Fetch departments with employee counts
try {
    $departments = $pdo->query("
        SELECT d.*, 
               COUNT(e.id) as employee_count,
               AVG(e.salary) as avg_salary
        FROM departments d 
        LEFT JOIN employees e ON d.id = e.department_id AND (e.status = 'active' OR e.status IS NULL)
        GROUP BY d.id, d.name, d.description, d.manager_id, d.created_at
        ORDER BY d.name
    ")->fetchAll();
} catch (PDOException $e) {
    $departments = [];
    set_flash('error', 'Error loading departments: ' . $e->getMessage());
}

// Get total statistics
try {
    $totalDepartments = count($departments);
    $totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn() ?: 0;
    $avgEmployeesPerDept = $totalDepartments > 0 ? round($totalEmployees / $totalDepartments, 1) : 0;
} catch (PDOException $e) {
    $totalDepartments = 0;
    $totalEmployees = 0;
    $avgEmployeesPerDept = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Management - Employee Management System</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-lg);
            margin-bottom: var(--space-2xl);
        }
        
        .stat-card {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            box-shadow: var(--shadow-sm);
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: var(--space-xs);
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .department-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: var(--space-lg);
        }
        
        .department-card {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-fast);
            position: relative;
        }
        
        .department-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .department-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: var(--space-md);
        }
        
        .department-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .department-description {
            color: var(--text-secondary);
            margin-bottom: var(--space-lg);
            line-height: 1.5;
        }
        
        .department-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-md);
            margin-bottom: var(--space-lg);
        }
        
        .dept-stat {
            text-align: center;
            padding: var(--space-sm);
            background: var(--surface);
            border-radius: var(--radius-md);
        }
        
        .dept-stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .dept-stat-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .department-actions {
            display: flex;
            gap: var(--space-sm);
            justify-content: flex-end;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background: var(--surface-elevated);
            margin: 5% auto;
            padding: var(--space-2xl);
            border-radius: var(--radius-xl);
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-2xl);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--space-lg);
        }
        
        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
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
                        <a href="employees.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-users"></i> Employees
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="departments.php" class="btn btn-primary" style="width: 100%; justify-content: flex-start;">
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Department Management</h1>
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

            <div class="container" style="padding-top: var(--space-xl);">
                <!-- Flash Messages -->
                <?php display_flash(); ?>

                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?= $totalDepartments ?></div>
                        <div class="stat-label">Total Departments</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $totalEmployees ?></div>
                        <div class="stat-label">Total Employees</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $avgEmployeesPerDept ?></div>
                        <div class="stat-label">Avg per Department</div>
                    </div>
                </div>

                <!-- Actions -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-xl);">
                    <div>
                        <h2 style="margin: 0;">Departments</h2>
                        <p style="color: var(--text-secondary); margin: var(--space-xs) 0 0 0;">
                            Manage company departments and organizational structure
                        </p>
                    </div>
                    <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                    <button onclick="openAddModal()" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Department
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Departments Grid -->
                <?php if (count($departments) > 0): ?>
                    <div class="department-grid">
                        <?php foreach ($departments as $dept): ?>
                        <div class="department-card">
                            <div class="department-header">
                                <h3 class="department-name"><?= htmlspecialchars($dept['name']) ?></h3>
                                <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                                <div class="dropdown">
                                    <button class="btn btn-outline btn-sm">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($dept['description']): ?>
                            <p class="department-description"><?= htmlspecialchars($dept['description']) ?></p>
                            <?php endif; ?>
                            
                            <div class="department-stats">
                                <div class="dept-stat">
                                    <div class="dept-stat-value"><?= $dept['employee_count'] ?></div>
                                    <div class="dept-stat-label">Employees</div>
                                </div>
                                <div class="dept-stat">
                                    <div class="dept-stat-value">
                                        <?= $dept['avg_salary'] ? '$' . number_format($dept['avg_salary'], 0) : 'N/A' ?>
                                    </div>
                                    <div class="dept-stat-label">Avg Salary</div>
                                </div>
                            </div>
                            
                            <div class="department-actions">
                                <a href="employees.php?department=<?= $dept['id'] ?>" class="btn btn-outline btn-sm">
                                    <i class="fas fa-users"></i> View Employees
                                </a>
                                <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                                <button onclick="openEditModal(<?= htmlspecialchars(json_encode($dept)) ?>)" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button onclick="deleteDepartment(<?= $dept['id'] ?>, '<?= htmlspecialchars($dept['name']) ?>', <?= $dept['employee_count'] ?>)" class="btn btn-error btn-sm">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center p-5" style="background: var(--surface-elevated); border-radius: var(--radius-lg);">
                        <i class="fas fa-building" style="font-size: 3rem; color: var(--text-tertiary); margin-bottom: var(--space-md);"></i>
                        <h3>No Departments Found</h3>
                        <p style="color: var(--text-secondary); margin-bottom: var(--space-lg);">
                            Create your first department to organize your workforce.
                        </p>
                        <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                        <button onclick="openAddModal()" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create First Department
                        </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add Department Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add New Department</h2>
                <button type="button" class="close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_department">
                <div class="form-group">
                    <label class="form-label">Department Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" 
                              placeholder="Brief description of the department's role..."></textarea>
                </div>
                <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
                    <button type="button" onclick="closeModal('addModal')" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Department</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Department Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Department</h2>
                <button type="button" class="close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_department">
                <input type="hidden" name="department_id" id="edit_department_id">
                <div class="form-group">
                    <label class="form-label">Department Name *</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
                <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Department</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function openEditModal(dept) {
            document.getElementById('edit_department_id').value = dept.id;
            document.getElementById('edit_name').value = dept.name;
            document.getElementById('edit_description').value = dept.description || '';
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function deleteDepartment(id, name, employeeCount) {
            if (employeeCount > 0) {
                alert(`Cannot delete "${name}". It has ${employeeCount} employees assigned to it.\n\nPlease reassign or remove employees first.`);
                return;
            }
            
            if (confirm(`Are you sure you want to delete the "${name}" department?\n\nThis action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_department">
                    <input type="hidden" name="department_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>