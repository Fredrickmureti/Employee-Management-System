<?php
/**
 * Data Export Controller
 * 
 * Handles exporting employee data to various formats (CSV, Excel, PDF)
 * with customizable fields and filtering options.
 */

require 'db.php';
require 'auth.php';

// Check permissions
$current_user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $current_user = $stmt->fetch();
} catch (PDOException $e) {
    die("Authentication error");
}

if (!in_array($current_user['role'] ?? 'employee', ['admin', 'hr', 'manager'])) {
    die("Access denied. Insufficient permissions.");
}

$export_format = $_GET['format'] ?? 'csv';
$include_fields = $_GET['fields'] ?? ['employee_id', 'full_name', 'email', 'department', 'position', 'salary', 'status', 'hire_date'];

// Apply same filters as employee listing
$search = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';
$position_filter = $_GET['position'] ?? '';
$status_filter = $_GET['status'] ?? '';
$salary_min = $_GET['salary_min'] ?? '';
$salary_max = $_GET['salary_max'] ?? '';

// Build query conditions
$conditions = [];
$params = [];

if ($search) {
    $conditions[] = "(e.first_name LIKE :search OR e.last_name LIKE :search OR e.email LIKE :search OR e.employee_id LIKE :search)";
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

// Fetch data
try {
    $sql = "
        SELECT e.*, 
               d.name as department_name, 
               p.title as position_title,
               CONCAT(e.first_name, ' ', e.last_name) as full_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN positions p ON e.position_id = p.id
        $where_clause
        ORDER BY e.last_name, e.first_name
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $employees = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}

// Define available fields for export
$available_fields = [
    'employee_id' => 'Employee ID',
    'full_name' => 'Full Name',
    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'email' => 'Email',
    'phone' => 'Phone',
    'department_name' => 'Department',
    'position_title' => 'Position',
    'salary' => 'Salary',
    'status' => 'Status',
    'hire_date' => 'Hire Date',
    'date_of_birth' => 'Date of Birth',
    'address' => 'Address',
    'emergency_contact_name' => 'Emergency Contact',
    'emergency_contact_phone' => 'Emergency Phone'
];

// Generate filename
$timestamp = date('Y-m-d_H-i-s');
$filename = "employees_export_{$timestamp}";

switch ($export_format) {
    case 'csv':
        exportCSV($employees, $include_fields, $available_fields, $filename);
        break;
    case 'json':
        exportJSON($employees, $include_fields, $available_fields, $filename);
        break;
    case 'pdf':
        exportPDF($employees, $include_fields, $available_fields, $filename);
        break;
    default:
        exportCSV($employees, $include_fields, $available_fields, $filename);
}

function exportCSV($data, $fields, $field_labels, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Write header
    $headers = [];
    foreach ($fields as $field) {
        $headers[] = $field_labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        $csv_row = [];
        foreach ($fields as $field) {
            $value = $row[$field] ?? '';
            
            // Format specific fields
            switch ($field) {
                case 'salary':
                    $value = '$' . number_format($value);
                    break;
                case 'hire_date':
                case 'date_of_birth':
                    $value = $value ? date('Y-m-d', strtotime($value)) : '';
                    break;
                case 'status':
                    $value = ucfirst($value);
                    break;
            }
            
            $csv_row[] = $value;
        }
        fputcsv($output, $csv_row);
    }
    
    fclose($output);
    exit;
}

function exportJSON($data, $fields, $field_labels, $filename) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '.json"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $export_data = [];
    
    foreach ($data as $row) {
        $json_row = [];
        foreach ($fields as $field) {
            $label = $field_labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $row[$field] ?? '';
            
            // Format specific fields
            switch ($field) {
                case 'salary':
                    $value = floatval($value);
                    break;
                case 'hire_date':
                case 'date_of_birth':
                    // Keep as ISO date string
                    break;
                case 'status':
                    $value = ucfirst($value);
                    break;
            }
            
            $json_row[$label] = $value;
        }
        $export_data[] = $json_row;
    }
    
    echo json_encode([
        'export_date' => date('Y-m-d H:i:s'),
        'total_records' => count($export_data),
        'data' => $export_data
    ], JSON_PRETTY_PRINT);
    exit;
}

function exportPDF($data, $fields, $field_labels, $filename) {
    // Simple PDF generation (you can enhance with libraries like TCPDF or FPDF)
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // For now, we'll create a simple HTML-to-PDF conversion
    // In production, use proper PDF libraries
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <title>Employee Report</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            h1 { color: #333; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .header-info { text-align: center; margin-bottom: 20px; color: #666; }
        </style>
    </head>
    <body>
        <h1>Employee Report</h1>
        <div class="header-info">
            Generated on ' . date('F j, Y \a\t g:i A') . '<br>
            Total Records: ' . count($data) . '
        </div>
        <table>
            <thead>
                <tr>';
    
    foreach ($fields as $field) {
        $html .= '<th>' . htmlspecialchars($field_labels[$field] ?? ucfirst(str_replace('_', ' ', $field))) . '</th>';
    }
    
    $html .= '</tr></thead><tbody>';
    
    foreach ($data as $row) {
        $html .= '<tr>';
        foreach ($fields as $field) {
            $value = $row[$field] ?? '';
            
            // Format specific fields
            switch ($field) {
                case 'salary':
                    $value = '$' . number_format($value);
                    break;
                case 'hire_date':
                case 'date_of_birth':
                    $value = $value ? date('M j, Y', strtotime($value)) : '';
                    break;
                case 'status':
                    $value = ucfirst($value);
                    break;
            }
            
            $html .= '<td>' . htmlspecialchars($value) . '</td>';
        }
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table></body></html>';
    
    // Convert HTML to PDF (simplified - use proper libraries in production)
    echo $html;
    exit;
}
?>