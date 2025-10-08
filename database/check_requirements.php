<?php
/**
 * System Requirements Checker
 * 
 * This script verifies that your system meets all requirements
 * for running the Employee Management System.
 * 
 * Usage: Navigate to http://localhost/employee-management/check_requirements.php
 */

// Start output buffering to prevent header issues
ob_start();

function checkStatus($condition, $message, $requirement = true) {
    $status = $condition ? '✅' : ($requirement ? '❌' : '⚠️');
    $color = $condition ? 'green' : ($requirement ? 'red' : 'orange');
    
    echo "<tr>";
    echo "<td style='padding: 8px; border-bottom: 1px solid #ddd;'>{$status}</td>";
    echo "<td style='padding: 8px; border-bottom: 1px solid #ddd; color: {$color};'>{$message}</td>";
    echo "</tr>";
    
    return $condition;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Requirements Check</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th {
            background: #f8f9fa;
            padding: 12px 8px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
        }
        .success { background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .warning { background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .error { background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .info { background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Employee Management System - Requirements Check</h1>
        
        <div class="info">
            <strong>Purpose:</strong> This script checks if your system is properly configured to run the Employee Management System.
        </div>

        <h2>📋 System Requirements</h2>
        <table>
            <thead>
                <tr>
                    <th width="60">Status</th>
                    <th>Requirement</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $allGood = true;
                
                // PHP Version Check
                $phpVersion = version_compare(PHP_VERSION, '7.4.0', '>=');
                $allGood &= checkStatus($phpVersion, "PHP Version " . PHP_VERSION . " (Required: 7.4+)");
                
                // Required Extensions
                $extensions = [
                    'pdo' => 'PDO Extension',
                    'pdo_mysql' => 'PDO MySQL Extension', 
                    'session' => 'Session Extension',
                    'filter' => 'Filter Extension'
                ];
                
                foreach ($extensions as $ext => $name) {
                    $loaded = extension_loaded($ext);
                    $allGood &= checkStatus($loaded, $name);
                }
                
                // Optional but recommended extensions
                $optional = [
                    'mbstring' => 'Multibyte String Extension (for international characters)',
                    'openssl' => 'OpenSSL Extension (for secure password hashing)'
                ];
                
                foreach ($optional as $ext => $name) {
                    $loaded = extension_loaded($ext);
                    checkStatus($loaded, $name, false);
                }
                ?>
            </tbody>
        </table>

        <h2>🌐 Web Server Test</h2>
        <table>
            <tbody>
                <?php
                // Web server detection
                $server = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
                checkStatus(true, "Web Server: {$server}", false);
                
                // Document root
                $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown';
                checkStatus(true, "Document Root: {$docRoot}", false);
                
                // HTTPS check
                $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                checkStatus($https, "HTTPS: " . ($https ? "Enabled" : "Disabled (recommended for production)"), false);
                ?>
            </tbody>
        </table>

        <h2>🗄️ Database Connection Test</h2>
        <table>
            <tbody>
                <?php
                // Database connection test
                try {
                    $host = "localhost";
                    $user = "root";
                    $pass = "";
                    
                    // Test basic MySQL connection
                    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    checkStatus(true, "MySQL Connection: Successful");
                    
                    // Check if database exists
                    $stmt = $pdo->query("SHOW DATABASES LIKE 'company'");
                    $dbExists = $stmt->rowCount() > 0;
                    checkStatus($dbExists, "Database 'company': " . ($dbExists ? "Exists" : "Not found - run init_db.php"), false);
                    
                    if ($dbExists) {
                        // Check tables
                        $pdo->exec("USE company");
                        
                        $tables = ['users', 'employees'];
                        foreach ($tables as $table) {
                            $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
                            $exists = $stmt->rowCount() > 0;
                            checkStatus($exists, "Table '{$table}': " . ($exists ? "Exists" : "Not found"), false);
                        }
                    }
                    
                } catch (PDOException $e) {
                    $allGood = false;
                    checkStatus(false, "Database Connection: Failed - " . $e->getMessage());
                }
                ?>
            </tbody>
        </table>

        <h2>📁 File Permissions Test</h2>
        <table>
            <tbody>
                <?php
                // File permissions (mainly for Linux)
                $files = [
                    'db.php',
                    'auth.php', 
                    'flash.php',
                    'index.php',
                    'login.php',
                    'register.php'
                ];
                
                foreach ($files as $file) {
                    $readable = is_readable($file);
                    checkStatus($readable, "File '{$file}': " . ($readable ? "Readable" : "Not found or not readable"));
                    if (!$readable) $allGood = false;
                }
                ?>
            </tbody>
        </table>

        <?php if ($allGood): ?>
        <div class="success">
            <h3>🎉 All Requirements Met!</h3>
            <p><strong>Your system is ready to run the Employee Management System.</strong></p>
            <p><strong>Next steps:</strong></p>
            <ol>
                <li>If you haven't already, run <a href="init_db.php">init_db.php</a> to set up the database</li>
                <li>Visit <a href="register.php">register.php</a> to create your first user account</li>
                <li>Start using the system at <a href="index.php">index.php</a></li>
            </ol>
        </div>
        <?php else: ?>
        <div class="error">
            <h3>❌ Requirements Not Met</h3>
            <p><strong>Please fix the issues marked with ❌ above before proceeding.</strong></p>
            <p><strong>Common solutions:</strong></p>
            <ul>
                <li><strong>Missing PHP extensions:</strong> Install via your package manager or enable in php.ini</li>
                <li><strong>Database connection issues:</strong> Make sure MySQL/MariaDB is running</li>
                <li><strong>File permission issues:</strong> Check file ownership and permissions</li>
            </ul>
        </div>
        <?php endif; ?>

        <div class="info">
            <h3>📞 Need Help?</h3>
            <p><strong>XAMPP Users:</strong></p>
            <ul>
                <li>Make sure Apache and MySQL are started in XAMPP Control Panel</li>
                <li>Files should be in <code>htdocs/employee-management/</code> directory</li>
                <li>Access via <code>http://localhost/employee-management/</code></li>
            </ul>
            
            <p><strong>Linux Native LAMP Users:</strong></p>
            <ul>
                <li>Check services: <code>sudo systemctl status apache2 mysql</code></li>
                <li>Files should be in <code>/var/www/html/employee-management/</code></li>
                <li>Set proper permissions: <code>sudo chown -R www-data:www-data /var/www/html/employee-management</code></li>
            </ul>
        </div>
        
        <div style="text-align: center; margin-top: 30px; color: #666;">
            <small>Employee Management System v1.0 | Requirements Checker</small>
        </div>
    </div>
</body>
</html>

<?php
// Flush output buffer
ob_end_flush();
?>