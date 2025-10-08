<?php
/**
 * Database Migration System
 * 
 * This file handles database schema updates and ensures all tables
 * and columns exist with the correct structure.
 */

require_once 'db.php';

class DatabaseMigration {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Run all necessary migrations
     */
    public function runMigrations() {
        try {
            $this->createMigrationsTable();
            $this->runPendingMigrations();
            return true;
        } catch (Exception $e) {
            error_log("Migration failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create migrations tracking table
     */
    private function createMigrationsTable() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                migration_name VARCHAR(255) NOT NULL UNIQUE,
                executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");
    }
    
    /**
     * Check if a migration has been run
     */
    private function hasMigrationRun($migrationName) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM migrations WHERE migration_name = ?");
        $stmt->execute([$migrationName]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Mark a migration as completed
     */
    private function markMigrationComplete($migrationName) {
        $stmt = $this->pdo->prepare("INSERT INTO migrations (migration_name) VALUES (?)");
        $stmt->execute([$migrationName]);
    }
    
    /**
     * Run all pending migrations
     */
    private function runPendingMigrations() {
        // Migration 1: Ensure all tables exist with correct structure
        if (!$this->hasMigrationRun('initial_tables_creation')) {
            $this->createInitialTables();
            $this->markMigrationComplete('initial_tables_creation');
        }
        
        // Migration 2: Add missing columns if they don't exist
        if (!$this->hasMigrationRun('add_missing_columns')) {
            $this->addMissingColumns();
            $this->markMigrationComplete('add_missing_columns');
        }
        
        // Migration 3: Create indexes for better performance
        if (!$this->hasMigrationRun('create_performance_indexes')) {
            $this->createPerformanceIndexes();
            $this->markMigrationComplete('create_performance_indexes');
        }
    }
    
    /**
     * Create all initial tables
     */
    private function createInitialTables() {
        // Departments table
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS departments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                manager_id INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_name (name)
            ) ENGINE=InnoDB
        ");
        
        // Positions table
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS positions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(100) NOT NULL,
                department_id INT NOT NULL,
                min_salary DECIMAL(10,2),
                max_salary DECIMAL(10,2),
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
        
        // Employees table (backward compatible with original name/salary structure)
        $this->pdo->exec("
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
                FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
        
        // Users table
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL,
                email VARCHAR(100) NOT NULL,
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
                UNIQUE KEY unique_username (username),
                UNIQUE KEY unique_user_email (email),
                FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
        
        // Employee history table
        $this->pdo->exec("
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
                FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
    }
    
    /**
     * Add any missing columns to existing tables
     */
    private function addMissingColumns() {
        // Add enhanced columns that might be missing from original simple structure
        $this->addColumnIfNotExists('employees', 'name', 'VARCHAR(100)');
        $this->addColumnIfNotExists('employees', 'employee_id', 'VARCHAR(20)');
        $this->addColumnIfNotExists('employees', 'first_name', 'VARCHAR(50)');
        $this->addColumnIfNotExists('employees', 'last_name', 'VARCHAR(50)');
        $this->addColumnIfNotExists('employees', 'email', 'VARCHAR(100)');
        $this->addColumnIfNotExists('employees', 'phone', 'VARCHAR(20)');
        $this->addColumnIfNotExists('employees', 'address', 'TEXT');
        $this->addColumnIfNotExists('employees', 'date_of_birth', 'DATE');
        $this->addColumnIfNotExists('employees', 'hire_date', 'DATE DEFAULT (CURRENT_DATE)');
        $this->addColumnIfNotExists('employees', 'department_id', 'INT');
        $this->addColumnIfNotExists('employees', 'position_id', 'INT');
        $this->addColumnIfNotExists('employees', 'status', "ENUM('active', 'inactive', 'terminated') DEFAULT 'active'");
        $this->addColumnIfNotExists('employees', 'emergency_contact_name', 'VARCHAR(100)');
        $this->addColumnIfNotExists('employees', 'emergency_contact_phone', 'VARCHAR(20)');
        $this->addColumnIfNotExists('employees', 'profile_photo', 'VARCHAR(255)');
        $this->addColumnIfNotExists('employees', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
        $this->addColumnIfNotExists('employees', 'updated_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
        
        // User table enhancements
        $this->addColumnIfNotExists('users', 'profile_photo', 'VARCHAR(255)');
        $this->addColumnIfNotExists('users', 'last_login', 'TIMESTAMP NULL');
    }
    
    /**
     * Add a column if it doesn't exist
     */
    private function addColumnIfNotExists($table, $column, $definition) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) 
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = ? 
                AND COLUMN_NAME = ?
            ");
            $stmt->execute([$table, $column]);
            
            if ($stmt->fetchColumn() == 0) {
                $this->pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
            }
        } catch (Exception $e) {
            // Column might already exist or there's another issue
            error_log("Could not add column $column to $table: " . $e->getMessage());
        }
    }
    
    /**
     * Create performance indexes
     */
    private function createPerformanceIndexes() {
        $indexes = [
            'departments' => ['idx_manager' => 'manager_id'],
            'positions' => ['idx_department' => 'department_id'],
            'employees' => [
                'idx_department' => 'department_id',
                'idx_position' => 'position_id',
                'idx_status' => 'status',
                'idx_hire_date' => 'hire_date'
            ],
            'users' => [
                'idx_role' => 'role',
                'idx_employee' => 'employee_id'
            ],
            'employee_history' => [
                'idx_employee' => 'employee_id',
                'idx_action_type' => 'action_type',
                'idx_created_at' => 'created_at'
            ]
        ];
        
        foreach ($indexes as $table => $tableIndexes) {
            foreach ($tableIndexes as $indexName => $column) {
                $this->createIndexIfNotExists($table, $indexName, $column);
            }
        }
    }
    
    /**
     * Create an index if it doesn't exist
     */
    private function createIndexIfNotExists($table, $indexName, $column) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) 
                FROM INFORMATION_SCHEMA.STATISTICS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = ? 
                AND INDEX_NAME = ?
            ");
            $stmt->execute([$table, $indexName]);
            
            if ($stmt->fetchColumn() == 0) {
                $this->pdo->exec("CREATE INDEX $indexName ON $table ($column)");
            }
        } catch (Exception $e) {
            // Index might already exist or there's another issue
            error_log("Could not create index $indexName on $table: " . $e->getMessage());
        }
    }
    
