<?php
require 'db.php';
require 'auth.php'; // ensure the user is authenticated
require 'flash.php'; // include flash message functions

// get the id from the URL
$id = $_GET['id'] ?? null;

if ($id === null) {
    die("Employees ID is required");
}

// Fetch employee record
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = :id");
$stmt->execute([":id" => $id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    die('Employee not found!');
}

//handle the form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $salary = trim($_POST["salary"]);

    if ($name === "" || $salary === "") {
        $error = "Both name and salary are required.";
    } elseif (!is_numeric($salary)) {
        $error = "Salary must be a number.";
    } else {
        try {
            // Split name into first and last for enhanced structure
            $nameParts = explode(' ', $name, 2);
            $firstName = $nameParts[0];
            $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
            
            // update using prepared statement (enhanced fields)
            $update = $pdo->prepare("
                UPDATE employees 
                SET name = :name, first_name = :first_name, last_name = :last_name, salary = :salary 
                WHERE id = :id
            ");
            $update->execute([
                ':name' => $name,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':salary' => $salary,
                ':id' => $id
            ]);

            // Redirect to modern dashboard
            set_flash('success', 'Employee updated successfully!');
            header("Location: dashboard.php");
            exit;
        } catch (PDOException $e) {
            //throw $e;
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
    <title>Edit Employee - Employee Management System</title>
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
        
        .edit-container {
            background: var(--surface-elevated);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: var(--space-2xl);
            width: 100%;
            max-width: 500px;
        }
        
        .edit-header {
            text-align: center;
            margin-bottom: var(--space-2xl);
        }
        
        .edit-header h1 {
            color: var(--text-primary);
            margin-bottom: var(--space-sm);
        }
        
        .edit-header p {
            color: var(--text-secondary);
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="edit-container">
        <div class="edit-header">
            <h1><i class="fas fa-edit"></i> Edit Employee</h1>
            <p>Update employee information (ID: <?= htmlspecialchars($employee['id'] ?? '') ?>)</p>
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
                       value="<?= htmlspecialchars($employee['name'] ?? '') ?>" 
                       placeholder="Enter employee's full name" required>
            </div>

            <div class="form-group">
                <label class="form-label">Salary *</label>
                <input type="number" name="salary" class="form-control" 
                       value="<?= htmlspecialchars($employee['salary'] ?? '') ?>"
                       step="0.01" min="0" placeholder="Enter annual salary" required>
            </div>

            <div style="display: flex; gap: var(--space-md); margin-top: var(--space-xl);">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Employee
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






