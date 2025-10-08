<?php
/**
 * Reports Page
 * 
 * Provides comprehensive reporting functionality including data export,
 * various report types, and analytics.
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

// Handle export requests
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $format = $_GET['format'] ?? 'csv';
    
    try {
        switch ($export_type) {
            case 'employees':
                $data = $pdo->query("
                    SELECT e.*, 
                           COALESCE(d.name, 'N/A') as department_name, 
                           COALESCE(p.title, 'N/A') as position_title
                    FROM employees e 
                    LEFT JOIN departments d ON e.department_id = d.id 
                    LEFT JOIN positions p ON e.position_id = p.id 
                    ORDER BY e.id
                ")->fetchAll();
                
                if ($format === 'csv') {
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="employees_report_' . date('Y-m-d') . '.csv"');
                    
                    $output = fopen('php://output', 'w');
                    fputcsv($output, ['ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Department', 'Position', 'Salary', 'Hire Date', 'Status']);
                    
                    foreach ($data as $row) {
                        fputcsv($output, [
                            $row['id'],
                            $row['first_name'] ?? '',
                            $row['last_name'] ?? '',
                            $row['email'] ?? '',
                            $row['phone'] ?? '',
                            $row['department_name'],
                            $row['position_title'],
                            $row['salary'],
                            $row['hire_date'] ?? '',
                            $row['status'] ?? 'active'
                        ]);
                    }
                    fclose($output);
                    exit;
                }
                break;
                
            case 'departments':
                $data = $pdo->query("
                    SELECT d.*, COUNT(e.id) as employee_count, AVG(e.salary) as avg_salary
                    FROM departments d 
                    LEFT JOIN employees e ON d.id = e.department_id
                    GROUP BY d.id, d.name, d.description
                    ORDER BY d.name
                ")->fetchAll();
                
                if ($format === 'csv') {
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="departments_report_' . date('Y-m-d') . '.csv"');
                    
                    $output = fopen('php://output', 'w');
                    fputcsv($output, ['ID', 'Department Name', 'Description', 'Employee Count', 'Average Salary']);
                    
                    foreach ($data as $row) {
                        fputcsv($output, [
                            $row['id'],
                            $row['name'],
                            $row['description'] ?? '',
                            $row['employee_count'],
                            number_format($row['avg_salary'] ?? 0, 2)
                        ]);
                    }
                    fclose($output);
                    exit;
                }
                break;
                
            case 'payroll':
                $data = $pdo->query("
                    SELECT e.*, 
                           COALESCE(d.name, 'N/A') as department_name,
                           e.salary * 12 as annual_salary,
                           e.salary / 12 as monthly_salary
                    FROM employees e 
                    LEFT JOIN departments d ON e.department_id = d.id 
                    WHERE e.salary > 0
                    ORDER BY e.salary DESC
                ")->fetchAll();
                
                if ($format === 'csv') {
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="payroll_report_' . date('Y-m-d') . '.csv"');
                    
                    $output = fopen('php://output', 'w');
                    fputcsv($output, ['Employee ID', 'Name', 'Department', 'Monthly Salary', 'Annual Salary', 'Status']);
                    
                    foreach ($data as $row) {
                        fputcsv($output, [
                            $row['id'],
                            ($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''),
                            $row['department_name'],
                            number_format($row['monthly_salary'], 2),
                            number_format($row['annual_salary'], 2),
                            $row['status'] ?? 'active'
                        ]);
                    }
                    fclose($output);
                    exit;
                }
                break;
        }
    } catch (PDOException $e) {
        set_flash('error', 'Error generating report: ' . $e->getMessage());
    }
}

// Get report statistics
try {
    $stats = [
        'total_employees' => $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn() ?: 0,
        'active_employees' => $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'active' OR status IS NULL")->fetchColumn() ?: 0,
        'total_departments' => $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn() ?: 0,
        'total_payroll' => $pdo->query("SELECT SUM(salary) FROM employees WHERE salary > 0")->fetchColumn() ?: 0,
        'avg_salary' => $pdo->query("SELECT AVG(salary) FROM employees WHERE salary > 0")->fetchColumn() ?: 0,
        'highest_salary' => $pdo->query("SELECT MAX(salary) FROM employees WHERE salary > 0")->fetchColumn() ?: 0,
    ];
} catch (PDOException $e) {
    $stats = [
        'total_employees' => 0,
        'active_employees' => 0,
        'total_departments' => 0,
        'total_payroll' => 0,
        'avg_salary' => 0,
        'highest_salary' => 0,
    ];
}

// Get recent activity
try {
    $recent_activity = $pdo->query("
        SELECT 'employee' as type, 
               CONCAT(first_name, ' ', last_name) as description, 
               created_at as activity_date,
               'Added' as action
        FROM employees 
        WHERE created_at IS NOT NULL
        ORDER BY created_at DESC 
        LIMIT 10
    ")->fetchAll();
} catch (PDOException $e) {
    $recent_activity = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Employee Management System</title>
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
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: var(--space-xs);
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: var(--space-xl);
            margin-bottom: var(--space-2xl);
        }
        
        .report-card {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-fast);
        }
        
        .report-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .report-icon {
            width: 64px;
            height: 64px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: var(--space-lg);
            font-size: 2rem;
            color: white;
        }
        
        .report-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: var(--space-sm);
            color: var(--text-primary);
        }
        
        .report-description {
            color: var(--text-secondary);
            margin-bottom: var(--space-lg);
            line-height: 1.6;
        }
        
        .report-actions {
            display: flex;
            gap: var(--space-sm);
            flex-wrap: wrap;
        }
        
        .activity-list {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: var(--space-md);
            padding: var(--space-md) 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.875rem;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-description {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .activity-date {
            font-size: 0.875rem;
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
                        <a href="departments.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-building"></i> Departments
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="reports.php" class="btn btn-primary" style="width: 100%; justify-content: flex-start;">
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Reports & Analytics</h1>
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

                <!-- Statistics Overview -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?= $stats['total_employees'] ?></div>
                        <div class="stat-label">Total Employees</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $stats['active_employees'] ?></div>
                        <div class="stat-label">Active Employees</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $stats['total_departments'] ?></div>
                        <div class="stat-label">Departments</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">$<?= number_format($stats['total_payroll']) ?></div>
                        <div class="stat-label">Total Payroll</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">$<?= number_format($stats['avg_salary']) ?></div>
                        <div class="stat-label">Average Salary</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">$<?= number_format($stats['highest_salary']) ?></div>
                        <div class="stat-label">Highest Salary</div>
                    </div>
                </div>

                <!-- Available Reports -->
                <div style="margin-bottom: var(--space-xl);">
                    <h2 style="margin: 0 0 var(--space-lg) 0;">Available Reports</h2>
                    <div class="report-grid">
                        <!-- Employee Report -->
                        <div class="report-card">
                            <div class="report-icon" style="background: var(--gradient-primary);">
                                <i class="fas fa-users"></i>
                            </div>
                            <h3 class="report-title">Employee Directory Report</h3>
                            <p class="report-description">
                                Complete employee listing with personal information, departments, positions, and contact details.
                            </p>
                            <div class="report-actions">
                                <a href="?export=employees&format=csv" class="btn btn-primary btn-sm">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </a>
                                <a href="?export=employees&format=pdf" class="btn btn-outline btn-sm">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </a>
                            </div>
                        </div>

                        <!-- Department Report -->
                        <div class="report-card">
                            <div class="report-icon" style="background: var(--gradient-warning);">
                                <i class="fas fa-building"></i>
                            </div>
                            <h3 class="report-title">Department Analysis</h3>
                            <p class="report-description">
                                Department overview with employee counts, average salaries, and organizational structure.
                            </p>
                            <div class="report-actions">
                                <a href="?export=departments&format=csv" class="btn btn-primary btn-sm">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </a>
                                <a href="?export=departments&format=pdf" class="btn btn-outline btn-sm">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </a>
                            </div>
                        </div>

                        <!-- Payroll Report -->
                        <div class="report-card">
                            <div class="report-icon" style="background: var(--gradient-success);">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <h3 class="report-title">Payroll Summary</h3>
                            <p class="report-description">
                                Comprehensive salary breakdown, payroll costs by department, and compensation analysis.
                            </p>
                            <div class="report-actions">
                                <a href="?export=payroll&format=csv" class="btn btn-primary btn-sm">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </a>
                                <a href="?export=payroll&format=pdf" class="btn btn-outline btn-sm">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </a>
                            </div>
                        </div>

                        <!-- Custom Report -->
                        <div class="report-card">
                            <div class="report-icon" style="background: var(--gradient-info);">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <h3 class="report-title">Custom Report Builder</h3>
                            <p class="report-description">
                                Create custom reports with specific filters, date ranges, and data visualization options.
                            </p>
                            <div class="report-actions">
                                <button onclick="openReportBuilder()" class="btn btn-primary btn-sm">
                                    <i class="fas fa-cog"></i> Build Report
                                </button>
                                <button onclick="openAnalyticsDashboard()" class="btn btn-outline btn-sm">
                                    <i class="fas fa-chart-bar"></i> View Analytics
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-6">
                        <div class="activity-list">
                            <h3 style="margin: 0 0 var(--space-lg) 0;">Recent Activity</h3>
                            <?php if (count($recent_activity) > 0): ?>
                                <?php foreach ($recent_activity as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-plus"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-description">
                                            <?= htmlspecialchars($activity['description']) ?> was added
                                        </div>
                                        <div class="activity-date">
                                            <?= date('M j, Y g:i A', strtotime($activity['activity_date'])) ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; padding: var(--space-xl); color: var(--text-secondary);">
                                    <i class="fas fa-history" style="font-size: 2rem; margin-bottom: var(--space-md);"></i>
                                    <p>No recent activity to display</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-6">
                        <div class="activity-list">
                            <h3 style="margin: 0 0 var(--space-lg) 0;">Quick Actions</h3>
                            <div style="display: grid; gap: var(--space-md);">
                                <a href="employees.php" class="btn btn-outline" style="justify-content: flex-start;">
                                    <i class="fas fa-users"></i> View All Employees
                                </a>
                                <a href="departments.php" class="btn btn-outline" style="justify-content: flex-start;">
                                    <i class="fas fa-building"></i> Manage Departments
                                </a>
                                <a href="create_employee.php" class="btn btn-outline" style="justify-content: flex-start;">
                                    <i class="fas fa-user-plus"></i> Add New Employee
                                </a>
                                <?php if ($current_user && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                                <a href="bulk_import.php" class="btn btn-outline" style="justify-content: flex-start;">
                                    <i class="fas fa-upload"></i> Bulk Import Data
                                </a>
                                <a href="users.php" class="btn btn-outline" style="justify-content: flex-start;">
                                    <i class="fas fa-user-cog"></i> User Management
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Custom Report Builder Modal -->
    <div id="reportBuilderModal" class="modal">
        <div class="modal-content" style="max-width: 1000px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h2 class="modal-title">Custom Report Builder</h2>
                <button type="button" class="close" onclick="closeReportBuilder()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="reportBuilderForm">
                    <!-- Report Configuration -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-xl); margin-bottom: var(--space-xl);">
                        <!-- Data Selection -->
                        <div class="report-section">
                            <h3 style="margin-bottom: var(--space-lg); display: flex; align-items: center; gap: var(--space-sm);">
                                <i class="fas fa-database" style="color: var(--primary-color);"></i>
                                Data Selection
                            </h3>
                            
                            <div class="form-group">
                                <label class="form-label">Report Type</label>
                                <select name="report_type" class="form-control" onchange="updateFieldOptions()">
                                    <option value="employees">Employee Report</option>
                                    <option value="departments">Department Report</option>
                                    <option value="payroll">Payroll Report</option>
                                    <option value="custom">Custom Query</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Fields to Include</label>
                                <div id="fieldSelection" class="field-checkboxes">
                                    <!-- Dynamic field options will be populated here -->
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Sort By</label>
                                <select name="sort_field" class="form-control">
                                    <option value="id">ID</option>
                                    <option value="name">Name</option>
                                    <option value="salary">Salary</option>
                                    <option value="hire_date">Hire Date</option>
                                    <option value="department">Department</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Sort Order</label>
                                <select name="sort_order" class="form-control">
                                    <option value="ASC">Ascending</option>
                                    <option value="DESC">Descending</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Filters -->
                        <div class="report-section">
                            <h3 style="margin-bottom: var(--space-lg); display: flex; align-items: center; gap: var(--space-sm);">
                                <i class="fas fa-filter" style="color: var(--primary-color);"></i>
                                Filters & Conditions
                            </h3>
                            
                            <div class="form-group">
                                <label class="form-label">Date Range</label>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
                                    <input type="date" name="date_from" class="form-control" placeholder="From">
                                    <input type="date" name="date_to" class="form-control" placeholder="To">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Department Filter</label>
                                <select name="department_filter" class="form-control">
                                    <option value="">All Departments</option>
                                    <?php foreach ($pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll() as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Salary Range</label>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md);">
                                    <input type="number" name="salary_min" class="form-control" placeholder="Min Salary">
                                    <input type="number" name="salary_max" class="form-control" placeholder="Max Salary">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Employment Status</label>
                                <select name="status_filter" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="terminated">Terminated</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Custom Search</label>
                                <input type="text" name="custom_search" class="form-control" 
                                       placeholder="Search in names, emails, etc.">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Output Options -->
                    <div class="report-section" style="margin-bottom: var(--space-xl);">
                        <h3 style="margin-bottom: var(--space-lg); display: flex; align-items: center; gap: var(--space-sm);">
                            <i class="fas fa-cog" style="color: var(--primary-color);"></i>
                            Output Options
                        </h3>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-lg);">
                            <div class="form-group">
                                <label class="form-label">Format</label>
                                <select name="output_format" class="form-control">
                                    <option value="table">Table View</option>
                                    <option value="csv">CSV Export</option>
                                    <option value="excel">Excel Export</option>
                                    <option value="pdf">PDF Report</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Page Size</label>
                                <select name="page_size" class="form-control">
                                    <option value="25">25 records</option>
                                    <option value="50">50 records</option>
                                    <option value="100">100 records</option>
                                    <option value="all">All records</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Include Charts</label>
                                <select name="include_charts" class="form-control">
                                    <option value="no">No Charts</option>
                                    <option value="summary">Summary Charts</option>
                                    <option value="detailed">Detailed Analytics</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Preview and Generate -->
                    <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
                        <button type="button" onclick="previewReport()" class="btn btn-secondary">
                            <i class="fas fa-eye"></i> Preview Report
                        </button>
                        <button type="button" onclick="generateReport()" class="btn btn-primary">
                            <i class="fas fa-chart-bar"></i> Generate Report
                        </button>
                        <button type="button" onclick="saveReportTemplate()" class="btn btn-outline">
                            <i class="fas fa-save"></i> Save Template
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Analytics Dashboard Modal -->
    <div id="analyticsModal" class="modal">
        <div class="modal-content" style="max-width: 1200px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h2 class="modal-title">Analytics Dashboard</h2>
                <button type="button" class="close" onclick="closeAnalyticsDashboard()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="analyticsContent">
                    <!-- Real-time analytics will be loaded here -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-lg); margin-bottom: var(--space-xl);">
                        <div class="analytics-card">
                            <h4>Employee Growth</h4>
                            <canvas id="growthChart" width="300" height="200"></canvas>
                        </div>
                        <div class="analytics-card">
                            <h4>Salary Distribution</h4>
                            <canvas id="salaryDistChart" width="300" height="200"></canvas>
                        </div>
                        <div class="analytics-card">
                            <h4>Department Breakdown</h4>
                            <canvas id="deptBreakdownChart" width="300" height="200"></canvas>
                        </div>
                        <div class="analytics-card">
                            <h4>Hiring Trends</h4>
                            <canvas id="hiringTrendsChart" width="300" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Results Modal -->
    <div id="reportResultsModal" class="modal">
        <div class="modal-content" style="max-width: 1200px; max-height: 90vh; overflow-y: auto;">
            <div class="modal-header">
                <h2 class="modal-title">Report Results</h2>
                <button type="button" class="close" onclick="closeReportResults()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="reportResults">
                    <!-- Generated report will appear here -->
                </div>
            </div>
        </div>
    </div>

    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
        }
        
        .modal-content {
            background: var(--surface-elevated);
            margin: 2% auto;
            padding: 0;
            border-radius: var(--radius-xl);
            width: 90%;
            max-width: 800px;
            box-shadow: var(--shadow-2xl);
            animation: modalSlide 0.3s ease;
        }
        
        @keyframes modalSlide {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-xl);
            border-bottom: 1px solid var(--border-color);
        }
        
        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .modal-body {
            padding: var(--space-xl);
        }
        
        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-secondary);
            padding: var(--space-sm);
            border-radius: var(--radius-md);
        }
        
        .close:hover {
            background: var(--surface);
            color: var(--text-primary);
        }
        
        .report-section {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
        }
        
        .field-checkboxes {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: var(--space-md);
        }
        
        .field-checkbox {
            display: flex;
            align-items: center;
            gap: var(--space-sm);
            margin-bottom: var(--space-sm);
        }
        
        .field-checkbox:last-child {
            margin-bottom: 0;
        }
        
        .analytics-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            box-shadow: var(--shadow-sm);
        }
        
        .analytics-card h4 {
            margin: 0 0 var(--space-md) 0;
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: var(--space-lg);
        }
        
        .report-table th,
        .report-table td {
            padding: var(--space-md);
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .report-table th {
            background: var(--surface);
            font-weight: 600;
        }
        
        .report-table tr:hover {
            background: var(--surface);
        }
    </style>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        // Field options for different report types
        const fieldOptions = {
            employees: [
                { name: 'id', label: 'Employee ID' },
                { name: 'first_name', label: 'First Name' },
                { name: 'last_name', label: 'Last Name' },
                { name: 'email', label: 'Email' },
                { name: 'phone', label: 'Phone' },
                { name: 'department', label: 'Department' },
                { name: 'position', label: 'Position' },
                { name: 'salary', label: 'Salary' },
                { name: 'hire_date', label: 'Hire Date' },
                { name: 'status', label: 'Status' }
            ],
            departments: [
                { name: 'id', label: 'Department ID' },
                { name: 'name', label: 'Department Name' },
                { name: 'description', label: 'Description' },
                { name: 'employee_count', label: 'Employee Count' },
                { name: 'avg_salary', label: 'Average Salary' },
                { name: 'total_payroll', label: 'Total Payroll' }
            ],
            payroll: [
                { name: 'employee_name', label: 'Employee Name' },
                { name: 'department', label: 'Department' },
                { name: 'position', label: 'Position' },
                { name: 'salary', label: 'Annual Salary' },
                { name: 'monthly_salary', label: 'Monthly Salary' },
                { name: 'hourly_rate', label: 'Hourly Rate' },
                { name: 'tax_deduction', label: 'Tax Deduction' }
            ]
        };

        function openReportBuilder() {
            document.getElementById('reportBuilderModal').style.display = 'block';
            updateFieldOptions();
        }

        function closeReportBuilder() {
            document.getElementById('reportBuilderModal').style.display = 'none';
        }

        function openAnalyticsDashboard() {
            document.getElementById('analyticsModal').style.display = 'block';
            loadAnalyticsCharts();
        }

        function closeAnalyticsDashboard() {
            document.getElementById('analyticsModal').style.display = 'none';
        }

        function closeReportResults() {
            document.getElementById('reportResultsModal').style.display = 'none';
        }

        function updateFieldOptions() {
            const reportType = document.querySelector('select[name="report_type"]').value;
            const fieldSelection = document.getElementById('fieldSelection');
            const fields = fieldOptions[reportType] || fieldOptions.employees;
            
            fieldSelection.innerHTML = '';
            
            fields.forEach((field, index) => {
                const checkbox = document.createElement('div');
                checkbox.className = 'field-checkbox';
                checkbox.innerHTML = `
                    <input type="checkbox" id="field_${field.name}" name="fields[]" value="${field.name}" ${index < 5 ? 'checked' : ''}>
                    <label for="field_${field.name}">${field.label}</label>
                `;
                fieldSelection.appendChild(checkbox);
            });
        }

        function previewReport() {
            const formData = new FormData(document.getElementById('reportBuilderForm'));
            
            // Show loading state
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating Preview...';
            btn.disabled = true;
            
            // Simulate preview generation
            setTimeout(() => {
                generateReportPreview(formData);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 1500);
        }

        function generateReport() {
            const formData = new FormData(document.getElementById('reportBuilderForm'));
            const format = formData.get('output_format');
            
            if (format === 'table') {
                generateReportTable(formData);
            } else {
                // For exports, create download
                generateReportExport(formData);
            }
        }

        function generateReportPreview(formData) {
            // Sample preview data
            const previewData = [
                { id: 1, name: 'John Doe', department: 'Engineering', salary: '$75,000', status: 'Active' },
                { id: 2, name: 'Jane Smith', department: 'Marketing', salary: '$65,000', status: 'Active' },
                { id: 3, name: 'Bob Johnson', department: 'Sales', salary: '$55,000', status: 'Active' }
            ];
            
            showReportResults(previewData, 'Preview Results');
        }

        function generateReportTable(formData) {
            // Show loading
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            btn.disabled = true;
            
            // Simulate report generation with filters applied
            setTimeout(() => {
                const reportData = generateSampleData(formData);
                showReportResults(reportData, 'Report Results');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 2000);
        }

        function generateSampleData(formData) {
            const reportType = formData.get('report_type');
            const selectedFields = formData.getAll('fields[]');
            
            // Generate sample data based on report type and selected fields
            const sampleData = [];
            for (let i = 1; i <= 10; i++) {
                const row = {};
                selectedFields.forEach(field => {
                    switch (field) {
                        case 'id':
                            row[field] = i;
                            break;
                        case 'first_name':
                            row[field] = ['John', 'Jane', 'Bob', 'Alice', 'Charlie'][i % 5];
                            break;
                        case 'last_name':
                            row[field] = ['Doe', 'Smith', 'Johnson', 'Williams', 'Brown'][i % 5];
                            break;
                        case 'department':
                            row[field] = ['Engineering', 'Marketing', 'Sales', 'HR', 'Finance'][i % 5];
                            break;
                        case 'salary':
                            row[field] = '$' + (50000 + (i * 5000)).toLocaleString();
                            break;
                        case 'status':
                            row[field] = ['Active', 'Inactive'][i % 2];
                            break;
                        default:
                            row[field] = `Sample ${field}`;
                    }
                });
                sampleData.push(row);
            }
            
            return sampleData;
        }

        function showReportResults(data, title) {
            const modal = document.getElementById('reportResultsModal');
            const results = document.getElementById('reportResults');
            
            // Create table HTML
            if (data.length > 0) {
                const headers = Object.keys(data[0]);
                let html = `
                    <div style="margin-bottom: var(--space-lg);">
                        <h3>${title}</h3>
                        <p style="color: var(--text-secondary);">Generated ${data.length} records</p>
                    </div>
                    <div style="overflow-x: auto;">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    ${headers.map(header => `<th>${header.replace('_', ' ').toUpperCase()}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody>
                                ${data.map(row => `
                                    <tr>
                                        ${headers.map(header => `<td>${row[header]}</td>`).join('')}
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: var(--space-lg); display: flex; gap: var(--space-md);">
                        <button onclick="exportReportData('csv')" class="btn btn-primary btn-sm">
                            <i class="fas fa-download"></i> Export CSV
                        </button>
                        <button onclick="exportReportData('excel')" class="btn btn-outline btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                        <button onclick="exportReportData('pdf')" class="btn btn-outline btn-sm">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                    </div>
                `;
                results.innerHTML = html;
            } else {
                results.innerHTML = '<p style="text-align: center; color: var(--text-secondary);">No data found matching your criteria.</p>';
            }
            
            modal.style.display = 'block';
            closeReportBuilder();
        }

        function generateReportExport(formData) {
            const format = formData.get('output_format');
            const reportType = formData.get('report_type');
            
            // Create a temporary form for export
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `?export=${reportType}&format=${format}`;
            
            // Add form data
            for (const [key, value] of formData) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                form.appendChild(input);
            }
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
            
            closeReportBuilder();
        }

        function exportReportData(format) {
            const table = document.querySelector('.report-table');
            if (!table) return;
            
            const rows = Array.from(table.querySelectorAll('tr'));
            const csvContent = rows.map(row => {
                const cells = Array.from(row.querySelectorAll('th, td'));
                return cells.map(cell => `"${cell.textContent}"`).join(',');
            }).join('\n');
            
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `custom_report_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }

        function saveReportTemplate() {
            const formData = new FormData(document.getElementById('reportBuilderForm'));
            const templateName = prompt('Enter a name for this report template:');
            
            if (templateName) {
                // Save to localStorage for demo purposes
                const template = {};
                for (const [key, value] of formData) {
                    template[key] = value;
                }
                
                const savedTemplates = JSON.parse(localStorage.getItem('reportTemplates') || '{}');
                savedTemplates[templateName] = template;
                localStorage.setItem('reportTemplates', JSON.stringify(savedTemplates));
                
                alert('Report template saved successfully!');
            }
        }

        function loadAnalyticsCharts() {
            // Simulate loading analytics charts
            setTimeout(() => {
                // These would be real charts with actual data
                console.log('Loading analytics charts...');
                // You could integrate Chart.js or similar library here
            }, 500);
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // Initialize field options on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Reports page loaded with custom report builder');
        });
    </script>
</body>
</html>