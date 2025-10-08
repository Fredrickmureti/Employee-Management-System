<?php
/**
 * Advanced Employee Management Page
 * 
 * Features comprehensive employee listing, advanced search/filtering,
 * batch operations, and modern UI components.
 */

require '../config/db.php';
require '../includes/database_check.php';
require '../config/auth.php';
require '../config/flash.php';

// Get current user info for permissions
$current_user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch();
} catch (PDOException $e) {
    // Handle error silently
}

// Handle bulk operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    $selected_employees = $_POST['selected_employees'] ?? [];
    
    if (!empty($selected_employees) && in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])) {
        try {
            switch ($action) {
                case 'activate':
                    $stmt = $pdo->prepare("UPDATE employees SET status = 'active' WHERE id IN (" . str_repeat('?,', count($selected_employees) - 1) . "?)");
                    $stmt->execute($selected_employees);
                    set_flash('success', count($selected_employees) . ' employees activated successfully!');
                    break;
                    
                case 'deactivate':
                    $stmt = $pdo->prepare("UPDATE employees SET status = 'inactive' WHERE id IN (" . str_repeat('?,', count($selected_employees) - 1) . "?)");
                    $stmt->execute($selected_employees);
                    set_flash('success', count($selected_employees) . ' employees deactivated successfully!');
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("UPDATE employees SET status = 'terminated' WHERE id IN (" . str_repeat('?,', count($selected_employees) - 1) . "?)");
                    $stmt->execute($selected_employees);
                    set_flash('success', count($selected_employees) . ' employees terminated successfully!');
                    break;
            }
        } catch (PDOException $e) {
            set_flash('error', 'Error performing bulk operation: ' . $e->getMessage());
        }
    }
}

