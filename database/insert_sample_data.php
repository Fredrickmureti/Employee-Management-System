<?php
/**
 * Database Reset and Sample Data Insertion
 * 
 * This script resets the database and inserts fresh sample data
 * to ensure the dashboard metrics show real data.
 */

define('SKIP_DATABASE_CHECK', true);
require_once 'db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Reset - Employee Management System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        .warning { color: orange; }
    </style>
</head>
<body>
    <h1>🔄 Database Reset & Sample Data Insertion</h1>
    <p>This will clear existing employee data and insert fresh sample data...</p>";

try {
    echo "<div>";
    echo "<h2>Step 1: Clear existing employee data</h2>";
    
    // Clear existing employees to avoid duplicates
    try {
        $deleted = $pdo->exec("DELETE FROM employees");
        echo "<p class='info'>🗑️ Cleared $deleted existing employee records</p>";
    } catch (PDOException $e) {
        echo "<p class='warning'>⚠️ Could not clear employees (table might be empty): " . $e->getMessage() . "</p>";
    }
    
    echo "<h2>Step 2: Insert sample employees</h2>";
    
    // Insert sample employees
    $pdo->exec("
        INSERT INTO employees (name, first_name, last_name, employee_id, email, phone, salary, department_id, position_id, hire_date, status) VALUES
        ('John Smith', 'John', 'Smith', 'EMP001', 'john.smith@company.com', '+1-555-0101', 85000.00, 1, 1, '2023-01-15', 'active'),
        ('Sarah Johnson', 'Sarah', 'Johnson', 'EMP002', 'sarah.johnson@company.com', '+1-555-0102', 75000.00, 1, 2, '2023-02-20', 'active'),
        ('Michael Brown', 'Michael', 'Brown', 'EMP003', 'michael.brown@company.com', '+1-555-0103', 95000.00, 2, 3, '2023-03-10', 'active'),
        ('Emily Davis', 'Emily', 'Davis', 'EMP004', 'emily.davis@company.com', '+1-555-0104', 55000.00, 3, 4, '2023-04-05', 'active'),
        ('David Wilson', 'David', 'Wilson', 'EMP005', 'david.wilson@company.com', '+1-555-0105', 60000.00, 5, 5, '2023-05-12', 'active'),
        ('Lisa Anderson', 'Lisa', 'Anderson', 'EMP006', 'lisa.anderson@company.com', '+1-555-0106', 70000.00, 1, 2, '2024-01-08', 'active'),
        ('James Miller', 'James', 'Miller', 'EMP007', 'james.miller@company.com', '+1-555-0107', 90000.00, 1, 1, '2024-02-14', 'active'),
        ('Jennifer Garcia', 'Jennifer', 'Garcia', 'EMP008', 'jennifer.garcia@company.com', '+1-555-0108', 80000.00, 2, 3, '2024-03-20', 'active'),
        ('Robert Taylor', 'Robert', 'Taylor', 'EMP009', 'robert.taylor@company.com', '+1-555-0109', 58000.00, 3, 4, '2024-10-01', 'active'),
        ('Maria Martinez', 'Maria', 'Martinez', 'EMP010', 'maria.martinez@company.com', '+1-555-0110', 65000.00, 5, 5, '2024-10-05', 'active')
    ");
    
    echo "<p class='success'>✅ Inserted 10 sample employees</p>";
    
    echo "<h2>Step 3: Verify data</h2>";
    
    // Verify the data
    $totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    $activeEmployees = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'active'")->fetchColumn();
    $avgSalary = $pdo->query("SELECT AVG(salary) FROM employees")->fetchColumn();
    $newThisMonth = $pdo->query("SELECT COUNT(*) FROM employees WHERE hire_date >= '2024-10-01'")->fetchColumn();
    
    echo "<p class='info'>📊 <strong>Updated Statistics:</strong></p>";
    echo "<p>   • Total Employees: <strong>$totalEmployees</strong></p>";
    echo "<p>   • Active Employees: <strong>$activeEmployees</strong></p>";
    echo "<p>   • Average Salary: <strong>$" . number_format($avgSalary, 2) . "</strong></p>";
    echo "<p>   • New This Month: <strong>$newThisMonth</strong></p>";
    
    echo "<h2>🎉 Success!</h2>";
    echo "<p class='success'>Database has been reset with sample data. Your dashboard metrics should now show real data!</p>";
    
} catch (PDOException $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<div style='margin-top: 2rem;'>
        <a href='dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>View Dashboard</a>
        <a href='debug_dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>Debug Statistics</a>
      </div>";

echo "</div></body></html>";
?>