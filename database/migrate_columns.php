<?php
/**
 * Database Column Migration Script
 * 
 * This script adds missing columns to existing tables to ensure compatibility
 * with both the original simple structure and the enhanced structure.
 */

require_once 'db.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Migration - Employee Management System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
    </style>
</head>
<body>
    <h1>🔧 Database Column Migration</h1>
    <p>Ensuring all required columns exist...</p>";

try {
    // Function to safely add columns
    function addColumnSafely($pdo, $table, $column, $definition) {
        try {
            // Check if column exists
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = ? 
                AND COLUMN_NAME = ?
            ");
            $stmt->execute([$table, $column]);
            
            if ($stmt->fetchColumn() == 0) {
                // Column doesn't exist, add it
                $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
                echo "<p class='success'>✅ Added column '$column' to table '$table'</p>";
                return true;
            } else {
                echo "<p class='info'>ℹ️ Column '$column' already exists in table '$table'</p>";
                return false;
            }
        } catch (Exception $e) {
            echo "<p class='error'>❌ Error adding column '$column' to table '$table': " . $e->getMessage() . "</p>";
            return false;
        }
    }
    
    // Add missing columns to employees table
    echo "<h2>Updating employees table...</h2>";
    
    $columnsAdded = 0;
    
    // Core backward compatibility columns
    if (addColumnSafely($pdo, 'employees', 'name', 'VARCHAR(100)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'employee_id', 'VARCHAR(20)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'first_name', 'VARCHAR(50)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'last_name', 'VARCHAR(50)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'email', 'VARCHAR(100)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'phone', 'VARCHAR(20)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'address', 'TEXT')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'date_of_birth', 'DATE')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'hire_date', 'DATE')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'department_id', 'INT')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'position_id', 'INT')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'status', "ENUM('active', 'inactive', 'terminated') DEFAULT 'active'")) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'profile_photo', 'VARCHAR(255)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'emergency_contact_name', 'VARCHAR(100)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'emergency_contact_phone', 'VARCHAR(20)')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP')) $columnsAdded++;
    if (addColumnSafely($pdo, 'employees', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP')) $columnsAdded++;
    
    // Update existing records to populate enhanced fields from name field
    echo "<h2>Populating enhanced fields from existing data...</h2>";
    
    try {
        // Check if we need to populate enhanced fields
        $stmt = $pdo->query("SELECT COUNT(*) FROM employees WHERE name IS NOT NULL AND (first_name IS NULL OR first_name = '')");
        $needsUpdate = $stmt->fetchColumn();
        
        if ($needsUpdate > 0) {
            $stmt = $pdo->query("SELECT id, name FROM employees WHERE name IS NOT NULL AND (first_name IS NULL OR first_name = '')");
            $employees = $stmt->fetchAll();
            
            $updated = 0;
            foreach ($employees as $emp) {
                $nameParts = explode(' ', $emp['name'], 2);
                $firstName = $nameParts[0];
                $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
                
                $updateStmt = $pdo->prepare("
                    UPDATE employees 
                    SET first_name = ?, last_name = ?, employee_id = COALESCE(employee_id, ?)
                    WHERE id = ?
                ");
                $employeeId = 'EMP' . str_pad($emp['id'], 4, '0', STR_PAD_LEFT);
                $updateStmt->execute([$firstName, $lastName, $employeeId, $emp['id']]);
                $updated++;
            }
            echo "<p class='success'>✅ Updated $updated employee records with enhanced fields</p>";
        } else {
            echo "<p class='info'>ℹ️ All employee records already have enhanced fields</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error updating employee records: " . $e->getMessage() . "</p>";
    }
    
    echo "<h2>🎉 Migration Complete!</h2>";
    echo "<p class='success'>Added $columnsAdded new columns to the database.</p>";
    echo "<p><strong>Database is now compatible with both original and enhanced features!</strong></p>";
    
    echo "<div style='margin-top: 2rem;'>
            <a href='dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Go to Dashboard</a>
            <a href='employees.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>View Employees</a>
          </div>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Critical error during migration: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>