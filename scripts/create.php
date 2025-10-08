<?php
require 'db.php'; // include the database connection
require 'auth.php'; // ensure the user is authenticated
require 'flash.php'; // include flash message functions

// if the form is submitted (listen for the submit event)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    //collect & trim data(remove spaces)
    $name = trim($_POST['name']);
    $salary = trim($_POST['salary']);

    // step 2: Basic validation
    // check if fields are empty
    if ($name === '' || $salary === '') {
        $error = "Both name and salary are required.";
    } elseif (!is_numeric($salary)) { // check if salary is a number
        $error = "Salary must be a number.";
    } else {
        try {
            // Generate employee ID (for enhanced compatibility)
            $employee_id = 'EMP' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Split name into first and last for enhanced structure
            $nameParts = explode(' ', $name, 2);
            $firstName = $nameParts[0];
            $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
            
            //Prepare the SQL with enhanced fields (backward compatible)
            $stmt = $pdo->prepare("
                INSERT INTO employees (name, first_name, last_name, employee_id, salary, hire_date, status) 
                VALUES(:name, :first_name, :last_name, :employee_id, :salary, CURRENT_DATE, 'active')
            ");

            // execute the data safely
            $stmt->execute([
                ':name' => $name,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':employee_id' => $employee_id,
                ':salary' => $salary
            ]);

            //redirect to the modern dashboard instead of old index
            set_flash('success', 'Employee added successfully! Employee ID: ' . $employee_id);
            header("Location: dashboard.php");
            exit; // ensure no further code is executed

        } catch (PDOException $e) { // catch any errors
            //throw $th;
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Employee - Employee Management System</title>
    <link rel="stylesheet" href="assets/css/modern-framework.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-md);
        }
        
        .create-container {
            background: var(--surface-elevated);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: var(--space-2xl);
            width: 100%;
            max-width: 500px;
        }
        
        .create-header {
            text-align: center;
            margin-bottom: var(--space-2xl);
        }
        
        .create-header h1 {
            color: var(--text-primary);
            margin-bottom: var(--space-sm);
        }
        
        .create-header p {
            color: var(--text-secondary);
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="create-container">
        <div class="create-header">
            <h1><i class="fas fa-user-plus"></i> Add New Employee</h1>
            <p>Create a new employee record in the system</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control" 
                       placeholder="Enter employee's full name" required>
                <small class="form-hint">This will be split into first and last name automatically</small>
            </div>

            <div class="form-group">
                <label class="form-label">Salary *</label>
                <input type="number" name="salary" class="form-control" 
                       step="0.01" min="0" placeholder="Enter annual salary" required>
                <small class="form-hint">Enter the annual salary amount</small>
            </div>

            <div style="display: flex; gap: var(--space-md); margin-top: var(--space-xl);">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Employee
                </button>
                <a href="dashboard.php" class="btn btn-secondary" style="flex: 1; text-align: center;">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </form>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>














