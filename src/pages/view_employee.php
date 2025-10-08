<?php
/**
 * View Employee Page
 * 
 * Displays comprehensive employee information in a clean,
 * modern interface with editing options.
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

// Fetch employee data with backward compatibility
$employee = null;
try {
    // Try enhanced query first
    $stmt = $pdo->prepare("
        SELECT e.*, 
               COALESCE(d.name, 'N/A') as department_name, 
               COALESCE(p.title, 'N/A') as position_title,
               CASE 
                   WHEN e.first_name IS NOT NULL AND e.last_name IS NOT NULL 
                   THEN CONCAT(e.first_name, ' ', e.last_name)
                   ELSE COALESCE(e.name, 'Unknown Employee')
               END as full_name,
               u.username as created_by_username
        FROM employees e 
        LEFT JOIN departments d ON e.department_id = d.id 
        LEFT JOIN positions p ON e.position_id = p.id 
        LEFT JOIN users u ON e.created_by = u.id
        WHERE e.id = ?
    ");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        // Fallback to simple query for backward compatibility
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([$employee_id]);
        $employee = $stmt->fetch();
        
        if ($employee) {
            // Fill in missing fields for backward compatibility
            $employee['department_name'] = 'N/A';
            $employee['position_title'] = 'N/A';
            $employee['full_name'] = $employee['name'] ?? 'Unknown Employee';
            $employee['first_name'] = $employee['first_name'] ?? explode(' ', $employee['name'] ?? '')[0] ?? '';
            $employee['last_name'] = $employee['last_name'] ?? explode(' ', $employee['name'] ?? ' ')[1] ?? '';
        }
    }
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

// Get employee history if available
$employee_history = [];
try {
    $stmt = $pdo->prepare("
        SELECT eh.*, u.username as created_by_username 
        FROM employee_history eh 
        LEFT JOIN users u ON eh.created_by = u.id 
        WHERE eh.employee_id = ? 
        ORDER BY eh.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$employee_id]);
    $employee_history = $stmt->fetchAll();
} catch (PDOException $e) {
    // History table might not exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($employee['full_name']) ?> - Employee Profile</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-header {
            background: var(--gradient-primary);
            border-radius: var(--radius-lg);
            padding: var(--space-2xl);
            color: white;
            margin-bottom: var(--space-xl);
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .profile-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: var(--space-xl);
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: var(--radius-full);
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 700;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        
        .profile-info {
            flex: 1;
        }
        
        .profile-name {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: var(--space-xs);
        }
        
        .profile-title {
            font-size: 1.25rem;
            opacity: 0.9;
            margin-bottom: var(--space-sm);
        }
        
        .profile-meta {
            display: flex;
            gap: var(--space-lg);
            font-size: 0.875rem;
            opacity: 0.8;
        }
        
        .profile-actions {
            display: flex;
            gap: var(--space-md);
            flex-direction: column;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-xl);
            margin-bottom: var(--space-2xl);
        }
        
        .info-section {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-sm);
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-lg);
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
            font-size: 0.875rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-md) 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 500;
            color: var(--text-secondary);
        }
        
        .info-value {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .status-badge {
            padding: var(--space-xs) var(--space-sm);
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .status-active { background: var(--success-color); color: white; }
        .status-inactive { background: var(--warning-color); color: white; }
        .status-terminated { background: var(--error-color); color: white; }
        
        .history-item {
            display: flex;
            align-items: center;
            gap: var(--space-md);
            padding: var(--space-md) 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .history-item:last-child {
            border-bottom: none;
        }
        
        .history-icon {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-full);
            background: var(--gradient-info);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.75rem;
        }
        
        .history-content {
            flex: 1;
        }
        
        .history-description {
            font-weight: 500;
            color: var(--text-primary);
        }
        
        .history-date {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        @media (max-width: 768px) {
            .profile-content {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-actions {
                flex-direction: row;
                justify-content: center;
            }
            
            .info-grid {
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Employee Profile</h1>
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

                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="profile-content">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($employee['first_name'] ?? '', 0, 1) . substr($employee['last_name'] ?? '', 0, 1)) ?>
                        </div>
                        <div class="profile-info">
                            <h1 class="profile-name"><?= htmlspecialchars($employee['full_name']) ?></h1>
                            <div class="profile-title">
                                <?= htmlspecialchars($employee['position_title']) ?> 
                                <?php if ($employee['department_name'] !== 'N/A'): ?>
                                • <?= htmlspecialchars($employee['department_name']) ?>
                                <?php endif; ?>
                            </div>
                            <div class="profile-meta">
                                <div>
                                    <i class="fas fa-calendar"></i>
                                    Hired: <?= date('M j, Y', strtotime($employee['hire_date'] ?? $employee['created_at'] ?? 'now')) ?>
                                </div>
                                <div>
                                    <i class="fas fa-id-card"></i>
                                    ID: #<?= $employee['id'] ?>
                                </div>
                                <div>
                                    <span class="status-badge status-<?= $employee['status'] ?? 'active' ?>">
                                        <?= ucfirst($employee['status'] ?? 'active') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="profile-actions">
                            <a href="edit_employee.php?id=<?= $employee['id'] ?>" class="btn btn-secondary">
                                <i class="fas fa-edit"></i> Edit Profile
                            </a>
                            <a href="employees.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.5);">
                                <i class="fas fa-arrow-left"></i> Back to List
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Employee Information -->
                <div class="info-grid">
                    <!-- Personal Information -->
                    <div class="info-section">
                        <h3 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            Personal Information
                        </h3>
                        <div class="info-item">
                            <span class="info-label">Full Name</span>
                            <span class="info-value"><?= htmlspecialchars($employee['full_name']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Email</span>
                            <span class="info-value">
                                <?php if ($employee['email']): ?>
                                <a href="mailto:<?= htmlspecialchars($employee['email']) ?>" style="color: var(--primary-color);">
                                    <?= htmlspecialchars($employee['email']) ?>
                                </a>
                                <?php else: ?>
                                Not provided
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Phone</span>
                            <span class="info-value">
                                <?php if ($employee['phone']): ?>
                                <a href="tel:<?= htmlspecialchars($employee['phone']) ?>" style="color: var(--primary-color);">
                                    <?= htmlspecialchars($employee['phone']) ?>
                                </a>
                                <?php else: ?>
                                Not provided
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if ($employee['address']): ?>
                        <div class="info-item">
                            <span class="info-label">Address</span>
                            <span class="info-value"><?= htmlspecialchars($employee['address']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Job Information -->
                    <div class="info-section">
                        <h3 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            Job Information
                        </h3>
                        <div class="info-item">
                            <span class="info-label">Position</span>
                            <span class="info-value"><?= htmlspecialchars($employee['position_title']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Department</span>
                            <span class="info-value"><?= htmlspecialchars($employee['department_name']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Salary</span>
                            <span class="info-value">$<?= number_format($employee['salary']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Hire Date</span>
                            <span class="info-value">
                                <?= date('F j, Y', strtotime($employee['hire_date'] ?? $employee['created_at'] ?? 'now')) ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Employment Status</span>
                            <span class="info-value">
                                <span class="status-badge status-<?= $employee['status'] ?? 'active' ?>">
                                    <?= ucfirst($employee['status'] ?? 'active') ?>
                                </span>
                            </span>
                        </div>
                    </div>

                    <!-- Emergency Contact -->
                    <?php if ($employee['emergency_contact'] || $employee['emergency_phone']): ?>
                    <div class="info-section">
                        <h3 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            Emergency Contact
                        </h3>
                        <?php if ($employee['emergency_contact']): ?>
                        <div class="info-item">
                            <span class="info-label">Name</span>
                            <span class="info-value"><?= htmlspecialchars($employee['emergency_contact']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($employee['emergency_phone']): ?>
                        <div class="info-item">
                            <span class="info-label">Phone</span>
                            <span class="info-value">
                                <a href="tel:<?= htmlspecialchars($employee['emergency_phone']) ?>" style="color: var(--primary-color);">
                                    <?= htmlspecialchars($employee['emergency_phone']) ?>
                                </a>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- System Information -->
                    <div class="info-section">
                        <h3 class="section-title">
                            <div class="section-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            System Information
                        </h3>
                        <div class="info-item">
                            <span class="info-label">Employee ID</span>
                            <span class="info-value">#<?= $employee['id'] ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Created</span>
                            <span class="info-value">
                                <?= date('M j, Y g:i A', strtotime($employee['created_at'] ?? 'now')) ?>
                            </span>
                        </div>
                        <?php if ($employee['created_by_username']): ?>
                        <div class="info-item">
                            <span class="info-label">Created By</span>
                            <span class="info-value"><?= htmlspecialchars($employee['created_by_username']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($employee['updated_at']): ?>
                        <div class="info-item">
                            <span class="info-label">Last Updated</span>
                            <span class="info-value">
                                <?= date('M j, Y g:i A', strtotime($employee['updated_at'])) ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Activity History -->
                <?php if (!empty($employee_history)): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 style="margin: 0;">Recent Activity</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($employee_history as $history): ?>
                        <div class="history-item">
                            <div class="history-icon">
                                <i class="fas fa-edit"></i>
                            </div>
                            <div class="history-content">
                                <div class="history-description"><?= htmlspecialchars($history['action']) ?></div>
                                <div class="history-date">
                                    <?= date('M j, Y g:i A', strtotime($history['created_at'])) ?>
                                    <?php if ($history['created_by_username']): ?>
                                    by <?= htmlspecialchars($history['created_by_username']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/app.js"></script>
</body>
</html>