<?php
/**
 * Table Structure Checker
 * 
 * This script shows the current structure of the employees table
 * to help debug column issues.
 */

require_once 'db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Table Structure Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h1>🔍 Database Table Structure</h1>";

try {
    echo "<h2>Employees Table Structure:</h2>";
    
    $stmt = $pdo->query("DESCRIBE employees");
    $columns = $stmt->fetchAll();
    
    if ($columns) {
        echo "<table>
                <tr>
                    <th>Column Name</th>
                    <th>Data Type</th>
                    <th>Null</th>
                    <th>Key</th>
                    <th>Default</th>
                    <th>Extra</th>
                </tr>";
        
        foreach ($columns as $col) {
            echo "<tr>
                    <td>" . htmlspecialchars($col['Field']) . "</td>
                    <td>" . htmlspecialchars($col['Type']) . "</td>
                    <td>" . htmlspecialchars($col['Null']) . "</td>
                    <td>" . htmlspecialchars($col['Key']) . "</td>
                    <td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>
                    <td>" . htmlspecialchars($col['Extra']) . "</td>
                  </tr>";
        }
        
        echo "</table>";
        
        // Check for required columns
        $requiredColumns = ['id', 'name', 'salary', 'first_name', 'last_name', 'employee_id', 'email'];
        $existingColumns = array_column($columns, 'Field');
        
        echo "<h2>Column Status Check:</h2>";
        foreach ($requiredColumns as $required) {
            if (in_array($required, $existingColumns)) {
                echo "<p class='success'>✅ Column '$required' exists</p>";
            } else {
                echo "<p class='error'>❌ Column '$required' is missing</p>";
            }
        }
        
    } else {
        echo "<p class='error'>❌ No columns found in employees table</p>";
    }
    
    echo "<h2>Sample Employee Data:</h2>";
    
    try {
        $stmt = $pdo->query("SELECT * FROM employees LIMIT 5");
        $employees = $stmt->fetchAll();
        
        if ($employees) {
            echo "<table><tr>";
            foreach (array_keys($employees[0]) as $header) {
                echo "<th>" . htmlspecialchars($header) . "</th>";
            }
            echo "</tr>";
            
            foreach ($employees as $emp) {
                echo "<tr>";
                foreach ($emp as $value) {
                    echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No employee data found</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>Error fetching employee data: " . $e->getMessage() . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<div style='margin-top: 2rem;'>
        <a href='employees.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Test Employees Page</a>
        <a href='dashboard.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>Go to Dashboard</a>
      </div>";

echo "</body></html>";
?>