<?php
/**
 * Database Connection Helper with Error Handling
 * 
 * This function provides a safe way to check database connectivity
 * and table existence before running queries.
 */

function checkDatabaseHealth() {
    global $pdo;
    
    try {
        // Test basic connection
        if (!$pdo) {
            return ['status' => false, 'error' => 'Database connection not established'];
        }
        
        // Test if we can query the database
        $pdo->query("SELECT 1");
        
        // Check if required tables exist
        $requiredTables = ['users', 'employees', 'departments', 'positions'];
        $existingTables = [];
        
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch()) {
            $existingTables[] = array_values($row)[0];
        }
        
        $missingTables = array_diff($requiredTables, $existingTables);
        
        if (!empty($missingTables)) {
            return [
                'status' => false, 
                'error' => 'Missing tables: ' . implode(', ', $missingTables) . '. Please run database initialization.',
                'missing_tables' => $missingTables
            ];
        }
        
        return ['status' => true, 'message' => 'Database is healthy'];
        
    } catch (PDOException $e) {
        return ['status' => false, 'error' => 'Database error: ' . $e->getMessage()];
    }
}

function displayDatabaseError($healthCheck) {
    $missingTablesInfo = isset($healthCheck['missing_tables']) ? 
        "<p><strong>Missing Tables:</strong> " . implode(', ', $healthCheck['missing_tables']) . "</p>" : "";
    
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Database Setup Required</title>
        <link rel='stylesheet' href='assets/css/modern-framework.css'>
        <style>
            body { 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .error-container {
                background: var(--surface-elevated);
                border-radius: var(--radius-xl);
                padding: var(--space-2xl);
                max-width: 500px;
                text-align: center;
                box-shadow: var(--shadow-xl);
            }
        </style>
    </head>
    <body>
        <div class='error-container'>
            <h1>🔧 Database Setup Required</h1>
            <div class='alert alert-error'>
                <strong>Database Error:</strong><br>
                {$healthCheck['error']}
            </div>
            $missingTablesInfo
            <div style='margin-top: var(--space-xl);'>
                <a href='init_db.php' class='btn btn-primary'>Initialize Database</a>
                <a href='health_check.php' class='btn btn-secondary'>Run Health Check</a>
            </div>
            <p style='margin-top: var(--space-lg); color: var(--text-secondary); font-size: 0.875rem;'>
                If you're seeing this error, the database tables haven't been created yet. 
                Click \"Initialize Database\" to set up the required tables automatically.
            </p>
        </div>
    </body>
    </html>";
    exit;
}

// Auto-check database health when this file is included
// Only if we're not already in init_db.php or health_check.php
if (!defined('SKIP_DATABASE_CHECK')) {
    $currentScript = basename($_SERVER['SCRIPT_NAME']);
    
    if (!in_array($currentScript, ['init_db.php', 'health_check.php', 'register.php'])) {
        $healthCheck = checkDatabaseHealth();
        
        if (!$healthCheck['status']) {
            displayDatabaseError($healthCheck);
        }
    }
}
?>