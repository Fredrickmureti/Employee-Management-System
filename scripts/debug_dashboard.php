<?php
/**
 * Debug Dashboard Statistics
 * 
 * This script shows what statistics are being calculated
 * and helps debug why the metrics might be showing incorrect values.
 */

session_start();
require 'db.php';
require 'auth.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Statistics Debug</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; }
        .debug-section { 
            margin: 1rem 0; 
            padding: 1rem; 
            border: 1px solid #ddd; 
            background: #f9f9f9; 
        }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        table { border-collapse: collapse; width: 100%; margin-top: 1rem; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>🐛 Dashboard Statistics Debug</h1>";

// Check if tables exist
echo "<div class='debug-section'>";
echo "<h2>📋 Table Existence Check</h2>";

$tables = ['employees', 'departments', 'users', 'positions'];
$existingTables = [];

foreach ($tables as $table) {
    try {
        $pdo->query("SELECT 1 FROM $table LIMIT 1");
        echo "<p class='success'>✅ Table '$table' exists</p>";
        $existingTables[] = $table;
    } catch (PDOException $e) {
        echo "<p class='error'>❌ Table '$table' does not exist</p>";
    }
}
echo "</div>";

// Check employees table structure
if (in_array('employees', $existingTables)) {
    echo "<div class='debug-section'>";
    echo "<h2>👥 Employees Table Analysis</h2>";
    
    try {
        // Count total employees
        $totalCount = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
        echo "<p class='info'>📊 Total employees in database: <strong>$totalCount</strong></p>";
        
        // Check for status column
        try {
            $activeCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'active'")->fetchColumn();
            $inactiveCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE status != 'active'")->fetchColumn();
            echo "<p class='success'>✅ Status column exists</p>";
            echo "<p>   - Active: $activeCount</p>";
            echo "<p>   - Inactive: $inactiveCount</p>";
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Status column does not exist</p>";
        }
        
        // Check salary data
        $avgSalary = $pdo->query("SELECT AVG(salary) FROM employees WHERE salary > 0")->fetchColumn();
        $minSalary = $pdo->query("SELECT MIN(salary) FROM employees WHERE salary > 0")->fetchColumn();
        $maxSalary = $pdo->query("SELECT MAX(salary) FROM employees WHERE salary > 0")->fetchColumn();
        
        echo "<p class='info'>💰 Salary Statistics:</p>";
        echo "<p>   - Average: $" . number_format($avgSalary ?: 0, 2) . "</p>";
        echo "<p>   - Minimum: $" . number_format($minSalary ?: 0, 2) . "</p>";
        echo "<p>   - Maximum: $" . number_format($maxSalary ?: 0, 2) . "</p>";
        
        // Show sample data
        echo "<h3>Sample Employee Data:</h3>";
        $sample = $pdo->query("SELECT * FROM employees LIMIT 5")->fetchAll();
        
        if ($sample) {
            echo "<table><tr>";
            foreach (array_keys($sample[0]) as $header) {
                echo "<th>" . htmlspecialchars($header) . "</th>";
            }
            echo "</tr>";
            
            foreach ($sample as $row) {
                echo "<tr>";
                foreach ($row as $value) {
                    echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (PDOException $e) {
        echo "<p class='error'>Error analyzing employees: " . $e->getMessage() . "</p>";
    }
    echo "</div>";
}

// Check departments
if (in_array('departments', $existingTables)) {
    echo "<div class='debug-section'>";
    echo "<h2>🏢 Departments Analysis</h2>";
    
    try {
        $deptCount = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
        echo "<p class='info'>📊 Total departments: <strong>$deptCount</strong></p>";
        
        // Show departments with employee counts
        try {
            $deptStats = $pdo->query("
                SELECT d.name, COUNT(e.id) as employee_count 
                FROM departments d 
                LEFT JOIN employees e ON d.id = e.department_id
                GROUP BY d.id, d.name 
                ORDER BY employee_count DESC
            ")->fetchAll();
            
            echo "<h3>Department Employee Counts:</h3>";
            echo "<table><tr><th>Department</th><th>Employee Count</th></tr>";
            foreach ($deptStats as $dept) {
                echo "<tr><td>" . htmlspecialchars($dept['name']) . "</td><td>" . $dept['employee_count'] . "</td></tr>";
            }
            echo "</table>";
            
        } catch (PDOException $e) {
            echo "<p class='error'>Error getting department stats: " . $e->getMessage() . "</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p class='error'>Error analyzing departments: " . $e->getMessage() . "</p>";
    }
    echo "</div>";
}

// Check users
if (in_array('users', $existingTables)) {
    echo "<div class='debug-section'>";
    echo "<h2>👤 Users Analysis</h2>";
    
    try {
        $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        echo "<p class='info'>📊 Total users: <strong>$userCount</strong></p>";
        
        // Check for is_active column
        try {
            $activeUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
            echo "<p class='success'>✅ Active users: $activeUsers</p>";
        } catch (PDOException $e) {
            echo "<p class='error'>❌ is_active column issue: " . $e->getMessage() . "</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p class='error'>Error analyzing users: " . $e->getMessage() . "</p>";
    }
    echo "</div>";
}

echo "<div style='margin-top: 2rem;'>
        <a href='dashboard.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Go to Dashboard</a>
        <a href='migrate_columns.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>Run Migration</a>
      </div>";

echo "</body></html>";
?>