// Search and filter parameters
$search = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';
$position_filter = $_GET['position'] ?? '';
$status_filter = $_GET['status'] ?? '';
$salary_min = $_GET['salary_min'] ?? '';
$salary_max = $_GET['salary_max'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'created_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query conditions
$conditions = [];
$params = [];

if ($search) {
    $conditions[] = "(e.name LIKE :search OR e.first_name LIKE :search OR e.last_name LIKE :search OR e.email LIKE :search OR e.employee_id LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($department_filter) {
    $conditions[] = "e.department_id = :department";
    $params[':department'] = $department_filter;
}

if ($position_filter) {
    $conditions[] = "e.position_id = :position";
    $params[':position'] = $position_filter;
}

if ($status_filter) {
    $conditions[] = "e.status = :status";
    $params[':status'] = $status_filter;
}

if ($salary_min) {
    $conditions[] = "e.salary >= :salary_min";
    $params[':salary_min'] = $salary_min;
}

if ($salary_max) {
    $conditions[] = "e.salary <= :salary_max";
    $params[':salary_max'] = $salary_max;
}

$where_clause = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Fetch employees with pagination
try {
    $sql = "
        SELECT e.*, 
               d.name as department_name, 
               p.title as position_title,
               CASE 
                   WHEN e.first_name IS NOT NULL AND e.last_name IS NOT NULL 
                   THEN CONCAT(e.first_name, ' ', e.last_name)
                   ELSE e.name
               END as full_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN positions p ON e.position_id = p.id
        $where_clause
        ORDER BY e.$sort_by $sort_order
        LIMIT $per_page OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $employees = $stmt->fetchAll();
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) 
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN positions p ON e.position_id = p.id
        $where_clause
    ";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_employees = $count_stmt->fetchColumn();
    $total_pages = ceil($total_employees / $per_page);
    
    // Get filter options
    $departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $positions = $pdo->query("SELECT * FROM positions ORDER BY title")->fetchAll();
    
} catch (PDOException $e) {
    die("Error fetching employees: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .filters-panel {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            margin-bottom: var(--space-xl);
        }
        
        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-md);
            margin-bottom: var(--space-md);
        }
        
        .employee-table {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        
        .employee-row {
            transition: background var(--transition-fast);
        }
        
        .employee-row:hover {
            background: var(--surface);
        }
        
        .employee-row.selected {
            background: rgba(99, 102, 241, 0.1);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: var(--space-sm);
            margin-top: var(--space-lg);
        }
        
        .pagination a, .pagination span {
            padding: var(--space-sm) var(--space-md);
            border-radius: var(--radius-md);
            text-decoration: none;
            color: var(--text-primary);
            transition: all var(--transition-fast);
        }
        
        .pagination a:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .pagination .current {
            background: var(--primary-color);
            color: white;
        }
        
        .bulk-actions {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: var(--space-md);
            margin-bottom: var(--space-md);
            display: none;
        }
        
        .bulk-actions.show {
            display: flex;
            align-items: center;
            gap: var(--space-md);
        }
        
        .employee-avatar-table {
            width: 40px;
            height: 40px;
            border-radius: var(--radius-full);
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Employee Management</h1>
                </div>
                
                <div style="display: flex; align-items: center; gap: var(--space-md);">
                    <!-- Theme Toggle -->
                    <div class="theme-toggle" title="Toggle Dark Mode"></div>
                    
                    <!-- User Menu -->
                    <div style="display: flex; align-items: center; gap: var(--space-sm);">
                        <span style="color: var(--text-secondary);">
                            <?= htmlspecialchars($current_user['username'] ?? $_SESSION['username']) ?>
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

                <!-- Action Bar -->
                <div style="display: flex; justify-content: between; align-items: center; margin-bottom: var(--space-lg);">
                    <div>
                        <h2>Employees (<?= $total_employees ?>)</h2>
                    </div>
                    <div style="display: flex; gap: var(--space-md);">
                        <a href="create_employee.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Employee
                        </a>
                        <a href="export_employees.php" class="btn btn-outline">
                            <i class="fas fa-download"></i> Export
                        </a>
                        <?php if (in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                        <a href="import_employees.php" class="btn btn-outline">
                            <i class="fas fa-upload"></i> Import
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Advanced Filters -->
                <div class="filters-panel">
                    <form method="GET" id="filterForm">
                        <div class="filter-row">
                            <div class="form-group">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Search employees..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Department</label>
                                <select name="department" class="form-control form-select">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>" <?= $department_filter == $dept['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Position</label>
                                <select name="position" class="form-control form-select">
                                    <option value="">All Positions</option>
                                    <?php foreach ($positions as $pos): ?>
                                    <option value="<?= $pos['id'] ?>" <?= $position_filter == $pos['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pos['title']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control form-select">
                                    <option value="">All Status</option>
                                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    <option value="terminated" <?= $status_filter === 'terminated' ? 'selected' : '' ?>>Terminated</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="filter-row">
                            <div class="form-group">
                                <label class="form-label">Minimum Salary</label>
                                <input type="number" name="salary_min" class="form-control" placeholder="$0" value="<?= htmlspecialchars($salary_min) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Maximum Salary</label>
                                <input type="number" name="salary_max" class="form-control" placeholder="$999,999" value="<?= htmlspecialchars($salary_max) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Sort By</label>
                                <select name="sort_by" class="form-control form-select">
                                    <option value="created_at" <?= $sort_by === 'created_at' ? 'selected' : '' ?>>Date Added</option>
                                    <option value="first_name" <?= $sort_by === 'first_name' ? 'selected' : '' ?>>First Name</option>
                                    <option value="last_name" <?= $sort_by === 'last_name' ? 'selected' : '' ?>>Last Name</option>
                                    <option value="salary" <?= $sort_by === 'salary' ? 'selected' : '' ?>>Salary</option>
                                    <option value="hire_date" <?= $sort_by === 'hire_date' ? 'selected' : '' ?>>Hire Date</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Order</label>
                                <select name="sort_order" class="form-control form-select">
                                    <option value="ASC" <?= $sort_order === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                                    <option value="DESC" <?= $sort_order === 'DESC' ? 'selected' : '' ?>>Descending</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: var(--space-md); margin-top: var(--space-lg);">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Apply Filters
                            </button>
                            <a href="employees.php" class="btn btn-outline">
                                <i class="fas fa-times"></i> Clear Filters
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions -->
                <?php if (in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                <form method="POST" id="bulkForm">
                    <div class="bulk-actions" id="bulkActions">
                        <span id="selectedCount">0 employees selected</span>
                        <select name="bulk_action" class="form-control form-select" style="width: auto;">
                            <option value="">Choose Action...</option>
                            <option value="activate">Activate</option>
                            <option value="deactivate">Deactivate</option>
                            <option value="delete">Terminate</option>
                        </select>
                        <button type="submit" class="btn btn-warning btn-sm">Apply</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="clearSelection()">Cancel</button>
                    </div>
                <?php endif; ?>

                <!-- Employee Table -->
                <div class="employee-table">
                    <table class="table">
                        <thead>
                            <tr>
                                <?php if (in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                                <th width="50">
                                    <input type="checkbox" id="selectAll" onchange="toggleAll(this)">
                                </th>
                                <?php endif; ?>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Salary</th>
                                <th>Status</th>
                                <th>Hire Date</th>
                                <th width="150">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($employees) > 0): ?>
                                <?php foreach ($employees as $emp): ?>
                                <tr class="employee-row">
                                    <?php if (in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                                    <td>
                                        <input type="checkbox" name="selected_employees[]" value="<?= $emp['id'] ?>" 
                                               class="employee-checkbox" onchange="updateBulkActions()">
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: var(--space-md);">
                                            <div class="employee-avatar-table">
                                                <?= strtoupper(substr($emp['first_name'], 0, 1) . substr($emp['last_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 600;">
                                                    <?= htmlspecialchars($emp['full_name']) ?>
                                                </div>
                                                <div style="font-size: 0.875rem; color: var(--text-secondary);">
                                                    <?= htmlspecialchars($emp['employee_id']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($emp['department_name'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($emp['position_title'] ?? 'N/A') ?></td>
                                    <td style="font-weight: 600;">$<?= number_format($emp['salary']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $emp['status'] === 'active' ? 'success' : ($emp['status'] === 'inactive' ? 'warning' : 'error') ?>">
                                            <?= ucfirst($emp['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($emp['hire_date'])) ?></td>
                                    <td>
                                        <div style="display: flex; gap: var(--space-xs);">
                                            <a href="view_employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-outline" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (in_array($current_user['role'] ?? 'employee', ['admin', 'hr', 'manager'])): ?>
                                            <a href="edit_employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            <?php if (in_array($current_user['role'] ?? 'employee', ['admin'])): ?>
                                            <a href="delete_employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-error" title="Delete" 
                                               onclick="return confirm('Are you sure you want to delete this employee?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?= in_array($current_user['role'] ?? 'employee', ['admin', 'hr']) ? '8' : '7' ?>" class="text-center p-5">
                                        <i class="fas fa-users" style="font-size: 3rem; color: var(--text-tertiary); margin-bottom: var(--space-md);"></i>
                                        <h4>No Employees Found</h4>
                                        <p style="color: var(--text-secondary);">
                                            <?= $search || $department_filter || $status_filter ? 'Try adjusting your filters or search terms.' : 'Get started by adding your first employee.' ?>
                                        </p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (in_array($current_user['role'] ?? 'employee', ['admin', 'hr'])): ?>
                </form>
                <?php endif; ?>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php
                    $query_params = $_GET;
                    
                    // Previous page
                    if ($page > 1):
                        $query_params['page'] = $page - 1;
                    ?>
                        <a href="?<?= http_build_query($query_params) ?>">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <?php
                    // Page numbers
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++):
                        $query_params['page'] = $i;
                    ?>
                        <a href="?<?= http_build_query($query_params) ?>" 
                           class="<?= $i === $page ? 'current' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php
                    // Next page
                    if ($page < $total_pages):
                        $query_params['page'] = $page + 1;
                    ?>
                        <a href="?<?= http_build_query($query_params) ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        function toggleAll(source) {
            const checkboxes = document.querySelectorAll('.employee-checkbox');
            checkboxes.forEach(cb => cb.checked = source.checked);
            updateBulkActions();
        }
        
        function updateBulkActions() {
            const selected = document.querySelectorAll('.employee-checkbox:checked');
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');
            
            if (selected.length > 0) {
                bulkActions.classList.add('show');
                selectedCount.textContent = `${selected.length} employee${selected.length !== 1 ? 's' : ''} selected`;
            } else {
                bulkActions.classList.remove('show');
            }
            
            // Update select all checkbox
            const selectAll = document.getElementById('selectAll');
            const allCheckboxes = document.querySelectorAll('.employee-checkbox');
            selectAll.checked = allCheckboxes.length > 0 && selected.length === allCheckboxes.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < allCheckboxes.length;
        }
        
        function clearSelection() {
            document.querySelectorAll('.employee-checkbox').forEach(cb => cb.checked = false);
            document.getElementById('selectAll').checked = false;
            updateBulkActions();
        }
        
        // Auto-submit form on filter change (optional)
        document.querySelectorAll('#filterForm select').forEach(select => {
            select.addEventListener('change', () => {
                document.getElementById('filterForm').submit();
            });
        });
    </script>
</body>
</html>