<?php
/**
 * User Management Page
 * 
 * Provides comprehensive user account management including listing, 
 * adding, editing users with role-based access control.
 */

session_start();
require '../config/db.php';
require '../includes/database_check.php';
require '../config/auth.php';
require '../config/flash.php';

// Check if user has admin or HR permissions
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get current user info and check permissions
$current_user = null;
$has_user_management_access = false;
try {
    $stmt = $pdo->prepare("SELECT u.*, CONCAT(u.first_name, ' ', u.last_name) as full_name FROM users u WHERE u.id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch();
    
    // Check if user has admin or HR role
    $has_user_management_access = in_array($current_user['role'] ?? 'employee', ['admin', 'hr']);
} catch (PDOException $e) {
    // Handle error silently
}

// Redirect if user doesn't have access
if (!$has_user_management_access) {
    set_flash('error', 'Access denied. You do not have permission to manage users.');
    header("Location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_user':
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $role = $_POST['role'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($username) || empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
                    set_flash('error', 'All fields are required.');
                } elseif (strlen($password) < 6) {
                    set_flash('error', 'Password must be at least 6 characters long.');
                } else {
                    try {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, first_name, last_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$username, $email, $hashedPassword, $first_name, $last_name, $role, $is_active]);
                        set_flash('success', 'User added successfully!');
                        header("Location: users.php");
                        exit;
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            set_flash('error', 'Username or email already exists.');
                        } else {
                            set_flash('error', 'Error adding user: ' . $e->getMessage());
                        }
                    }
                }
                break;
                
            case 'edit_user':
                $id = $_POST['user_id'];
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $role = $_POST['role'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $password = $_POST['password'];
                
                if (empty($username) || empty($email) || empty($first_name) || empty($last_name)) {
                    set_flash('error', 'All fields except password are required.');
                } else {
                    try {
                        if (!empty($password)) {
                            if (strlen($password) < 6) {
                                set_flash('error', 'Password must be at least 6 characters long.');
                                break;
                            }
                            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, first_name = ?, last_name = ?, role = ?, is_active = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $hashedPassword, $first_name, $last_name, $role, $is_active, $id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, role = ?, is_active = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $first_name, $last_name, $role, $is_active, $id]);
                        }
                        set_flash('success', 'User updated successfully!');
                        header("Location: users.php");
                        exit;
                    } catch (PDOException $e) {
                        set_flash('error', 'Error updating user: ' . $e->getMessage());
                    }
                }
                break;
                
            case 'toggle_status':
                $id = $_POST['user_id'];
                $new_status = $_POST['new_status'];
                
                // Prevent user from deactivating themselves
                if ($id == $_SESSION['user_id'] && $new_status == 0) {
                    set_flash('error', 'You cannot deactivate your own account.');
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                        $stmt->execute([$new_status, $id]);
                        $status_text = $new_status ? 'activated' : 'deactivated';
                        set_flash('success', "User $status_text successfully!");
                    } catch (PDOException $e) {
                        set_flash('error', 'Error updating user status: ' . $e->getMessage());
                    }
                }
                break;
                
            case 'delete_user':
                $id = $_POST['user_id'];
                
                // Prevent user from deleting themselves
                if ($id == $_SESSION['user_id']) {
                    set_flash('error', 'You cannot delete your own account.');
                } else {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$id]);
                        set_flash('success', 'User deleted successfully!');
                    } catch (PDOException $e) {
                        set_flash('error', 'Error deleting user: ' . $e->getMessage());
                    }
                }
                break;
        }
    }
}

// Fetch users with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query conditions
$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(u.username LIKE :search OR u.email LIKE :search OR CONCAT(u.first_name, ' ', u.last_name) LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($role_filter)) {
    $conditions[] = "u.role = :role";
    $params[':role'] = $role_filter;
}

if ($status_filter !== '') {
    $conditions[] = "u.is_active = :status";
    $params[':status'] = $status_filter;
}

$whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

try {
    // Get total count
    $countQuery = "SELECT COUNT(*) FROM users u $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalUsers = $stmt->fetchColumn();
    
    // Get users for current page
    $query = "
        SELECT u.*, 
               CONCAT(u.first_name, ' ', u.last_name) as full_name,
               u.created_at,
               (SELECT COUNT(*) FROM employee_history eh WHERE eh.created_by = u.id) as actions_count
        FROM users u 
        $whereClause
        ORDER BY u.created_at DESC 
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    $totalPages = ceil($totalUsers / $perPage);
} catch (PDOException $e) {
    $users = [];
    $totalUsers = 0;
    $totalPages = 1;
    set_flash('error', 'Error loading users: ' . $e->getMessage());
}

