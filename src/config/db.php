<?php 
/**
 * Database Configuration & Connection with Auto-Initialization
 * 
 * This file establishes a secure database connection using PDO (PHP Data Objects).
 * It automatically creates the database and required tables if they don't exist.
 */

// Database configuration constants
$host = "localhost";    // Database server (usually localhost for XAMPP)
$db = "company";        // Database name
$user = "root";         // Database username (default for XAMPP)
$pass = "";             // Database password (empty by default for XAMPP)

try {
    // First, connect without specifying database to check if it exists
    $pdo_init = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo_init->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $pdo_init->exec("CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Now connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    
    // Configure PDO attributes for better security and error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

    // Auto-initialize tables if they don't exist
    initializeTables($pdo);
    
    // Run database migrations for any structural updates
    if (file_exists(__DIR__ . '/includes/database_migration.php')) {
        require_once __DIR__ . '/includes/database_migration.php';
    }

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Initialize all required tables with proper relationships
 */
function initializeTables($pdo) {
    try {
        // Check if tables exist by trying to query them
        $tables_exist = true;
        $required_tables = ['departments', 'positions', 'employees', 'users', 'employee_history'];
        
        foreach ($required_tables as $table) {
            try {
                $pdo->query("SELECT 1 FROM $table LIMIT 1");
            } catch (PDOException $e) {
                $tables_exist = false;
                break;
            }
        }
        
        // If any table is missing, create all tables
        if (!$tables_exist) {
            createTables($pdo);
        }
        
    } catch (PDOException $e) {
        // If there's an error checking tables, try to create them
        createTables($pdo);
    }
}

/**
 * Create all required tables with proper structure and relationships
 */
function createTables($pdo) {
    // Create departments table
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

    // Create positions table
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

    // Create employees table (compatible with original simple structure + enhanced features)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NULL,
            employee_id VARCHAR(20) NULL,
            first_name VARCHAR(50) NULL,
            last_name VARCHAR(50) NULL,
            email VARCHAR(100) NULL,
            phone VARCHAR(20),
            address TEXT,
            date_of_birth DATE,
            hire_date DATE NULL DEFAULT (CURRENT_DATE),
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
            INDEX idx_name (name),
            INDEX idx_employee_id (employee_id),
            INDEX idx_email (email),
            INDEX idx_department (department_id),
            INDEX idx_position (position_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB
    ");

    // Create users table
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

    // Create employee_history table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employee_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            action_type ENUM('created', 'updated', 'deleted', 'status_changed', 'promotion', 'salary_change') NOT NULL,
            old_values JSON,
            new_values JSON,
            changed_by INT,
            change_reason TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_employee (employee_id),
            INDEX idx_action_type (action_type),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB
    ");

    // Insert sample data if tables are empty
    insertSampleData($pdo);
    
    // Run column migration to ensure all columns exist
    runColumnMigration($pdo);
}

/**
 * Run column migration to add missing columns
 */
function runColumnMigration($pdo) {
    try {
        // Function to safely add columns
        $addColumnSafely = function($table, $column, $definition) use ($pdo) {
            try {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = ? 
                    AND COLUMN_NAME = ?
                ");
                $stmt->execute([$table, $column]);
                
                if ($stmt->fetchColumn() == 0) {
                    $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
                    return true;
                }
                return false;
            } catch (Exception $e) {
                error_log("Error adding column $column to $table: " . $e->getMessage());
                return false;
            }
        };
        
        // Add missing columns to employees table
        $addColumnSafely('employees', 'name', 'VARCHAR(100)');
        $addColumnSafely('employees', 'employee_id', 'VARCHAR(20)');
        $addColumnSafely('employees', 'first_name', 'VARCHAR(50)');
        $addColumnSafely('employees', 'last_name', 'VARCHAR(50)');
        $addColumnSafely('employees', 'email', 'VARCHAR(100)');
        $addColumnSafely('employees', 'phone', 'VARCHAR(20)');
        $addColumnSafely('employees', 'address', 'TEXT');
        $addColumnSafely('employees', 'date_of_birth', 'DATE');
        $addColumnSafely('employees', 'hire_date', 'DATE');
        $addColumnSafely('employees', 'department_id', 'INT');
        $addColumnSafely('employees', 'position_id', 'INT');
        $addColumnSafely('employees', 'status', "ENUM('active', 'inactive', 'terminated') DEFAULT 'active'");
        $addColumnSafely('employees', 'profile_photo', 'VARCHAR(255)');
        $addColumnSafely('employees', 'emergency_contact_name', 'VARCHAR(100)');
        $addColumnSafely('employees', 'emergency_contact_phone', 'VARCHAR(20)');
        $addColumnSafely('employees', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
        $addColumnSafely('employees', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
        
    } catch (Exception $e) {
        error_log("Column migration error: " . $e->getMessage());
    }
}

/**
 * Insert sample data for development and testing
 */
function insertSampleData($pdo) {
    // Check if sample data already exists
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM departments");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        // Insert sample departments
        $pdo->exec("
            INSERT INTO departments (name, description) VALUES
            ('Engineering', 'Software development and technical innovation'),
            ('Human Resources', 'Employee management and organizational development'),
            ('Marketing', 'Brand promotion and customer acquisition'),
            ('Finance', 'Financial planning and accounting'),
            ('Sales', 'Revenue generation and customer relations')
        ");

        // Insert sample positions
        $pdo->exec("
            INSERT INTO positions (title, department_id, min_salary, max_salary, description) VALUES
            ('Senior Software Engineer', 1, 80000.00, 120000.00, 'Lead software development projects'),
            ('Software Engineer', 1, 60000.00, 90000.00, 'Develop and maintain software applications'),
            ('HR Manager', 2, 70000.00, 100000.00, 'Manage human resources operations'),
            ('Marketing Specialist', 3, 45000.00, 65000.00, 'Execute marketing campaigns'),
            ('Sales Representative', 5, 40000.00, 70000.00, 'Generate sales and manage client relationships')
        ");

        // Create default admin user
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("
            INSERT INTO users (username, email, password, first_name, last_name, role, is_active) VALUES
            ('admin', 'admin@company.com', '$adminPassword', 'System', 'Administrator', 'admin', 1)
        ");
        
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
    }
}

/**
 * Security Notes:
 * - Never expose database credentials in client-side code
 * - Use environment variables for credentials in production
 * - Always use prepared statements for user input
 * - Consider using a separate database user with limited privileges
 */
?>