<?php
/**
 * Database Health Check & System Status
 * 
 * This script verifies that all database tables exist and are properly configured.
 * Run this to diagnose any database-related issues.
 */

// Skip automatic database checks since this file diagnoses database issues
define('SKIP_DATABASE_CHECK', true);

require_once 'db.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Health Check - Employee Management System</title>
    <link rel='stylesheet' href='assets/css/modern-framework.css'>
    <style>
        .health-check {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
        }
        .check-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
        }
        .check-pass { background: rgba(34, 197, 94, 0.1); border-color: var(--success-color); }
        .check-fail { background: rgba(239, 68, 68, 0.1); border-color: var(--error-color); }
        .check-warning { background: rgba(245, 158, 11, 0.1); border-color: var(--warning-color); }
        .status-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
            width: 2rem;
        }
        .pass { color: var(--success-color); }
        .fail { color: var(--error-color); }
        .warning { color: var(--warning-color); }
    </style>
</head>
<body>
    <div class='health-check'>
        <h1>🏥 Database Health Check</h1>
        <p>Verifying database structure and connectivity...</p>";

$checks = [];
$overallStatus = 'pass';

try {
    // Check 1: Database Connection
    if ($pdo) {
        $checks[] = [
            'name' => 'Database Connection',
            'status' => 'pass',
            'message' => 'Successfully connected to MySQL database'
        ];
    }
    
    // Check 2: Required Tables
    $requiredTables = ['departments', 'positions', 'employees', 'users', 'employee_history'];
    $existingTables = [];
    
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch()) {
        $existingTables[] = array_values($row)[0];
    }
    
    foreach ($requiredTables as $table) {
        if (in_array($table, $existingTables)) {
            $checks[] = [
                'name' => "Table: $table",
                'status' => 'pass',
                'message' => 'Table exists and is accessible'
            ];
        } else {
            $checks[] = [
                'name' => "Table: $table",
                'status' => 'fail',
                'message' => 'Table is missing! Run init_db.php to create it.'
            ];
            $overallStatus = 'fail';
        }
    }
    
    // Check 3: Table Structure Validation
    foreach ($requiredTables as $table) {
        if (in_array($table, $existingTables)) {
            try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
                $count = $stmt->fetchColumn();
                
                $checks[] = [
                    'name' => "Table Structure: $table",
                    'status' => 'pass',
                    'message' => "Table is queryable with $count records"
                ];
            } catch (Exception $e) {
                $checks[] = [
                    'name' => "Table Structure: $table",
                    'status' => 'fail',
                    'message' => "Table exists but has structural issues: " . $e->getMessage()
                ];
                $overallStatus = 'fail';
            }
        }
    }
    
    // Check 4: Foreign Key Relationships
    $foreignKeys = [
        'positions' => 'department_id',
        'employees' => 'department_id, position_id',
        'users' => 'employee_id'
    ];
    
    foreach ($foreignKeys as $table => $keys) {
        if (in_array($table, $existingTables)) {
            try {
                $stmt = $pdo->query("
                    SELECT COUNT(*) 
                    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = '$table' 
                    AND REFERENCED_TABLE_NAME IS NOT NULL
                ");
                $fkCount = $stmt->fetchColumn();
                
                if ($fkCount > 0) {
                    $checks[] = [
                        'name' => "Foreign Keys: $table",
                        'status' => 'pass',
                        'message' => "Foreign key relationships are properly configured ($fkCount keys)"
                    ];
                } else {
                    $checks[] = [
                        'name' => "Foreign Keys: $table",
                        'status' => 'warning',
                        'message' => "No foreign key constraints found - data integrity may be compromised"
                    ];
                    if ($overallStatus === 'pass') $overallStatus = 'warning';
                }
            } catch (Exception $e) {
                $checks[] = [
                    'name' => "Foreign Keys: $table",
                    'status' => 'fail',
                    'message' => "Error checking foreign keys: " . $e->getMessage()
                ];
                $overallStatus = 'fail';
            }
        }
    }
    
    // Check 5: Sample Data
    if (in_array('users', $existingTables)) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        $adminCount = $stmt->fetchColumn();
        
        if ($adminCount > 0) {
            $checks[] = [
                'name' => 'Admin User',
                'status' => 'pass',
                'message' => "Admin user exists ($adminCount admin users found)"
            ];
        } else {
            $checks[] = [
                'name' => 'Admin User',
                'status' => 'warning',
                'message' => 'No admin user found. You may need to create one manually.'
            ];
            if ($overallStatus === 'pass') $overallStatus = 'warning';
        }
    }
    
    // Check 6: Database Permissions
    try {
        $pdo->exec("CREATE TEMPORARY TABLE temp_permission_test (id INT)");
        $pdo->exec("INSERT INTO temp_permission_test VALUES (1)");
        $pdo->exec("DROP TEMPORARY TABLE temp_permission_test");
        
        $checks[] = [
            'name' => 'Database Permissions',
            'status' => 'pass',
            'message' => 'Database user has sufficient CREATE, INSERT, DROP permissions'
        ];
    } catch (Exception $e) {
        $checks[] = [
            'name' => 'Database Permissions',
            'status' => 'fail',
            'message' => 'Insufficient database permissions: ' . $e->getMessage()
        ];
        $overallStatus = 'fail';
    }
    
} catch (Exception $e) {
    $checks[] = [
        'name' => 'System Error',
        'status' => 'fail',
        'message' => 'Critical error during health check: ' . $e->getMessage()
    ];
    $overallStatus = 'fail';
}

// Display results
foreach ($checks as $check) {
    $statusClass = $check['status'] === 'pass' ? 'check-pass' : 
                  ($check['status'] === 'warning' ? 'check-warning' : 'check-fail');
    
    $statusIcon = $check['status'] === 'pass' ? '✅' : 
                 ($check['status'] === 'warning' ? '⚠️' : '❌');
    
    $iconClass = $check['status'] === 'pass' ? 'pass' : 
                ($check['status'] === 'warning' ? 'warning' : 'fail');
    
    echo "<div class='check-item $statusClass'>
            <span class='status-icon $iconClass'>$statusIcon</span>
            <div>
                <strong>{$check['name']}</strong><br>
                <small>{$check['message']}</small>
            </div>
          </div>";
}

// Overall status
$overallStatusText = $overallStatus === 'pass' ? 'All Systems Operational' :
                    ($overallStatus === 'warning' ? 'System Operational with Warnings' : 'Critical Issues Detected');

$overallClass = $overallStatus === 'pass' ? 'check-pass' :
               ($overallStatus === 'warning' ? 'check-warning' : 'check-fail');

$overallIcon = $overallStatus === 'pass' ? '🎉' :
              ($overallStatus === 'warning' ? '⚠️' : '🚨');

echo "<div class='check-item $overallClass' style='margin-top: 2rem; font-weight: bold;'>
        <span class='status-icon'>$overallIcon</span>
        <div>
            <strong>Overall Status: $overallStatusText</strong><br>
            <small>Health check completed at " . date('Y-m-d H:i:s') . "</small>
        </div>
      </div>";

echo "<div style='margin-top: 2rem; text-align: center;'>
        <a href='dashboard.php' class='btn btn-primary'>Go to Dashboard</a>
        <a href='init_db.php' class='btn btn-secondary'>Reinitialize Database</a>
      </div>";

echo "</div></body></html>";
?>