// Get user statistics
try {
    $userStats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() ?: 0,
        'active' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn() ?: 0,
        'admin' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() ?: 0,
        'hr' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hr'")->fetchColumn() ?: 0,
        'manager' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'manager'")->fetchColumn() ?: 0,
        'employee' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn() ?: 0,
    ];
} catch (PDOException $e) {
    $userStats = ['total' => 0, 'active' => 0, 'admin' => 0, 'hr' => 0, 'manager' => 0, 'employee' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Employee Management System</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: var(--space-xs);
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .filters-bar {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            margin-bottom: var(--space-xl);
            display: flex;
            gap: var(--space-md);
            align-items: center;
            flex-wrap: wrap;
        }
        
        .user-table {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        
        .table-header {
            background: var(--surface);
            padding: var(--space-lg);
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            display: grid;
            grid-template-columns: 2fr 2fr 1fr 1fr 1fr auto;
            gap: var(--space-md);
            align-items: center;
        }
        
        .user-row {
            padding: var(--space-lg);
            border-bottom: 1px solid var(--border-color);
            display: grid;
            grid-template-columns: 2fr 2fr 1fr 1fr 1fr auto;
            gap: var(--space-md);
            align-items: center;
            transition: background-color var(--transition-fast);
        }
        
        .user-row:hover {
            background: var(--surface);
        }
        
        .user-row:last-child {
            border-bottom: none;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            margin-right: var(--space-sm);
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-xs);
        }
        
        .user-email {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .role-badge {
            padding: var(--space-xs) var(--space-sm);
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .role-admin { background: var(--error-color); color: white; }
        .role-hr { background: var(--warning-color); color: white; }
        .role-manager { background: var(--info-color); color: white; }
        .role-employee { background: var(--success-color); color: white; }
        
        .status-toggle {
            position: relative;
            width: 48px;
            height: 24px;
            background: var(--surface);
            border-radius: var(--radius-full);
            border: 2px solid var(--border-color);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        
        .status-toggle.active {
            background: var(--success-color);
            border-color: var(--success-color);
        }
        
        .status-toggle::before {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
            background: white;
            border-radius: var(--radius-full);
            transition: transform var(--transition-fast);
        }
        
        .status-toggle.active::before {
            transform: translateX(24px);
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
            margin: 2% auto;
            padding: var(--space-2xl);
            border-radius: var(--radius-xl);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-md);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: var(--space-sm);
            margin-top: var(--space-xl);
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
                        <a href="reports.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="users.php" class="btn btn-primary" style="width: 100%; justify-content: flex-start;">
                            <i class="fas fa-user-cog"></i> User Management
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
                    <h1 style="margin: 0; font-size: 1.5rem;">User Management</h1>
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
                        <div class="stat-value"><?= $userStats['total'] ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $userStats['active'] ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $userStats['admin'] ?></div>
                        <div class="stat-label">Admins</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $userStats['hr'] ?></div>
                        <div class="stat-label">HR Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $userStats['manager'] ?></div>
                        <div class="stat-label">Managers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?= $userStats['employee'] ?></div>
                        <div class="stat-label">Employees</div>
                    </div>
                </div>

                <!-- Actions -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-xl);">
                    <div>
                        <h2 style="margin: 0;">System Users</h2>
                        <p style="color: var(--text-secondary); margin: var(--space-xs) 0 0 0;">
                            Manage user accounts and access permissions
                        </p>
                    </div>
                    <button onclick="openAddModal()" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add User
                    </button>
                </div>

                <!-- Filters -->
                <form method="GET" class="filters-bar">
                    <input type="text" name="search" placeholder="Search users..." 
                           value="<?= htmlspecialchars($search) ?>" class="form-control" style="flex: 1; min-width: 200px;">
                    
                    <select name="role" class="form-control" style="width: 150px;">
                        <option value="">All Roles</option>
                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="hr" <?= $role_filter === 'hr' ? 'selected' : '' ?>>HR</option>
                        <option value="manager" <?= $role_filter === 'manager' ? 'selected' : '' ?>>Manager</option>
                        <option value="employee" <?= $role_filter === 'employee' ? 'selected' : '' ?>>Employee</option>
                    </select>
                    
                    <select name="status" class="form-control" style="width: 120px;">
                        <option value="">All Status</option>
                        <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                        <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    
                    <a href="users.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </form>

                <!-- Users Table -->
                <div class="user-table">
                    <div class="table-header">
                        <div>User</div>
                        <div>Contact</div>
                        <div>Role</div>
                        <div>Status</div>
                        <div>Created</div>
                        <div>Actions</div>
                    </div>
                    
                    <?php foreach ($users as $user): ?>
                    <div class="user-row">
                        <div class="user-info">
                            <div class="user-avatar">
                                <?= strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)) ?>
                            </div>
                            <div class="user-details">
                                <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                                <div class="user-email">@<?= htmlspecialchars($user['username']) ?></div>
                            </div>
                        </div>
                        
                        <div>
                            <div><?= htmlspecialchars($user['email']) ?></div>
                            <?php if ($user['actions_count'] > 0): ?>
                            <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                <?= $user['actions_count'] ?> actions
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <span class="role-badge role-<?= $user['role'] ?>">
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </div>
                        
                        <div>
                            <div class="status-toggle <?= $user['is_active'] ? 'active' : '' ?>"
                                 onclick="toggleUserStatus(<?= $user['id'] ?>, <?= $user['is_active'] ? 0 : 1 ?>)">
                            </div>
                        </div>
                        
                        <div>
                            <div style="font-size: 0.875rem;">
                                <?= date('M j, Y', strtotime($user['created_at'])) ?>
                            </div>
                            <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                <?= date('g:i A', strtotime($user['created_at'])) ?>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: var(--space-sm);">
                            <button onclick="openEditModal(<?= htmlspecialchars(json_encode($user)) ?>)" 
                                    class="btn btn-outline btn-sm">
                                <i class="fas fa-edit"></i>
                            </button>
                            
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <button onclick="deleteUser(<?= $user['id'] ?>, '<?= htmlspecialchars($user['full_name']) ?>')" 
                                    class="btn btn-error btn-sm">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (count($users) === 0): ?>
                    <div style="padding: var(--space-2xl); text-align: center;">
                        <i class="fas fa-users" style="font-size: 3rem; color: var(--text-tertiary); margin-bottom: var(--space-md);"></i>
                        <h4>No Users Found</h4>
                        <p style="color: var(--text-secondary);">
                            <?= !empty($search) || !empty($role_filter) || $status_filter !== '' 
                                ? 'Try adjusting your filters to see more results.' 
                                : 'Create your first user account to get started.' ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>&status=<?= urlencode($status_filter) ?>" 
                           class="btn btn-outline btn-sm">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>&status=<?= urlencode($status_filter) ?>" 
                           class="btn <?= $i === $page ? 'btn-primary' : 'btn-outline' ?> btn-sm"><?= $i ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_filter) ?>&status=<?= urlencode($status_filter) ?>" 
                           class="btn btn-outline btn-sm">Next</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add User Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add New User</h2>
                <button type="button" class="close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Role *</label>
                        <select name="role" class="form-control" required>
                            <option value="employee">Employee</option>
                            <option value="manager">Manager</option>
                            <option value="hr">HR</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" checked>
                        Active User
                    </label>
                </div>
                
                <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
                    <button type="button" onclick="closeModal('addModal')" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit User</h2>
                <button type="button" class="close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control" minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Role *</label>
                        <select name="role" id="edit_role" class="form-control" required>
                            <option value="employee">Employee</option>
                            <option value="manager">Manager</option>
                            <option value="hr">HR</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" id="edit_is_active">
                        Active User
                    </label>
                </div>
                
                <div style="display: flex; gap: var(--space-md); justify-content: flex-end; margin-top: var(--space-xl);">
                    <button type="button" onclick="closeModal('editModal')" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function openEditModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_first_name').value = user.first_name;
            document.getElementById('edit_last_name').value = user.last_name;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('edit_is_active').checked = user.is_active == 1;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function toggleUserStatus(userId, newStatus) {
            if (userId === <?= $_SESSION['user_id'] ?> && newStatus === 0) {
                alert('You cannot deactivate your own account.');
                return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="${userId}">
                <input type="hidden" name="new_status" value="${newStatus}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
        
        function deleteUser(userId, userName) {
            if (userId === <?= $_SESSION['user_id'] ?>) {
                alert('You cannot delete your own account.');
                return;
            }
            
            if (confirm(`Are you sure you want to delete user "${userName}"?\n\nThis action cannot be undone and will permanently remove all user data.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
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