<?php
/**
 * Bulk Import Page
 * 
 * Provides functionality to import employee data from CSV/Excel files
 * with validation and error reporting.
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
$has_import_access = false;
try {
    $stmt = $pdo->prepare("SELECT u.*, CONCAT(u.first_name, ' ', u.last_name) as full_name FROM users u WHERE u.id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch();
    
    // Check if user has admin or HR role
    $has_import_access = in_array($current_user['role'] ?? 'employee', ['admin', 'hr']);
} catch (PDOException $e) {
    // Handle error silently
}

// Redirect if user doesn't have access
if (!$has_import_access) {
    set_flash('error', 'Access denied. You do not have permission to import data.');
    header("Location: dashboard.php");
    exit;
}

$import_results = null;
$preview_data = null;
$errors = [];

// Handle file upload and processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'upload_preview':
                if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['csv_file']['tmp_name'];
                    $file_ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($file_ext, ['csv', 'txt'])) {
                        set_flash('error', 'Please upload a CSV file (.csv or .txt)');
                        break;
                    }
                    
                    // Read and parse CSV
                    $handle = fopen($file_tmp, 'r');
                    if ($handle !== false) {
                        $headers = fgetcsv($handle);
                        $preview_data = [];
                        $row_count = 0;
                        
                        while (($data = fgetcsv($handle)) !== false && $row_count < 10) {
                            $preview_data[] = array_combine($headers, $data);
                            $row_count++;
                        }
                        
                        // Store full file data in session for processing
                        rewind($handle);
                        $headers = fgetcsv($handle);
                        $full_data = [];
                        while (($data = fgetcsv($handle)) !== false) {
                            $full_data[] = array_combine($headers, $data);
                        }
                        $_SESSION['import_data'] = $full_data;
                        
                        fclose($handle);
                        set_flash('success', 'File uploaded successfully! Review the preview below and confirm import.');
                    }
                } else {
                    set_flash('error', 'Please select a valid CSV file to upload.');
                }
                break;
                
            case 'confirm_import':
                if (isset($_SESSION['import_data'])) {
                    $data = $_SESSION['import_data'];
                    $import_results = [
                        'total' => count($data),
                        'success' => 0,
                        'errors' => 0,
                        'error_details' => []
                    ];
                    
                    foreach ($data as $index => $row) {
                        $row_number = $index + 2; // Account for header row
                        
                        try {
                            // Validate required fields
                            $first_name = trim($row['first_name'] ?? $row['First Name'] ?? '');
                            $last_name = trim($row['last_name'] ?? $row['Last Name'] ?? '');
                            $email = trim($row['email'] ?? $row['Email'] ?? '');
                            $salary = floatval($row['salary'] ?? $row['Salary'] ?? 0);
                            
                            if (empty($first_name) || empty($last_name)) {
                                throw new Exception("First name and last name are required");
                            }
                            
                            if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                throw new Exception("Invalid email format");
                            }
                            
                            if ($salary < 0) {
                                throw new Exception("Salary must be a positive number");
                            }
                            
                            // Get or create department
                            $department_id = null;
                            $department_name = trim($row['department'] ?? $row['Department'] ?? '');
                            if (!empty($department_name)) {
                                $stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
                                $stmt->execute([$department_name]);
                                $dept = $stmt->fetch();
                                
                                if (!$dept) {
                                    // Create new department
                                    $stmt = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
                                    $stmt->execute([$department_name]);
                                    $department_id = $pdo->lastInsertId();
                                } else {
                                    $department_id = $dept['id'];
                                }
                            }
                            
                            // Get or create position
                            $position_id = null;
                            $position_title = trim($row['position'] ?? $row['Position'] ?? $row['job_title'] ?? $row['Job Title'] ?? '');
                            if (!empty($position_title)) {
                                $stmt = $pdo->prepare("SELECT id FROM positions WHERE title = ?");
                                $stmt->execute([$position_title]);
                                $pos = $stmt->fetch();
                                
                                if (!$pos) {
                                    // Create new position
                                    $stmt = $pdo->prepare("INSERT INTO positions (title) VALUES (?)");
                                    $stmt->execute([$position_title]);
                                    $position_id = $pdo->lastInsertId();
                                } else {
                                    $position_id = $pos['id'];
                                }
                            }
                            
                            // Prepare employee data
                            $employee_data = [
                                'first_name' => $first_name,
                                'last_name' => $last_name,
                                'email' => $email ?: null,
                                'phone' => trim($row['phone'] ?? $row['Phone'] ?? '') ?: null,
                                'salary' => $salary,
                                'department_id' => $department_id,
                                'position_id' => $position_id,
                                'hire_date' => !empty($row['hire_date'] ?? $row['Hire Date'] ?? '') ? date('Y-m-d', strtotime($row['hire_date'] ?? $row['Hire Date'])) : date('Y-m-d'),
                                'status' => 'active',
                                'created_at' => date('Y-m-d H:i:s'),
                                'created_by' => $_SESSION['user_id']
                            ];
                            
                            // Insert employee
                            $columns = implode(', ', array_keys($employee_data));
                            $placeholders = ':' . implode(', :', array_keys($employee_data));
                            
                            $stmt = $pdo->prepare("INSERT INTO employees ($columns) VALUES ($placeholders)");
                            $stmt->execute($employee_data);
                            
                            $import_results['success']++;
                            
                        } catch (Exception $e) {
                            $import_results['errors']++;
                            $import_results['error_details'][] = "Row $row_number: " . $e->getMessage();
                        } catch (PDOException $e) {
                            $import_results['errors']++;
                            $import_results['error_details'][] = "Row $row_number: Database error - " . $e->getMessage();
                        }
                    }
                    
                    // Clear session data
                    unset($_SESSION['import_data']);
                    
                    // Set success message
                    $message = "Import completed! {$import_results['success']} employees imported successfully";
                    if ($import_results['errors'] > 0) {
                        $message .= ", {$import_results['errors']} errors occurred";
                    }
                    set_flash($import_results['errors'] > 0 ? 'warning' : 'success', $message);
                }
                break;
                
            case 'cancel_import':
                unset($_SESSION['import_data']);
                set_flash('info', 'Import cancelled.');
                break;
        }
    }
}

// Get recent imports (if we had a history table)
$recent_imports = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Import - Employee Management System</title>
    <link rel="stylesheet" href="../../public/assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .upload-zone {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius-lg);
            padding: var(--space-2xl);
            text-align: center;
            background: var(--surface-elevated);
            transition: all var(--transition-fast);
            cursor: pointer;
        }
        
        .upload-zone:hover {
            border-color: var(--primary-color);
            background: var(--surface);
        }
        
        .upload-zone.dragover {
            border-color: var(--primary-color);
            background: var(--primary-color-10);
        }
        
        .upload-icon {
            font-size: 3rem;
            color: var(--text-tertiary);
            margin-bottom: var(--space-md);
        }
        
        .preview-table {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        
        .preview-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .preview-table th {
            background: var(--surface);
            padding: var(--space-md);
            text-align: left;
            font-weight: 600;
            border-bottom: 1px solid var(--border-color);
        }
        
        .preview-table td {
            padding: var(--space-md);
            border-bottom: 1px solid var(--border-color);
        }
        
        .preview-table tr:last-child td {
            border-bottom: none;
        }
        
        .progress-bar {
            background: var(--surface);
            border-radius: var(--radius-full);
            height: 8px;
            overflow: hidden;
        }
        
        .progress-fill {
            background: var(--gradient-primary);
            height: 100%;
            transition: width var(--transition-normal);
        }
        
        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-lg);
            margin-bottom: var(--space-xl);
        }
        
        .result-card {
            background: var(--surface-elevated);
            border-radius: var(--radius-lg);
            padding: var(--space-lg);
            text-align: center;
            box-shadow: var(--shadow-sm);
        }
        
        .result-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: var(--space-xs);
        }
        
        .result-value.success { color: var(--success-color); }
        .result-value.error { color: var(--error-color); }
        .result-value.total { color: var(--primary-color); }
        
        .result-label {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .error-list {
            max-height: 300px;
            overflow-y: auto;
            background: var(--surface);
            border-radius: var(--radius-md);
            padding: var(--space-md);
        }
        
        .error-item {
            padding: var(--space-xs) 0;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.875rem;
            color: var(--error-color);
        }
        
        .error-item:last-child {
            border-bottom: none;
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
                        <a href="users.php" class="btn btn-outline" style="width: 100%; justify-content: flex-start;">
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
                    <h1 style="margin: 0; font-size: 1.5rem;">Bulk Import</h1>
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

                <?php if ($import_results): ?>
                <!-- Import Results -->
                <div style="margin-bottom: var(--space-2xl);">
                    <h2 style="margin-bottom: var(--space-lg);">Import Results</h2>
                    <div class="results-grid">
                        <div class="result-card">
                            <div class="result-value total"><?= $import_results['total'] ?></div>
                            <div class="result-label">Total Records</div>
                        </div>
                        <div class="result-card">
                            <div class="result-value success"><?= $import_results['success'] ?></div>
                            <div class="result-label">Successfully Imported</div>
                        </div>
                        <div class="result-card">
                            <div class="result-value error"><?= $import_results['errors'] ?></div>
                            <div class="result-label">Errors</div>
                        </div>
                    </div>
                    
                    <?php if (!empty($import_results['error_details'])): ?>
                    <div class="card">
                        <div class="card-header">
                            <h4 style="margin: 0;">Import Errors</h4>
                        </div>
                        <div class="card-body">
                            <div class="error-list">
                                <?php foreach ($import_results['error_details'] as $error): ?>
                                <div class="error-item"><?= htmlspecialchars($error) ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($preview_data && isset($_SESSION['import_data'])): ?>
                <!-- Preview Data -->
                <div style="margin-bottom: var(--space-2xl);">
                    <h2 style="margin-bottom: var(--space-lg);">Preview Data (First 10 rows)</h2>
                    <div class="preview-table">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($preview_data[0]) as $header): ?>
                                    <th><?= htmlspecialchars($header) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preview_data as $row): ?>
                                <tr>
                                    <?php foreach ($row as $cell): ?>
                                    <td><?= htmlspecialchars($cell) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div style="display: flex; gap: var(--space-md); margin-top: var(--space-lg); justify-content: center;">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="confirm_import">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check"></i> Confirm Import (<?= count($_SESSION['import_data']) ?> records)
                            </button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="cancel_import">
                            <button type="submit" class="btn btn-error">
                                <i class="fas fa-times"></i> Cancel Import
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <?php if (!$preview_data): ?>
                <div class="card" style="margin-bottom: var(--space-2xl);">
                    <div class="card-header">
                        <h2 style="margin: 0;">Upload Employee Data</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="upload_preview">
                            
                            <div class="upload-zone" onclick="document.getElementById('file-input').click()">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <h3>Upload CSV File</h3>
                                <p style="color: var(--text-secondary); margin: var(--space-sm) 0;">
                                    Click to select or drag and drop your CSV file here
                                </p>
                                <p style="color: var(--text-tertiary); font-size: 0.875rem;">
                                    Supported formats: .csv, .txt (up to 10MB)
                                </p>
                            </div>
                            
                            <input type="file" id="file-input" name="csv_file" accept=".csv,.txt" style="display: none;" required>
                            
                            <div style="margin-top: var(--space-lg); text-align: center;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Upload and Preview
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Instructions -->
                <div class="row">
                    <div class="col-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 style="margin: 0;">CSV Format Requirements</h3>
                            </div>
                            <div class="card-body">
                                <p>Your CSV file should contain the following columns:</p>
                                <ul style="margin: var(--space-md) 0;">
                                    <li><strong>first_name</strong> (required) - Employee's first name</li>
                                    <li><strong>last_name</strong> (required) - Employee's last name</li>
                                    <li><strong>email</strong> - Employee's email address</li>
                                    <li><strong>phone</strong> - Employee's phone number</li>
                                    <li><strong>salary</strong> - Employee's salary (numeric)</li>
                                    <li><strong>department</strong> - Department name</li>
                                    <li><strong>position</strong> - Job title/position</li>
                                    <li><strong>hire_date</strong> - Hire date (YYYY-MM-DD or MM/DD/YYYY)</li>
                                </ul>
                                <p style="color: var(--text-secondary); font-size: 0.875rem;">
                                    Note: Departments and positions will be created automatically if they don't exist.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 style="margin: 0;">Sample CSV Format</h3>
                            </div>
                            <div class="card-body">
                                <pre style="background: var(--surface); padding: var(--space-md); border-radius: var(--radius-md); font-size: 0.875rem; overflow-x: auto;">first_name,last_name,email,phone,salary,department,position,hire_date
John,Doe,john.doe@company.com,555-0123,75000,Engineering,Software Developer,2024-01-15
Jane,Smith,jane.smith@company.com,555-0124,82000,Marketing,Marketing Manager,2024-02-01</pre>
                                
                                <div style="margin-top: var(--space-lg);">
                                    <a href="data:text/csv;charset=utf-8,first_name%2Clast_name%2Cemail%2Cphone%2Csalary%2Cdepartment%2Cposition%2Chire_date%0AJohn%2CDoe%2Cjohn.doe%40company.com%2C555-0123%2C75000%2CEngineering%2CSoftware%20Developer%2C2024-01-15%0AJane%2CSmith%2Cjane.smith%40company.com%2C555-0124%2C82000%2CMarketing%2CMarketing%20Manager%2C2024-02-01" 
                                       download="sample_employees.csv" class="btn btn-outline btn-sm">
                                        <i class="fas fa-download"></i> Download Sample CSV
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../../public/assets/js/app.js"></script>
    <script>
        // File upload handling
        const fileInput = document.getElementById('file-input');
        const uploadZone = document.querySelector('.upload-zone');
        
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                uploadZone.innerHTML = `
                    <div class="upload-icon">
                        <i class="fas fa-file-csv"></i>
                    </div>
                    <h3>File Selected</h3>
                    <p style="color: var(--text-secondary);">${file.name}</p>
                    <p style="color: var(--text-tertiary); font-size: 0.875rem;">
                        Size: ${(file.size / 1024).toFixed(1)} KB
                    </p>
                `;
            }
        });
        
        // Drag and drop handling
        uploadZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        uploadZone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        uploadZone.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>