    /**
     * Insert sample data if database is empty
     */
    public function insertSampleDataIfEmpty() {
        try {
            // Check if we have any departments
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM departments");
            $departmentCount = $stmt->fetchColumn();
            
            if ($departmentCount == 0) {
                // Insert sample departments
                $this->pdo->exec("
                    INSERT INTO departments (name, description) VALUES
                    ('Engineering', 'Software development and technical innovation'),
                    ('Human Resources', 'Employee management and organizational development'),
                    ('Marketing', 'Brand promotion and customer acquisition'),
                    ('Finance', 'Financial planning and accounting'),
                    ('Sales', 'Revenue generation and customer relations')
                ");
                
                // Insert sample positions
                $this->pdo->exec("
                    INSERT INTO positions (title, department_id, min_salary, max_salary, description) VALUES
                    ('Senior Software Engineer', 1, 80000.00, 120000.00, 'Lead software development projects'),
                    ('Software Engineer', 1, 60000.00, 90000.00, 'Develop and maintain software applications'),
                    ('HR Manager', 2, 70000.00, 100000.00, 'Manage human resources operations'),
                    ('Marketing Specialist', 3, 45000.00, 65000.00, 'Execute marketing campaigns'),
                    ('Sales Representative', 5, 40000.00, 70000.00, 'Generate sales and manage client relationships')
                ");
                
                // Create default admin user if no users exist
                $stmt = $this->pdo->query("SELECT COUNT(*) FROM users");
                $userCount = $stmt->fetchColumn();
                
                if ($userCount == 0) {
                    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
                    $this->pdo->exec("
                        INSERT INTO users (username, email, password, first_name, last_name, role, is_active) VALUES
                        ('admin', 'admin@company.com', '$adminPassword', 'System', 'Administrator', 'admin', 1)
                    ");
                }
            }
        } catch (Exception $e) {
            error_log("Error inserting sample data: " . $e->getMessage());
        }
    }
}

// Auto-run migrations when this file is included
if (!defined('SKIP_AUTO_MIGRATION')) {
    try {
        $migration = new DatabaseMigration($pdo);
        $migration->runMigrations();
        $migration->insertSampleDataIfEmpty();
    } catch (Exception $e) {
        error_log("Auto-migration failed: " . $e->getMessage());
    }
}
?>