<?php
/**
 * Database Initialization Script
 * 
 * This script sets up the database and tables required for the Employee Management System.
 * Run this file ONCE when setting up the project for the first time.
 * 
 * Usage: Navigate to http://localhost/employee-management/init_db.php in your browser
 */

// Skip automatic database checks since this file creates the database
define('SKIP_DATABASE_CHECK', true);

// Database connection parameters
$host = "localhost";
$user = "root";        // Default XAMPP MySQL username
$pass = "";            // Default XAMPP MySQL password (empty)

try {
    echo "<h2>🚀 Initializing Employee Management Database</h2>";
    
    // Step 1: Connect to MySQL server (without selecting a specific database)
    echo "<p>📡 Connecting to MySQL server...</p>";
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p>✅ Connected to MySQL successfully!</p>";

    // Step 2: Create database if it doesn't exist
    echo "<p>🗄️ Creating database...</p>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS company CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✅ Database 'company' created/verified successfully!</p>";

    // Step 3: Switch to the company database
    echo "<p>🔄 Switching to 'company' database...</p>";
    $pdo->exec("USE company");
    echo "<p>✅ Now using 'company' database!</p>";

    // Step 4: Create departments table
    echo "<p>🏢 Creating 'departments' table...</p>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            manager_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_manager (manager_id)
        ) ENGINE=InnoDB
    ");
    echo "<p>✅ 'departments' table created/verified successfully!</p>";

    // Step 5: Create positions table
    echo "<p>💼 Creating 'positions' table...</p>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) NOT NULL,
            department_id INT NOT NULL,
            min_salary DECIMAL(10,2),
            max_salary DECIMAL(10,2),
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
            INDEX idx_department (department_id)
        ) ENGINE=InnoDB
    ");
    echo "<p>✅ 'positions' table created/verified successfully!</p>";

    // Step 6: Create enhanced employees table
    echo "<p>👥 Creating enhanced 'employees' table...</p>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id VARCHAR(20) UNIQUE NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            phone VARCHAR(20),
            address TEXT,
            date_of_birth DATE,
            hire_date DATE NOT NULL,
            department_id INT,
            position_id INT,
            salary DECIMAL(10,2) NOT NULL,
            status ENUM('active', 'inactive', 'terminated') DEFAULT 'active',
            profile_photo VARCHAR(255),
            emergency_contact_name VARCHAR(100),
            emergency_contact_phone VARCHAR(20),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
            FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL,
            INDEX idx_employee_id (employee_id),
            INDEX idx_email (email),
            INDEX idx_department (department_id),
            INDEX idx_position (position_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB
    ");
    echo "<p>✅ Enhanced 'employees' table created/verified successfully!</p>";

    // Step 7: Create enhanced users table with roles
    echo "<p>🔐 Creating enhanced 'users' table...</p>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            role ENUM('admin', 'hr', 'manager', 'employee') DEFAULT 'employee',
            employee_id INT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            last_login TIMESTAMP NULL,
            profile_photo VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL,
            INDEX idx_username (username),
            INDEX idx_email (email),
            INDEX idx_role (role)
        ) ENGINE=InnoDB
    ");
    echo "<p>✅ Enhanced 'users' table created/verified successfully!</p>";

    // Step 8: Create employee history table for audit trail
    echo "<p>📋 Creating 'employee_history' table...</p>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employee_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            field_changed VARCHAR(50) NOT NULL,
            old_value TEXT,
            new_value TEXT,
            changed_by INT NOT NULL,
            changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            FOREIGN KEY (changed_by) REFERENCES users(id),
            INDEX idx_employee (employee_id),
            INDEX idx_changed_by (changed_by)
        ) ENGINE=InnoDB
    ");
    echo "<p>✅ 'employee_history' table created/verified successfully!</p>";

    // Step 9: Insert sample departments
    echo "<p>🏢 Inserting sample departments...</p>";
    $pdo->exec("
        INSERT IGNORE INTO departments (name, description) VALUES
        ('Human Resources', 'Manages employee relations, recruitment, and policies'),
        ('Information Technology', 'Develops and maintains technology infrastructure'),
        ('Finance', 'Handles financial planning, accounting, and budgeting'),
        ('Marketing', 'Promotes company products and manages brand awareness'),
        ('Operations', 'Oversees daily business operations and processes'),
        ('Sales', 'Manages customer relationships and revenue generation')
    ");

    // Step 10: Insert sample positions
    echo "<p>💼 Inserting sample positions...</p>";
    $pdo->exec("
        INSERT IGNORE INTO positions (title, department_id, min_salary, max_salary, description) VALUES
        ('HR Manager', 1, 60000, 80000, 'Oversees HR operations and employee relations'),
        ('HR Assistant', 1, 35000, 45000, 'Supports HR activities and administration'),
        ('Software Developer', 2, 70000, 120000, 'Develops and maintains software applications'),
        ('System Administrator', 2, 65000, 95000, 'Manages IT infrastructure and systems'),
        ('Financial Analyst', 3, 55000, 75000, 'Analyzes financial data and creates reports'),
        ('Accountant', 3, 45000, 65000, 'Manages accounting records and transactions'),
        ('Marketing Manager', 4, 65000, 85000, 'Leads marketing campaigns and strategies'),
        ('Content Creator', 4, 40000, 60000, 'Creates marketing content and materials'),
        ('Operations Manager', 5, 70000, 90000, 'Oversees business operations and efficiency'),
        ('Sales Representative', 6, 40000, 80000, 'Manages client relationships and sales')
    ");

    // Step 11: Display success summary
    echo "<div style='background:#d4edda;border:1px solid #c3e6cb;padding:15px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>🎉 Advanced Database Initialization Complete!</h3>";
    echo "<p><strong>Database:</strong> company</p>";
    echo "<p><strong>Tables created:</strong></p>";
    echo "<ul>";
    echo "<li><strong>departments</strong> - Company departments with descriptions</li>";
    echo "<li><strong>positions</strong> - Job positions with salary ranges</li>";
    echo "<li><strong>employees</strong> - Enhanced employee profiles with comprehensive data</li>";
    echo "<li><strong>users</strong> - User accounts with role-based permissions</li>";
    echo "<li><strong>employee_history</strong> - Audit trail for employee changes</li>";
    echo "</ul>";
    echo "<p><strong>Sample data inserted:</strong></p>";
    echo "<ul>";
    echo "<li>6 departments (HR, IT, Finance, Marketing, Operations, Sales)</li>";
    echo "<li>10 job positions with salary ranges</li>";
    echo "</ul>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Visit <a href='register.php'>register.php</a> to create your first user account</li>";
    echo "<li>Visit <a href='login.php'>login.php</a> to log in</li>";
    echo "<li>Start managing employees at <a href='index.php'>index.php</a></li>";
    echo "</ol>";
    echo "</div>";

    // Optional: Insert sample data for testing
    echo "<p>💡 <strong>Tip:</strong> You can run this script multiple times safely - it won't duplicate data.</p>";

} catch (PDOException $e) {
    // Handle any database errors
    echo "<div style='background:#f8d7da;border:1px solid #f5c6cb;padding:15px;border-radius:5px;margin:20px 0;'>";
    echo "<h3>❌ Database Initialization Failed</h3>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Possible solutions:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure MySQL/MariaDB is running (start it in XAMPP Control Panel)</li>";
    echo "<li>Check your database credentials in this file</li>";
    echo "<li>Verify you have permission to create databases</li>";
    echo "</ul>";
    echo "</div>";
}

/**
 * Database Schema Notes:
 * 
 * employees table:
 * - id: Primary key, auto-incrementing integer
 * - name: Employee name (up to 100 characters)
 * - salary: Decimal field for currency (10 digits total, 2 after decimal)
 * - created_at/updated_at: Automatic timestamps for audit trail
 * 
 * users table:
 * - id: Primary key, auto-incrementing integer  
 * - username: Unique identifier for login (up to 50 characters)
 * - password: Stores hashed password (255 chars to accommodate various hashing algorithms)
 * - created_at: Account creation timestamp
 */
?>