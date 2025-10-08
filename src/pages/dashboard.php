<?php
/**
 * Modern Employee Management Dashboard
 * 
 * A comprehensive dashboard with statistics, employee management,
 * and modern UI components.
 */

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
    // Handle error silently, use session data as fallback
}

// Fetch dashboard statistics
try {
    // Total employees (backward compatible - check if status column exists)
    $totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn() ?: 0;
    
    // Try to get active employees only if status column exists
    try {
        $activeCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'active' OR status IS NULL")->fetchColumn();
        if ($activeCount !== false) {
            $totalEmployees = $activeCount;
        }
    } catch (PDOException $e) {
        // Status column doesn't exist, use total count
    }
    
    // New employees this month (backward compatible)
    $newThisMonth = 0;
    try {
        $newThisMonth = $pdo->query("SELECT COUNT(*) FROM employees WHERE hire_date >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn() ?: 0;
    } catch (PDOException $e) {
        // hire_date column might not exist, try created_at
        try {
            $newThisMonth = $pdo->query("SELECT COUNT(*) FROM employees WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn() ?: 0;
        } catch (PDOException $e) {
            // Neither column exists, keep at 0
        }
    }
    
    // Total departments
    $totalDepartments = 0;
    try {
        $totalDepartments = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn() ?: 0;
    } catch (PDOException $e) {
        // Departments table might not exist
    }
    
    // Average salary
    $avgSalary = $pdo->query("SELECT AVG(salary) FROM employees WHERE salary > 0")->fetchColumn() ?: 0;
    
    // Active users
    $activeUsers = 0;
    try {
        $activeUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn() ?: 0;
    } catch (PDOException $e) {
        // Users table or is_active column might not exist
        try {
            $activeUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() ?: 0;
        } catch (PDOException $e) {
            // Users table doesn't exist
        }
    }
    
    // Recent employees (last 10) - backward compatible
    $recentEmployees = [];
    try {
        $recentEmployees = $pdo->query("
            SELECT e.*, 
                   COALESCE(d.name, 'N/A') as department_name, 
                   COALESCE(p.title, 'N/A') as position_title,
                   CASE 
                       WHEN e.first_name IS NOT NULL AND e.last_name IS NOT NULL 
                       THEN CONCAT(e.first_name, ' ', e.last_name)
                       ELSE COALESCE(e.name, 'Unknown')
                   END as full_name
            FROM employees e 
            LEFT JOIN departments d ON e.department_id = d.id 
            LEFT JOIN positions p ON e.position_id = p.id 
            ORDER BY e.id DESC 
            LIMIT 10
        ")->fetchAll();
    } catch (PDOException $e) {
        // Fallback to simple query if joins fail
        try {
            $recentEmployees = $pdo->query("SELECT * FROM employees ORDER BY id DESC LIMIT 10")->fetchAll();
        } catch (PDOException $e) {
            // Table doesn't exist
        }
    }
    
    // Department statistics (backward compatible)
    $deptStats = [];
    try {
        $deptStats = $pdo->query("
            SELECT d.name, COUNT(e.id) as employee_count 
            FROM departments d 
            LEFT JOIN employees e ON d.id = e.department_id
            GROUP BY d.id, d.name 
            ORDER BY employee_count DESC
        ")->fetchAll();
    } catch (PDOException $e) {
        // Tables or relationships don't exist
    }

} catch (PDOException $e) {
    // Set default values if queries fail
    $totalEmployees = 0;
    $newThisMonth = 0;
    $totalDepartments = 0;
    $avgSalary = 0;
    $activeUsers = 0;
    $recentEmployees = [];
    $deptStats = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management Dashboard</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--space-lg);
            margin-bottom: var(--space-2xl);
        }
        
        .stat-card {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            transition: transform var(--transition-fast);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: var(--space-md);
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: var(--space-xs);
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .chart-container {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
            height: 300px;
            position: relative;
        }
        
        .chart-title {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: var(--space-lg);
            color: var(--text-primary);
        }
        
        .search-bar {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            margin-bottom: var(--space-xl);
            display: flex;
            gap: var(--space-md);
            align-items: center;
            flex-wrap: wrap;
        }
        
        .quick-actions {
            display: flex;
            gap: var(--space-md);
            margin-bottom: var(--space-xl);
            flex-wrap: wrap;
        }
        
        .employee-grid {
            display: grid;
            gap: var(--space-lg);
        }
        
        .employee-card {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-fast);
            display: flex;
            align-items: center;
            gap: var(--space-md);
        }
        
        .employee-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .employee-avatar {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-full);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
        }
        
        .employee-info {
            flex: 1;
        }
        
        .employee-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-xs);
        }
        
        .employee-role {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .employee-actions {
            display: flex;
            gap: var(--space-sm);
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
                        <a href="index.php" class="btn btn-primary" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="employees.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Dashboard</h1>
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

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-primary);">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value" id="total-employees"><?= $totalEmployees ?></div>
                        <div class="stat-label">Total Employees</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-success);">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="stat-value" id="new-this-month"><?= $newThisMonth ?></div>
                        <div class="stat-label">New This Month</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-warning);">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="stat-value" id="departments"><?= $totalDepartments ?></div>
                        <div class="stat-label">Departments</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--gradient-error);">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-value" id="avg-salary">$<?= number_format($avgSalary, 0) ?></div>
                        <div class="stat-label">Average Salary</div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row">
                    <div class="col-6">
                        <div class="chart-container">
                            <h3 class="chart-title">Department Distribution</h3>
                            <canvas id="departmentChart"></canvas>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="chart-container">
                            <h3 class="chart-title">Salary Overview</h3>
                            <canvas id="salaryChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="create_employee.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Employee
                    </a>
                    <a href="employees.php" class="btn btn-outline">
                        <i class="fas fa-list"></i> View All Employees
                    </a>
                    <a href="reports.php" class="btn btn-outline">
                        <i class="fas fa-download"></i> Generate Report
                    </a>
                    <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                    <a href="bulk_import.php" class="btn btn-outline">
                        <i class="fas fa-upload"></i> Bulk Import
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Recent Employees -->
                <div class="card">
                    <div class="card-header">
                        <h3 style="margin: 0;">Recent Employees</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($recentEmployees) > 0): ?>
                            <div class="employee-grid">
                                <?php foreach ($recentEmployees as $employee): ?>
                                <div class="employee-card employee-row" 
                                     data-department="<?= htmlspecialchars($employee['department_name'] ?? '') ?>"
                                     data-status="<?= htmlspecialchars($employee['status']) ?>">
                                    <div class="employee-avatar">
                                        <?= strtoupper(substr($employee['first_name'], 0, 1) . substr($employee['last_name'], 0, 1)) ?>
                                    </div>
                                    <div class="employee-info">
                                        <div class="employee-name">
                                            <?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?>
                                        </div>
                                        <div class="employee-role">
                                            <?= htmlspecialchars($employee['position_title'] ?? 'N/A') ?> • 
                                            <?= htmlspecialchars($employee['department_name'] ?? 'No Department') ?>
                                        </div>
                                    </div>
                                    <div style="text-align: right; color: var(--text-secondary);">
                                        <div style="font-weight: 600;">$<?= number_format($employee['salary']) ?></div>
                                        <div style="font-size: 0.75rem;">
                                            <span class="badge badge-<?= $employee['status'] === 'active' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($employee['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="employee-actions">
                                        <a href="edit_employee.php?id=<?= $employee['id'] ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="view_employee.php?id=<?= $employee['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center p-5">
                                <i class="fas fa-users" style="font-size: 3rem; color: var(--text-tertiary); margin-bottom: var(--space-md);"></i>
                                <h4>No Employees Found</h4>
                                <p style="color: var(--text-secondary); margin-bottom: var(--space-lg);">
                                    Get started by adding your first employee to the system.
                                </p>
                                <a href="create_employee.php" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add First Employee
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        // Update chart data with real values
        document.addEventListener('DOMContentLoaded', function() {
            // Department chart data from PHP
            const deptData = <?= json_encode(array_column($deptStats, 'employee_count')) ?>;
            const deptLabels = <?= json_encode(array_column($deptStats, 'name')) ?>;
            
            if (window.app) {
                // Override the default chart data with real data
                const departmentChart = document.getElementById('departmentChart');
                if (departmentChart && deptData.length > 0) {
                    window.app.drawPieChart(departmentChart, deptData, deptLabels, 'Employees by Department');
                }
            }
        });
    </script>
</body>
</html>