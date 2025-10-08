<?php
require 'db.php';
require 'auth.php'; // ensure the user is authenticated
require 'flash.php'; // include flash message functions

// get the employee ID from the URL
$id = $_GET['id'] ?? null;

if (!$id) {
    die("Employee ID missing");
}

try {
    // check if employee exists
    $check = $pdo->prepare("SELECT * FROM employees WHERE id = :id");
    $check->execute([
        ":id" => $id
    ]);
    $employee = $check->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        die("Employee not found.");
    }

    //Delete the employee record securely
    $delete = $pdo->prepare("DELETE FROM employees WHERE id = :id");
    $delete->execute([
        ":id" => $id
    ]);

    //redirect to modern dashboard
    set_flash('success', 'Employee "' . htmlspecialchars($employee['name']) . '" deleted successfully!');
    header("Location: dashboard.php");
    exit;

} catch (PDOException $e){
    //throw $e;
    die("Database error: " . $e->getMessage());
}
?>